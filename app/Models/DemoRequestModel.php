<?php

namespace App\Models;

use CodeIgniter\Model;

class DemoRequestModel extends Model
{
    protected $table         = 'demo_requests';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'pharmacy_name', 'contact_name', 'email', 'phone', 'branch_name',
        'location', 'message', 'status', 'tenant_id', 'reviewed_by',
        'reviewed_at', 'admin_notified_at', 'credentials_sent_at',
    ];
    protected $validationRules = [
        'pharmacy_name' => 'required|max_length[150]',
        'contact_name'  => 'required|max_length[120]',
        'email'         => 'required|valid_email|max_length[150]',
        'phone'         => 'permit_empty|max_length[30]',
        'branch_name'   => 'required|max_length[120]',
        'location'      => 'permit_empty|max_length[255]',
        'message'       => 'permit_empty|max_length[1000]',
        'status'        => 'permit_empty|in_list[pending,approved,rejected]',
    ];
}
