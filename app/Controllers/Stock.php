<?php

namespace App\Controllers;

use App\Libraries\StockException;
use App\Libraries\StockService;
use App\Libraries\TenantContext;
use App\Models\BatchModel;
use App\Models\ProductModel;
use App\Models\StockMovementModel;
use App\Models\SupplierModel;

class Stock extends BaseController
{
    /** Stock levels per product at the active branch. */
    public function index()
    {
        $branchId = TenantContext::requireBranchId();
        $filter   = $this->request->getGet('filter') ?? 'all';
        $q        = (string) $this->request->getGet('q');
        $db       = db_connect();
        $today    = $db->escape(date('Y-m-d'));
        $tid      = $db->escape(TenantContext::tenantId());
        $bid      = $db->escape($branchId);
        $scope    = "b.product_id = products.id AND b.tenant_id = {$tid} AND b.branch_id = {$bid} AND b.qty_on_hand > 0";

        $model = model(ProductModel::class)
            ->select('products.id, products.name, products.generic_name, products.unit, products.reorder_level, products.selling_price')
            ->select("(SELECT COALESCE(SUM(b.qty_on_hand),0) FROM batches b WHERE {$scope} AND b.expiry_date > {$today}) AS sellable", false)
            ->select("(SELECT COALESCE(SUM(b.qty_on_hand),0) FROM batches b WHERE {$scope} AND b.expiry_date <= {$today}) AS expired_qty", false)
            ->select("(SELECT MIN(b.expiry_date) FROM batches b WHERE {$scope} AND b.expiry_date > {$today}) AS next_expiry", false)
            ->where('products.is_active', 1)
            ->search($q);

        if ($filter === 'low') {
            $model->having('sellable <= products.reorder_level');
        } elseif ($filter === 'out') {
            $model->having('sellable = 0');
        } elseif ($filter === 'expired') {
            $model->having('expired_qty > 0');
        }

        $rows = $model->orderBy('products.name')->findAll(500);

        return view('stock/index', [
            'title'  => 'Stock levels',
            'active' => 'stock',
            'rows'   => $rows,
            'filter' => $filter,
            'q'      => $q,
        ]);
    }

    /** Expiry board: expired and expiring batches with stock, by tenant thresholds. */
    public function expiry()
    {
        $tenant  = current_tenant();
        $watch   = (int) $tenant['expiry_watch_days'];
        $batches = model(BatchModel::class)
            ->select('batches.*, products.name AS product_name, products.unit, products.selling_price')
            ->join('products', 'products.id = batches.product_id AND products.tenant_id = batches.tenant_id')
            ->where('batches.branch_id', TenantContext::requireBranchId())
            ->where('batches.qty_on_hand >', 0)
            ->where('batches.expiry_date <=', date('Y-m-d', strtotime("+{$watch} days")))
            ->orderBy('batches.expiry_date')
            ->findAll(1000);

        $groups = ['expired' => [], 'critical' => [], 'warning' => [], 'watch' => []];
        foreach ($batches as $b) {
            $groups[StockService::expiryStatus($b['expiry_date'], $tenant)][] = $b;
        }
        unset($groups['ok']);

        return view('stock/expiry', [
            'title'  => 'Expiry',
            'active' => 'expiry',
            'groups' => $groups,
            'tenant' => $tenant,
        ]);
    }

    public function receive()
    {
        $products = model(ProductModel::class)->select('id, name, generic_name, unit, selling_price, barcode')
            ->where('is_active', 1)->orderBy('name')->findAll();
        $recent = model(BatchModel::class)
            ->select('batches.*, products.name AS product_name, products.unit, suppliers.name AS supplier_name')
            ->join('products', 'products.id = batches.product_id')
            ->join('suppliers', 'suppliers.id = batches.supplier_id', 'left')
            ->where('batches.branch_id', TenantContext::requireBranchId())
            ->orderBy('batches.id', 'DESC')
            ->findAll(15);

        return view('stock/receive', [
            'title'     => 'Receive stock',
            'active'    => 'receive',
            'products'  => $products,
            'suppliers' => model(SupplierModel::class)->where('is_active', 1)->orderBy('name')->findAll(),
            'recent'    => $recent,
            'last'      => session('last_receive') ?? [],
            'productId' => (int) $this->request->getGet('product_id'),
        ]);
    }

    public function saveReceive()
    {
        $post = $this->request->getPost(['product_id', 'supplier_id', 'batch_no', 'invoice_no', 'expiry_date', 'qty', 'cost_price', 'new_selling_price']);
        $post['batch_no'] = StockService::resolveBatchNumber($post['batch_no'] ?? null);

        try {
            service('stock')->receive($post);
        } catch (StockException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $note = '';
        $newPrice = trim((string) $post['new_selling_price']);
        if ($newPrice !== '' && can('products.manage')) {
            if (is_numeric($newPrice) && (float) $newPrice >= 0) {
                model(ProductModel::class)->update((int) $post['product_id'], ['selling_price' => $newPrice]);
                $note = ' Selling price updated.';
            } else {
                $note = ' Selling price NOT updated (invalid amount).';
            }
        }

        // Keep supplier + invoice for the next line of the same delivery.
        session()->setFlashdata('last_receive', ['supplier_id' => $post['supplier_id'], 'invoice_no' => $post['invoice_no']]);

        return redirect()->to('stock/receive')->with('message', 'Stock received: ' . (int) $post['qty'] . ' units, batch ' . $post['batch_no'] . '.' . $note);
    }

    public function transfer()
    {
        $db       = db_connect();
        $tenantId = TenantContext::tenantId();
        $branchId = TenantContext::requireBranchId();
        $productId = max(0, (int) $this->request->getGet('product_id'));

        $batches = $db->table('batches b')
            ->select('b.id, b.batch_no, b.expiry_date, b.qty_on_hand, p.name AS product_name, p.unit')
            ->join('products p', 'p.id = b.product_id AND p.tenant_id = b.tenant_id')
            ->where('b.tenant_id', $tenantId)
            ->where('b.branch_id', $branchId)
            ->where('b.qty_on_hand >', 0)
            ->where('b.expiry_date >', date('Y-m-d'));
        if ($productId > 0) {
            $batches->where('b.product_id', $productId);
        }

        $recentTransfers = $db->table('stock_transfers t')
            ->select('t.id, t.qty, t.note, t.created_at, p.name AS product_name, sb.batch_no, src.name AS source_branch, dst.name AS destination_branch, sp.full_name AS user_name')
            ->join('products p', 'p.id = t.product_id AND p.tenant_id = t.tenant_id')
            ->join('batches sb', 'sb.id = t.source_batch_id AND sb.tenant_id = t.tenant_id')
            ->join('branches src', 'src.id = t.source_branch_id AND src.tenant_id = t.tenant_id')
            ->join('branches dst', 'dst.id = t.destination_branch_id AND dst.tenant_id = t.tenant_id')
            ->join('staff_profiles sp', 'sp.user_id = t.user_id AND sp.tenant_id = t.tenant_id', 'left')
            ->where('t.tenant_id', $tenantId)
            ->groupStart()
                ->where('t.source_branch_id', $branchId)
                ->orWhere('t.destination_branch_id', $branchId)
            ->groupEnd()
            ->orderBy('t.id', 'DESC')
            ->get(25)->getResultArray();

        return view('stock/transfer', [
            'title'           => 'Transfer stock',
            'active'          => 'transfer',
            'productId'       => $productId,
            'branches'        => $db->table('branches')
                ->select('id, name')
                ->where('tenant_id', $tenantId)
                ->where('is_active', 1)
                ->where('id !=', $branchId)
                ->orderBy('name')
                ->get()->getResultArray(),
            'batches'         => $batches->orderBy('p.name')->orderBy('b.expiry_date')->get()->getResultArray(),
            'recentTransfers' => $recentTransfers,
            'currentBranch'   => current_branch(),
        ]);
    }

    public function saveTransfer()
    {
        $batchId       = (int) $this->request->getPost('batch_id');
        $destinationId = (int) $this->request->getPost('destination_branch_id');
        $quantity      = (string) $this->request->getPost('qty');
        $note          = (string) $this->request->getPost('note');

        try {
            $transferId = service('stock')->transfer($batchId, $destinationId, $quantity, $note);
        } catch (StockException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Stock transfer failed: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Could not transfer stock. Please try again.');
        }

        return redirect()->to('stock/transfer')->with('message', 'Stock transfer #' . $transferId . ' completed. Both branch balances were updated.');
    }

    public function adjust(int $batchId)
    {
        $batch = $this->orFail(model(BatchModel::class)
            ->select('batches.*, products.name AS product_name, products.unit')
            ->join('products', 'products.id = batches.product_id')
            ->find($batchId));

        return view('stock/adjust', [
            'title'   => 'Adjust stock',
            'active'  => 'stock',
            'batch'   => $batch,
            'reasons' => StockService::WRITE_OFF_REASONS,
            'type'    => $this->request->getGet('type') === 'write_off' && can('stock.writeoff') ? 'write_off' : 'adjustment',
        ]);
    }

    public function saveAdjust(int $batchId)
    {
        $batch = $this->orFail(model(BatchModel::class)->find($batchId));
        $type  = $this->request->getPost('type');

        if ($type === 'write_off') {
            if (! can('stock.writeoff')) {
                return redirect()->back()->with('error', 'Only the pharmacy owner can write off stock.');
            }
            $qty    = (int) $this->request->getPost('qty');
            $delta  = -abs($qty);
            $reason = trim($this->request->getPost('reason_choice') . ': ' . $this->request->getPost('reason'), ': ');
        } else {
            $counted = $this->request->getPost('counted_qty');
            if (! is_numeric($counted) || (int) $counted < 0) {
                return redirect()->back()->withInput()->with('error', 'Enter the quantity you counted (0 or more).');
            }
            $delta  = (int) $counted - (int) $batch['qty_on_hand'];
            $reason = trim((string) $this->request->getPost('reason'));
            $type   = 'adjustment';
        }

        try {
            service('stock')->adjust($batchId, $delta, $type, $reason);
        } catch (StockException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to('products/' . $batch['product_id'])->with('message', ($type === 'write_off' ? 'Write-off' : 'Adjustment') . ' recorded.');
    }

    /** Stock movement history (audit trail), optionally for one product. */
    public function movements()
    {
        $productId = (int) $this->request->getGet('product_id');
        $type      = (string) $this->request->getGet('type');
        $from      = $this->request->getGet('from') ?: date('Y-m-d', strtotime('-30 days'));
        $to        = $this->request->getGet('to') ?: date('Y-m-d');
        $product   = $productId ? model(ProductModel::class)->find($productId) : null;

        $model = model(StockMovementModel::class)
            ->select('stock_movements.*, products.name AS product_name, batches.batch_no, sp.full_name AS user_name')
            ->join('products', 'products.id = stock_movements.product_id')
            ->join('batches', 'batches.id = stock_movements.batch_id')
            ->join('staff_profiles sp', 'sp.user_id = stock_movements.user_id', 'left')
            ->where('stock_movements.branch_id', TenantContext::requireBranchId())
            ->where('stock_movements.created_at >=', $from . ' 00:00:00')
            ->where('stock_movements.created_at <=', $to . ' 23:59:59');
        if ($product) {
            $model->where('stock_movements.product_id', $product['id']);
        }
        if (in_array($type, ['purchase', 'sale', 'void_return', 'adjustment', 'write_off', 'transfer_out', 'transfer_in'], true)) {
            $model->where('stock_movements.type', $type);
        }

        return view('stock/movements', [
            'title'     => 'Stock movements',
            'active'    => 'reports',
            'movements' => $model->orderBy('stock_movements.id', 'DESC')->paginate(50),
            'pager'     => $model->pager,
            'product'   => $product,
            'type'      => $type,
            'from'      => $from,
            'to'        => $to,
        ]);
    }
}
