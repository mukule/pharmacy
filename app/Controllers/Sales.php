<?php

namespace App\Controllers;

use App\Libraries\StockException;
use App\Libraries\TenantContext;
use App\Models\BranchModel;
use App\Models\SaleItemBatchModel;
use App\Models\SaleItemModel;
use App\Models\SaleModel;

class Sales extends BaseController
{
    public function index()
    {
        $from = $this->request->getGet('from') ?: date('Y-m-d');
        $to = $this->request->getGet('to') ?: date('Y-m-d');
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        $branchId = $this->reportBranchId();

        $db = db_connect();
        $model = $db->table('sales s')
            ->select('s.*, sp.full_name AS cashier_name, br.name AS branch_name')
            ->join('staff_profiles sp', 'sp.user_id = s.cashier_id', 'left')
            ->join('branches br', 'br.id = s.branch_id', 'left')
            ->where('s.tenant_id', TenantContext::tenantId())
            ->where('s.created_at >=', $from . ' 00:00:00')
            ->where('s.created_at <=', $to . ' 23:59:59');
        if ($branchId !== null) {
            $model->where('s.branch_id', $branchId);
        }
        if (TenantContext::role() === 'cashier') {
            $model->where('s.cashier_id', TenantContext::userId());
        }
        $sales = $model->orderBy('s.created_at', 'DESC')->get()->getResultArray();

        return view('sales/index', [
            'title' => 'Sales',
            'active' => 'sales',
            'sales' => $sales,
            'from' => $from,
            'to' => $to,
            'canAll' => ! TenantContext::restrictsBranch(),
            'branches' => TenantContext::meta('branches', []),
            'branchId' => $branchId,
        ]);
    }

    public function show(int $id)
    {
        $sale = model(SaleModel::class)->withNames()->find($id);
        $this->orFail($sale);
        $items = model(SaleItemModel::class)
            ->select('sale_items.*, products.name AS product_name, products.unit')
            ->join('products', 'products.id = sale_items.product_id')
            ->where('sale_items.sale_id', $id)
            ->findAll();

        $parts = model(SaleItemBatchModel::class)
            ->select('sale_item_batches.*, batches.batch_no, batches.expiry_date')
            ->join('sale_items', 'sale_items.id = sale_item_batches.sale_item_id')
            ->join('batches', 'batches.id = sale_item_batches.batch_id')
            ->where('sale_items.sale_id', $id)
            ->findAll();

        return view('sales/show', [
            'title' => 'Receipt ' . $sale['receipt_no'],
            'active' => 'sales',
            'sale' => $sale,
            'items' => $items,
            'parts' => $parts,
        ]);
    }

    public function receipt(int $id)
    {
        $sale = model(SaleModel::class)->withNames()->find($id);
        $this->orFail($sale);
        $branch = model(BranchModel::class)
            ->select('id, name, code, location, phone')
            ->find((int) $sale['branch_id']);
        $this->orFail($branch);
        $items = model(SaleItemModel::class)
            ->select('sale_items.*, products.name AS product_name, products.unit')
            ->join('products', 'products.id = sale_items.product_id')
            ->where('sale_items.sale_id', $id)
            ->findAll();

        return view('sales/receipt', [
            'title' => 'Receipt ' . $sale['receipt_no'],
            'active' => 'sales',
            'sale' => $sale,
            'items' => $items,
            'tenant' => current_tenant(),
            'branch' => $branch,
        ]);
    }

    public function void(int $id)
    {
        $reason = trim((string) $this->request->getPost('reason'));
        try {
            service('sales')->voidSale($id, $reason);
        } catch (StockException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Sale void failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Could not void the sale.');
        }
        return redirect()->to('sales/' . $id)->with('message', 'Sale voided and stock returned.');
    }
}
