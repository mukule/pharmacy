<?php

namespace App\Libraries;

use App\Models\SaleItemBatchModel;
use App\Models\SaleItemModel;
use App\Models\SaleModel;
use App\Models\PrintJobModel;
use App\Models\StockMovementModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Creates and voids sales.
 *
 * - One DB transaction per sale; any failure rolls everything back.
 * - The branch row is locked first (serialises receipt numbers and fixes lock order,
 *   which prevents deadlocks), then each product's sellable batches are locked
 *   with SELECT ... FOR UPDATE in FEFO order (earliest expiry first).
 * - Expired batches (expiry_date <= today) are never sold.
 * - Every raw query carries tenant_id explicitly.
 */
class SaleService
{
    public const PAYMENT_METHODS = ['cash' => 'Cash', 'mpesa' => 'M-Pesa', 'card' => 'Card', 'credit' => 'Credit'];
    private const MAX_LINES      = 200;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @param list<array{product_id:int|string, qty:int|string}> $items
     * @param array{payment_method:string, payment_ref?:string, amount_tendered?:string, discount?:string, customer_name?:string, customer_phone?:string} $payment
     *
     * @return int New sale id
     *
     * @throws StockException
     */
    public function createSale(array $items, array $payment): int
    {
        $tenantId = TenantContext::tenantId();
        $branchId = TenantContext::requireBranchId();
        $userId   = TenantContext::userId() ?? throw new StockException('No cashier in session.');
        $today    = date('Y-m-d');

        $lines  = $this->normaliseItems($items);
        $method = $payment['payment_method'] ?? '';
        if (! isset(self::PAYMENT_METHODS[$method])) {
            throw new StockException('Choose a valid payment method.');
        }
        if ($method === 'credit' && trim($payment['customer_name'] ?? '') === '') {
            throw new StockException('Customer name is required for credit sales.');
        }

        $this->db->transBegin();

        try {
            // 1. Lock the branch row and take the next receipt number.
            $branch = $this->db->query(
                'SELECT id, code, name, location, phone, receipt_seq FROM branches WHERE id = ? AND tenant_id = ? AND is_active = 1 FOR UPDATE',
                [$branchId, $tenantId],
            )->getRowArray() ?? throw new StockException('Branch not found or inactive.');

            $seq = (int) $branch['receipt_seq'] + 1;
            $this->db->query('UPDATE branches SET receipt_seq = ? WHERE id = ? AND tenant_id = ?', [$seq, $branchId, $tenantId]);
            $receiptNo = $branch['code'] . '-' . str_pad((string) $seq, 6, '0', STR_PAD_LEFT);

            // 2. Load products (tenant-scoped, active only).
            $productIds = array_keys($lines);
            $products   = $this->db->table('products')
                ->select('id, name, unit, selling_price')
                ->where('tenant_id', $tenantId)
                ->where('is_active', 1)
                ->whereIn('id', $productIds)
                ->get()->getResultArray();
            $products = array_column($products, null, 'id');

            foreach ($productIds as $pid) {
                if (! isset($products[$pid])) {
                    throw new StockException('A product in the cart is no longer available.');
                }
            }

            // 3. Lock batches and allocate FEFO, product by product (sorted id order).
            $allocations   = [];
            $subtotalCents = 0;
            $costCents     = 0;

            foreach ($lines as $pid => $qty) {
                $product = $products[$pid];
                $batches = $this->db->query(
                    'SELECT id, qty_on_hand, cost_price FROM batches
                     WHERE tenant_id = ? AND branch_id = ? AND product_id = ? AND qty_on_hand > 0 AND expiry_date > ?
                     ORDER BY expiry_date ASC, id ASC FOR UPDATE',
                    [$tenantId, $branchId, $pid, $today],
                )->getResultArray();

                $available = array_sum(array_column($batches, 'qty_on_hand'));
                if ($available < $qty) {
                    throw new StockException(sprintf(
                        'Not enough stock for %s: requested %d, only %d %s available.',
                        $product['name'],
                        $qty,
                        $available,
                        $product['unit'],
                    ));
                }

                $remaining = $qty;
                $picked    = [];
                $lineCost  = 0;
                foreach ($batches as $b) {
                    if ($remaining === 0) {
                        break;
                    }
                    $take      = min($remaining, (int) $b['qty_on_hand']);
                    $unitCost  = Money::toCents($b['cost_price']);
                    $picked[]  = ['batch_id' => (int) $b['id'], 'qty' => $take, 'unit_cost' => $unitCost, 'balance_after' => (int) $b['qty_on_hand'] - $take];
                    $lineCost += $take * $unitCost;
                    $remaining -= $take;
                }

                $unitPrice      = Money::toCents($product['selling_price']);
                $lineTotal      = $unitPrice * $qty;
                $subtotalCents += $lineTotal;
                $costCents     += $lineCost;
                $allocations[$pid] = ['qty' => $qty, 'unit_price' => $unitPrice, 'line_total' => $lineTotal, 'cost' => $lineCost, 'batches' => $picked];
            }

            // 4. Totals and payment.
            $discountCents = Money::toCents($payment['discount'] ?? 0);
            if ($discountCents < 0 || $discountCents > $subtotalCents) {
                throw new StockException('Discount must be between 0 and the sale subtotal.');
            }
            $totalCents    = $subtotalCents - $discountCents;
            $tenderedCents = null;
            $changeCents   = null;
            if ($method === 'cash' && ($payment['amount_tendered'] ?? '') !== '') {
                $tenderedCents = Money::toCents($payment['amount_tendered']);
                if ($tenderedCents < $totalCents) {
                    throw new StockException('Amount tendered is less than the total.');
                }
                $changeCents = $tenderedCents - $totalCents;
            }

            // 5. Write sale, lines, batch allocations, stock deductions and movements.
            $saleId = (int) model(SaleModel::class)->insert([
                'branch_id'       => $branchId,
                'receipt_no'      => $receiptNo,
                'subtotal'        => Money::fromCents($subtotalCents),
                'discount'        => Money::fromCents($discountCents),
                'total'           => Money::fromCents($totalCents),
                'cost_total'      => Money::fromCents($costCents),
                'payment_method'  => $method,
                'payment_ref'     => $this->clean($payment['payment_ref'] ?? null, 60),
                'amount_tendered' => $tenderedCents === null ? null : Money::fromCents($tenderedCents),
                'change_due'      => $changeCents === null ? null : Money::fromCents($changeCents),
                'customer_name'   => $this->clean($payment['customer_name'] ?? null, 120),
                'customer_phone'  => $this->clean($payment['customer_phone'] ?? null, 30),
                'cashier_id'      => $userId,
                'status'          => 'completed',
            ]);

            $itemModel  = model(SaleItemModel::class);
            $sibModel   = model(SaleItemBatchModel::class);
            $moveModel  = model(StockMovementModel::class);

            foreach ($allocations as $pid => $a) {
                $saleItemId = (int) $itemModel->insert([
                    'sale_id'    => $saleId,
                    'product_id' => $pid,
                    'qty'        => $a['qty'],
                    'unit_price' => Money::fromCents($a['unit_price']),
                    'line_total' => Money::fromCents($a['line_total']),
                    'cost_total' => Money::fromCents($a['cost']),
                ]);

                foreach ($a['batches'] as $p) {
                    $this->db->query(
                        'UPDATE batches SET qty_on_hand = qty_on_hand - ?, updated_at = ?
                         WHERE id = ? AND tenant_id = ? AND branch_id = ? AND qty_on_hand >= ?',
                        [$p['qty'], date('Y-m-d H:i:s'), $p['batch_id'], $tenantId, $branchId, $p['qty']],
                    );
                    if ($this->db->affectedRows() !== 1) {
                        throw new StockException('Stock changed while saving the sale. Please try again.');
                    }

                    $sibModel->insert([
                        'sale_item_id' => $saleItemId,
                        'batch_id'     => $p['batch_id'],
                        'qty'          => $p['qty'],
                        'unit_cost'    => Money::fromCents($p['unit_cost']),
                    ]);

                    $moveModel->insert([
                        'branch_id'      => $branchId,
                        'product_id'     => $pid,
                        'batch_id'       => $p['batch_id'],
                        'type'           => 'sale',
                        'qty'            => -$p['qty'],
                        'balance_after'  => $p['balance_after'],
                        'reference_type' => 'sale',
                        'reference_id'   => $saleId,
                        'user_id'        => $userId,
                    ]);
                }
            }

            $this->queueReceiptPrintJob(
                $saleId,
                $tenantId,
                $branchId,
                $userId,
                $receiptNo,
                $branch,
                $allocations,
                $products,
                $subtotalCents,
                $discountCents,
                $totalCents,
                $method,
                $payment,
                $tenderedCents,
                $changeCents,
            );

            $this->db->transCommit();

            return $saleId;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Voids a completed sale and returns stock to the exact batches it came from.
     *
     * @throws StockException
     */
    public function voidSale(int $saleId, string $reason): void
    {
        $tenantId = TenantContext::tenantId();
        $userId   = TenantContext::userId();
        $reason   = trim($reason);
        if ($reason === '') {
            throw new StockException('A reason is required to void a sale.');
        }

        // Reads through the model so branch restrictions apply to managers.
        $sale = model(SaleModel::class)->find($saleId) ?? throw new StockException('Sale not found.');
        $branchId = (int) $sale['branch_id'];

        $this->db->transBegin();

        try {
            // Same lock order as createSale: branch, then sale, then batches.
            $this->db->query('SELECT id FROM branches WHERE id = ? AND tenant_id = ? FOR UPDATE', [$branchId, $tenantId]);
            $locked = $this->db->query(
                'SELECT id, status FROM sales WHERE id = ? AND tenant_id = ? FOR UPDATE',
                [$saleId, $tenantId],
            )->getRowArray();

            if ($locked === null || $locked['status'] !== 'completed') {
                throw new StockException('Only completed sales can be voided.');
            }

            $parts = $this->db->query(
                'SELECT sib.batch_id, sib.qty, si.product_id
                 FROM sale_item_batches sib
                 JOIN sale_items si ON si.id = sib.sale_item_id AND si.tenant_id = sib.tenant_id
                 WHERE si.sale_id = ? AND sib.tenant_id = ?
                 ORDER BY sib.batch_id',
                [$saleId, $tenantId],
            )->getResultArray();

            $moveModel = model(StockMovementModel::class);
            foreach ($parts as $p) {
                $row = $this->db->query(
                    'SELECT qty_on_hand FROM batches WHERE id = ? AND tenant_id = ? FOR UPDATE',
                    [$p['batch_id'], $tenantId],
                )->getRowArray() ?? throw new StockException('Original batch not found.');

                $this->db->query(
                    'UPDATE batches SET qty_on_hand = qty_on_hand + ?, updated_at = ? WHERE id = ? AND tenant_id = ?',
                    [(int) $p['qty'], date('Y-m-d H:i:s'), $p['batch_id'], $tenantId],
                );

                $moveModel->insert([
                    'branch_id'      => $branchId,
                    'product_id'     => (int) $p['product_id'],
                    'batch_id'       => (int) $p['batch_id'],
                    'type'           => 'void_return',
                    'qty'            => (int) $p['qty'],
                    'balance_after'  => (int) $row['qty_on_hand'] + (int) $p['qty'],
                    'reason'         => mb_substr($reason, 0, 255),
                    'reference_type' => 'sale',
                    'reference_id'   => $saleId,
                    'user_id'        => $userId,
                ]);
            }

            $this->db->query(
                "UPDATE sales SET status = 'voided', voided_by = ?, voided_at = ?, void_reason = ?, updated_at = ?
                 WHERE id = ? AND tenant_id = ?",
                [$userId, date('Y-m-d H:i:s'), mb_substr($reason, 0, 255), date('Y-m-d H:i:s'), $saleId, $tenantId],
            );

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /** Merges duplicate products, validates quantities, sorts by product id (lock order). */
    private function normaliseItems(array $items): array
    {
        $lines = [];
        foreach ($items as $item) {
            $pid = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $qty = filter_var($item['qty'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
            if ($pid === false || $qty === false) {
                throw new StockException('Each cart line needs a product and a whole-number quantity of at least 1.');
            }
            $lines[$pid] = ($lines[$pid] ?? 0) + $qty;
        }

        if ($lines === []) {
            throw new StockException('The cart is empty.');
        }
        if (count($lines) > self::MAX_LINES) {
            throw new StockException('Too many lines in one sale.');
        }

        ksort($lines);

        return $lines;
    }

    private function clean(?string $v, int $max): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    private function queueReceiptPrintJob(
        int $saleId,
        int $tenantId,
        int $branchId,
        int $userId,
        string $receiptNo,
        array $branch,
        array $allocations,
        array $products,
        int $subtotalCents,
        int $discountCents,
        int $totalCents,
        string $paymentMethod,
        array $payment,
        ?int $tenderedCents,
        ?int $changeCents,
    ): void {
        $tenant = $this->db->table('tenants')
            ->select('name, email, phone, address, kra_pin, ppb_license_no, receipt_name, receipt_payment_details, receipt_footer')
            ->where('id', $tenantId)
            ->get()->getRowArray();
        $cashier = $this->db->table('staff_profiles')
            ->select('full_name')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->get()->getRowArray();

        if ($tenant === null || $cashier === null) {
            throw new \RuntimeException('Receipt pharmacy or cashier details could not be loaded.');
        }

        $items = [];
        foreach ($allocations as $productId => $allocation) {
            $items[] = [
                'name'  => $products[$productId]['name'],
                'unit'  => $products[$productId]['unit'],
                'price' => $allocation['unit_price'] / 100,
                'qty'   => $allocation['qty'],
                'total' => $allocation['line_total'] / 100,
            ];
        }

        $customerName  = $this->clean($payment['customer_name'] ?? null, 120);
        $customerPhone = $this->clean($payment['customer_phone'] ?? null, 30);
        $customer      = $customerName === null && $customerPhone === null
            ? null
            : ['name' => $customerName, 'phone' => $customerPhone];
        $paymentRef = $this->clean($payment['payment_ref'] ?? null, 60);
        $payload    = [
            'saleId'          => $saleId,
            'receiptNo'       => $receiptNo,
            'items'           => $items,
            'subtotal'        => $subtotalCents / 100,
            'discount'        => $discountCents / 100,
            'total'           => $totalCents / 100,
            'servedBy'        => $cashier['full_name'],
            'customer'        => $customer,
            'paymentMethod'   => self::PAYMENT_METHODS[$paymentMethod],
            'paymentReference' => $paymentRef,
            'amountTendered'  => $tenderedCents === null ? null : $tenderedCents / 100,
            'changeDue'       => $changeCents === null ? null : $changeCents / 100,
            'currency'        => 'KES',
            'pharmacy'        => $tenant + [
                'receiptName'           => $tenant['receipt_name'] ?: $tenant['name'],
                'receiptPaymentDetails' => $tenant['receipt_payment_details'],
                'kraPin'                => $tenant['kra_pin'],
            ],
            'branch'          => [
                'id'       => $branchId,
                'name'     => $branch['name'],
                'code'     => $branch['code'],
                'location' => $branch['location'],
                'phone'    => $branch['phone'],
            ],
            'createdAt'       => date('Y-m-d H:i:s'),
        ];

        $jobId = model(PrintJobModel::class)->insert([
            'branch_id' => $branchId,
            'sale_id'   => $saleId,
            'payload'   => json_encode($payload, JSON_THROW_ON_ERROR),
            'status'    => 'pending',
        ]);

        if (! $jobId) {
            throw new \RuntimeException('Receipt print job could not be queued.');
        }
    }
}
