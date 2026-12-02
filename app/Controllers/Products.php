<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use App\Models\BatchModel;
use App\Models\ProductModel;

class Products extends BaseController
{
    public function index()
    {
        $model    = model(ProductModel::class);
        $q        = (string) $this->request->getGet('q');
        $status   = $this->request->getGet('status') ?? 'active';
        $branchId = TenantContext::requireBranchId();

        $model->withStock($branchId)->search($q);
        if ($status !== 'all') {
            $model->where('products.is_active', $status === 'inactive' ? 0 : 1);
        }

        return view('products/index', [
            'title'    => 'Products',
            'active'   => 'products',
            'products' => $model->orderBy('products.name')->paginate(25),
            'pager'    => $model->pager,
            'q'        => $q,
            'status'   => $status,
        ]);
    }

    public function show(int $id)
    {
        $product = $this->orFail(model(ProductModel::class)->find($id));
        $batches = model(BatchModel::class)
            ->select('batches.*, suppliers.name AS supplier_name')
            ->join('suppliers', 'suppliers.id = batches.supplier_id', 'left')
            ->where('batches.product_id', $id)
            ->where('batches.branch_id', TenantContext::requireBranchId())
            ->orderBy('batches.qty_on_hand > 0', 'DESC', false)
            ->orderBy('batches.expiry_date', 'ASC')
            ->findAll(100);

        $sellable = 0;
        $onHand   = 0;
        foreach ($batches as $b) {
            $onHand += (int) $b['qty_on_hand'];
            if ($b['expiry_date'] > date('Y-m-d')) {
                $sellable += (int) $b['qty_on_hand'];
            }
        }

        return view('products/show', [
            'title'    => $product['name'],
            'active'   => 'products',
            'product'  => $product,
            'batches'  => $batches,
            'sellable' => $sellable,
            'onHand'   => $onHand,
        ]);
    }

    public function new()
    {
        return view('products/form', [
            'title'      => 'New product',
            'active'     => 'products',
            'product'    => ['unit' => 'piece', 'reorder_level' => 10, 'is_active' => 1],
            'categories' => $this->categories(),
        ]);
    }

    public function create()
    {
        return $this->save(null);
    }

    public function edit(int $id)
    {
        return view('products/form', [
            'title'      => 'Edit product',
            'active'     => 'products',
            'product'    => $this->orFail(model(ProductModel::class)->find($id)),
            'categories' => $this->categories(),
        ]);
    }

    public function update(int $id)
    {
        $this->orFail(model(ProductModel::class)->find($id));

        return $this->save($id);
    }

    private function save(?int $id)
    {
        $model = model(ProductModel::class);
        $data  = [
            'name'          => trim((string) $this->request->getPost('name')),
            'generic_name'  => trim((string) $this->request->getPost('generic_name')) ?: null,
            'category'      => trim((string) $this->request->getPost('category')) ?: null,
            'unit'          => trim((string) $this->request->getPost('unit')) ?: 'piece',
            'barcode'       => trim((string) $this->request->getPost('barcode')) ?: null,
            'reorder_level' => (string) $this->request->getPost('reorder_level'),
            'selling_price' => (string) $this->request->getPost('selling_price'),
            'is_active'     => $this->request->getPost('is_active') ? 1 : 0,
        ];

        if ($data['barcode'] !== null && $model->barcodeTaken($data['barcode'], $id)) {
            return redirect()->back()->withInput()->with('errors', ['barcode' => 'Another product already uses this barcode.']);
        }

        $ok = $id === null ? $model->insert($data) : $model->update($id, $data);
        if ($ok === false) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }

        $id ??= (int) $model->getInsertID();

        return redirect()->to('products/' . $id)->with('message', 'Product saved.');
    }

    private function categories(): array
    {
        $rows = model(ProductModel::class)->select('category')->distinct()
            ->where('category IS NOT NULL')->orderBy('category')->findAll();
        $defaults = ['Analgesics', 'Antibiotics', 'Antihistamines', 'Antimalarials', 'Antidiabetics', 'Cardiovascular',
            'Gastrointestinal', 'Supplements', 'Cough & Cold', 'Dermatology', 'First aid', 'Personal care'];

        return array_values(array_unique(array_merge(array_column($rows, 'category'), $defaults)));
    }
}
