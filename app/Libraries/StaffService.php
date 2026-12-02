<?php

namespace App\Libraries;

use App\Models\BranchModel;
use App\Models\StaffProfileModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use Throwable;

/**
 * Creates and maintains staff accounts: a Shield user (login + group = role)
 * linked to a staff_profiles row (tenant, branch, role).
 */
class StaffService
{
    public const ROLES = ['owner' => 'Owner', 'manager' => 'Manager', 'cashier' => 'Cashier'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Creates a staff member in the current tenant.
     *
     * @param array{full_name:string, email:string, phone?:string, role:string, branch_id?:int|string|null, password:string} $data
     *
     * @throws StockException
     */
    public function createStaff(array $data): int
    {
        TenantContext::tenantId();
        $role     = $this->validRole($data['role'] ?? '');
        $branchId = $this->resolveBranch($role, $data['branch_id'] ?? null);

        return $this->inTransaction(function () use ($data, $role, $branchId) {
            $user = $this->createUser($data['email'] ?? '', $data['password'] ?? '', $role);

            model(StaffProfileModel::class)->insert([
                'user_id'   => $user->id,
                'branch_id' => $branchId,
                'role'      => $role,
                'full_name' => $this->requireName($data['full_name'] ?? ''),
                'phone'     => $this->clean($data['phone'] ?? null, 30),
                'is_active' => 1,
            ]);

            return (int) $user->id;
        });
    }

    /**
     * Super-admin flow: no TenantContext exists, so tenant_id is explicit.
     */
    public function createOwnerForTenant(int $tenantId, string $fullName, string $email, string $password, ?string $phone = null): int
    {
        return $this->inTransaction(function () use ($tenantId, $fullName, $email, $password, $phone) {
            $user = $this->createUser($email, $password, 'owner');
            $now  = date('Y-m-d H:i:s');

            $this->db->table('staff_profiles')->insert([
                'user_id'    => $user->id,
                'tenant_id'  => $tenantId,
                'branch_id'  => null,
                'role'       => 'owner',
                'full_name'  => $this->requireName($fullName),
                'phone'      => $this->clean($phone, 30),
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return (int) $user->id;
        });
    }

    /**
     * Updates a staff profile in the current tenant (and the Shield group).
     *
     * @throws StockException
     */
    public function updateStaff(int $profileId, array $data): void
    {
        $profiles = model(StaffProfileModel::class);
        $profile  = $profiles->find($profileId) ?? throw new StockException('Staff member not found.');
        $role     = $this->validRole($data['role'] ?? $profile['role']);
        $active   = ! empty($data['is_active']) ? 1 : 0;
        $isSelf   = (int) $profile['user_id'] === (int) TenantContext::userId();

        if ($isSelf && ($role !== 'owner' || $active === 0)) {
            throw new StockException('You cannot demote or deactivate your own account.');
        }

        $branchId = $this->resolveBranch($role, $data['branch_id'] ?? null);

        $this->inTransaction(function () use ($profiles, $profile, $role, $active, $branchId, $data) {
            $profiles->update($profile['id'], [
                'full_name' => $this->requireName($data['full_name'] ?? $profile['full_name']),
                'phone'     => $this->clean($data['phone'] ?? null, 30),
                'role'      => $role,
                'branch_id' => $branchId,
                'is_active' => $active,
            ]);

            $users = auth()->getProvider();
            $user  = $users->findById($profile['user_id']) ?? throw new StockException('Login account not found.');
            $user->syncGroups($role);

            if (($data['password'] ?? '') !== '') {
                $this->setPassword($user, $data['password']);
            }

            return true;
        });
    }

    /** Sets a new password for a user (already authorised by the caller). */
    public function resetPassword(int $userId, string $password): void
    {
        $user = auth()->getProvider()->findById($userId) ?? throw new StockException('Login account not found.');
        $this->setPassword($user, $password);
    }

    public static function emailTaken(string $email): bool
    {
        return db_connect()->table('auth_identities')
            ->where('type', 'email_password')
            ->where('secret', strtolower(trim($email)))
            ->countAllResults() > 0;
    }

    // ------------------------------------------------------------------

    private function createUser(string $email, string $password, string $role): User
    {
        $email = strtolower(trim($email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new StockException('Enter a valid email address.');
        }
        if (self::emailTaken($email)) {
            throw new StockException('That email address is already used by another account.');
        }
        $this->checkPassword($password);

        /** @var UserModel $users */
        $users = auth()->getProvider();
        $user  = new User(['email' => $email, 'password' => $password]);
        $users->allowEmptyInserts()->save($user);

        $user = $users->findById($users->getInsertID());
        $user->activate();
        $user->addGroup($role);

        return $user;
    }

    private function setPassword(User $user, string $password): void
    {
        $this->checkPassword($password);
        $user->fill(['password' => $password]);
        auth()->getProvider()->save($user);
    }

    private function checkPassword(string $password): void
    {
        if (mb_strlen($password) < 8) {
            throw new StockException('Password must be at least 8 characters.');
        }
    }

    private function validRole(string $role): string
    {
        if (! isset(self::ROLES[$role])) {
            throw new StockException('Choose a valid role.');
        }

        return $role;
    }

    /** Owners see all branches (NULL); managers/cashiers must have a branch of this tenant. */
    private function resolveBranch(string $role, $branchId): ?int
    {
        if ($role === 'owner') {
            return null;
        }

        $branchId = (int) $branchId;
        if ($branchId <= 0 || ! model(BranchModel::class)->belongsToTenant($branchId)) {
            throw new StockException('Managers and cashiers must be assigned to a branch.');
        }

        return $branchId;
    }

    private function requireName(string $name): string
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 120) {
            throw new StockException('Full name is required (max 120 characters).');
        }

        return $name;
    }

    private function clean(?string $v, int $max): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    private function inTransaction(callable $fn)
    {
        $this->db->transBegin();

        try {
            $result = $fn();
            $this->db->transCommit();

            return $result;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }
}
