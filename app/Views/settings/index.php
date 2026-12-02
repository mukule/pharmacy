<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="card">
    <div class="card-header"><h5 class="mb-0">Pharmacy settings</h5></div>
    <div class="card-body">
        <form method="post" action="<?= site_url('settings') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="email">Email</label>
                    <input id="email" name="email" type="email" class="form-control" value="<?= esc(old('email', $tenant['email'])) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="phone">Phone</label>
                    <input id="phone" name="phone" class="form-control" value="<?= esc(old('phone', $tenant['phone'])) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="kra_pin">Shop PIN (KRA PIN)</label>
                    <input id="kra_pin" name="kra_pin" class="form-control" value="<?= esc(old('kra_pin', $tenant['kra_pin'])) ?>">
                    <div class="form-text">Optional. Branch code and location are printed when available.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="address">Shop address / location</label>
                    <textarea id="address" name="address" class="form-control"><?= esc(old('address', $tenant['address'])) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="ppb_license_no">PPB license number</label>
                    <input id="ppb_license_no" name="ppb_license_no" class="form-control" value="<?= esc(old('ppb_license_no', $tenant['ppb_license_no'])) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="receipt_name">Shop name on receipt</label>
                    <input id="receipt_name" name="receipt_name" maxlength="150" class="form-control" value="<?= esc(old('receipt_name', $tenant['receipt_name'] ?? '')) ?>" placeholder="<?= esc($tenant['name']) ?>">
                    <div class="form-text">Leave blank to use the pharmacy account name.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="receipt_payment_details">Payment details printed on receipt</label>
                    <textarea id="receipt_payment_details" name="receipt_payment_details" class="form-control" rows="2" maxlength="500" placeholder="e.g. M-Pesa Till: 123456"><?= esc(old('receipt_payment_details', $tenant['receipt_payment_details'] ?? '')) ?></textarea>
                    <div class="form-text">Optional payment instructions, till or paybill details.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="expiry_critical_days">Critical expiry days</label>
                    <input id="expiry_critical_days" name="expiry_critical_days" type="number" min="0" class="form-control" value="<?= (int) $tenant['expiry_critical_days'] ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="expiry_warning_days">Warning expiry days</label>
                    <input id="expiry_warning_days" name="expiry_warning_days" type="number" min="0" class="form-control" value="<?= (int) $tenant['expiry_warning_days'] ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="expiry_watch_days">Watch expiry days</label>
                    <input id="expiry_watch_days" name="expiry_watch_days" type="number" min="0" class="form-control" value="<?= (int) $tenant['expiry_watch_days'] ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="receipt_footer">Receipt footer</label>
                    <input id="receipt_footer" name="receipt_footer" maxlength="255" class="form-control" value="<?= esc(old('receipt_footer', $tenant['receipt_footer'])) ?>">
                </div>
            </div>
            <button class="btn btn-brand mt-3">Save settings</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
