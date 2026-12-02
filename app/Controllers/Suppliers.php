<?php

namespace App\Controllers;

use App\Models\SupplierModel;

class Suppliers extends BaseController
{
    public function index()
    {
        $q = trim((string) $this->request->getGet('q'));
        $model = model(SupplierModel::class);
        if ($q !== '') {
            $model->groupStart()->like('name', $q)->orLike('contact_person', $q)->orLike('phone', $q)->groupEnd();
        }

        return view('suppliers/index', [
            'title' => 'Suppliers',
            'active' => 'suppliers',
            'suppliers' => $model->orderBy('name')->paginate(25),
            'pager' => $model->pager,
            'q' => $q,
        ]);
    }

    public function new()
    {
        return view('suppliers/form', ['title' => 'New supplier', 'active' => 'suppliers', 'supplier' => null]);
    }

    public function create()
    {
        return $this->save(null);
    }

    public function edit(int $id)
    {
        return view('suppliers/form', [
            'title' => 'Edit supplier',
            'active' => 'suppliers',
            'supplier' => $this->orFail(model(SupplierModel::class)->find($id)),
        ]);
    }

    public function update(int $id)
    {
        $this->orFail(model(SupplierModel::class)->find($id));
        return $this->save($id);
    }

    private function save(?int $id)
    {
        $data = [
            'name' => trim((string) $this->request->getPost('name')),
            'contact_person' => trim((string) $this->request->getPost('contact_person')) ?: null,
            'phone' => trim((string) $this->request->getPost('phone')) ?: null,
            'email' => trim((string) $this->request->getPost('email')) ?: null,
            'address' => trim((string) $this->request->getPost('address')) ?: null,
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ];
        $model = model(SupplierModel::class);
        $ok = $id === null ? $model->insert($data) : $model->update($id, $data);
        if (! $ok) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }
        $id ??= (int) $model->getInsertID();

        return redirect()->to('suppliers')->with('message', 'Supplier saved.');
    }
}
