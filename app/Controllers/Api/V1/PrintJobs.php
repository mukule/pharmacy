<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Libraries\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use JsonException;

class PrintJobs extends BaseController
{
    public function index(): ResponseInterface
    {
        $jobs = db_connect()->table('print_jobs')
            ->select('id, payload, status, created_at')
            ->where('tenant_id', TenantContext::tenantId())
            ->where('branch_id', TenantContext::requireBranchId())
            ->where('status', 'pending')
            ->orderBy('id', 'ASC')
            ->get(50)->getResultArray();

        foreach ($jobs as &$job) {
            try {
                $job['payload'] = json_decode($job['payload'], true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                log_message('error', 'Invalid receipt print payload for job ' . $job['id'] . ': ' . $e->getMessage());

                return $this->response->setStatusCode(500)->setJSON(['error' => 'A print job contains invalid receipt data.']);
            }

            if (! is_array($job['payload'])) {
                log_message('error', 'Receipt print payload for job ' . $job['id'] . ' is not a JSON object.');

                return $this->response->setStatusCode(500)->setJSON(['error' => 'A print job contains invalid receipt data.']);
            }
        }
        unset($job);

        return $this->response->setJSON($jobs);
    }

    public function markComplete(int $id): ResponseInterface
    {
        return $this->markStatus($id, 'completed');
    }

    public function markFail(int $id): ResponseInterface
    {
        return $this->markStatus($id, 'failed');
    }

    private function markStatus(int $id, string $status): ResponseInterface
    {
        $db       = db_connect();
        $tenantId = TenantContext::tenantId();
        $branchId = TenantContext::requireBranchId();
        $job      = $db->table('print_jobs')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->get()->getRowArray();

        if ($job === null) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Print job not found.']);
        }
        if ($job['status'] !== 'pending') {
            return $this->response->setStatusCode(409)->setJSON(['error' => 'Print job is already ' . $job['status'] . '.']);
        }

        $db->table('print_jobs')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('status', 'pending')
            ->update(['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);

        if ($db->affectedRows() !== 1) {
            return $this->response->setStatusCode(409)->setJSON(['error' => 'Print job status changed before it could be updated.']);
        }

        return $this->response->setJSON(['message' => 'Print job #' . $id . ' marked as ' . $status . '.']);
    }
}
