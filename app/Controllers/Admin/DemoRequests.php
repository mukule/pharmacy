<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\DemoEmailService;
use App\Libraries\StaffService;
use App\Libraries\StockException;
use App\Models\DemoRequestModel;
use App\Models\TenantsModel;
use Throwable;

class DemoRequests extends BaseController
{
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $query = db_connect()->table('demo_requests dr')
            ->select('dr.*, t.uuid AS tenant_uuid')
            ->join('tenants t', 't.id = dr.tenant_id', 'left')
            ->orderBy('dr.created_at', 'DESC');

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('dr.status', $status);
        }

        return view('admin/demo_requests/index', [
            'title' => 'Demo requests',
            'active' => 'demo-requests',
            'requests' => $query->get()->getResultArray(),
            'status' => $status,
            'pendingCount' => model(DemoRequestModel::class)->where('status', 'pending')->countAllResults(),
        ]);
    }

    public function edit(int $id)
    {
        $request = model(DemoRequestModel::class)->find($id);
        if ($request === null) {
            return redirect()->to('admin/demo-requests')->with('error', 'Demo request not found.');
        }

        if (! empty($request['tenant_id'])) {
            $db = db_connect();
            $tenant = $db->table('tenants')->where('id', $request['tenant_id'])->get()->getRowArray();
            $owner = $db->table('staff_profiles sp')
                ->select('sp.full_name, sp.phone, i.secret AS email')
                ->join('auth_identities i', "i.user_id = sp.user_id AND i.type = 'email_password'", 'left')
                ->where('sp.tenant_id', $request['tenant_id'])
                ->where('sp.role', 'owner')
                ->get()->getRowArray();
            $branch = $db->table('branches')
                ->where('tenant_id', $request['tenant_id'])
                ->orderBy('id')
                ->get()->getRowArray();

            if ($tenant !== null) {
                $request['pharmacy_name'] = $tenant['name'];
                $request['email'] = $owner['email'] ?? $tenant['email'] ?? $request['email'];
                $request['phone'] = $owner['phone'] ?? $tenant['phone'] ?? $request['phone'];
                $request['location'] = $branch['location'] ?? $tenant['address'] ?? $request['location'];
            }
            if ($owner !== null) {
                $request['contact_name'] = $owner['full_name'];
            }
            if ($branch !== null) {
                $request['branch_name'] = $branch['name'];
            }
        }

        return view('admin/demo_requests/edit', [
            'title' => 'Edit demo account',
            'active' => 'demo-requests',
            'request' => $request,
        ]);
    }

    public function update(int $id)
    {
        $post = $this->request->getPost([
            'pharmacy_name', 'contact_name', 'email', 'phone',
            'branch_name', 'location', 'message',
        ]);
        $post['email'] = strtolower(trim((string) ($post['email'] ?? '')));
        $rules = [
            'pharmacy_name' => 'required|max_length[150]',
            'contact_name'  => 'required|max_length[120]',
            'email'         => 'required|valid_email|max_length[150]',
            'phone'         => 'permit_empty|max_length[30]',
            'branch_name'   => 'required|max_length[120]',
            'location'      => 'permit_empty|max_length[255]',
            'message'       => 'permit_empty|max_length[1000]',
        ];

        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $request = $db->query('SELECT * FROM demo_requests WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if ($request === null) {
                throw new StockException('Demo request not found.');
            }

            $owner = null;
            $branch = null;
            if (! empty($request['tenant_id'])) {
                $owner = $db->table('staff_profiles')
                    ->select('id, user_id')
                    ->where('tenant_id', $request['tenant_id'])
                    ->where('role', 'owner')
                    ->get()->getRowArray();
                if ($owner === null) {
                    throw new StockException('The demo account owner could not be found.');
                }

                $branch = $db->table('branches')
                    ->select('id')
                    ->where('tenant_id', $request['tenant_id'])
                    ->orderBy('id')
                    ->get()->getRowArray();
                $identity = $db->table('auth_identities')
                    ->select('id')
                    ->where('user_id', $owner['user_id'])
                    ->where('type', 'email_password')
                    ->get()->getRowArray();
                if ($identity === null) {
                    throw new StockException('The demo owner login email could not be found.');
                }
                if ($branch === null) {
                    throw new StockException('The demo account branch could not be found.');
                }

                $emailConflict = $db->table('auth_identities')
                    ->where('type', 'email_password')
                    ->where('secret', $post['email'])
                    ->where('user_id !=', (int) $owner['user_id'])
                    ->countAllResults() > 0;
            } else {
                $emailConflict = StaffService::emailTaken($post['email']);
            }

            if ($emailConflict) {
                throw new StockException('That email is already used by another account.');
            }

            $now = date('Y-m-d H:i:s');
            if ($owner !== null) {
                if (! $db->table('auth_identities')
                    ->where('user_id', $owner['user_id'])
                    ->where('type', 'email_password')
                    ->update(['secret' => $post['email']])) {
                    throw new \RuntimeException('Could not update the demo owner email.');
                }
                if (! $db->table('staff_profiles')
                    ->where('id', $owner['id'])
                    ->update([
                        'full_name' => trim($post['contact_name']),
                        'phone' => trim((string) ($post['phone'] ?? '')) ?: null,
                        'updated_at' => $now,
                    ])) {
                    throw new \RuntimeException('Could not update the demo owner details.');
                }
                if (! $db->table('tenants')->where('id', $request['tenant_id'])->update([
                    'name' => trim($post['pharmacy_name']),
                    'email' => $post['email'],
                    'phone' => trim((string) ($post['phone'] ?? '')) ?: null,
                    'address' => trim((string) ($post['location'] ?? '')) ?: null,
                    'updated_at' => $now,
                ])) {
                    throw new \RuntimeException('Could not update the demo pharmacy details.');
                }
                if ($branch !== null && ! $db->table('branches')->where('id', $branch['id'])->update([
                    'name' => trim($post['branch_name']),
                    'location' => trim((string) ($post['location'] ?? '')) ?: null,
                    'phone' => trim((string) ($post['phone'] ?? '')) ?: null,
                    'updated_at' => $now,
                ])) {
                    throw new \RuntimeException('Could not update the demo branch details.');
                }
            }

            if (! $db->table('demo_requests')->where('id', $id)->update([
                'pharmacy_name' => trim($post['pharmacy_name']),
                'contact_name' => trim($post['contact_name']),
                'email' => $post['email'],
                'phone' => trim((string) ($post['phone'] ?? '')) ?: null,
                'branch_name' => trim($post['branch_name']),
                'location' => trim((string) ($post['location'] ?? '')) ?: null,
                'message' => trim((string) ($post['message'] ?? '')) ?: null,
                'updated_at' => $now,
            ])) {
                throw new \RuntimeException('Could not update the demo request.');
            }

            $db->transCommit();
        } catch (StockException $e) {
            $db->transRollback();

            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Demo account update failed for request ' . $id . ': ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Could not update the demo account. Please try again.');
        }

        return redirect()->to('admin/demo-requests')->with('message', 'Demo account details updated.');
    }

    public function notify(int $id)
    {
        $requests = model(DemoRequestModel::class);
        $request = $requests->find($id);
        if ($request === null || $request['status'] !== 'pending') {
            return redirect()->back()->with('error', 'There is no pending demo request to notify administrators about.');
        }
        if (! (new DemoEmailService())->notifyAdministrators($request)) {
            return redirect()->back()->with('error', 'The administrator notification could not be sent. Check the email configuration and try again.');
        }
        if (! $requests->update($id, ['admin_notified_at' => date('Y-m-d H:i:s')])) {
            log_message('error', 'Demo request notification was sent, but its timestamp could not be saved for request ' . $id . '.');

            return redirect()->back()->with('warning', 'Administrators were notified, but the sent status could not be saved.');
        }

        return redirect()->back()->with('message', 'Administrators notified about the demo request.');
    }

    public function approve(int $id)
    {
        $db = db_connect();
        $password = $this->temporaryPassword();
        $trialEndsAt = '';
        $db->transBegin();

        try {
            $request = $db->query('SELECT * FROM demo_requests WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if ($request === null) {
                throw new \RuntimeException('Demo request not found.');
            }
            if ($request['status'] !== 'pending') {
                throw new \RuntimeException('This demo request has already been reviewed.');
            }
            if (StaffService::emailTaken((string) $request['email'])) {
                throw new StockException('This contact email already has a user account. Reject this request and ask the user to contact support.');
            }

            $now = date('Y-m-d H:i:s');
            $trialEndsAt = date('Y-m-d H:i:s', strtotime($now) + 7 * 86400);
            $slug = $this->uniqueSlug((string) $request['pharmacy_name']);
            $tenants = model(TenantsModel::class);
            $tenants->skipValidation();
            $tenantId = $tenants->insert([
                'name'          => $request['pharmacy_name'],
                'slug'          => $slug,
                'email'         => $request['email'],
                'phone'         => $request['phone'],
                'address'       => $request['location'],
                'status'        => 'active',
                'trial_ends_at' => $trialEndsAt,
            ]);
            if (! $tenantId) {
                throw new \RuntimeException('Could not create the demo pharmacy.');
            }
            $tenantId = (int) $tenantId;

            if (! $db->table('branches')->insert([
                'tenant_id'  => $tenantId,
                'name'       => $request['branch_name'],
                'code'       => 'MAIN',
                'location'   => $request['location'],
                'phone'      => $request['phone'],
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ])) {
                throw new \RuntimeException('Could not create the demo pharmacy branch.');
            }

            (new StaffService($db))->createOwnerForTenant(
                $tenantId,
                (string) $request['contact_name'],
                (string) $request['email'],
                $password,
                $request['phone'] ?: null,
            );

            if (! $db->table('demo_requests')->where('id', $id)->update([
                'status' => 'approved',
                'tenant_id' => $tenantId,
                'reviewed_by' => auth()->user()->id,
                'reviewed_at' => $now,
                'updated_at' => $now,
            ])) {
                throw new \RuntimeException('Could not mark the demo request approved.');
            }
            $db->transCommit();
        } catch (StockException $e) {
            $db->transRollback();

            return redirect()->back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Demo request approval failed for request ' . $id . ': ' . $e->getMessage());

            return redirect()->back()->with('error', 'Could not approve this demo request. Please try again.');
        }

        $emailSent = (new DemoEmailService())->sendCredentials($request, $password, $trialEndsAt);
        if (! $emailSent) {
            return redirect()->back()->with('error', 'The demo was approved, but credentials could not be emailed. Use “Reset password & resend” to retry.');
        }

        if (! model(DemoRequestModel::class)->update($id, ['credentials_sent_at' => date('Y-m-d H:i:s')])) {
            log_message('error', 'Demo credentials were emailed, but the sent timestamp could not be saved for request ' . $id . '.');

            return redirect()->to('admin/demo-requests')->with('warning', 'Credentials were emailed, but the sent status could not be saved.');
        }

        return redirect()->to('admin/demo-requests')->with('message', 'Demo approved and sign-in credentials emailed. The 7-day period starts now.');
    }

    public function reject(int $id)
    {
        $db = db_connect();
        $db->transBegin();

        try {
            $request = $db->query('SELECT status FROM demo_requests WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if ($request === null) {
                throw new \RuntimeException('Demo request not found.');
            }
            if ($request['status'] !== 'pending') {
                throw new \RuntimeException('This demo request has already been reviewed.');
            }

            $now = date('Y-m-d H:i:s');
            if (! $db->table('demo_requests')->where('id', $id)->update([
                'status' => 'rejected',
                'reviewed_by' => auth()->user()->id,
                'reviewed_at' => $now,
                'updated_at' => $now,
            ])) {
                throw new \RuntimeException('Could not mark the demo request rejected.');
            }
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();

            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to('admin/demo-requests')->with('message', 'Demo request rejected.');
    }

    public function resend(int $id)
    {
        $request = model(DemoRequestModel::class)->find($id);
        if ($request === null || $request['status'] !== 'approved' || empty($request['tenant_id'])) {
            return redirect()->back()->with('error', 'There is no approved demo account to email.');
        }

        $owner = db_connect()->table('staff_profiles sp')
            ->select('sp.user_id, sp.full_name, i.secret AS email, t.trial_ends_at, t.name AS pharmacy_name')
            ->join('auth_identities i', "i.user_id = sp.user_id AND i.type = 'email_password'", 'inner')
            ->join('tenants t', 't.id = sp.tenant_id', 'inner')
            ->where('sp.tenant_id', $request['tenant_id'])
            ->where('sp.role', 'owner')
            ->get()->getRowArray();
        if ($owner === null) {
            return redirect()->back()->with('error', 'The pharmacy owner account could not be found.');
        }

        $password = $this->temporaryPassword();
        try {
            (new StaffService())->resetPassword((int) $owner['user_id'], $password);
        } catch (StockException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $emailSent = (new DemoEmailService())->sendCredentials([
            'contact_name' => $owner['full_name'],
            'email' => $owner['email'],
            'pharmacy_name' => $owner['pharmacy_name'],
        ], $password, (string) $owner['trial_ends_at']);
        if (! $emailSent) {
            return redirect()->back()->with('error', 'The password was reset, but the access email failed. Retry to generate and email a new password.');
        }

        if (! model(DemoRequestModel::class)->update($id, ['credentials_sent_at' => date('Y-m-d H:i:s')])) {
            log_message('error', 'Demo credentials were resent, but the sent timestamp could not be saved for request ' . $id . '.');

            return redirect()->to('admin/demo-requests')->with('warning', 'Credentials were emailed, but the sent status could not be saved.');
        }

        return redirect()->to('admin/demo-requests')->with('message', 'A new temporary password was emailed to the pharmacy owner.');
    }

    public function updatePassword(int $id)
    {
        $post = $this->request->getPost(['password', 'password_confirm']);
        if (! $this->validateData($post, [
            'password'         => 'required|min_length[8]|max_length[255]',
            'password_confirm' => 'required|matches[password]',
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $request = model(DemoRequestModel::class)->find($id);
        if ($request === null || $request['status'] !== 'approved' || empty($request['tenant_id'])) {
            return redirect()->back()->with('error', 'There is no approved demo account to update.');
        }

        $owner = db_connect()->table('staff_profiles')
            ->select('user_id')
            ->where('tenant_id', $request['tenant_id'])
            ->where('role', 'owner')
            ->get()->getRowArray();
        if ($owner === null) {
            return redirect()->back()->with('error', 'The demo account owner could not be found.');
        }

        try {
            (new StaffService())->resetPassword((int) $owner['user_id'], (string) $post['password']);
        } catch (StockException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Demo account password update failed for request ' . $id . ': ' . $e->getMessage());

            return redirect()->back()->with('error', 'Could not update the demo account password. Please try again.');
        }

        return redirect()->to('admin/demo-requests/' . $id . '/edit')->with('message', 'Demo account password updated.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = trim(url_title($name, '-', true), '-');
        $base = mb_substr($base !== '' ? $base : 'pharmacy', 0, 68);
        $slug = $base;
        $suffix = 1;
        $tenants = db_connect()->table('tenants');

        while ($tenants->where('slug', $slug)->countAllResults() > 0) {
            $slug = $base . '-' . ++$suffix;
        }

        return $slug;
    }

    private function temporaryPassword(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(15)), '+/', '-_'), '=');
    }
}
