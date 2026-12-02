<?php

namespace App\Filters;

use App\Libraries\TenantContext;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Runs after Shield's `session` or `tokens` filter. Resolves the logged-in user's
 * pharmacy (tenant), role and active branch from the database (never from the
 * browser) and stores them in TenantContext.
 */
class TenantFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $isApi = str_starts_with($request->getUri()->getPath(), 'api/') || str_contains($request->getUri()->getPath(), '/api/');
        $user  = auth()->user();

        if ($user === null) {
            return $this->deny($isApi, 'Please log in.', 401);
        }

        if ($user->inGroup('superadmin')) {
            return $isApi ? $this->deny(true, 'Super admin has no pharmacy context.', 403) : redirect()->to('/admin');
        }

        $db      = db_connect();
        $profile = $db->table('staff_profiles')->where('user_id', $user->id)->get()->getRowArray();
        if ($profile === null || ! $profile['is_active']) {
            return $this->kick($isApi, 'Your account is not linked to an active pharmacy. Contact your pharmacy owner.');
        }

        $tenant = $db->table('tenants')->where('id', $profile['tenant_id'])->get()->getRowArray();
        if ($tenant === null || $tenant['status'] !== 'active') {
            return $this->kick($isApi, 'This pharmacy account is suspended. Contact Hesabu support.');
        }
        if (! empty($tenant['trial_ends_at']) && $tenant['trial_ends_at'] <= date('Y-m-d H:i:s')) {
            return $this->kick($isApi, 'This pharmacy demo has expired. Contact MyHesabu support to continue using the service.');
        }

        $branches = $db->table('branches')
            ->where('tenant_id', $tenant['id'])->where('is_active', 1)
            ->orderBy('name')->get()->getResultArray();
        $branchIds = array_map('intval', array_column($branches, 'id'));

        if ($profile['role'] === 'owner') {
            $wanted   = (int) session('active_branch_id');
            $branchId = in_array($wanted, $branchIds, true) ? $wanted : ($branchIds[0] ?? null);
        } else {
            $branchId = (int) $profile['branch_id'];
            if (! in_array($branchId, $branchIds, true)) {
                return $this->kick($isApi, 'Your branch is inactive. Contact your pharmacy owner.');
            }
        }

        TenantContext::set((int) $tenant['id'], $branchId, (int) $user->id, $profile['role']);
        TenantContext::setMeta([
            'tenant'   => $tenant,
            'profile'  => $profile,
            'branches' => $profile['role'] === 'owner' ? $branches : array_values(array_filter($branches, static fn ($b) => (int) $b['id'] === $branchId)),
            'branch'   => $branchId ? ($branches[array_search($branchId, $branchIds, true)] ?? null) : null,
        ]);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        TenantContext::clear();
    }

    private function deny(bool $isApi, string $message, int $code)
    {
        if ($isApi) {
            return service('response')->setStatusCode($code)->setJSON(['error' => $message]);
        }

        return redirect()->to('/login')->with('error', $message);
    }

    private function kick(bool $isApi, string $message)
    {
        if (! $isApi) {
            auth()->logout();
        }

        return $this->deny($isApi, $message, 403);
    }
}
