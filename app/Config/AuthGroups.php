<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

/**
 * Roles (section 4 of the project document).
 *
 * staff_profiles.role mirrors the Shield group for tenant users; StaffService keeps
 * them in sync. Route filters (`permission:...`) enforce these on every action.
 */
class AuthGroups extends ShieldAuthGroups
{
    public string $defaultGroup = 'cashier';

    public array $groups = [
        'superadmin' => ['title' => 'Super Admin', 'description' => 'System owner: manages pharmacies (tenants).'],
        'owner'      => ['title' => 'Owner', 'description' => 'Everything within their pharmacy.'],
        'manager'    => ['title' => 'Manager', 'description' => 'Products, stock-in, transfers, adjustments and reports for their branch.'],
        'cashier'    => ['title' => 'Cashier', 'description' => 'Sells, views stock, sees own daily sales.'],
    ];

    public array $permissions = [
        'admin.tenants'     => 'Create, edit and suspend pharmacies',
        'tenant.settings'   => 'Edit pharmacy settings',
        'branches.manage'   => 'Manage branches',
        'staff.manage'      => 'Manage staff and roles',
        'products.view'     => 'View products and stock levels',
        'products.manage'   => 'Add and edit products and prices',
        'suppliers.manage'  => 'Manage suppliers',
        'stock.receive'     => 'Receive stock (create batches)',
        'stock.transfer'    => 'Transfer stock between branches',
        'stock.adjust'      => 'Adjust stock counts',
        'stock.writeoff'    => 'Write off expired or damaged stock',
        'sales.create'      => 'Make sales at the point of sale',
        'sales.viewall'     => 'View all sales in the branch',
        'sales.void'        => 'Void a completed sale',
        'reports.view'      => 'View and export reports',
        'dashboard.full'    => 'See branch-wide dashboard figures',
    ];

    public array $matrix = [
        'superadmin' => ['admin.*'],
        'owner'      => [
            'tenant.settings', 'branches.manage', 'staff.manage', 'products.*', 'suppliers.manage',
            'stock.*', 'sales.*', 'reports.view', 'dashboard.full',
        ],
        'manager' => [
            'products.*', 'suppliers.manage', 'stock.receive', 'stock.transfer', 'stock.adjust',
            'sales.*', 'reports.view', 'dashboard.full',
        ],
        'cashier' => ['products.view', 'sales.create'],
    ];
}
