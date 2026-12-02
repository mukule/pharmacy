<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $isNew = $tenant === null; $t = $tenant ?? []; ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title"><?= $isNew ? 'New pharmacy' : 'Edit ' . esc($t['name']) ?></h1>
    <a href="<?= site_url($isNew ? 'admin' : 'admin/tenants/' . $t['uuid']) ?>" class="btn btn-outline-secondary">Cancel</a>
</div>

<form method="post" action="<?= site_url($isNew ? 'admin/tenants' : 'admin/tenants/' . $t['uuid']) ?>">
    <?= csrf_field() ?>
    <div class="card mb-3">
        <div class="card-header bg-body fw-semibold">Pharmacy</div>
        <div class="card-body row g-3">
            <div class="col-md-8">
                <label class="form-label" for="name">Business name *</label>
                <input class="form-control" id="name" name="name" value="<?= esc(old('name', $t['name'] ?? '')) ?>" required maxlength="150">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="slug">Short name (slug)</label>
                <input class="form-control" id="slug" name="slug" value="<?= esc(old('slug', $t['slug'] ?? '')) ?>" maxlength="80" <?= $isNew ? '' : 'required' ?> placeholder="auto from name">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="phone">Phone</label>
                <input class="form-control" id="phone" name="phone" type="tel" value="<?= esc(old('phone', $t['phone'] ?? '')) ?>" maxlength="30">
            </div>
            <div class="col-md-8">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" name="email" type="email" value="<?= esc(old('email', $t['email'] ?? '')) ?>" maxlength="150">
            </div>
            <div class="col-12">
                <label class="form-label" for="address">Address</label>
                <input class="form-control" id="address" name="address" value="<?= esc(old('address', $t['address'] ?? '')) ?>" maxlength="255">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="kra_pin">KRA PIN</label>
                <input class="form-control text-uppercase" id="kra_pin" name="kra_pin" value="<?= esc(old('kra_pin', $t['kra_pin'] ?? '')) ?>" maxlength="20">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="ppb_license_no">PPB licence no.</label>
                <input class="form-control" id="ppb_license_no" name="ppb_license_no" value="<?= esc(old('ppb_license_no', $t['ppb_license_no'] ?? '')) ?>" maxlength="50">
            </div>
        </div>
    </div>

    <?php if ($isNew): ?>
        <div class="row g-3 mb-3">
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header bg-body fw-semibold">First branch</div>
                    <div class="card-body row g-3">
                        <div class="col-8">
                            <label class="form-label" for="branch_name">Branch name *</label>
                            <input class="form-control" id="branch_name" name="branch_name" value="<?= esc(old('branch_name', 'Main Branch')) ?>" required maxlength="120">
                        </div>
                        <div class="col-4">
                            <label class="form-label" for="branch_code">Code *</label>
                            <input class="form-control text-uppercase" id="branch_code" name="branch_code" value="<?= esc(old('branch_code', 'MAIN')) ?>" required maxlength="10" pattern="[A-Za-z0-9]+">
                        </div>
                        <div class="col-12 form-text mt-1">The code prefixes receipt numbers, e.g. MAIN-000001.</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header bg-body fw-semibold">Owner account</div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="owner_name">Full name *</label>
                            <input class="form-control" id="owner_name" name="owner_name" value="<?= esc(old('owner_name')) ?>" required maxlength="120">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="owner_phone">Phone</label>
                            <input class="form-control" id="owner_phone" name="owner_phone" type="tel" value="<?= esc(old('owner_phone')) ?>" maxlength="30">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="owner_email">Login email *</label>
                            <input class="form-control" id="owner_email" name="owner_email" type="email" value="<?= esc(old('owner_email')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="owner_password">Temporary password *</label>
                            <input class="form-control" id="owner_password" name="owner_password" type="password" minlength="8" required autocomplete="new-password">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif ?>

    <button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= $isNew ? 'Create pharmacy' : 'Save changes' ?></button>
</form>
<?= $this->endSection() ?>
