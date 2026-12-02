<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $isNew = $branch === null; $b = $branch ?? ['is_active' => 1]; ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title"><?= $isNew ? 'New branch' : 'Edit ' . esc($b['name']) ?></h1>
    <a href="<?= site_url('branches') ?>" class="btn btn-outline-secondary">Cancel</a>
</div>
<div class="card" style="max-width:720px">
    <div class="card-body">
        <form method="post" action="<?= site_url($isNew ? 'branches' : 'branches/' . $b['id']) ?>" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-8">
                <label class="form-label" for="name">Branch name *</label>
                <input class="form-control" id="name" name="name" value="<?= esc(old('name', $b['name'] ?? '')) ?>" required maxlength="120">
            </div>
            <div class="col-4">
                <label class="form-label" for="code">Code *</label>
                <input class="form-control text-uppercase" id="code" name="code" value="<?= esc(old('code', $b['code'] ?? '')) ?>" required maxlength="10" pattern="[A-Za-z0-9]+">
            </div>
            <div class="col-12 form-text mt-1">The code prefixes receipt numbers (e.g. <?= esc(($b['code'] ?? 'TOWN')) ?>-000001).</div>
            <div class="col-md-8">
                <label class="form-label" for="location">Location</label>
                <input class="form-control" id="location" name="location" value="<?= esc(old('location', $b['location'] ?? '')) ?>" maxlength="255">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="phone">Phone</label>
                <input class="form-control" id="phone" name="phone" type="tel" value="<?= esc(old('phone', $b['phone'] ?? '')) ?>" maxlength="30">
            </div>
            <div class="col-12 form-check form-switch ms-2">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" <?= old('is_active', $b['is_active']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="is_active">Active</label>
            </div>
            <div class="col-12"><button class="btn btn-primary"><i class="bi bi-check-lg"></i> Save</button></div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
