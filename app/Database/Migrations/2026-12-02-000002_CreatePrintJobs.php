<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePrintJobs extends Migration
{
    public function up()
    {
        $id = ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
        $fk = ['type' => 'INT', 'unsigned' => true];

        $this->forge->addField([
            'id'         => $id,
            'tenant_id'  => $fk,
            'branch_id'  => $fk,
            'sale_id'    => $fk,
            'payload'    => ['type' => 'LONGTEXT'],
            'status'     => ['type' => 'ENUM', 'constraint' => ['pending', 'completed', 'failed'], 'default' => 'pending'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['tenant_id', 'branch_id', 'status', 'id']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('sale_id', 'sales', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('print_jobs', true, [
            'ENGINE' => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('print_jobs', true);
    }
}
