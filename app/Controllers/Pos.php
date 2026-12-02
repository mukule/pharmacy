<?php

namespace App\Controllers;

use App\Libraries\StockException;
use App\Libraries\TenantContext;
use App\Models\ProductModel;

class Pos extends BaseController
{
    public function index()
    {
        $products = model(ProductModel::class)
            ->withStock(TenantContext::requireBranchId())
            ->where('products.is_active', 1)
            ->having('stock >', 0)
            ->orderBy('products.name')
            ->findAll(500);

        return view('pos/index', [
            'title' => 'Point of sale',
            'active' => 'pos',
            'products' => $products,
        ]);
    }

    public function search()
    {
        $q = trim((string) $this->request->getGet('q'));
        $model = model(ProductModel::class)
            ->withStock(TenantContext::requireBranchId())
            ->where('products.is_active', 1)
            ->having('stock >', 0)
            ->search($q)
            ->orderBy('products.name');

        $rows = $model->findAll(50);
        return $this->response->setJSON(array_map(static fn ($p) => [
            'id' => (int) $p['id'],
            'name' => $p['name'],
            'generic_name' => $p['generic_name'],
            'barcode' => $p['barcode'],
            'unit' => $p['unit'],
            'stock' => (int) $p['stock'],
            'selling_price' => $p['selling_price'],
        ], $rows));
    }

    public function checkout()
    {
        $items = $this->request->getPost('items');
        if (is_string($items) && $items !== '') {
            $decoded = json_decode($items, true);
            $items = is_array($decoded) ? $decoded : [];
        } elseif (! is_array($items)) {
            $items = [];
        }

        $payment = [
            'payment_method' => (string) $this->request->getPost('payment_method'),
            'payment_ref' => (string) $this->request->getPost('payment_ref'),
            'amount_tendered' => (string) $this->request->getPost('amount_tendered'),
            'discount' => (string) $this->request->getPost('discount'),
            'customer_name' => (string) $this->request->getPost('customer_name'),
            'customer_phone' => (string) $this->request->getPost('customer_phone'),
        ];

        try {
            $saleId = service('sales')->createSale($items, $payment);
        } catch (StockException $e) {
            return $this->response->setStatusCode(422)->setJSON(['error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            log_message('error', 'POS checkout failed: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Could not complete the sale.']);
        }

        session()->setFlashdata('message', 'Sale completed. You can print its receipt from Sales.');

        return $this->response->setJSON([
            'sale_id'      => $saleId,
            'pos_url'      => site_url('pos'),
            'print_queued' => true,
        ]);
    }
}
