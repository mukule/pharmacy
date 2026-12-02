<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <div>
        <a href="<?= site_url('admin') ?>" class="small"><i class="bi bi-arrow-left"></i> All pharmacies</a>
        <h1 class="page-title"><?= esc($tenant['name']) ?>
            <span class="badge fs-6 text-bg-<?= $tenant['status'] === 'active' ? 'success' : 'secondary' ?>"><?= ucfirst(esc($tenant['status'])) ?></span>
            <?php if (! empty($tenant['trial_ends_at'])): ?><span class="badge fs-6 text-bg-info">Demo</span><?php endif ?>
        </h1>
    </div>
    <div class="d-flex gap-2">
        <?php if ($demoRequestId): ?><a href="<?= site_url('admin/demo-requests/' . $demoRequestId . '/edit') ?>" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Edit demo details</a><?php endif ?>
        <a href="<?= site_url('admin/tenants/' . $tenant['uuid'] . '/edit') ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Edit</a>
        <form method="post" action="<?= site_url('admin/tenants/' . $tenant['uuid'] . '/status') ?>">
            <?= csrf_field() ?>
            <?php if ($tenant['status'] === 'active'): ?>
                <button class="btn btn-outline-danger" data-confirm="Suspend <?= esc($tenant['name'], 'attr') ?>? All its staff will be signed out and blocked."><i class="bi bi-pause-circle"></i> Suspend</button>
            <?php else: ?>
                <button class="btn btn-success"><i class="bi bi-play-circle"></i> Reactivate</button>
            <?php endif ?>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card stat-card h-100"><div class="card-body"><div class="stat-label">Sales (30 days)</div><div class="stat-value"><?= money($stats['sales_total']) ?></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card h-100"><div class="card-body"><div class="stat-label">Transactions (30 days)</div><div class="stat-value"><?= (int) $stats['sales_count'] ?></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card h-100"><div class="card-body"><div class="stat-label">Products</div><div class="stat-value"><?= (int) $stats['products'] ?></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card h-100"><div class="card-body"><div class="stat-label">Last sale</div><div class="stat-value fs-6 pt-2"><?= $stats['last_sale'] ? nice_date($stats['last_sale'], true) : '—' ?></div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6">Details</h2>
            <dl class="row small mb-0">
                <dt class="col-5">Slug</dt><dd class="col-7"><?= esc($tenant['slug']) ?></dd>
                <dt class="col-5">Phone</dt><dd class="col-7"><?= esc($tenant['phone'] ?? '—') ?></dd>
                <dt class="col-5">Email</dt><dd class="col-7 text-break"><?= esc($tenant['email'] ?? '—') ?></dd>
                <dt class="col-5">Address</dt><dd class="col-7"><?= esc($tenant['address'] ?? '—') ?></dd>
                <dt class="col-5">KRA PIN</dt><dd class="col-7"><?= esc($tenant['kra_pin'] ?? '—') ?></dd>
                <dt class="col-5">PPB licence</dt><dd class="col-7"><?= esc($tenant['ppb_license_no'] ?? '—') ?></dd>
                <dt class="col-5">Created</dt><dd class="col-7"><?= nice_date($tenant['created_at']) ?></dd>
                <?php if ($tenant['trial_ends_at']): ?><dt class="col-5">Demo ends</dt><dd class="col-7"><?= nice_date($tenant['trial_ends_at'], true) ?></dd><?php endif ?>
            </dl>
            <h2 class="h6 mt-3">Branches</h2>
            <ul class="list-unstyled small mb-0">
                <?php foreach ($branches as $b): ?>
                    <li><span class="badge text-bg-light"><?= esc($b['code']) ?></span> <?= esc($b['name']) ?> <?= $b['is_active'] ? '' : '<span class="text-body-secondary">(inactive)</span>' ?></li>
                <?php endforeach ?>
            </ul>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6">Staff</h2>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Name</th><th>Role</th><th>Branch</th><th class="d-none d-md-table-cell">Last active</th></tr></thead>
                    <tbody>
                    <?php foreach ($staff as $s): ?>
                        <tr class="<?= $s['is_active'] ? '' : 'text-body-secondary' ?>">
                            <td><?= esc($s['full_name']) ?><br><small><?= esc($s['email'] ?? '') ?></small></td>
                            <td><?= role_label($s['role']) ?><?= $s['is_active'] ? '' : ' (inactive)' ?></td>
                            <td><?= esc($s['branch_name'] ?? 'All branches') ?></td>
                            <td class="d-none d-md-table-cell small"><?= $s['last_active'] ? nice_date($s['last_active'], true) : 'Never' ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
<?= $this->endSection() ?>
