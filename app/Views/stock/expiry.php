<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$meta = [
    'expired'  => ['Expired', 'danger', 'Expiry date is today or earlier. These cannot be sold — write them off.'],
    'critical' => ['Critical', 'danger', 'Expires within ' . (int) $tenant['expiry_critical_days'] . ' days.'],
    'warning'  => ['Warning', 'warning', 'Expires within ' . (int) $tenant['expiry_warning_days'] . ' days.'],
    'watch'    => ['Watch', 'info', 'Expires within ' . (int) $tenant['expiry_watch_days'] . ' days.'],
];
?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title">Expiry <small class="text-body-secondary fs-6"><?= esc(current_branch()['name'] ?? '') ?></small></h1>
    <?php if (can('reports.view')): ?>
        <a class="btn btn-outline-secondary" href="<?= site_url('reports/expiry') ?>"><i class="bi bi-download"></i> Export</a>
    <?php endif ?>
</div>

<ul class="nav nav-pills mb-3 flex-nowrap overflow-auto" role="tablist">
    <?php $first = true; foreach ($meta as $key => [$label, $cls]): ?>
        <li class="nav-item">
            <button class="nav-link text-nowrap <?= $first ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tab-<?= $key ?>" type="button">
                <?= $label ?> <span class="badge text-bg-<?= $cls ?>"><?= count($groups[$key]) ?></span>
            </button>
        </li>
    <?php $first = false; endforeach ?>
</ul>

<div class="tab-content">
    <?php $first = true; foreach ($meta as $key => [$label, $cls, $help]): ?>
        <div class="tab-pane fade <?= $first ? 'show active' : '' ?>" id="tab-<?= $key ?>">
            <p class="small text-body-secondary"><?= $help ?></p>
            <div class="card">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light"><tr><th>Product</th><th>Batch</th><th>Expiry</th><th class="text-end">Qty</th><th class="text-end d-none d-md-table-cell">Value at cost</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($groups[$key] as $b): $d = days_to($b['expiry_date']); ?>
                            <tr>
                                <td><a class="text-decoration-none" href="<?= site_url('products/' . $b['product_id']) ?>"><?= esc($b['product_name']) ?></a></td>
                                <td><?= esc($b['batch_no']) ?></td>
                                <td class="text-nowrap"><?= nice_date($b['expiry_date']) ?><div class="small text-body-secondary"><?= $d <= 0 ? abs($d) . ' days ago' : 'in ' . $d . ' days' ?></div></td>
                                <td class="text-end"><?= (int) $b['qty_on_hand'] ?> <small class="text-body-secondary"><?= esc($b['unit']) ?></small></td>
                                <td class="text-end d-none d-md-table-cell"><?= money(line_value($b['qty_on_hand'], $b['cost_price'])) ?></td>
                                <td class="text-end text-nowrap">
                                    <?php if ($key === 'expired' && can('stock.writeoff')): ?>
                                        <a class="btn btn-sm btn-danger" href="<?= site_url('stock/batches/' . $b['id'] . '/adjust?type=write_off') ?>">Write off</a>
                                    <?php elseif (can('stock.adjust')): ?>
                                        <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('stock/batches/' . $b['id'] . '/adjust') ?>">Adjust</a>
                                    <?php endif ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                        <?php if (! $groups[$key]): ?><tr><td colspan="6" class="text-center text-body-secondary py-4">Nothing here. 👍</td></tr><?php endif ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php $first = false; endforeach ?>
</div>
<?= $this->endSection() ?>
