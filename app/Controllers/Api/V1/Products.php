<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Libraries\TenantContext;
use App\Models\ProductModel;

class Products extends BaseController
{
    public function index()
    {
        $q = trim((string) $this->request->getGet('q'));
        $rows = model(ProductModel::class)
            ->withStock(TenantContext::requireBranchId())
            ->search($q)
            ->where('products.is_active', 1)
            ->orderBy('products.name')
            ->findAll(500);
        return $this->response->setJSON(['data' => $rows]);
    }

    public function show(int $id)
    {
        $row = model(ProductModel::class)->withStock(TenantContext::requireBranchId())->find($id);
        if (! $row) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Product not found.']);
        }
        return $this->response->setJSON(['data' => $row]);
    }

    public function batches(int $id)
    {
        $product = model(ProductModel::class)->find($id);
        if (! $product) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Product not found.']);
        }
        $db = db_connect();
        $rows = $db->table('batches')
            ->where('tenant_id', TenantContext::tenantId())
            ->where('branch_id', TenantContext::requireBranchId())
            ->where('product_id', $id)
            ->where('qty_on_hand >', 0)
            ->orderBy('expiry_date', 'ASC')
            ->get()->getResultArray();
        return $this->response->setJSON(['data' => $rows]);
    }
}
