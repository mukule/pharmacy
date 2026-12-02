<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Libraries\StockException;
use App\Models\SaleItemModel;
use App\Models\SaleModel;

class Sales extends BaseController
{
    public function create()
    {
        $body = $this->request->getJSON(true) ?: [];
        try {
            $saleId = service('sales')->createSale($body['items'] ?? [], $body['payment'] ?? []);
            return $this->response->setStatusCode(201)->setJSON(['sale_id' => $saleId, 'print_queued' => true]);
        } catch (StockException $e) {
            return $this->response->setStatusCode(422)->setJSON(['error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            log_message('error', 'API sale failed: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Could not complete the sale.']);
        }
    }

    public function show(int $id)
    {
        $sale = model(SaleModel::class)->withNames()->find($id);
        if (! $sale) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Sale not found.']);
        }
        $items = model(SaleItemModel::class)
            ->select('sale_items.*, products.name AS product_name')
            ->join('products', 'products.id = sale_items.product_id')
            ->where('sale_items.sale_id', $id)
            ->findAll();
        return $this->response->setJSON(['data' => $sale, 'items' => $items]);
    }
}
