<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title">Pharmacies</h1>
    <a href="<?= site_url('admin/tenants/new') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New pharmacy</a>
</div>

<div class="row g-3 mb-3">
    <?php foreach ([
        ['Pharmacies', $health['tenants'] . ' <small class="text-body-secondary fs-6">(' . $health['active'] . ' active)</small>', 'building'],
        ['Users active (7 days)', $health['users_active'], 'people'],
        ['Sales today (all)', $health['sales_today'] . ' <small class="text-body-secondary fs-6">' . esc(money($health['sales_value'])) . '</small>', 'receipt'],
        ['Database size', $health['db_mb'] . ' MB', 'database'],
    ] as [$label, $value, $icon]): ?>
        <div class="col-6 col-lg-3">
            <div class="card stat-card h-100"><div class="card-body">
                <div class="stat-label"><i class="bi bi-<?= $icon ?>"></i> <?= $label ?></div>
                <div class="stat-value"><?= $value ?></div>
            </div></div>
        </div>
    <?php endforeach ?>
</div>

<div class="card">
    <div class="card-body">
        <form class="row g-2 mb-3" method="get">
            <div class="col-12 col-md-6"><input type="search" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Search name, slug, email, phone"></div>
            <div class="col-8 col-md-3">
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                </select>
            </div>
            <div class="col-4 col-md-3"><button class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Filter</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Pharmacy</th><th class="d-none d-md-table-cell">Contact</th><th class="text-center">Branches</th><th class="text-center">Staff</th><th class="text-end">Sales (30 days)</th><th>Status / demo</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($tenants as $t): ?>
                    <tr>
                        <td><a href="<?= site_url('admin/tenants/' . $t['uuid']) ?>" class="fw-semibold"><?= esc($t['name']) ?></a><br><small class="text-body-secondary"><?= esc($t['slug']) ?></small></td>
                        <td class="d-none d-md-table-cell small"><?= esc($t['phone'] ?? '') ?><br><?= esc($t['email'] ?? '') ?></td>
                        <td class="text-center"><?= (int) $t['branch_count'] ?></td>
                        <td class="text-center"><?= (int) $t['staff_count'] ?></td>
                        <td class="text-end"><?= money($t['sales_30d']) ?></td>
                        <td>
                            <span class="badge text-bg-<?= $t['status'] === 'active' ? 'success' : 'secondary' ?>"><?= ucfirst(esc($t['status'])) ?></span>
                            <?php if (! empty($t['trial_ends_at'])): ?><span class="badge text-bg-info">Demo</span><?php endif ?>
                            <?php if ($t['trial_ends_at']): ?><br><small class="text-body-secondary">Demo ends <?= nice_date($t['trial_ends_at'], true) ?></small><?php endif ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('admin/tenants/' . $t['uuid'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if ($tenants === []): ?>
                    <tr><td colspan="7" class="text-center text-body-secondary py-4">No pharmacies found.</td></tr>
                <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
