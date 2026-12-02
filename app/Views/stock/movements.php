<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $labels = ['purchase' => ['Purchase', 'success'], 'sale' => ['Sale', 'primary'], 'void_return' => ['Void return', 'info'], 'adjustment' => ['Adjustment', 'warning'], 'write_off' => ['Write-off', 'danger'], 'transfer_out' => ['Transfer out', 'warning'], 'transfer_in' => ['Transfer in', 'success']]; ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title">Stock movements<?= $product ? ': ' . esc($product['name']) : '' ?></h1>
    <?php if ($product): ?><a class="btn btn-outline-secondary" href="<?= site_url('products/' . $product['id']) ?>">Back to product</a><?php endif ?>
</div>

<form class="row g-2 mb-3" method="get">
    <?php if ($product): ?><input type="hidden" name="product_id" value="<?= $product['id'] ?>"><?php endif ?>
    <div class="col-6 col-md-3"><input type="date" name="from" value="<?= esc($from) ?>" class="form-control"></div>
    <div class="col-6 col-md-3"><input type="date" name="to" value="<?= esc($to) ?>" class="form-control"></div>
    <div class="col-8 col-md-3">
        <select name="type" class="form-select">
            <option value="">All types</option>
            <?php foreach ($labels as $k => [$l]): ?><option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
        </select>
    </div>
    <div class="col-4 col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead class="table-light"><tr><th>When</th><th>Type</th><?php if (! $product): ?><th>Product</th><?php endif ?><th>Batch</th><th class="text-end">Qty</th><th class="text-end">Balance</th><th>By</th><th>Reason / ref</th></tr></thead>
            <tbody>
            <?php foreach ($movements as $m): [$l, $c] = $labels[$m['type']]; ?>
                <tr>
                    <td class="text-nowrap small"><?= nice_date($m['created_at'], true) ?></td>
                    <td><span class="badge text-bg-<?= $c ?>"><?= $l ?></span></td>
                    <?php if (! $product): ?><td><?= esc($m['product_name']) ?></td><?php endif ?>
                    <td><?= esc($m['batch_no']) ?></td>
                    <td class="text-end <?= $m['qty'] < 0 ? 'text-danger' : 'text-success' ?>"><?= $m['qty'] > 0 ? '+' : '' ?><?= (int) $m['qty'] ?></td>
                    <td class="text-end"><?= (int) $m['balance_after'] ?></td>
                    <td class="small"><?= esc($m['user_name'] ?? '') ?></td>
                    <td class="small">
                        <?= esc($m['reason'] ?? '') ?>
                        <?php if ($m['reference_type'] === 'sale'): ?><a href="<?= site_url('sales/' . $m['reference_id']) ?>">Sale #<?= (int) $m['reference_id'] ?></a><?php endif ?>
                        <?php if ($m['reference_type'] === 'transfer'): ?>Transfer #<?= (int) $m['reference_id'] ?><?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (! $movements): ?><tr><td colspan="8" class="text-center text-body-secondary py-4">No movements in this period.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<?= $pager->links() ?>
<?= $this->endSection() ?>
