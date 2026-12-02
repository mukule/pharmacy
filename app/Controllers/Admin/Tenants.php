<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\StaffService;
use App\Libraries\StockException;
use App\Models\TenantsModel;
use Throwable;

/**
 * Super admin: create, edit and suspend pharmacies (tenants), view system health.
 * There is no TenantContext here; queries use explicit tenant_id.
 */
class Tenants extends BaseController
{
    public function index()
    {
        $db     = db_connect();
        $q      = trim((string) $this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');
        $since  = date('Y-m-d 00:00:00', strtotime('-30 days'));

        $builder = $db->table('tenants t')
            ->select('t.*,
                (SELECT COUNT(*) FROM branches b WHERE b.tenant_id = t.id) AS branch_count,
                (SELECT COUNT(*) FROM staff_profiles s WHERE s.tenant_id = t.id AND s.is_active = 1) AS staff_count,
                (SELECT COALESCE(SUM(x.total),0) FROM sales x WHERE x.tenant_id = t.id AND x.status = \'completed\' AND x.created_at >= ' . $db->escape($since) . ') AS sales_30d', false)
            ->orderBy('t.name');

        if ($q !== '') {
            $builder->groupStart()->like('t.name', $q)->orLike('t.slug', $q)->orLike('t.email', $q)->orLike('t.phone', $q)->groupEnd();
        }
        if (in_array($status, ['active', 'suspended'], true)) {
            $builder->where('t.status', $status);
        }

        return view('admin/tenants/index', [
            'title'   => 'Pharmacies',
            'active'  => 'admin',
            'tenants' => $builder->get()->getResultArray(),
            'q'       => $q,
            'status'  => $status,
            'health'  => $this->health(),
        ]);
    }

    public function new()
    {
        return view('admin/tenants/form', ['title' => 'New pharmacy', 'active' => 'admin', 'tenant' => null]);
    }

    public function create()
    {
        $post = $this->request->getPost();
        $post['slug'] = url_title(trim((string) ($post['slug'] ?? '')) ?: (string) ($post['name'] ?? ''), '-', true);
        $post['branch_code'] = strtoupper(trim((string) ($post['branch_code'] ?? '')));

        $rules = [
            'name'           => 'required|max_length[150]',
            'slug'           => 'required|alpha_dash|max_length[80]|is_unique[tenants.slug]',
            'email'          => 'permit_empty|valid_email',
            'phone'          => 'permit_empty|max_length[30]',
            'branch_name'    => 'required|max_length[120]',
            'branch_code'    => 'required|alpha_numeric|max_length[10]',
            'owner_name'     => 'required|max_length[120]',
            'owner_email'    => 'required|valid_email',
            'owner_phone'    => 'permit_empty|max_length[30]',
            'owner_password' => 'required|min_length[8]',
        ];
        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if (StaffService::emailTaken($post['owner_email'])) {
            return redirect()->back()->withInput()->with('error', 'The owner email is already used by another account.');
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $tenants = model(TenantsModel::class);
            $tenantId = $tenants->skipValidation()->insert($this->tenantFields($post) + ['slug' => $post['slug'], 'status' => 'active']);
            if (! $tenantId) {
                throw new \RuntimeException('Tenant insert failed: ' . json_encode($tenants->errors()));
            }
            $tenantId = (int) $tenantId;
            $tenant = $tenants->find($tenantId);
            if (! is_array($tenant) || empty($tenant['uuid'])) {
                throw new \RuntimeException('Created tenant UUID could not be loaded.');
            }
            $tenantUuid = $tenant['uuid'];

            $now = date('Y-m-d H:i:s');
            $db->table('branches')->insert([
                'tenant_id'  => $tenantId,
                'name'       => trim($post['branch_name']),
                'code'       => $post['branch_code'],
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            (new StaffService($db))->createOwnerForTenant(
                $tenantId,
                $post['owner_name'],
                $post['owner_email'],
                $post['owner_password'],
                $post['owner_phone'] ?? null,
            );

            $db->transCommit();
        } catch (StockException $e) {
            $db->transRollback();

            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Tenant creation failed: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Could not create the pharmacy. Please try again.');
        }

        return redirect()->to('admin/tenants/' . $tenantUuid)->with('message', 'Pharmacy created. The owner can now sign in with ' . $post['owner_email'] . '.');
    }

    public function show(string $uuid)
    {
        $db     = db_connect();
        $tenant = $this->orFail(model(TenantsModel::class)->where('uuid', $uuid)->first());
        $id     = (int) $tenant['id'];

        $branches = $db->table('branches')->where('tenant_id', $id)->orderBy('name')->get()->getResultArray();
        $staff    = $db->table('staff_profiles s')
            ->select('s.full_name, s.role, s.is_active, s.phone, i.secret AS email, b.name AS branch_name, u.last_active')
            ->join('users u', 'u.id = s.user_id', 'left')
            ->join('auth_identities i', "i.user_id = s.user_id AND i.type = 'email_password'", 'left')
            ->join('branches b', 'b.id = s.branch_id', 'left')
            ->where('s.tenant_id', $id)->orderBy('s.role')->orderBy('s.full_name')
            ->get()->getResultArray();

        $stats = $db->table('sales')
            ->select("COUNT(*) AS sales_count, COALESCE(SUM(total),0) AS sales_total, MAX(created_at) AS last_sale")
            ->where('tenant_id', $id)->where('status', 'completed')
            ->where('created_at >=', date('Y-m-d 00:00:00', strtotime('-30 days')))
            ->get()->getRowArray();
        $stats['products'] = $db->table('products')->where('tenant_id', $id)->countAllResults();
        $demoRequest = $db->table('demo_requests')
            ->select('id')
            ->where('tenant_id', $id)
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        return view('admin/tenants/show', [
            'title'    => $tenant['name'],
            'active'   => 'admin',
            'tenant'   => $tenant,
            'demoRequestId' => $demoRequest['id'] ?? null,
            'branches' => $branches,
            'staff'    => $staff,
            'stats'    => $stats,
        ]);
    }

    public function edit(string $uuid)
    {
        $tenant = $this->orFail(model(TenantsModel::class)->where('uuid', $uuid)->first());

        return view('admin/tenants/form', [
            'title'  => 'Edit pharmacy',
            'active' => 'admin',
            'tenant' => $tenant,
        ]);
    }

    public function update(string $uuid)
    {
        $tenants = model(TenantsModel::class);
        $tenant  = $this->orFail($tenants->where('uuid', $uuid)->first());
        $id      = (int) $tenant['id'];

        $post         = $this->request->getPost();
        $post['slug'] = url_title(trim((string) ($post['slug'] ?? '')), '-', true);
        $data         = $this->tenantFields($post) + ['id' => $id, 'slug' => $post['slug']];

        if (! $tenants->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $tenants->errors());
        }

        return redirect()->to('admin/tenants/' . $uuid)->with('message', 'Pharmacy updated.');
    }

    public function toggleStatus(string $uuid)
    {
        $tenants = model(TenantsModel::class);
        $tenant  = $this->orFail($tenants->where('uuid', $uuid)->first());
        $id      = (int) $tenant['id'];
        $new     = $tenant['status'] === 'active' ? 'suspended' : 'active';

        $tenants->skipValidation()->update($id, ['status' => $new]);

        return redirect()->back()->with('message', $tenant['name'] . ($new === 'active' ? ' reactivated.' : ' suspended. Its staff can no longer sign in.'));
    }

    private function tenantFields(array $post): array
    {
        $out = [];
        foreach (['name', 'email', 'phone', 'address', 'kra_pin', 'ppb_license_no'] as $f) {
            $v       = trim((string) ($post[$f] ?? ''));
            $out[$f] = $v === '' ? null : $v;
        }
        if (! empty($out['kra_pin'])) {
            $out['kra_pin'] = strtoupper($out['kra_pin']);
        }

        return $out;
    }

    private function health(): array
    {
        $db    = db_connect();
        $today = date('Y-m-d 00:00:00');

        $size = $db->query(
            'SELECT COALESCE(SUM(data_length + index_length),0) AS bytes FROM information_schema.tables WHERE table_schema = ?',
            [$db->getDatabase()],
        )->getRowArray();

        return [
            'tenants'      => $db->table('tenants')->countAllResults(),
            'active'       => $db->table('tenants')->where('status', 'active')->countAllResults(),
            'users_active' => $db->table('users')->where('last_active >=', date('Y-m-d H:i:s', strtotime('-7 days')))->countAllResults(),
            'sales_today'  => $db->table('sales')->where('status', 'completed')->where('created_at >=', $today)->countAllResults(),
            'sales_value'  => $db->table('sales')->selectSum('total')->where('status', 'completed')->where('created_at >=', $today)->get()->getRow()->total ?? 0,
            'db_mb'        => round(((int) $size['bytes']) / 1048576, 1),
        ];
    }
}
