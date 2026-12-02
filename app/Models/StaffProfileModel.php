<?php

namespace App\Models;

class StaffProfileModel extends TenantModel
{
    protected $table         = 'staff_profiles';
    protected $allowedFields = ['user_id', 'branch_id', 'role', 'full_name', 'phone', 'is_active'];
    protected $validationRules = [
        'full_name' => 'required|max_length[120]',
        'role'      => 'required|in_list[owner,manager,cashier]',
    ];

    public function withUsers(): self
    {
        return $this->select('staff_profiles.*, auth_identities.secret AS email, branches.name AS branch_name, users.last_active')
            ->join('users', 'users.id = staff_profiles.user_id', 'left')
            ->join('auth_identities', "auth_identities.user_id = staff_profiles.user_id AND auth_identities.type = 'email_password'", 'left')
            ->join('branches', 'branches.id = staff_profiles.branch_id', 'left');
    }
}
