<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title">Transfer stock <small class="text-body-secondary fs-6">from <?= esc($currentBranch['name'] ?? '') ?></small></h1>
    <a href="<?= site_url('stock') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Stock levels</a>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">New branch transfer</div>
            <div class="card-body">
                <p class="small text-body-secondary">The batch number, expiry date, supplier and unit cost are preserved at the destination branch.</p>
                <?php if (! $branches): ?>
                    <div class="alert alert-info mb-0">There are no other active branches to transfer stock to.</div>
                <?php elseif (! $batches): ?>
                    <div class="alert alert-info mb-0">There are no unexpired batches with stock at this branch<?= $productId ? ' for this product' : '' ?>.</div>
                <?php else: ?>
                    <form method="post" action="<?= site_url('stock/transfer') ?>" id="transferForm">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label">From branch</label>
                            <input class="form-control" value="<?= esc($currentBranch['name'] ?? '') ?>" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="destination_branch_id">To branch *</label>
                            <select class="form-select" id="destination_branch_id" name="destination_branch_id" required>
                                <option value="">Choose a branch</option>
                                <?php foreach ($branches as $branch): ?>
                                    <option value="<?= (int) $branch['id'] ?>" <?= (string) old('destination_branch_id') === (string) $branch['id'] ? 'selected' : '' ?>>
                                        <?= esc($branch['name']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="batch_id">Product / batch *</label>
                            <select class="form-select" id="batch_id" name="batch_id" required>
                                <option value="">Choose a batch</option>
                                <?php foreach ($batches as $batch): ?>
                                    <option value="<?= (int) $batch['id'] ?>" data-qty="<?= (int) $batch['qty_on_hand'] ?>" <?= (string) old('batch_id') === (string) $batch['id'] ? 'selected' : '' ?>>
                                        <?= esc($batch['product_name']) ?> · <?= esc($batch['batch_no']) ?> · exp <?= esc(nice_date($batch['expiry_date'])) ?> · <?= (int) $batch['qty_on_hand'] ?> <?= esc($batch['unit']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="qty">Quantity to transfer *</label>
                            <input class="form-control" id="qty" name="qty" type="number" min="1" step="1" required inputmode="numeric" value="<?= esc(old('qty')) ?>">
                            <div class="form-text" id="availableQty"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="note">Note (optional)</label>
                            <input class="form-control" id="note" name="note" maxlength="255" value="<?= esc(old('note')) ?>" placeholder="e.g. Rebalance branch stock">
                        </div>
                        <button class="btn btn-primary w-100"><i class="bi bi-arrow-left-right"></i> Transfer stock</button>
                    </form>
                <?php endif ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Recent transfers involving this branch</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                    <tr><th>When</th><th>Product / batch</th><th>Route</th><th class="text-end">Qty</th><th>By</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentTransfers as $transfer): ?>
                        <tr>
                            <td class="text-nowrap small"><?= nice_date($transfer['created_at'], true) ?></td>
                            <td><?= esc($transfer['product_name']) ?><br><small class="text-body-secondary"><?= esc($transfer['batch_no']) ?></small></td>
                            <td class="small"><?= esc($transfer['source_branch']) ?><br><i class="bi bi-arrow-down-right text-body-secondary"></i> <?= esc($transfer['destination_branch']) ?></td>
                            <td class="text-end"><?= (int) $transfer['qty'] ?></td>
                            <td class="small"><?= esc($transfer['user_name'] ?? '') ?></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if (! $recentTransfers): ?>
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">No stock transfers yet.</td></tr>
                    <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
    const batch = document.getElementById('batch_id');
    const qty = document.getElementById('qty');
    const available = document.getElementById('availableQty');
    if (!batch || !qty || !available) return;

    function updateAvailable() {
        const selected = batch.selectedOptions[0];
        const maximum = selected?.dataset.qty || '';
        qty.max = maximum;
        available.textContent = maximum ? `Available in this batch: ${maximum}` : '';
    }

    batch.addEventListener('change', updateAvailable);
    updateAvailable();
})();
</script>
<?= $this->endSection() ?>
