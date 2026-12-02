<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title">Staff</h1>
    <a href="<?= site_url('staff/new') ?>" class="btn btn-primary"><i class="bi bi-person-plus"></i> Add staff</a>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Name</th><th>Role</th><th>Branch</th><th class="d-none d-md-table-cell">Phone</th><th class="d-none d-lg-table-cell">Last active</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php $roleBadge = ['owner' => 'primary', 'manager' => 'info', 'cashier' => 'secondary']; ?>
            <?php foreach ($staff as $s): ?>
                <tr class="<?= $s['is_active'] ? '' : 'text-body-secondary' ?>">
                    <td><span class="fw-semibold"><?= esc($s['full_name']) ?></span><br><small class="text-body-secondary"><?= esc($s['email'] ?? '') ?></small></td>
                    <td><span class="badge text-bg-<?= $roleBadge[$s['role']] ?? 'secondary' ?>"><?= role_label($s['role']) ?></span></td>
                    <td><?= esc($s['branch_name'] ?? 'All branches') ?></td>
                    <td class="d-none d-md-table-cell"><?= esc($s['phone'] ?? '') ?></td>
                    <td class="d-none d-lg-table-cell small"><?= $s['last_active'] ? nice_date($s['last_active'], true) : 'Never' ?></td>
                    <td><span class="badge text-bg-<?= $s['is_active'] ? 'success' : 'secondary' ?>"><?= $s['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td class="text-end"><a href="<?= site_url('staff/' . $s['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
