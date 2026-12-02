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
    <div class="alert alert-info">Changing the email updates the owner's sign-in email as well as the pharmacy and demo request records. If credentials were already sent, use “Reset password &amp; resend” from the demo requests list to send new access details.</div>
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
<?= $this->endSection() ?>
