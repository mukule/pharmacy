<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title">Receive stock <small class="text-body-secondary fs-6"><?= esc(current_branch()['name'] ?? '') ?></small></h1>
    <?php if (can('products.manage')): ?>
        <a href="<?= site_url('products/new') ?>" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> New product</a>
    <?php endif ?>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <form method="post" action="<?= site_url('stock/receive') ?>" id="receiveForm">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Product *</label>
                        <div class="input-group mb-1">
                            <input type="search" class="form-control" id="productFilter" placeholder="Type to filter, or scan barcode">
                            <button type="button" class="btn btn-outline-secondary" id="scanBtn" title="Scan"><i class="bi bi-upc-scan"></i></button>
                        </div>
                        <select name="product_id" id="product_id" class="form-select" required size="6">
                            <?php $sel = (int) old('product_id', $productId); foreach ($products as $p): ?>
                                <option value="<?= $p['id'] ?>" data-barcode="<?= esc($p['barcode'] ?? '') ?>" data-price="<?= esc($p['selling_price']) ?>" data-unit="<?= esc($p['unit']) ?>" <?= $sel === (int) $p['id'] ? 'selected' : '' ?>>
                                    <?= esc($p['name']) ?><?= $p['generic_name'] ? ' (' . esc($p['generic_name']) . ')' : '' ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                        <div class="form-text" id="productInfo"></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Supplier</label>
                            <select name="supplier_id" class="form-select">
                                <option value="">— none —</option>
                                <?php $sup = old('supplier_id', $last['supplier_id'] ?? ''); foreach ($suppliers as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= (string) $sup === (string) $s['id'] ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Invoice / delivery no.</label>
                            <input name="invoice_no" class="form-control" maxlength="60" value="<?= esc(old('invoice_no', $last['invoice_no'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Batch number</label>
                            <input name="batch_no" class="form-control" maxlength="60" value="<?= esc(old('batch_no')) ?>" placeholder="Enter manually or leave blank to auto-generate">
                            <div class="form-text">Enter the supplier's number, or leave blank to generate one automatically.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Expiry date *</label>
                            <input name="expiry_date" type="date" class="form-control" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= esc(old('expiry_date')) ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Quantity * <span class="text-body-secondary" id="unitLabel"></span></label>
                            <input name="qty" type="number" min="1" step="1" class="form-control" required inputmode="numeric" value="<?= esc(old('qty')) ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Unit cost (KES) *</label>
                            <input name="cost_price" type="number" min="0" step="0.01" class="form-control" required inputmode="decimal" value="<?= esc(old('cost_price')) ?>">
                        </div>
                        <?php if (can('products.manage')): ?>
                            <div class="col-12">
                                <label class="form-label">New selling price (optional)</label>
                                <input name="new_selling_price" type="number" min="0" step="0.01" class="form-control" inputmode="decimal" value="<?= esc(old('new_selling_price')) ?>" placeholder="Leave blank to keep current price">
                            </div>
                        <?php endif ?>
                    </div>
                    <button class="btn btn-primary mt-4 w-100"><i class="bi bi-check-lg"></i> Receive batch</button>
                    <p class="small text-body-secondary mt-2 mb-0">Supplier and invoice are kept for the next line so you can enter a whole delivery quickly.</p>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Recently received</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Product</th><th>Batch</th><th>Expiry</th><th class="text-end">Qty</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><?= esc($r['product_name']) ?><div class="small text-body-secondary"><?= esc($r['supplier_name'] ?? '') ?> <?= $r['invoice_no'] ? '· ' . esc($r['invoice_no']) : '' ?></div></td>
                            <td><?= esc($r['batch_no']) ?></td>
                            <td class="text-nowrap"><?= nice_date($r['expiry_date']) ?></td>
                            <td class="text-end"><?= (int) $r['qty_received'] ?></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if (! $recent): ?><tr><td colspan="4" class="text-center text-body-secondary py-3">No deliveries yet.</td></tr><?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/native.js') ?>"></script>
<script>
(() => {
    const filter = document.getElementById('productFilter');
    const select = document.getElementById('product_id');
    const info = document.getElementById('productInfo');
    const unitLabel = document.getElementById('unitLabel');

    function showInfo() {
        const o = select.selectedOptions[0];
        if (!o) { info.textContent = ''; unitLabel.textContent = ''; return; }
        info.textContent = 'Current selling price: ' + Hesabu.money(o.dataset.price) + ' per ' + o.dataset.unit;
        unitLabel.textContent = '(' + o.dataset.unit + ')';
    }

    function applyFilter(term) {
        term = term.trim().toLowerCase();
        let firstVisible = null, exact = null;
        for (const o of select.options) {
            const hit = !term || o.text.toLowerCase().includes(term) || o.dataset.barcode === term;
            o.hidden = !hit;
            if (hit && !firstVisible) firstVisible = o;
            if (term && o.dataset.barcode === term) exact = o;
        }
        const pick = exact || firstVisible;
        if (pick && (exact || select.selectedOptions[0]?.hidden !== false)) { pick.selected = true; showInfo(); }
    }

    filter.addEventListener('input', () => applyFilter(filter.value));
    select.addEventListener('change', showInfo);
    document.getElementById('scanBtn').addEventListener('click', async () => {
        if (!window.HesabuScanner) return;
        const code = await HesabuScanner.scan();
        if (code) { filter.value = code; applyFilter(code); }
    });
    showInfo();
    if (select.selectedOptions[0]) select.selectedOptions[0].scrollIntoView({ block: 'nearest' });
})();
</script>
<?= $this->endSection() ?>
