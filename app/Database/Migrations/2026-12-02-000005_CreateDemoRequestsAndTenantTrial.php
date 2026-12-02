<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDemoRequestsAndTenantTrial extends Migration
{
    public function up()
    {
        $this->forge->addColumn('tenants', [
            'trial_ends_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $id = ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
        $fkNull = ['type' => 'INT', 'unsigned' => true, 'null' => true];

        $this->forge->addField([
            'id'                    => $id,
            'pharmacy_name'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'contact_name'          => ['type' => 'VARCHAR', 'constraint' => 120],
            'email'                 => ['type' => 'VARCHAR', 'constraint' => 150],
            'phone'                 => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'branch_name'           => ['type' => 'VARCHAR', 'constraint' => 120],
            'location'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'message'               => ['type' => 'TEXT', 'null' => true],
            'status'                => ['type' => 'ENUM', 'constraint' => ['pending', 'approved', 'rejected'], 'default' => 'pending'],
            'tenant_id'             => $fkNull,
            'reviewed_by'           => $fkNull,
            'reviewed_at'           => ['type' => 'DATETIME', 'null' => true],
            'admin_notified_at'     => ['type' => 'DATETIME', 'null' => true],
            'credentials_sent_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['status', 'created_at']);
        $this->forge->addKey(['email', 'status']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'SET NULL', 'RESTRICT');
        $this->forge->addForeignKey('reviewed_by', 'users', 'id', 'SET NULL', 'RESTRICT');
        $this->forge->createTable('demo_requests', true, [
            'ENGINE' => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('demo_requests', true);
        $this->forge->dropColumn('tenants', 'trial_ends_at');
    }
}
