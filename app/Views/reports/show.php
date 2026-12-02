<?php

use App\Libraries\ReportExporter;

$usesDates = $meta[3];
$query     = array_filter([
    'from'       => $usesDates ? $from : null,
    'to'         => $usesDates ? $to : null,
    'branch'     => $canAll ? ($branchId ?? 'all') : null,
    'product_id' => $productId ?: null,
]);
$exportUrl = static fn (string $f) => site_url('reports/' . $key) . '?' . http_build_query($query + ['format' => $f]);
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="p-2 p-lg-3">
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="<?= site_url('reports') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
    <div class="me-auto">
        <h1 class="page-title"><?= esc($report['title']) ?></h1>
        <div class="small text-body-secondary"><?= esc($report['subtitle']) ?></div>
    </div>
    <?php if ($key !== 'movements' || $productId): ?>
        <a class="btn btn-sm btn-outline-success" href="<?= esc($exportUrl('xlsx'), 'attr') ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a>
        <a class="btn btn-sm btn-outline-danger" href="<?= esc($exportUrl('pdf'), 'attr') ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
    <?php endif ?>
</div>

<form method="get" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <?php if ($key === 'movements'): ?>
            <div class="col-12 col-md-4">
                <label class="form-label small mb-1">Product</label>
                <select name="product_id" class="form-select form-select-sm" required>
                    <option value="">Choose a product…</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= (int) $p['id'] === (int) $productId ? 'selected' : '' ?>>
                            <?= esc($p['name']) ?><?= $p['generic_name'] ? ' (' . esc($p['generic_name']) . ')' : '' ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>
        <?php if ($usesDates): ?>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">From</label>
                <input type="date" name="from" value="<?= esc($from, 'attr') ?>" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">To</label>
                <input type="date" name="to" value="<?= esc($to, 'attr') ?>" class="form-control form-control-sm">
            </div>
        <?php endif ?>
        <?php if ($canAll): ?>
            <div class="col-12 col-md-3">
                <label class="form-label small mb-1">Branch</label>
                <select name="branch" class="form-select form-select-sm">
                    <option value="all" <?= $branchId === null ? 'selected' : '' ?>>All branches</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= (int) $b['id'] === (int) $branchId ? 'selected' : '' ?>><?= esc($b['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>
        <div class="col-12 col-md-auto">
            <button class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel"></i> Show</button>
        </div>
    </div>
</form>

<?php foreach ($report['tables'] as $t): ?>
    <div class="card mb-3">
        <?php if ($t['title']): ?><div class="card-header bg-white fw-semibold"><?= esc($t['title']) ?></div><?php endif ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                <tr>
                    <?php foreach ($t['columns'] as $k => $label): ?>
                        <th class="<?= in_array($t['formats'][$k] ?? '', ['money', 'int'], true) ? 'text-end' : '' ?> text-nowrap"><?= esc($label) ?></th>
                    <?php endforeach ?>
                </tr>
                </thead>
                <tbody>
                <?php if ($t['rows'] === []): ?>
                    <tr><td colspan="<?= count($t['columns']) ?>" class="text-center text-body-secondary py-4">
                        <?= $key === 'movements' && ! $productId ? 'Choose a product to see its history.' : 'No records for this selection.' ?>
                    </td></tr>
                <?php endif ?>
                <?php foreach ($t['rows'] as $row): ?>
                    <tr class="<?= ($row['status'] ?? '') === 'voided' ? 'text-decoration-line-through text-body-secondary' : '' ?>">
                        <?php foreach ($t['columns'] as $k => $label): $f = $t['formats'][$k] ?? null; ?>
                            <td class="<?= in_array($f, ['money', 'int'], true) ? 'text-end' : '' ?>">
                                <?php if ($k === 'receipt_no' && ! empty($row['id'])): ?>
                                    <a href="<?= site_url('sales/' . (int) $row['id']) ?>"><?= esc($row[$k]) ?></a>
                                <?php elseif ($k === 'status' && $key === 'expiry'): ?>
                                    <?= expiry_badge($row['expiry_date']) ?>
                                <?php else: ?>
                                    <?= esc(ReportExporter::display($row[$k] ?? null, $f)) ?>
                                <?php endif ?>
                            </td>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
                </tbody>
                <?php if ($t['totals']): ?>
                    <tfoot class="table-light fw-semibold">
                    <tr>
                        <?php foreach ($t['columns'] as $k => $label): $f = $t['formats'][$k] ?? null; ?>
                            <td class="<?= in_array($f, ['money', 'int'], true) ? 'text-end' : '' ?>"><?= esc(ReportExporter::display($t['totals'][$k] ?? null, in_array($f, ['money', 'int'], true) ? $f : null)) ?></td>
                        <?php endforeach ?>
                    </tr>
                    </tfoot>
                <?php endif ?>
            </table>
        </div>
    </div>
<?php endforeach ?>
</div>
<?= $this->endSection() ?>
