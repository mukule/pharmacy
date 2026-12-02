<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <div>
        <h1 class="page-title"><?= esc($product['name']) ?>
            <?php if (! $product['is_active']): ?><span class="badge text-bg-secondary fs-6">Inactive</span><?php endif ?>
        </h1>
        <div class="text-body-secondary"><?= esc($product['generic_name'] ?? '') ?> <?= $product['category'] ? '· ' . esc($product['category']) : '' ?></div>
    </div>
    <div class="d-flex gap-2">
        <?php if (can('stock.receive')): ?>
            <a href="<?= site_url('stock/receive?product_id=' . $product['id']) ?>" class="btn btn-primary"><i class="bi bi-truck"></i> Receive</a>
        <?php endif ?>
        <?php if (can('stock.transfer')): ?>
            <a href="<?= site_url('stock/transfer?product_id=' . $product['id']) ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left-right"></i> Transfer</a>
        <?php endif ?>
        <?php if (can('products.manage')): ?>
            <a href="<?= site_url('products/' . $product['id'] . '/edit') ?>" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Edit</a>
        <?php endif ?>
        <?php if (can('reports.view')): ?>
            <a href="<?= site_url('stock/movements?product_id=' . $product['id']) ?>" class="btn btn-outline-secondary"><i class="bi bi-clock-history"></i> History</a>
        <?php endif ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="stat-label">Selling price</div><div class="stat-value"><?= money($product['selling_price']) ?></div><div class="small text-body-secondary">per <?= esc($product['unit']) ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="stat-label">Sellable stock</div><div class="stat-value <?= $sellable <= (int) $product['reorder_level'] ? 'text-danger' : '' ?>"><?= $sellable ?></div><div class="small text-body-secondary">reorder at <?= (int) $product['reorder_level'] ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="stat-label">On hand (incl. expired)</div><div class="stat-value"><?= $onHand ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="stat-label">Barcode</div><div class="stat-value fs-6 text-break"><?= esc($product['barcode'] ?? '—') ?></div></div></div></div>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Batches at <?= esc(current_branch()['name'] ?? '') ?> <small class="text-body-secondary fw-normal">(sold earliest expiry first)</small></div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead class="table-light">
            <tr><th>Batch</th><th>Expiry</th><th class="text-end">On hand</th><th class="text-end d-none d-md-table-cell">Received</th><?php if (can('stock.adjust')): ?><th class="text-end d-none d-md-table-cell">Unit cost</th><?php endif ?><th class="d-none d-lg-table-cell">Supplier</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($batches as $b): ?>
                <tr class="<?= (int) $b['qty_on_hand'] === 0 ? 'text-body-tertiary' : '' ?>">
                    <td><?= esc($b['batch_no']) ?></td>
                    <td class="text-nowrap"><?= nice_date($b['expiry_date']) ?> <?= (int) $b['qty_on_hand'] > 0 ? expiry_badge($b['expiry_date']) : '' ?></td>
                    <td class="text-end"><?= (int) $b['qty_on_hand'] ?></td>
                    <td class="text-end d-none d-md-table-cell"><?= (int) $b['qty_received'] ?> <small class="text-body-secondary"><?= nice_date($b['received_at']) ?></small></td>
                    <?php if (can('stock.adjust')): ?><td class="text-end d-none d-md-table-cell"><?= money($b['cost_price']) ?></td><?php endif ?>
                    <td class="d-none d-lg-table-cell"><?= esc($b['supplier_name'] ?? '') ?></td>
                    <td class="text-end">
                        <?php if (can('stock.adjust') && (int) $b['qty_on_hand'] > 0): ?>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('stock/batches/' . $b['id'] . '/adjust') ?>">Adjust</a>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (! $batches): ?>
                <tr><td colspan="7" class="text-center text-body-secondary py-4">No batches received at this branch yet.</td></tr>
            <?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
