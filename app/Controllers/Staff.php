<?php

namespace App\Controllers;

use App\Libraries\StaffService;
use App\Libraries\StockException;
use App\Libraries\TenantContext;
use App\Models\BranchModel;
use App\Models\StaffProfileModel;
use Throwable;

/** Owner: create staff accounts, assign roles and branches, reset passwords. */
class Staff extends BaseController
{
    public function index()
    {
        $staff = model(StaffProfileModel::class)->withUsers()
            ->orderBy('staff_profiles.is_active', 'DESC')
            ->orderBy("FIELD(staff_profiles.role, 'owner','manager','cashier')", '', false)
            ->orderBy('staff_profiles.full_name')
            ->findAll();

        return view('staff/index', ['title' => 'Staff', 'active' => 'staff', 'staff' => $staff]);
    }

    public function new()
    {
        return view('staff/form', $this->formData(null));
    }

    public function create()
    {
        $post = $this->request->getPost(['full_name', 'email', 'phone', 'role', 'branch_id', 'password', 'password_confirm']);
        if (($post['password'] ?? '') !== ($post['password_confirm'] ?? '')) {
            return redirect()->back()->withInput()->with('error', 'The passwords do not match.');
        }

        try {
            (new StaffService())->createStaff($post);
        } catch (StockException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Create staff failed: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Could not create the staff account.');
        }

        return redirect()->to('staff')->with('message', $post['full_name'] . ' can now sign in with ' . $post['email'] . '.');
    }

    public function edit(int $id)
    {
        $profile = $this->orFail(model(StaffProfileModel::class)->withUsers()->find($id));

        return view('staff/form', $this->formData($profile));
    }

    public function update(int $id)
    {
        $post = $this->request->getPost(['full_name', 'phone', 'role', 'branch_id', 'is_active', 'password', 'password_confirm']);
        if (($post['password'] ?? '') !== ($post['password_confirm'] ?? '')) {
            return redirect()->back()->withInput()->with('error', 'The passwords do not match.');
        }

        try {
            (new StaffService())->updateStaff($id, $post);
        } catch (StockException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Update staff failed: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Could not update the staff account.');
        }

        return redirect()->to('staff')->with('message', 'Staff member updated.');
    }

    private function formData(?array $profile): array
    {
        return [
            'title'    => $profile ? 'Edit staff' : 'New staff member',
            'active'   => 'staff',
            'profile'  => $profile,
            'isSelf'   => $profile && (int) $profile['user_id'] === (int) TenantContext::userId(),
            'branches' => model(BranchModel::class)->active(),
            'roles'    => StaffService::ROLES,
        ];
    }
}
