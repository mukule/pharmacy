<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title">Stock levels <small class="text-body-secondary fs-6"><?= esc(current_branch()['name'] ?? '') ?></small></h1>
    <?php if (can('stock.receive')): ?>
        <a href="<?= site_url('stock/receive') ?>" class="btn btn-primary"><i class="bi bi-truck"></i> Receive stock</a>
    <?php endif ?>
    <?php if (can('stock.transfer')): ?>
        <a href="<?= site_url('stock/transfer') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left-right"></i> Transfer stock</a>
    <?php endif ?>
</div>

<form class="row g-2 mb-3" method="get">
    <div class="col-12 col-md-5"><input type="search" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Search product or barcode"></div>
    <div class="col-8 col-md-4">
        <select name="filter" class="form-select" onchange="this.form.submit()">
            <?php foreach (['all' => 'All products', 'low' => 'Low stock (at/below reorder level)', 'out' => 'Out of stock', 'expired' => 'Has expired stock'] as $k => $v): ?>
                <option value="<?= $k ?>" <?= $filter === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="col-4 col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr><th>Product</th><th class="text-end">Sellable</th><th class="text-end d-none d-sm-table-cell">Reorder at</th><th class="text-end">Expired</th><th class="d-none d-md-table-cell">Next expiry</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): $low = (int) $r['sellable'] <= (int) $r['reorder_level']; ?>
                <tr>
                    <td><a class="text-decoration-none fw-semibold" href="<?= site_url('products/' . $r['id']) ?>"><?= esc($r['name']) ?></a>
                        <div class="small text-body-secondary"><?= esc($r['generic_name'] ?? '') ?></div></td>
                    <td class="text-end">
                        <span class="<?= $low ? 'text-danger fw-semibold' : '' ?>"><?= (int) $r['sellable'] ?></span> <small class="text-body-secondary"><?= esc($r['unit']) ?></small>
                        <?php if ((int) $r['sellable'] === 0): ?><span class="badge text-bg-danger">Out</span><?php elseif ($low): ?><span class="badge text-bg-warning">Low</span><?php endif ?>
                    </td>
                    <td class="text-end d-none d-sm-table-cell"><?= (int) $r['reorder_level'] ?></td>
                    <td class="text-end"><?= (int) $r['expired_qty'] > 0 ? '<span class="text-danger">' . (int) $r['expired_qty'] . '</span>' : '0' ?></td>
                    <td class="d-none d-md-table-cell text-nowrap"><?= $r['next_expiry'] ? nice_date($r['next_expiry']) . ' ' . expiry_badge($r['next_expiry']) : '—' ?></td>
                </tr>
            <?php endforeach ?>
            <?php if (! $rows): ?><tr><td colspan="5" class="text-center text-body-secondary py-4">Nothing to show.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<p class="small text-body-secondary mt-2">Sellable stock excludes expired batches. Expired stock stays on hand until it is written off.</p>
<?= $this->endSection() ?>
