<?php

namespace App\Models;

/** Batches change only through StockService / SaleService, which also write stock_movements. */
class BatchModel extends TenantModel
{
    protected $table             = 'batches';
    protected bool $branchScoped = true;
    protected $allowedFields     = [
        'branch_id', 'product_id', 'supplier_id', 'batch_no', 'invoice_no', 'expiry_date',
        'qty_received', 'qty_on_hand', 'cost_price', 'received_by', 'received_at',
    ];
}
