<?php

namespace App\Models;

use App\Libraries\TenantContext;

class ProductModel extends TenantModel
{
    protected $table         = 'products';
    protected $allowedFields = ['name', 'generic_name', 'category', 'unit', 'barcode', 'reorder_level', 'selling_price', 'is_active'];
    protected $validationRules = [
        'name'          => 'required|max_length[150]',
        'unit'          => 'required|max_length[30]',
        'barcode'       => 'permit_empty|max_length[64]',
        'reorder_level' => 'required|is_natural',
        'selling_price' => 'required|decimal|greater_than_equal_to[0]',
    ];

    public function search(string $term): self
    {
        $term = trim($term);
        if ($term !== '') {
            $this->groupStart()
                ->like('products.name', $term)
                ->orLike('products.generic_name', $term)
                ->orWhere('products.barcode', $term)
                ->groupEnd();
        }

        return $this;
    }

    /**
     * Adds sellable (non-expired) stock for the given branch as `stock`.
     * The subquery is explicitly tenant + branch scoped.
     */
    public function withStock(int $branchId): self
    {
        $db  = $this->db;
        $sub = '(SELECT COALESCE(SUM(b.qty_on_hand),0) FROM batches b WHERE b.product_id = products.id'
            . ' AND b.tenant_id = ' . $db->escape(TenantContext::tenantId())
            . ' AND b.branch_id = ' . $db->escape($branchId)
            . ' AND b.qty_on_hand > 0 AND b.expiry_date > CURDATE())';

        return $this->select('products.*, ' . $sub . ' AS stock', false);
    }

    public function barcodeTaken(string $barcode, ?int $exceptId = null): bool
    {
        $q = $this->where('barcode', $barcode);
        if ($exceptId) {
            $q->where('id !=', $exceptId);
        }

        return $q->countAllResults() > 0;
    }
}
