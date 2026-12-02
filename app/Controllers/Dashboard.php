<?php

namespace App\Controllers;

use App\Libraries\ReportService;
use App\Libraries\TenantContext;

class Dashboard extends BaseController
{
    public function index()
    {
        $branchId = $this->reportBranchId();
        $today = date('Y-m-d');
        $reports = new ReportService();
        $cashierId = TenantContext::role() === 'cashier' ? TenantContext::userId() : null;

        return view('dashboard/index', [
            'title' => 'Dashboard',
            'active' => 'dashboard',
            'kpis' => $reports->salesKpis($today, $today, $branchId, $cashierId),
            'trend' => $reports->dailyTrend(14, $branchId, $cashierId),
            'expiring' => $reports->expiringBatches($branchId, (int) (current_tenant()['expiry_watch_days'] ?? 90), true, false, 8),
            'expired' => $reports->expiringBatches($branchId, 0, true, true, 8),
            'lowStock' => $reports->lowStock($branchId, 8),
            'canAll' => ! TenantContext::restrictsBranch(),
        ]);
    }
}
