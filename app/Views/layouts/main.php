<?php
/**
 * Main application layout.
 * Sections: content (required), scripts (optional). Variables: $title (string), $active (nav key).
 */
$active    = $active ?? '';
$tenant    = current_tenant();
$branch    = current_branch();
$profile   = current_profile();
$isAdmin   = auth()->user()?->inGroup('superadmin');
$user      = auth()->user();
$username  = $user?->username ?: ($profile['full_name'] ?? $user?->email);
$role      = $isAdmin ? 'Super admin' : role_label($profile['role'] ?? '');
$branches  = \App\Libraries\TenantContext::meta('branches', []);

$nav = $isAdmin ? [
    ['admin', 'admin', 'building', 'Pharmacies', null],
    ['demo-requests', 'admin/demo-requests', 'inbox', 'Demo requests', null],
] : [
    ['dashboard', 'dashboard', 'speedometer2', 'Dashboard', null],
    ['pos', 'pos', 'cart3', 'Point of sale', 'sales.create'],
    ['sales', 'sales', 'receipt', 'Sales', null],
    ['stock', 'stock', 'box-seam', 'Stock', 'products.view'],
    ['expiry', 'stock/expiry', 'hourglass-split', 'Expiry', 'products.view'],
    ['receive', 'stock/receive', 'truck', 'Receive stock', 'stock.receive'],
    ['transfer', 'stock/transfer', 'arrow-left-right', 'Transfer stock', 'stock.transfer'],
    ['products', 'products', 'capsule', 'Products', 'products.view'],
    ['suppliers', 'suppliers', 'people', 'Suppliers', 'suppliers.manage'],
    ['reports', 'reports', 'bar-chart-line', 'Reports', 'reports.view'],
    ['staff', 'staff', 'person-badge', 'Staff', 'staff.manage'],
    ['branches', 'branches', 'shop', 'Branches', 'branches.manage'],
    ['settings', 'settings', 'gear', 'Settings', 'tenant.settings'],
];
$nav = array_filter($nav, static fn ($n) => $n[4] === null || can($n[4]));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0F172A">
    <meta name="csrf-name" content="<?= csrf_token() ?>">
    <meta name="csrf-hash" content="<?= csrf_hash() ?>">
    <title><?= esc($title ?? 'MyHesabu Pharmacy') ?> · MyHesabu Pharmacy</title>
    <link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>">
    <link rel="icon" href="<?= base_url('favicon.ico') ?>?v=<?= filemtime(FCPATH . 'favicon.ico') ?>" type="image/x-icon">
    <link rel="icon" href="<?= base_url('assets/img/myhesabu-favicon.svg') ?>?v=<?= filemtime(FCPATH . 'assets/img/myhesabu-favicon.svg') ?>" type="image/svg+xml">
    <link rel="apple-touch-icon" href="<?= base_url('assets/icons/myhesabu-icon-192.png') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/app.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-light bg-white sticky-top border-bottom shadow-sm">
    <div class="container-fluid">
        <button class="btn btn-link text-dark d-lg-none p-0 me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Menu">
            <i class="bi bi-list fs-3"></i>
        </button>
        <a class="navbar-brand me-auto me-lg-0" href="<?= site_url('/') ?>" aria-label="MyHesabu Pharmacy">
            <span class="brand-lockup">
                <img class="brand-mark" src="<?= base_url('assets/img/myhesabu-favicon.svg') ?>" alt="">
                <span class="brand-type">
                    <span class="brand-name">myhesabu</span>
                    <span class="brand-product">pharmacy</span>
                </span>
            </span>
        </a>
        <button id="sidebar-toggle" class="btn btn-outline-secondary d-none d-lg-inline-flex ms-2 me-auto" type="button" aria-controls="sidebar" aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar">
            <i class="bi bi-layout-sidebar"></i>
        </button>

        <?php if (! $isAdmin && $tenant): ?>
            <?php if (count($branches) > 1 && can('branches.manage')): ?>
                <form method="post" action="<?= site_url('branch/switch') ?>" class="me-2 d-none d-sm-block">
                    <?= csrf_field() ?>
                    <select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Active branch">
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= $b['id'] ?>" <?= (int) $b['id'] === (int) ($branch['id'] ?? 0) ? 'selected' : '' ?>><?= esc($b['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </form>
            <?php else: ?>
                <span class="text-body-secondary small me-3 d-none d-sm-inline"><i class="bi bi-shop"></i> <?= esc($branch['name'] ?? '') ?></span>
            <?php endif ?>
        <?php endif ?>

        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle"></i>
                <span class="d-none d-md-inline"><?= esc($username ?? '') ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <?php if ($tenant): ?>
                    <li><h6 class="dropdown-header"><?= esc($tenant['name']) ?><br><small><?= role_label($profile['role'] ?? '') ?></small></h6></li>
                    <li><a class="dropdown-item" href="<?= site_url('account') ?>"><i class="bi bi-key"></i> My account</a></li>
                <?php endif ?>
                <li><a class="dropdown-item" href="<?= site_url('logout') ?>"><i class="bi bi-box-arrow-right"></i> Log out</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="d-flex">
    <aside class="offcanvas-lg offcanvas-start sidebar border-end bg-body" tabindex="-1" id="sidebar">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title"><?= esc($tenant['name'] ?? 'MyHesabu Pharmacy') ?></h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar"></button>
        </div>
        <div class="offcanvas-body flex-column p-2">
            <?php if (! $isAdmin && count($branches) > 1 && can('branches.manage')): ?>
                <form method="post" action="<?= site_url('branch/switch') ?>" class="d-sm-none mb-2">
                    <?= csrf_field() ?>
                    <select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= $b['id'] ?>" <?= (int) $b['id'] === (int) ($branch['id'] ?? 0) ? 'selected' : '' ?>><?= esc($b['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </form>
            <?php endif ?>
            <nav class="nav nav-pills flex-column w-100">
                <?php foreach ($nav as [$key, $url, $icon, $label]): ?>
                    <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="<?= site_url($url) ?>" title="<?= esc($label) ?>">
                        <i class="bi bi-<?= $icon ?> me-2"></i><span class="nav-label"><?= esc($label) ?></span>
                    </a>
                <?php endforeach ?>
            </nav>
            <div class="sidebar-profile d-flex align-items-center gap-2 mx-2 mt-auto p-2 rounded-3">
                <i class="bi bi-person-badge fs-5"></i>
                <div class="sidebar-profile-text">
                    <div class="sidebar-profile-name"><?= esc($username ?? '') ?></div>
                    <div class="small text-body-secondary"><?= esc($role) ?></div>
                </div>
            </div>
        </div>
    </aside>

    <main class="flex-grow-1 p-3 p-lg-4 main-content">
        <div class="page-content">
            <?= view('partials/flash') ?>
            <?= $this->renderSection('content') ?>
        </div>
        <footer class="content-footer small text-body-secondary">
            <span>© <?= date('Y') ?> MyHesabu</span>
            <span aria-hidden="true"> · </span>
            <span>A <a href="https://myhesabu.co.ke" target="_blank" rel="noopener">myhesabu.co.ke</a> product</span>
        </footer>
    </main>
</div>

<?php if (! $isAdmin): ?>
<nav class="bottom-nav d-lg-none">
    <a href="<?= site_url('dashboard') ?>" class="<?= $active === 'dashboard' ? 'active' : '' ?>"><i class="bi bi-speedometer2"></i><span>Home</span></a>
    <?php if (can('sales.create')): ?><a href="<?= site_url('pos') ?>" class="<?= $active === 'pos' ? 'active' : '' ?>"><i class="bi bi-cart3"></i><span>Sell</span></a><?php endif ?>
    <a href="<?= site_url('stock') ?>" class="<?= $active === 'stock' ? 'active' : '' ?>"><i class="bi bi-box-seam"></i><span>Stock</span></a>
    <a href="<?= site_url('sales') ?>" class="<?= $active === 'sales' ? 'active' : '' ?>"><i class="bi bi-receipt"></i><span>Sales</span></a>
    <a href="#" data-bs-toggle="offcanvas" data-bs-target="#sidebar"><i class="bi bi-three-dots"></i><span>More</span></a>
</nav>
<?php endif ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('assets/js/app.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
