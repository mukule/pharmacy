<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setAutoRoute(false);

// Auth (Shield): login, logout, magic-link login (password reset). Registration is disabled.
service('auth')->routes($routes, ['except' => ['register', 'login']]);
$routes->get('login', 'Auth\LoginController::loginView', ['as' => 'login']);
$routes->post('login', 'Auth\LoginController::loginAction');

$routes->get('/', 'Home::index', ['filter' => 'session']);
$routes->get('offline', 'Home::offline');
$routes->get('demo', 'DemoRequests::index');
$routes->post('demo', 'DemoRequests::submit', ['filter' => 'auth-rates']);

// --------------------------------------------------------------------
// Super admin (system owner)
// --------------------------------------------------------------------
$routes->group('admin', ['filter' => ['session', 'group:superadmin'], 'namespace' => 'App\Controllers\Admin'], static function (RouteCollection $routes) {
    $routes->get('', 'Tenants::index');
    $routes->get('demo-requests', 'DemoRequests::index');
    $routes->get('demo-requests/(:num)/edit', 'DemoRequests::edit/$1');
    $routes->post('demo-requests/(:num)', 'DemoRequests::update/$1');
    $routes->post('demo-requests/(:num)/password', 'DemoRequests::updatePassword/$1');
    $routes->post('demo-requests/(:num)/notify', 'DemoRequests::notify/$1');
    $routes->post('demo-requests/(:num)/approve', 'DemoRequests::approve/$1');
    $routes->post('demo-requests/(:num)/reject', 'DemoRequests::reject/$1');
    $routes->post('demo-requests/(:num)/resend', 'DemoRequests::resend/$1');
    $routes->get('tenants/new', 'Tenants::new');
    $routes->post('tenants', 'Tenants::create');
    $routes->get('tenants/(:segment)', 'Tenants::show/$1');
    $routes->get('tenants/(:segment)/edit', 'Tenants::edit/$1');
    $routes->post('tenants/(:segment)', 'Tenants::update/$1');
    $routes->post('tenants/(:segment)/status', 'Tenants::toggleStatus/$1');
});

// --------------------------------------------------------------------
// Pharmacy (tenant) area: every route is session + tenant scoped,
// and each action has its own permission filter.
// --------------------------------------------------------------------
$routes->group('', ['filter' => ['session', 'tenant']], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Dashboard::index');
    $routes->post('branch/switch', 'Branches::switchBranch', ['filter' => 'permission:branches.manage']);

    $routes->get('account', 'Account::index');
    $routes->post('account/password', 'Account::password');

    // Products
    $routes->get('products', 'Products::index', ['filter' => 'permission:products.view']);
    $routes->get('products/new', 'Products::new', ['filter' => 'permission:products.manage']);
    $routes->post('products', 'Products::create', ['filter' => 'permission:products.manage']);
    $routes->get('products/(:num)', 'Products::show/$1', ['filter' => 'permission:products.view']);
    $routes->get('products/(:num)/edit', 'Products::edit/$1', ['filter' => 'permission:products.manage']);
    $routes->post('products/(:num)', 'Products::update/$1', ['filter' => 'permission:products.manage']);

    // Suppliers
    $routes->get('suppliers', 'Suppliers::index', ['filter' => 'permission:suppliers.manage']);
    $routes->get('suppliers/new', 'Suppliers::new', ['filter' => 'permission:suppliers.manage']);
    $routes->post('suppliers', 'Suppliers::create', ['filter' => 'permission:suppliers.manage']);
    $routes->get('suppliers/(:num)/edit', 'Suppliers::edit/$1', ['filter' => 'permission:suppliers.manage']);
    $routes->post('suppliers/(:num)', 'Suppliers::update/$1', ['filter' => 'permission:suppliers.manage']);

    // Stock
    $routes->get('stock', 'Stock::index', ['filter' => 'permission:products.view']);
    $routes->get('stock/expiry', 'Stock::expiry', ['filter' => 'permission:products.view']);
    $routes->get('stock/receive', 'Stock::receive', ['filter' => 'permission:stock.receive']);
    $routes->post('stock/receive', 'Stock::saveReceive', ['filter' => 'permission:stock.receive']);
    $routes->get('stock/transfer', 'Stock::transfer', ['filter' => 'permission:stock.transfer']);
    $routes->post('stock/transfer', 'Stock::saveTransfer', ['filter' => 'permission:stock.transfer']);
    $routes->get('stock/batches/(:num)/adjust', 'Stock::adjust/$1', ['filter' => 'permission:stock.adjust']);
    $routes->post('stock/batches/(:num)/adjust', 'Stock::saveAdjust/$1', ['filter' => 'permission:stock.adjust']);
    $routes->get('stock/movements', 'Stock::movements', ['filter' => 'permission:reports.view']);

    // Point of sale and sales
    $routes->get('pos', 'Pos::index', ['filter' => 'permission:sales.create']);
    $routes->get('pos/search', 'Pos::search', ['filter' => 'permission:sales.create']);
    $routes->post('pos/checkout', 'Pos::checkout', ['filter' => 'permission:sales.create']);
    $routes->get('sales', 'Sales::index');
    $routes->get('sales/(:num)', 'Sales::show/$1');
    $routes->get('sales/(:num)/receipt', 'Sales::receipt/$1');
    $routes->post('sales/(:num)/void', 'Sales::void/$1', ['filter' => 'permission:sales.void']);

    // Reports
    $routes->get('reports', 'Reports::index', ['filter' => 'permission:reports.view']);
    $routes->get('reports/(:segment)', 'Reports::show/$1', ['filter' => 'permission:reports.view']);

    // Owner administration
    $routes->get('settings', 'Settings::index', ['filter' => 'permission:tenant.settings']);
    $routes->post('settings', 'Settings::update', ['filter' => 'permission:tenant.settings']);
    $routes->get('branches', 'Branches::index', ['filter' => 'permission:branches.manage']);
    $routes->get('branches/new', 'Branches::new', ['filter' => 'permission:branches.manage']);
    $routes->post('branches', 'Branches::create', ['filter' => 'permission:branches.manage']);
    $routes->get('branches/(:num)/edit', 'Branches::edit/$1', ['filter' => 'permission:branches.manage']);
    $routes->post('branches/(:num)', 'Branches::update/$1', ['filter' => 'permission:branches.manage']);
    $routes->get('staff', 'Staff::index', ['filter' => 'permission:staff.manage']);
    $routes->get('staff/new', 'Staff::new', ['filter' => 'permission:staff.manage']);
    $routes->post('staff', 'Staff::create', ['filter' => 'permission:staff.manage']);
    $routes->get('staff/(:num)/edit', 'Staff::edit/$1', ['filter' => 'permission:staff.manage']);
    $routes->post('staff/(:num)', 'Staff::update/$1', ['filter' => 'permission:staff.manage']);
});

// --------------------------------------------------------------------
// JSON API v1 (for the Android app / integrations). Bearer token auth.
// --------------------------------------------------------------------
$routes->post('api/v1/auth/token', 'Api\V1\Auth::token');
$routes->post('api/v1/auth/print-token', 'Api\V1\Auth::printToken');
$routes->group('api/v1', ['filter' => ['tokens:api', 'tenant'], 'namespace' => 'App\Controllers\Api\V1'], static function (RouteCollection $routes) {
    $routes->delete('auth/token', 'Auth::revoke');
    $routes->get('me', 'Auth::me');
    $routes->get('products', 'Products::index');
    $routes->get('products/(:num)', 'Products::show/$1');
    $routes->get('products/(:num)/batches', 'Products::batches/$1');
    $routes->post('stock-in', 'Stock::receive');
    $routes->post('sales', 'Sales::create');
    $routes->get('sales/(:num)', 'Sales::show/$1');
});
$routes->group('api/v1', ['filter' => ['tokens:print-jobs', 'tenant'], 'namespace' => 'App\Controllers\Api\V1'], static function (RouteCollection $routes) {
    $routes->get('print-jobs', 'PrintJobs::index');
    $routes->post('print-jobs/(:num)/complete', 'PrintJobs::markComplete/$1');
    $routes->post('print-jobs/(:num)/fail', 'PrintJobs::markFail/$1');
    $routes->delete('auth/print-token', 'Auth::revoke');
});
