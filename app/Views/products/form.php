<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $isNew = empty($product['id']); ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title"><?= $isNew ? 'New product' : 'Edit ' . esc($product['name']) ?></h1>
    <a href="<?= site_url($isNew ? 'products' : 'products/' . $product['id']) ?>" class="btn btn-outline-secondary">Cancel</a>
</div>

<div class="card">
    <div class="card-body">
        <?php if ($isNew): ?>
            <div class="alert alert-info">
                Product details are shared across your pharmacy's branches. Stock is assigned to a branch when received or transferred.
            </div>
        <?php endif ?>
        <form method="post" action="<?= site_url($isNew ? 'products' : 'products/' . $product['id']) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Product name *</label>
                    <input name="name" class="form-control" required maxlength="150" value="<?= esc(old('name', $product['name'] ?? '')) ?>" placeholder="e.g. Panadol 500mg tablets">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Generic name</label>
                    <input name="generic_name" class="form-control" maxlength="150" value="<?= esc(old('generic_name', $product['generic_name'] ?? '')) ?>" placeholder="e.g. Paracetamol">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Category</label>
                    <input name="category" class="form-control" list="categories" maxlength="80" value="<?= esc(old('category', $product['category'] ?? '')) ?>">
                    <datalist id="categories">
                        <?php foreach ($categories as $c): ?><option value="<?= esc($c) ?>"><?php endforeach ?>
                    </datalist>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Selling unit *</label>
                    <input name="unit" class="form-control" list="units" required maxlength="30" value="<?= esc(old('unit', $product['unit'] ?? 'piece')) ?>">
                    <datalist id="units">
                        <?php foreach (['tablet', 'capsule', 'strip', 'pack', 'bottle', 'sachet', 'tube', 'vial', 'piece'] as $u): ?><option value="<?= $u ?>"><?php endforeach ?>
                    </datalist>
                    <div class="form-text">Stock and sales are counted in this unit.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Barcode</label>
                    <div class="input-group">
                        <input name="barcode" id="barcode" class="form-control" maxlength="64" value="<?= esc(old('barcode', $product['barcode'] ?? '')) ?>">
                        <button type="button" class="btn btn-outline-secondary" id="scanBtn" title="Scan with camera"><i class="bi bi-upc-scan"></i></button>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label">Selling price (KES) *</label>
                    <input name="selling_price" type="number" step="0.01" min="0" class="form-control" required inputmode="decimal" value="<?= esc(old('selling_price', $product['selling_price'] ?? '')) ?>">
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label">Reorder level *</label>
                    <input name="reorder_level" type="number" step="1" min="0" class="form-control" required inputmode="numeric" value="<?= esc(old('reorder_level', $product['reorder_level'] ?? 0)) ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" <?= old('is_active', $product['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Active (available for sale)</label>
                    </div>
                </div>
            </div>
            <button class="btn btn-primary mt-4"><i class="bi bi-check-lg"></i> Save product</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/native.js') ?>"></script>
<script>
document.getElementById('scanBtn').addEventListener('click', async () => {
    if (!window.HesabuScanner) return alert('Scanner not available.');
    const code = await HesabuScanner.scan();
    if (code) document.getElementById('barcode').value = code;
});
</script>
<?= $this->endSection() ?>
