<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddReceiptPrintDetails extends Migration
{
    public function up()
    {
        $this->forge->addColumn('tenants', [
            'receipt_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'receipt_payment_details' => [
                'type' => 'TEXT',
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('tenants', ['receipt_name', 'receipt_payment_details']);
    }
}
