<?php

namespace App\Models;

class SaleItemModel extends TenantModel
{
    protected $table         = 'sale_items';
    protected $allowedFields = ['sale_id', 'product_id', 'qty', 'unit_price', 'line_total', 'cost_total'];
}
