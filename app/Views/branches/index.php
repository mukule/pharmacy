<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <h1 class="page-title">Branches</h1>
    <a href="<?= site_url('branches/new') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New branch</a>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Branch</th><th>Code</th><th class="d-none d-md-table-cell">Location</th><th class="d-none d-md-table-cell">Phone</th><th class="text-center">Staff</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($branches as $b): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($b['name']) ?></td>
                    <td><span class="badge text-bg-light"><?= esc($b['code']) ?></span></td>
                    <td class="d-none d-md-table-cell"><?= esc($b['location'] ?? '') ?></td>
                    <td class="d-none d-md-table-cell"><?= esc($b['phone'] ?? '') ?></td>
                    <td class="text-center"><?= (int) $b['staff_count'] ?></td>
                    <td><span class="badge text-bg-<?= $b['is_active'] ? 'success' : 'secondary' ?>"><?= $b['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td class="text-end"><a href="<?= site_url('branches/' . $b['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
