<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title">Products</h1>
    <?php if (can('products.manage')): ?>
        <a href="<?= site_url('products/new') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New product</a>
    <?php endif ?>
</div>

<form class="row g-2 mb-3" method="get">
    <div class="col-12 col-md-6">
        <input type="search" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Search name, generic name or barcode">
    </div>
    <div class="col-8 col-md-3">
        <select name="status" class="form-select">
            <?php foreach (['active' => 'Active', 'inactive' => 'Inactive', 'all' => 'All'] as $k => $v): ?>
                <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="col-4 col-md-2"><button class="btn btn-outline-primary w-100">Search</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr><th>Product</th><th class="d-none d-md-table-cell">Category</th><th class="text-end">Price</th><th class="text-end">In stock</th><th class="text-end d-none d-sm-table-cell">Reorder at</th></tr>
            </thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <a href="<?= site_url('products/' . $p['id']) ?>" class="fw-semibold text-decoration-none"><?= esc($p['name']) ?></a>
                        <?php if (! $p['is_active']): ?><span class="badge text-bg-secondary">Inactive</span><?php endif ?>
                        <div class="small text-body-secondary"><?= esc($p['generic_name'] ?? '') ?> <?= $p['barcode'] ? '· ' . esc($p['barcode']) : '' ?></div>
                    </td>
                    <td class="d-none d-md-table-cell"><?= esc($p['category'] ?? '') ?></td>
                    <td class="text-end text-nowrap"><?= money($p['selling_price']) ?></td>
                    <td class="text-end">
                        <span class="<?= (int) $p['stock'] <= (int) $p['reorder_level'] ? 'text-danger fw-semibold' : '' ?>"><?= (int) $p['stock'] ?></span>
                        <small class="text-body-secondary"><?= esc($p['unit']) ?></small>
                    </td>
                    <td class="text-end d-none d-sm-table-cell"><?= (int) $p['reorder_level'] ?></td>
                </tr>
            <?php endforeach ?>
            <?php if (! $products): ?>
                <tr><td colspan="5" class="text-center text-body-secondary py-4">No products found.</td></tr>
            <?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<?= $pager->links() ?>
<?= $this->endSection() ?>
