<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * @property IncomingRequest $request
 */
abstract class BaseController extends Controller
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        $this->helpers = ['form', 'url', 'app'];

        parent::initController($request, $response, $logger);
    }

    /** Throws a 404 for missing rows; tenant scoping makes other tenants' rows "missing". */
    protected function orFail(?array $row): array
    {
        if ($row === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $row;
    }

    protected function isOwner(): bool
    {
        return TenantContext::role() === 'owner';
    }

    /** Branch filter for reports/lists: managers/cashiers always their own; owners may pick or see all (null). */
    protected function reportBranchId(): ?int
    {
        if (TenantContext::restrictsBranch()) {
            return TenantContext::requireBranchId();
        }

        $b = $this->request->getGet('branch');
        if ($b === 'all') {
            return null;
        }
        if ($b !== null && $b !== '') {
            $ids = array_map('intval', array_column(TenantContext::meta('branches', []), 'id'));

            return in_array((int) $b, $ids, true) ? (int) $b : TenantContext::branchId();
        }

        return TenantContext::branchId();
    }
}
