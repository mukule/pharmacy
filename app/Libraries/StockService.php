<?php

namespace App\Libraries;

use App\Models\BatchModel;
use App\Models\ProductModel;
use App\Models\StockMovementModel;
use App\Models\SupplierModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Stock in, transfers, adjustments and write-offs. Stock is never edited silently:
 * every change writes a stock_movements row with who, when and why.
 */
class StockService
{
    public const WRITE_OFF_REASONS = ['Expired', 'Damaged', 'Recalled', 'Lost / stolen', 'Other'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public static function generateBatchNumber(): string
    {
        return 'AUTO-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
    }

    public static function resolveBatchNumber(?string $batchNo): string
    {
        $batchNo = trim((string) $batchNo);

        return $batchNo === '' ? self::generateBatchNumber() : $batchNo;
    }

    /**
     * Receives a delivery line: creates a batch and a `purchase` movement.
     *
     * @param array{product_id:int|string, supplier_id?:int|string|null, batch_no?:string|null, invoice_no?:string, expiry_date:string, qty:int|string, cost_price:string} $data
     *
     * @throws StockException
     */
    public function receive(array $data): int
    {
        TenantContext::tenantId();
        $branchId = TenantContext::requireBranchId();
        $userId   = TenantContext::userId();

        $product = model(ProductModel::class)->find((int) ($data['product_id'] ?? 0));
        if (! $product || ! $product['is_active']) {
            throw new StockException('Choose a valid, active product.');
        }

        $supplierId = ($data['supplier_id'] ?? '') === '' ? null : (int) $data['supplier_id'];
        if ($supplierId !== null && ! model(SupplierModel::class)->belongsToTenant($supplierId)) {
            throw new StockException('Choose a valid supplier.');
        }

        $batchNo = self::resolveBatchNumber($data['batch_no'] ?? null);
        if (mb_strlen($batchNo) > 60) {
            throw new StockException('Batch number cannot exceed 60 characters.');
        }

        $expiry = \DateTime::createFromFormat('!Y-m-d', (string) ($data['expiry_date'] ?? ''));
        if (! $expiry || $expiry->format('Y-m-d') !== $data['expiry_date']) {
            throw new StockException('Enter a valid expiry date.');
        }
        if ($data['expiry_date'] <= date('Y-m-d')) {
            throw new StockException('This batch is already expired. Expired stock cannot be received.');
        }

        $qty = filter_var($data['qty'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000000]]);
        if ($qty === false) {
            throw new StockException('Quantity must be a whole number of at least 1.');
        }

        $cost = $data['cost_price'] ?? '';
        if (! is_numeric($cost) || Money::toCents($cost) < 0) {
            throw new StockException('Enter a valid unit cost price.');
        }

        $this->db->transBegin();

        try {
            $batchId = (int) model(BatchModel::class)->insert([
                'branch_id'    => $branchId,
                'product_id'   => (int) $product['id'],
                'supplier_id'  => $supplierId,
                'batch_no'     => $batchNo,
                'invoice_no'   => trim((string) ($data['invoice_no'] ?? '')) ?: null,
                'expiry_date'  => $data['expiry_date'],
                'qty_received' => $qty,
                'qty_on_hand'  => $qty,
                'cost_price'   => Money::fromCents(Money::toCents($cost)),
                'received_by'  => $userId,
                'received_at'  => date('Y-m-d H:i:s'),
            ]);

            model(StockMovementModel::class)->insert([
                'branch_id'      => $branchId,
                'product_id'     => (int) $product['id'],
                'batch_id'       => $batchId,
                'type'           => 'purchase',
                'qty'            => $qty,
                'balance_after'  => $qty,
                'reason'         => trim((string) ($data['invoice_no'] ?? '')) !== '' ? 'Invoice ' . trim($data['invoice_no']) : null,
                'reference_type' => 'batch',
                'reference_id'   => $batchId,
                'user_id'        => $userId,
            ]);

            $this->db->transCommit();

            return $batchId;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Adjusts a batch quantity.
     *  - type 'adjustment': count correction, delta may be + or -
     *  - type 'write_off' : removal (expired, damaged...), delta must be negative
     *
     * @throws StockException
     */
    public function adjust(int $batchId, int $delta, string $type, string $reason): void
    {
        $tenantId = TenantContext::tenantId();
        $userId   = TenantContext::userId();
        $reason   = trim($reason);

        if (! in_array($type, ['adjustment', 'write_off'], true)) {
            throw new StockException('Unknown adjustment type.');
        }
        if ($delta === 0) {
            throw new StockException('Quantity change cannot be zero.');
        }
        if ($type === 'write_off' && $delta > 0) {
            throw new StockException('A write-off can only remove stock.');
        }
        if ($reason === '') {
            throw new StockException('A reason is required.');
        }

        // Model read enforces tenant + branch restrictions.
        $batch = model(BatchModel::class)->find($batchId) ?? throw new StockException('Batch not found.');
        $branchId = (int) $batch['branch_id'];

        $this->db->transBegin();

        try {
            $this->db->query('SELECT id FROM branches WHERE id = ? AND tenant_id = ? FOR UPDATE', [$branchId, $tenantId]);
            $row = $this->db->query(
                'SELECT qty_on_hand FROM batches WHERE id = ? AND tenant_id = ? FOR UPDATE',
                [$batchId, $tenantId],
            )->getRowArray();

            $newQty = (int) $row['qty_on_hand'] + $delta;
            if ($newQty < 0) {
                throw new StockException(sprintf('Cannot remove %d; only %d on hand in this batch.', -$delta, $row['qty_on_hand']));
            }

            $this->db->query(
                'UPDATE batches SET qty_on_hand = ?, updated_at = ? WHERE id = ? AND tenant_id = ?',
                [$newQty, date('Y-m-d H:i:s'), $batchId, $tenantId],
            );

            model(StockMovementModel::class)->insert([
                'branch_id'      => $branchId,
                'product_id'     => (int) $batch['product_id'],
                'batch_id'       => $batchId,
                'type'           => $type,
                'qty'            => $delta,
                'balance_after'  => $newQty,
                'reason'         => mb_substr($reason, 0, 255),
                'reference_type' => 'batch',
                'reference_id'   => $batchId,
                'user_id'        => $userId,
            ]);

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    public function transfer(int $sourceBatchId, int $destinationBranchId, int|string $quantity, ?string $note = null): int
    {
        $tenantId        = TenantContext::tenantId();
        $sourceBranchId  = TenantContext::requireBranchId();
        $userId          = TenantContext::userId();
        $quantity        = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000000]]);
        $note            = trim((string) $note);

        if ($sourceBatchId < 1 || $destinationBranchId < 1) {
            throw new StockException('Choose a valid source batch and destination branch.');
        }
        if ($sourceBranchId === $destinationBranchId) {
            throw new StockException('Choose a different destination branch.');
        }
        if ($quantity === false) {
            throw new StockException('Transfer quantity must be a whole number of at least 1.');
        }
        if (mb_strlen($note) > 255) {
            throw new StockException('Transfer note cannot exceed 255 characters.');
        }

        if (! $this->db->transBegin()) {
            throw new \RuntimeException('Stock transfer transaction could not be started.');
        }

        try {
            $branches = $this->db->query(
                'SELECT id, name FROM branches
                 WHERE tenant_id = ? AND id IN (?, ?) AND is_active = 1
                 ORDER BY id ASC FOR UPDATE',
                [$tenantId, $sourceBranchId, $destinationBranchId],
            )->getResultArray();
            $branchesById = array_column($branches, null, 'id');

            if (count($branchesById) !== 2) {
                throw new StockException('The source or destination branch is inactive or unavailable.');
            }

            $source = $this->db->query(
                'SELECT * FROM batches WHERE id = ? AND tenant_id = ? AND branch_id = ? FOR UPDATE',
                [$sourceBatchId, $tenantId, $sourceBranchId],
            )->getRowArray();

            if ($source === null) {
                throw new StockException('The selected batch is not available at the active branch.');
            }
            if ($source['expiry_date'] <= date('Y-m-d')) {
                throw new StockException('Expired batches cannot be transferred.');
            }
            if ((int) $source['qty_on_hand'] < $quantity) {
                throw new StockException('Transfer quantity exceeds the source batch balance.');
            }

            $destination = $this->db->query(
                'SELECT id, qty_on_hand, qty_received FROM batches
                 WHERE tenant_id = ? AND branch_id = ? AND product_id = ? AND batch_no = ?
                   AND expiry_date = ? AND cost_price = ?
                   AND supplier_id <=> ? AND invoice_no <=> ?
                 ORDER BY id ASC LIMIT 1 FOR UPDATE',
                [
                    $tenantId,
                    $destinationBranchId,
                    $source['product_id'],
                    $source['batch_no'],
                    $source['expiry_date'],
                    $source['cost_price'],
                    $source['supplier_id'],
                    $source['invoice_no'],
                ],
            )->getRowArray();

            $now           = date('Y-m-d H:i:s');
            $sourceBalance = (int) $source['qty_on_hand'] - $quantity;

            $sourceUpdated = $this->db->table('batches')
                ->where('id', $sourceBatchId)
                ->where('tenant_id', $tenantId)
                ->where('branch_id', $sourceBranchId)
                ->where('qty_on_hand >=', $quantity)
                ->update(['qty_on_hand' => $sourceBalance, 'updated_at' => $now]);

            if (! $sourceUpdated || $this->db->affectedRows() !== 1) {
                throw new StockException('Source stock changed before the transfer could be saved. Please try again.');
            }

            if ($destination !== null) {
                $destinationBatchId = (int) $destination['id'];
                $destinationBalance = (int) $destination['qty_on_hand'] + $quantity;
                $destinationReceived = (int) $destination['qty_received'] + $quantity;

                $destinationUpdated = $this->db->table('batches')
                    ->where('id', $destinationBatchId)
                    ->where('tenant_id', $tenantId)
                    ->where('branch_id', $destinationBranchId)
                    ->update([
                        'qty_on_hand'  => $destinationBalance,
                        'qty_received' => $destinationReceived,
                        'updated_at'   => $now,
                    ]);
                if (! $destinationUpdated || $this->db->affectedRows() !== 1) {
                    throw new \RuntimeException('Destination batch balance could not be updated.');
                }
            } else {
                $destinationInserted = $this->db->table('batches')->insert([
                    'tenant_id'    => $tenantId,
                    'branch_id'    => $destinationBranchId,
                    'product_id'   => $source['product_id'],
                    'supplier_id'  => $source['supplier_id'],
                    'batch_no'     => $source['batch_no'],
                    'invoice_no'   => $source['invoice_no'],
                    'expiry_date'  => $source['expiry_date'],
                    'qty_received' => $quantity,
                    'qty_on_hand'  => $quantity,
                    'cost_price'   => $source['cost_price'],
                    'received_by'  => $userId,
                    'received_at'  => $now,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
                if (! $destinationInserted) {
                    throw new \RuntimeException('Destination batch could not be created.');
                }
                $destinationBatchId = (int) $this->db->insertID();
                $destinationBalance = $quantity;

                if ($destinationBatchId < 1) {
                    throw new \RuntimeException('Destination batch could not be created.');
                }
            }

            $transferInserted = $this->db->table('stock_transfers')->insert([
                'tenant_id'             => $tenantId,
                'source_branch_id'      => $sourceBranchId,
                'destination_branch_id' => $destinationBranchId,
                'product_id'            => $source['product_id'],
                'source_batch_id'       => $sourceBatchId,
                'destination_batch_id'  => $destinationBatchId,
                'qty'                   => $quantity,
                'note'                  => $note === '' ? null : $note,
                'user_id'               => $userId,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);
            if (! $transferInserted) {
                throw new \RuntimeException('Stock transfer record could not be created.');
            }
            $transferId = (int) $this->db->insertID();

            if ($transferId < 1) {
                throw new \RuntimeException('Stock transfer record could not be created.');
            }

            foreach ([
                [
                    'branch_id'     => $sourceBranchId,
                    'batch_id'      => $sourceBatchId,
                    'type'          => 'transfer_out',
                    'qty'           => -$quantity,
                    'balance_after' => $sourceBalance,
                    'reason'        => $note ?: 'Transfer to ' . $branchesById[$destinationBranchId]['name'],
                ],
                [
                    'branch_id'     => $destinationBranchId,
                    'batch_id'      => $destinationBatchId,
                    'type'          => 'transfer_in',
                    'qty'           => $quantity,
                    'balance_after' => $destinationBalance,
                    'reason'        => $note ?: 'Transfer from ' . $branchesById[$sourceBranchId]['name'],
                ],
            ] as $movement) {
                $movementInserted = $this->db->table('stock_movements')->insert($movement + [
                    'tenant_id'      => $tenantId,
                    'product_id'     => $source['product_id'],
                    'reference_type' => 'transfer',
                    'reference_id'   => $transferId,
                    'user_id'        => $userId,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
                if (! $movementInserted) {
                    throw new \RuntimeException('Stock transfer movement could not be recorded.');
                }
            }

            if (! $this->db->transCommit()) {
                throw new \RuntimeException('Stock transfer transaction could not be committed.');
            }

            return $transferId;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /** Expiry status for a date, using the tenant's thresholds. */
    public static function expiryStatus(string $expiryDate, array $tenant): string
    {
        $days = (int) floor((strtotime($expiryDate) - strtotime(date('Y-m-d'))) / 86400);

        return match (true) {
            $days <= 0                                          => 'expired',
            $days <= (int) ($tenant['expiry_critical_days'] ?? 30) => 'critical',
            $days <= (int) ($tenant['expiry_warning_days'] ?? 60)  => 'warning',
            $days <= (int) ($tenant['expiry_watch_days'] ?? 90)    => 'watch',
            default                                             => 'ok',
        };
    }
}
