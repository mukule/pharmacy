<?php

namespace App\Models;

/** Append-only audit trail of every stock change. */
class StockMovementModel extends TenantModel
{
    protected $table             = 'stock_movements';
    protected bool $branchScoped = true;
    protected $allowedFields     = [
        'branch_id', 'product_id', 'batch_id', 'type', 'qty', 'balance_after',
        'reason', 'reference_type', 'reference_id', 'user_id',
    ];
}
