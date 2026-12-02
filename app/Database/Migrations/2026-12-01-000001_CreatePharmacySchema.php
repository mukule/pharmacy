<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Core schema for Hesabu Pharmacy (multi-tenant).
 * Money: DECIMAL(12,2). Quantities: integers in the product's selling unit.
 */
class CreatePharmacySchema extends Migration
{
    private array $tableAttrs = ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];

    public function up()
    {
        $id         = ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
        $fk         = ['type' => 'INT', 'unsigned' => true];
        $fkNull     = ['type' => 'INT', 'unsigned' => true, 'null' => true];
        $money      = ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'];
        $timestamps = [
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ];

        // tenants -------------------------------------------------------
        $this->forge->addField([
            'id'                  => $id,
            'name'                => ['type' => 'VARCHAR', 'constraint' => 150],
            'slug'                => ['type' => 'VARCHAR', 'constraint' => 80],
            'email'               => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'phone'               => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'address'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'kra_pin'             => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'ppb_license_no'      => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'status'              => ['type' => 'ENUM', 'constraint' => ['active', 'suspended'], 'default' => 'active'],
            'expiry_critical_days' => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 30],
            'expiry_warning_days' => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 60],
            'expiry_watch_days'   => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 90],
            'receipt_footer'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ] + $timestamps);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('tenants', true, $this->tableAttrs);

        // branches ------------------------------------------------------
        $this->forge->addField([
            'id'          => $id,
            'tenant_id'   => $fk,
            'name'        => ['type' => 'VARCHAR', 'constraint' => 120],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 10],
            'location'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'phone'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'receipt_seq' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ] + $timestamps);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['tenant_id', 'code']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('branches', true, $this->tableAttrs);

        // staff_profiles ------------------------------------------------
        $this->forge->addField([
            'id'        => $id,
            'user_id'   => $fk,
            'tenant_id' => $fk,
            'branch_id' => $fkNull, // NULL for owners = all branches
            'role'      => ['type' => 'ENUM', 'constraint' => ['owner', 'manager', 'cashier']],
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'phone'     => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ] + $timestamps);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('user_id');
        $this->forge->addKey(['tenant_id', 'role']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'SET NULL', 'RESTRICT');
        $this->forge->createTable('staff_profiles', true, $this->tableAttrs);

        // suppliers -----------------------------------------------------
        $this->forge->addField([
            'id'             => $id,
            'tenant_id'      => $fk,
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'contact_person' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'phone'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email'          => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'address'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ] + $timestamps);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['tenant_id', 'name']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('suppliers', true, $this->tableAttrs);

        // products ------------------------------------------------------
        $this->forge->addField([
            'id'            => $id,
            'tenant_id'     => $fk,
            'name'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'generic_name'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'category'      => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'unit'          => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'piece'],
            'barcode'       => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'reorder_level' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'selling_price' => $money,
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ] + $timestamps);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['tenant_id', 'barcode']);
        $this->forge->addKey(['tenant_id', 'name']);
        $this->forge->addKey(['tenant_id', 'generic_name']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('products', true, $this->tableAttrs);

        // batches -------------------------------------------------------
        $this->forge->addField([
            'id'           => $id,
            'tenant_id'    => $fk,
            'branch_id'    => $fk,
            'product_id'   => $fk,
            'supplier_id'  => $fkNull,
            'batch_no'     => ['type' => 'VARCHAR', 'constraint' => 60],
            'invoice_no'   => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'expiry_date'  => ['type' => 'DATE'],
            'qty_received' => ['type' => 'INT', 'unsigned' => true],
            'qty_on_hand'  => ['type' => 'INT', 'unsigned' => true],
            'cost_price'   => $money, // per unit
            'received_by'  => $fkNull,
            'received_at'  => ['type' => 'DATETIME', 'null' => true],
        ] + $timestamps);
        $this->forge->addPrimaryKey('id');
        // FEFO lookup: tenant + branch + product ordered by expiry
        $this->forge->addKey(['tenant_id', 'branch_id', 'product_id', 'expiry_date']);
        $this->forge->addKey(['tenant_id', 'branch_id', 'expiry_date']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'SET NULL', 'RESTRICT');
        $this->forge->createTable('batches', true, $this->tableAttrs);

        // sales ---------------------------------------------------------
        $this->forge->addField([
            'id'              => $id,
            'tenant_id'       => $fk,
            'branch_id'       => $fk,
            'receipt_no'      => ['type' => 'VARCHAR', 'constraint' => 30],
            'subtotal'        => $money,
            'discount'        => $money,
            'total'           => $money,
            'cost_total'      => $money,
            'payment_method'  => ['type' => 'ENUM', 'constraint' => ['cash', 'mpesa', 'card', 'credit']],
            'payment_ref'     => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'amount_tendered' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'change_due'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'customer_name'   => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'customer_phone'  => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'cashier_id'      => $fk,
            'status'          => ['type' => 'ENUM', 'constraint' => ['completed', 'voided'], 'default' => 'completed'],
            'voided_by'       => $fkNull,
            'voided_at'       => ['type' => 'DATETIME', 'null' => true],
            'void_reason'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ] + $timestamps);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['tenant_id', 'receipt_no']);
        $this->forge->addKey(['tenant_id', 'branch_id', 'created_at']);
        $this->forge->addKey(['tenant_id', 'cashier_id', 'created_at']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('sales', true, $this->tableAttrs);

        // sale_items ----------------------------------------------------
        $this->forge->addField([
            'id'         => $id,
            'tenant_id'  => $fk,
            'sale_id'    => $fk,
            'product_id' => $fk,
            'qty'        => ['type' => 'INT', 'unsigned' => true],
            'unit_price' => $money,
            'line_total' => $money,
            'cost_total' => $money,
        ] + $timestamps);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['tenant_id', 'product_id']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('sale_id', 'sales', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('sale_items', true, $this->tableAttrs);

        // sale_item_batches ---------------------------------------------
        $this->forge->addField([
            'id'           => $id,
            'tenant_id'    => $fk,
            'sale_item_id' => $fk,
            'batch_id'     => $fk,
            'qty'          => ['type' => 'INT', 'unsigned' => true],
            'unit_cost'    => $money,
        ] + $timestamps);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('sale_item_id', 'sale_items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('batch_id', 'batches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('sale_item_batches', true, $this->tableAttrs);

        // stock_movements (audit trail; append-only) --------------------
        $this->forge->addField([
            'id'           => $id,
            'tenant_id'    => $fk,
            'branch_id'    => $fk,
            'product_id'   => $fk,
            'batch_id'     => $fk,
            'type'         => ['type' => 'ENUM', 'constraint' => ['purchase', 'sale', 'void_return', 'adjustment', 'write_off']],
            'qty'          => ['type' => 'INT'], // signed: + in, - out
            'balance_after' => ['type' => 'INT', 'unsigned' => true],
            'reason'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'reference_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'reference_id' => $fkNull,
            'user_id'      => $fkNull,
        ] + $timestamps);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['tenant_id', 'product_id', 'created_at']);
        $this->forge->addKey(['tenant_id', 'branch_id', 'type', 'created_at']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('batch_id', 'batches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('stock_movements', true, $this->tableAttrs);
    }

    public function down()
    {
        foreach (['stock_movements', 'sale_item_batches', 'sale_items', 'sales', 'batches', 'products', 'suppliers', 'staff_profiles', 'branches', 'tenants'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
