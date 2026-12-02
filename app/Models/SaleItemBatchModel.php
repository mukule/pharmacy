<?php

namespace App\Models;

class SaleItemBatchModel extends TenantModel
{
    protected $table         = 'sale_item_batches';
    protected $allowedFields = ['sale_item_id', 'batch_id', 'qty', 'unit_cost'];
}
