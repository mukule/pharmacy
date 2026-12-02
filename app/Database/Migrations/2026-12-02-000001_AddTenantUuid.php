<?php

namespace App\Database\Migrations;

use App\Libraries\Uuid;
use CodeIgniter\Database\Migration;

class AddTenantUuid extends Migration
{
    public function up()
    {
        $this->forge->addColumn('tenants', [
            'uuid' => ['type' => 'CHAR', 'constraint' => 36, 'null' => true],
        ]);

        $tenants = $this->db->table('tenants')->select('id')->get()->getResultArray();
        foreach ($tenants as $tenant) {
            $this->db->table('tenants')
                ->where('id', $tenant['id'])
                ->update(['uuid' => Uuid::v4()]);
        }

        $this->forge->modifyColumn('tenants', [
            'uuid' => ['type' => 'CHAR', 'constraint' => 36, 'null' => false],
        ]);
        $this->forge->addUniqueKey('uuid', 'tenants_uuid_unique');
        $this->forge->processIndexes('tenants');
    }

    public function down()
    {
        $this->forge->dropColumn('tenants', 'uuid');
    }
}
