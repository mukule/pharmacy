<?php

namespace App\Models;

class SupplierModel extends TenantModel
{
    protected $table         = 'suppliers';
    protected $allowedFields = ['name', 'contact_person', 'phone', 'email', 'address', 'is_active'];
    protected $validationRules = [
        'name'  => 'required|max_length[150]',
        'email' => 'permit_empty|valid_email',
    ];
}
