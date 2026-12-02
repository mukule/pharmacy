<?php

namespace App\Models;

class SaleModel extends TenantModel
{
    protected $table             = 'sales';
    protected bool $branchScoped = true;
    protected $allowedFields     = [
        'branch_id', 'receipt_no', 'subtotal', 'discount', 'total', 'cost_total', 'payment_method',
        'payment_ref', 'amount_tendered', 'change_due', 'customer_name', 'customer_phone',
        'cashier_id', 'status', 'voided_by', 'voided_at', 'void_reason',
    ];

    public function withNames(): self
    {
        return $this->select('sales.*, sp.full_name AS cashier_name, br.name AS branch_name')
            ->join('staff_profiles sp', 'sp.user_id = sales.cashier_id', 'left')
            ->join('branches br', 'br.id = sales.branch_id', 'left');
    }
}
