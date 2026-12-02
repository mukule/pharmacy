<?php

namespace App\Commands;

use App\Libraries\ReportService;
use App\Libraries\TenantContext;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ExpiryCheck extends BaseCommand
{
    protected $group = 'Pharmacy';
    protected $name = 'expiry:check';
    protected $description = 'Send daily expiry and low-stock alerts to pharmacy owners and managers.';

    public function run(array $params)
    {
        $db = db_connect();
        $tenants = $db->table('tenants')
            ->where('status', 'active')
            ->groupStart()
            ->where('trial_ends_at', null)
            ->orWhere('trial_ends_at >', date('Y-m-d H:i:s'))
            ->groupEnd()
            ->get()->getResultArray();

        foreach ($tenants as $tenant) {
            $branches = $db->table('branches')->where('tenant_id', $tenant['id'])->where('is_active', 1)->get()->getResultArray();
            if ($branches === []) {
                continue;
            }
            $branchId = (int) $branches[0]['id'];
            TenantContext::set((int) $tenant['id'], $branchId, null, 'owner');
            TenantContext::setMeta(['tenant' => $tenant, 'branches' => $branches, 'branch' => $branches[0]]);

            $reports = new ReportService($db);
            $expiring = $reports->expiringBatches(null, (int) $tenant['expiry_watch_days'], true, false);
            $expired = $reports->expiringBatches(null, 0, true, true);
            $low = $reports->lowStock(null);
            if ($expiring === [] && $expired === [] && $low === []) {
                TenantContext::clear();
                continue;
            }

            $emails = $db->table('staff_profiles sp')
                ->select('i.secret')
                ->join('auth_identities i', "i.user_id = sp.user_id AND i.type = 'email_password'", 'left')
                ->where('sp.tenant_id', $tenant['id'])
                ->where('sp.is_active', 1)
                ->whereIn('sp.role', ['owner', 'manager'])
                ->get()->getResultArray();
            $emails = array_values(array_unique(array_filter(array_column($emails, 'secret'))));
            if ($emails === []) {
                TenantContext::clear();
                continue;
            }

            $body = $this->buildEmail((string) $tenant['name'], $expired, $expiring, $low);
            $email = service('email');
            $email->setTo($emails);
            $email->setSubject('Daily stock and expiry alert - ' . $tenant['name']);
            $email->setMessage($body);
            if (! $email->send()) {
                log_message('error', 'Expiry alert email failed for tenant ' . $tenant['id'] . ': ' . $email->printDebugger(['headers']));
            } else {
                CLI::write('Alert sent to ' . $tenant['name'] . ' (' . count($emails) . ' recipients)', 'green');
            }
            TenantContext::clear();
        }
        return 0;
    }

    private function buildEmail(string $name, array $expired, array $expiring, array $low): string
    {
        $lines = ['<h2>Daily stock alert for ' . esc($name) . '</h2>'];
        $lines[] = '<h3>Expired batches (' . count($expired) . ')</h3><ul>';
        foreach (array_slice($expired, 0, 30) as $r) {
            $lines[] = '<li>' . esc($r['product_name']) . ' - batch ' . esc($r['batch_no']) . ' - ' . esc($r['expiry_date']) . '</li>';
        }
        $lines[] = '</ul><h3>Expiring soon (' . count($expiring) . ')</h3><ul>';
        foreach (array_slice($expiring, 0, 30) as $r) {
            $lines[] = '<li>' . esc($r['product_name']) . ' - batch ' . esc($r['batch_no']) . ' - ' . esc($r['expiry_date']) . '</li>';
        }
        $lines[] = '</ul><h3>Low stock (' . count($low) . ')</h3><ul>';
        foreach (array_slice($low, 0, 30) as $r) {
            $lines[] = '<li>' . esc($r['name']) . ' - ' . (int) $r['stock'] . ' left, reorder at ' . (int) $r['reorder_level'] . '</li>';
        }
        return implode('', $lines) . '</ul>';
    }
}
