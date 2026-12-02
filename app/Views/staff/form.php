<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $isNew = $profile === null; $p = $profile ?? ['role' => 'cashier', 'is_active' => 1]; ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title"><?= $isNew ? 'New staff member' : 'Edit ' . esc($p['full_name']) ?></h1>
    <a href="<?= site_url('staff') ?>" class="btn btn-outline-secondary">Cancel</a>
</div>
<div class="card" style="max-width:760px">
    <div class="card-body">
        <form method="post" action="<?= site_url($isNew ? 'staff' : 'staff/' . $p['id']) ?>" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-md-6">
                <label class="form-label" for="full_name">Full name *</label>
                <input class="form-control" id="full_name" name="full_name" value="<?= esc(old('full_name', $p['full_name'] ?? '')) ?>" required maxlength="120">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="phone">Phone</label>
                <input class="form-control" id="phone" name="phone" type="tel" value="<?= esc(old('phone', $p['phone'] ?? '')) ?>" maxlength="30">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="email">Login email<?= $isNew ? ' *' : '' ?></label>
                <?php if ($isNew): ?>
                    <input class="form-control" id="email" name="email" type="email" value="<?= esc(old('email')) ?>" required>
                <?php else: ?>
                    <input class="form-control" id="email" type="email" value="<?= esc($p['email'] ?? '') ?>" disabled>
                <?php endif ?>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="role">Role *</label>
                <select class="form-select" id="role" name="role" <?= $isSelf ? 'disabled' : '' ?> onchange="document.getElementById('branchWrap').classList.toggle('d-none', this.value === 'owner')">
                    <?php foreach ($roles as $key => $label): ?>
                        <option value="<?= $key ?>" <?= old('role', $p['role']) === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach ?>
                </select>
                <?php if ($isSelf): ?><input type="hidden" name="role" value="owner"><?php endif ?>
            </div>
            <div class="col-md-3 <?= old('role', $p['role']) === 'owner' ? 'd-none' : '' ?>" id="branchWrap">
                <label class="form-label" for="branch_id">Branch *</label>
                <select class="form-select" id="branch_id" name="branch_id">
                    <option value="">Choose…</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= (int) old('branch_id', $p['branch_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-12 small text-body-secondary">
                <strong>Owner</strong>: everything, all branches. <strong>Manager</strong>: products, stock-in, branch transfers, adjustments, voids and reports.
                <strong>Cashier</strong>: sells, views stock and their own sales.
            </div>

            <div class="col-md-6">
                <label class="form-label" for="password"><?= $isNew ? 'Password *' : 'New password' ?></label>
                <input class="form-control" id="password" name="password" type="password" minlength="8" autocomplete="new-password" <?= $isNew ? 'required' : '' ?>>
                <?php if (! $isNew): ?><div class="form-text">Leave blank to keep the current password.</div><?php endif ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="password_confirm">Confirm password</label>
                <input class="form-control" id="password_confirm" name="password_confirm" type="password" minlength="8" autocomplete="new-password" <?= $isNew ? 'required' : '' ?>>
            </div>

            <?php if (! $isNew): ?>
                <div class="col-12 form-check form-switch ms-2">
                    <?php if ($isSelf): ?>
                        <input type="hidden" name="is_active" value="1">
                        <input class="form-check-input" type="checkbox" checked disabled id="is_active">
                    <?php else: ?>
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" <?= old('is_active', $p['is_active']) ? 'checked' : '' ?>>
                    <?php endif ?>
                    <label class="form-check-label" for="is_active">Active (can sign in)</label>
                </div>
            <?php else: ?>
                <input type="hidden" name="is_active" value="1">
            <?php endif ?>

            <div class="col-12"><button class="btn btn-primary"><i class="bi bi-check-lg"></i> Save</button></div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
