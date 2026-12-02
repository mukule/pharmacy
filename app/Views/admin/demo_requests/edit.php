<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <div>
        <h1 class="page-title mb-1">Edit demo account</h1>
        <p class="text-body-secondary mb-0"><?= esc($request['pharmacy_name']) ?> · <?= ucfirst(esc($request['status'])) ?></p>
    </div>
    <a href="<?= site_url('admin/demo-requests') ?>" class="btn btn-outline-secondary">Back to demo requests</a>
</div>

<?php if ($request['status'] === 'approved'): ?>
    <div class="alert alert-info">Changing the email updates the owner's sign-in email as well as the pharmacy and demo request records. Set a password below, or use “Reset password &amp; resend” from the demo requests list to email a new temporary password.</div>
<?php endif ?>

<form method="post" action="<?= site_url('admin/demo-requests/' . $request['id']) ?>">
    <?= csrf_field() ?>
    <div class="card mb-3">
        <div class="card-header bg-body fw-semibold">Pharmacy and owner</div>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label" for="pharmacy_name">Pharmacy name *</label>
                <input class="form-control" id="pharmacy_name" name="pharmacy_name" value="<?= esc(old('pharmacy_name', $request['pharmacy_name'])) ?>" required maxlength="150">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="contact_name">Owner/contact name *</label>
                <input class="form-control" id="contact_name" name="contact_name" value="<?= esc(old('contact_name', $request['contact_name'])) ?>" required maxlength="120">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="email">Owner login email *</label>
                <input class="form-control" id="email" name="email" type="email" value="<?= esc(old('email', $request['email'])) ?>" required maxlength="150">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="phone">Phone</label>
                <input class="form-control" id="phone" name="phone" type="tel" value="<?= esc(old('phone', $request['phone'] ?? '')) ?>" maxlength="30">
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-body fw-semibold">First branch</div>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label" for="branch_name">Branch name *</label>
                <input class="form-control" id="branch_name" name="branch_name" value="<?= esc(old('branch_name', $request['branch_name'])) ?>" required maxlength="120">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="location">Location</label>
                <input class="form-control" id="location" name="location" value="<?= esc(old('location', $request['location'] ?? '')) ?>" maxlength="255">
            </div>
            <div class="col-12">
                <label class="form-label" for="message">Request notes</label>
                <textarea class="form-control" id="message" name="message" rows="3" maxlength="1000"><?= esc(old('message', $request['message'] ?? '')) ?></textarea>
            </div>
        </div>
    </div>

    <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Save details</button>
</form>

<?php if ($request['status'] === 'approved'): ?>
    <form method="post" action="<?= site_url('admin/demo-requests/' . $request['id'] . '/password') ?>" class="mt-4" autocomplete="off">
        <?= csrf_field() ?>
        <div class="card">
            <div class="card-header bg-body fw-semibold">Set demo account password</div>
            <div class="card-body row g-3">
                <p class="col-12 text-body-secondary mb-0">The new password takes effect immediately and is not emailed.</p>
                <div class="col-md-6">
                    <label class="form-label" for="password">New password</label>
                    <div class="input-group">
                        <input class="form-control" id="password" name="password" type="password" autocomplete="off" required minlength="8" maxlength="255">
                        <button class="btn btn-outline-secondary" type="button" data-password-toggle="password" aria-label="Show password" aria-controls="password" aria-pressed="false" title="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirm">Confirm new password</label>
                    <div class="input-group">
                        <input class="form-control" id="password_confirm" name="password_confirm" type="password" autocomplete="off" required minlength="8" maxlength="255">
                        <button class="btn btn-outline-secondary" type="button" data-password-toggle="password_confirm" aria-label="Show password" aria-controls="password_confirm" aria-pressed="false" title="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-body">
                <button class="btn btn-outline-primary" type="submit"><i class="bi bi-key"></i> Update password</button>
            </div>
        </div>
    </form>
<?php endif ?>
<?= $this->endSection() ?>
