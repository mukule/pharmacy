<?php

namespace App\Models;

use App\Libraries\TenantContext;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Model;
use Closure;
use LogicException;

/**
 * Base model for every tenant-owned table.
 *
 * - Every read, count, update and delete gets `WHERE <table>.tenant_id = <current tenant>`.
 * - Every insert has tenant_id forced to the current tenant (never taken from input).
 * - Branch-scoped models ($branchScoped = true) additionally restrict managers and
 *   cashiers to their own branch, and default branch_id on insert.
 * - With no tenant context the model throws instead of returning unscoped data.
 *
 * Written against CodeIgniter 4.7.x internals (doFind/doUpdate/...). Re-run
 * tests/unit/TenantIsolationTest.php after any framework upgrade.
 */
abstract class TenantModel extends Model
{
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected bool $branchScoped = false;

    /** Adds the tenant (and branch) conditions to the shared builder. */
    protected function applyTenantScope(): void
    {
        $builder = $this->builder();
        $builder->where($this->table . '.tenant_id', TenantContext::tenantId());

        if ($this->branchScoped && TenantContext::restrictsBranch()) {
            $builder->where($this->table . '.branch_id', TenantContext::requireBranchId());
        }
    }

    protected function doFind(bool $singleton, $id = null)
    {
        $this->applyTenantScope();

        return parent::doFind($singleton, $id);
    }

    protected function doFindAll(?int $limit = null, int $offset = 0)
    {
        $this->applyTenantScope();

        return parent::doFindAll($limit, $offset);
    }

    protected function doFirst()
    {
        $this->applyTenantScope();

        return parent::doFirst();
    }

    public function countAllResults(bool $reset = true, bool $test = false)
    {
        $this->applyTenantScope();

        return parent::countAllResults($reset, $test);
    }

    public function chunk(int $size, Closure $userFunc)
    {
        $this->applyTenantScope();

        parent::chunk($size, $userFunc);
    }

    protected function doInsert(array $row)
    {
        return parent::doInsert($this->stampTenant($row));
    }

    protected function doInsertBatch(?array $set = null, ?bool $escape = null, int $batchSize = 100, bool $testing = false)
    {
        if (is_array($set)) {
            $set = array_map(fn (array $row) => $this->stampTenant($row), $set);
        }

        return parent::doInsertBatch($set, $escape, $batchSize, $testing);
    }

    protected function doUpdate($id = null, $row = null): bool
    {
        $this->guardMassWrite($id, 'update');
        unset($row['tenant_id']);
        $this->applyTenantScope();

        return parent::doUpdate($id, $row);
    }

    protected function doDelete($id = null, bool $purge = false)
    {
        $this->guardMassWrite($id, 'delete');
        $this->applyTenantScope();

        return parent::doDelete($id, $purge);
    }

    protected function doUpdateBatch(?array $set = null, ?string $index = null, int $batchSize = 100, bool $returnSQL = false)
    {
        throw new LogicException('updateBatch() is not supported on tenant models; update rows individually.');
    }

    protected function doReplace(?array $row = null, bool $returnSQL = false)
    {
        throw new LogicException('replace() is not supported on tenant models.');
    }

    protected function doPurgeDeleted()
    {
        $this->applyTenantScope();

        return parent::doPurgeDeleted();
    }

    /** True if the given id belongs to the current tenant (and branch, if scoped). */
    public function belongsToTenant(int|string|null $id): bool
    {
        return $id !== null && $id !== '' && $this->find($id) !== null;
    }

    private function stampTenant(array $row): array
    {
        $row['tenant_id'] = TenantContext::tenantId();

        if ($this->branchScoped) {
            if (TenantContext::restrictsBranch() || empty($row['branch_id'])) {
                $row['branch_id'] = TenantContext::requireBranchId();
            }
        }

        return $row;
    }

    /**
     * Without this, update()/delete() with no id and no where would hit every row
     * of the tenant once the tenant condition is added.
     */
    private function guardMassWrite($id, string $op): void
    {
        $hasIds = is_array($id) && $id !== [];

        if (! $hasIds && $this->builder()->getCompiledQBWhere() === []) {
            throw new DatabaseException(ucfirst($op) . 's are not allowed unless they contain a "where" clause or an id.');
        }
    }
}
