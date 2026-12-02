<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use App\Models\BranchModel;

/** Owner: manage the pharmacy's branches and switch the active branch. */
class Branches extends BaseController
{
    public function index()
    {
        $db       = db_connect();
        $tenantId = TenantContext::tenantId();
        $branches = model(BranchModel::class)
            ->select('branches.*, (SELECT COUNT(*) FROM staff_profiles s WHERE s.branch_id = branches.id AND s.tenant_id = ' . $db->escape($tenantId) . ' AND s.is_active = 1) AS staff_count', false)
            ->orderBy('name')->findAll();

        return view('branches/index', ['title' => 'Branches', 'active' => 'branches', 'branches' => $branches]);
    }

    public function new()
    {
        return view('branches/form', ['title' => 'New branch', 'active' => 'branches', 'branch' => null]);
    }

    public function create()
    {
        $data = $this->input();
        if ($error = $this->check($data)) {
            return redirect()->back()->withInput()->with('errors', $error);
        }

        $model = model(BranchModel::class);
        if (! $model->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }

        return redirect()->to('branches')->with('message', 'Branch "' . $data['name'] . '" created.');
    }

    public function edit(int $id)
    {
        return view('branches/form', [
            'title'  => 'Edit branch',
            'active' => 'branches',
            'branch' => $this->orFail(model(BranchModel::class)->find($id)),
        ]);
    }

    public function update(int $id)
    {
        $model = model(BranchModel::class);
        $this->orFail($model->find($id));

        $data = $this->input();
        if ($error = $this->check($data, $id)) {
            return redirect()->back()->withInput()->with('errors', $error);
        }
        if (! $data['is_active'] && $model->where('is_active', 1)->where('id !=', $id)->countAllResults() === 0) {
            return redirect()->back()->withInput()->with('error', 'You need at least one active branch.');
        }

        if (! $model->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }

        return redirect()->to('branches')->with('message', 'Branch updated.');
    }

    /** Owner switches the branch they are working in (selling, receiving, reports). */
    public function switchBranch()
    {
        $wanted = (int) $this->request->getPost('branch_id');
        $ids    = array_map('intval', array_column(TenantContext::meta('branches', []), 'id'));

        if (! in_array($wanted, $ids, true)) {
            return redirect()->back()->with('error', 'Branch not found.');
        }

        session()->set('active_branch_id', $wanted);

        return redirect()->back()->with('message', 'Switched branch.');
    }

    private function input(): array
    {
        return [
            'name'      => trim((string) $this->request->getPost('name')),
            'code'      => strtoupper(trim((string) $this->request->getPost('code'))),
            'location'  => trim((string) $this->request->getPost('location')) ?: null,
            'phone'     => trim((string) $this->request->getPost('phone')) ?: null,
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ];
    }

    /** Branch codes prefix receipt numbers, so they must be unique per pharmacy. */
    private function check(array $data, ?int $exceptId = null): ?array
    {
        if ($data['code'] === '' || ! ctype_alnum($data['code'])) {
            return ['code' => 'Branch code must be letters and numbers only.'];
        }

        $q = model(BranchModel::class)->where('code', $data['code']);
        if ($exceptId) {
            $q->where('id !=', $exceptId);
        }

        return $q->countAllResults() > 0 ? ['code' => 'Another branch already uses the code ' . $data['code'] . '.'] : null;
    }
}
