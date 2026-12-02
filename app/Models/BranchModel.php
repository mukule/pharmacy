<?php

namespace App\Models;

class BranchModel extends TenantModel
{
    protected $table         = 'branches';
    protected $allowedFields = ['name', 'code', 'location', 'phone', 'is_active'];
    protected $validationRules = [
        'name' => 'required|max_length[120]',
        'code' => 'required|alpha_numeric|max_length[10]',
    ];

    public function active(): array
    {
        return $this->where('is_active', 1)->orderBy('name')->findAll();
    }
}
