<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <div>
        <h1 class="page-title mb-1">Demo requests</h1>
        <p class="text-body-secondary mb-0"><?= (int) $pendingCount ?> awaiting review</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= site_url('admin') ?>"><i class="bi bi-building"></i> Pharmacies</a>
</div>

<div class="card">
    <div class="card-body">
        <form class="row g-2 mb-3" method="get">
            <div class="col-8 col-md-4">
                <select class="form-select" name="status" aria-label="Filter by status">
                    <option value="">All requests</option>
                    <?php foreach (['pending', 'approved', 'rejected'] as $option): ?>
                        <option value="<?= $option ?>" <?= $status === $option ? 'selected' : '' ?>><?= ucfirst($option) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-4 col-md-2"><button class="btn btn-outline-primary w-100"><i class="bi bi-funnel"></i> Filter</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Pharmacy and contact</th><th>Branch</th><th>Notes</th><th>Requested</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td>
                            <strong><?= esc($request['pharmacy_name']) ?></strong><br>
                            <?= esc($request['contact_name']) ?><br>
                            <a href="mailto:<?= esc($request['email'], 'attr') ?>"><?= esc($request['email']) ?></a>
                            <?php if ($request['phone']): ?><br><span class="small"><?= esc($request['phone']) ?></span><?php endif ?>
                        </td>
                        <td><?= esc($request['branch_name']) ?><br><small class="text-body-secondary"><?= esc($request['location'] ?: 'Location not provided') ?></small></td>
                        <td class="small"><?= nl2br(esc($request['message'] ?: '—')) ?></td>
                        <td class="small text-nowrap"><?= nice_date($request['created_at'], true) ?></td>
                        <td>
                            <span class="badge text-bg-<?= $request['status'] === 'pending' ? 'warning' : ($request['status'] === 'approved' ? 'success' : 'secondary') ?>"><?= ucfirst(esc($request['status'])) ?></span>
                            <?php if ($request['status'] === 'approved' && $request['credentials_sent_at']): ?>
                                <br><small class="text-body-secondary">Credentials sent</small>
                            <?php elseif ($request['status'] === 'approved'): ?>
                                <br><small class="text-danger">Credentials not sent</small>
                            <?php elseif ($request['status'] === 'pending' && empty($request['admin_notified_at'])): ?>
                                <br><small class="text-danger">Admin email not sent</small>
                            <?php endif ?>
                        </td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/demo-requests/' . $request['id'] . '/edit') ?>"><i class="bi bi-pencil"></i> Edit</a>
                            <?php if ($request['status'] === 'pending'): ?>
                                <form class="d-inline" method="post" action="<?= site_url('admin/demo-requests/' . $request['id'] . '/notify') ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-primary" type="submit"><?= empty($request['admin_notified_at']) ? 'Notify admins' : 'Resend notification' ?></button>
                                </form>
                                <form class="d-inline" method="post" action="<?= site_url('admin/demo-requests/' . $request['id'] . '/approve') ?>" data-confirm="Approve this request and create a 7-day pharmacy demo?">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-check-lg"></i> Approve</button>
                                </form>
                                <form class="d-inline" method="post" action="<?= site_url('admin/demo-requests/' . $request['id'] . '/reject') ?>" data-confirm="Reject this demo request?">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
                                </form>
                            <?php elseif ($request['status'] === 'approved'): ?>
                                <?php if ($request['tenant_uuid']): ?><a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/tenants/' . $request['tenant_uuid']) ?>">Pharmacy</a><?php endif ?>
                                <form class="d-inline" method="post" action="<?= site_url('admin/demo-requests/' . $request['id'] . '/resend') ?>" data-confirm="Reset the owner's password and send a new temporary password by email?">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Reset password &amp; resend</button>
                                </form>
                            <?php else: ?>
                                —
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if ($requests === []): ?>
                    <tr><td colspan="6" class="text-center text-body-secondary py-4">No demo requests found.</td></tr>
                <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
