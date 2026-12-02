<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class CreateStockTransfers extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('stock_movements', [
            'type' => [
                'type'       => 'ENUM',
                'constraint' => ['purchase', 'sale', 'void_return', 'adjustment', 'write_off', 'transfer_out', 'transfer_in'],
            ],
        ]);

        $id     = ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
        $fk     = ['type' => 'INT', 'unsigned' => true];
        $fkNull = ['type' => 'INT', 'unsigned' => true, 'null' => true];

        $this->forge->addField([
            'id'                   => $id,
            'tenant_id'            => $fk,
            'source_branch_id'     => $fk,
            'destination_branch_id' => $fk,
            'product_id'           => $fk,
            'source_batch_id'      => $fk,
            'destination_batch_id' => $fk,
            'qty'                  => ['type' => 'INT', 'unsigned' => true],
            'note'                 => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'user_id'              => $fkNull,
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['tenant_id', 'source_branch_id', 'created_at']);
        $this->forge->addKey(['tenant_id', 'destination_branch_id', 'created_at']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('source_branch_id', 'branches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('destination_branch_id', 'branches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('source_batch_id', 'batches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('destination_batch_id', 'batches', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'RESTRICT');
        $this->forge->createTable('stock_transfers', true, [
            'ENGINE' => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $movementCount = $this->db->table('stock_movements')
            ->whereIn('type', ['transfer_out', 'transfer_in'])
            ->countAllResults();

        if ($movementCount > 0) {
            throw new RuntimeException('Cannot revert stock transfers while transfer movements exist.');
        }

        $this->forge->dropTable('stock_transfers', true);
        $this->forge->modifyColumn('stock_movements', [
            'type' => [
                'type'       => 'ENUM',
                'constraint' => ['purchase', 'sale', 'void_return', 'adjustment', 'write_off'],
            ],
        ]);
    }
}
