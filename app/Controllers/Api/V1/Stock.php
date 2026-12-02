<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Libraries\StockException;

class Stock extends BaseController
{
    public function receive()
    {
        try {
            $batchId = service('stock')->receive($this->request->getJSON(true) ?: $this->request->getPost());
            return $this->response->setStatusCode(201)->setJSON(['batch_id' => $batchId]);
        } catch (StockException $e) {
            return $this->response->setStatusCode(422)->setJSON(['error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            log_message('error', 'API stock receive failed: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Could not receive stock.']);
        }
    }
}
