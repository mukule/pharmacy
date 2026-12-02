<?php

namespace App\Models;

use App\Libraries\Uuid;
use CodeIgniter\Model;

/** Not tenant-scoped: only the super admin and the auth filter use this. */
class TenantsModel extends Model
{
    protected $table         = 'tenants';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $beforeInsert  = ['assignUuid'];
    protected $allowedFields = [
        'uuid', 'name', 'slug', 'email', 'phone', 'address', 'kra_pin', 'ppb_license_no', 'status',
        'expiry_critical_days', 'expiry_warning_days', 'expiry_watch_days', 'receipt_footer',
        'receipt_name', 'receipt_payment_details', 'trial_ends_at',
    ];
    protected $validationRules = [
        'id'    => 'permit_empty|is_natural_no_zero',
        'name'  => 'required|max_length[150]',
        'slug'  => 'required|alpha_dash|max_length[80]|is_unique[tenants.slug,id,{id}]',
        'email' => 'permit_empty|valid_email',
    ];

    protected function assignUuid(array $data): array
    {
        $data['data']['uuid'] = Uuid::v4();

        return $data;
    }
}
