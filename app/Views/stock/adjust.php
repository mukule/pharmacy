<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title"><?= $type === 'write_off' ? 'Write off stock' : 'Adjust stock' ?></h1>
    <a href="<?= site_url('products/' . $batch['product_id']) ?>" class="btn btn-outline-secondary">Cancel</a>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h6"><?= esc($batch['product_name']) ?></h2>
                <dl class="row mb-0 small">
                    <dt class="col-5">Batch</dt><dd class="col-7"><?= esc($batch['batch_no']) ?></dd>
                    <dt class="col-5">Expiry</dt><dd class="col-7"><?= nice_date($batch['expiry_date']) ?> <?= expiry_badge($batch['expiry_date']) ?></dd>
                    <dt class="col-5">On hand</dt><dd class="col-7 fw-semibold"><?= (int) $batch['qty_on_hand'] ?> <?= esc($batch['unit']) ?></dd>
                    <dt class="col-5">Unit cost</dt><dd class="col-7"><?= money($batch['cost_price']) ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <?php if (can('stock.writeoff')): ?>
                    <ul class="nav nav-tabs mb-3">
                        <li class="nav-item"><a class="nav-link <?= $type === 'adjustment' ? 'active' : '' ?>" href="?type=adjustment">Count correction</a></li>
                        <li class="nav-item"><a class="nav-link <?= $type === 'write_off' ? 'active' : '' ?>" href="?type=write_off">Write-off</a></li>
                    </ul>
                <?php endif ?>

                <form method="post" action="<?= site_url('stock/batches/' . $batch['id'] . '/adjust') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="type" value="<?= $type ?>">
                    <?php if ($type === 'write_off'): ?>
                        <div class="mb-3">
                            <label class="form-label">Quantity to remove *</label>
                            <input type="number" name="qty" class="form-control" min="1" max="<?= (int) $batch['qty_on_hand'] ?>" step="1" required value="<?= esc(old('qty', $batch['expiry_date'] <= date('Y-m-d') ? $batch['qty_on_hand'] : '')) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Reason *</label>
                            <select name="reason_choice" class="form-select" required>
                                <?php foreach ($reasons as $r): ?>
                                    <option <?= old('reason_choice', $batch['expiry_date'] <= date('Y-m-d') ? 'Expired' : '') === $r ? 'selected' : '' ?>><?= esc($r) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <input name="reason" class="form-control" maxlength="200" value="<?= esc(old('reason')) ?>" placeholder="e.g. returned to supplier, destroyed per PPB guidelines">
                        </div>
                        <button class="btn btn-danger" data-confirm="Write off this stock? This is recorded in the audit trail."><i class="bi bi-trash"></i> Record write-off</button>
                    <?php else: ?>
                        <div class="mb-3">
                            <label class="form-label">Quantity counted on the shelf *</label>
                            <input type="number" name="counted_qty" class="form-control" min="0" step="1" required value="<?= esc(old('counted_qty', $batch['qty_on_hand'])) ?>">
                            <div class="form-text">The system records the difference from <?= (int) $batch['qty_on_hand'] ?> as an adjustment.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Reason *</label>
                            <input name="reason" class="form-control" required maxlength="255" value="<?= esc(old('reason')) ?>" placeholder="e.g. monthly stock take">
                        </div>
                        <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Save adjustment</button>
                    <?php endif ?>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
