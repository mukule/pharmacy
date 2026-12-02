<?php

namespace App\Models;

/** Receipt print jobs are isolated to the active pharmacy and branch. */
class PrintJobModel extends TenantModel
{
    protected $table             = 'print_jobs';
    protected bool $branchScoped = true;
    protected $allowedFields     = ['branch_id', 'sale_id', 'payload', 'status'];
}
