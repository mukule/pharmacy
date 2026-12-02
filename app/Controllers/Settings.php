<?php

namespace App\Controllers;

use App\Models\TenantsModel;

class Settings extends BaseController
{
    public function index()
    {
        return view('settings/index', [
            'title' => 'Pharmacy settings',
            'active' => 'settings',
            'tenant' => current_tenant(),
        ]);
    }

    public function update()
    {
        $tenantId = \App\Libraries\TenantContext::tenantId();
        $post = $this->request->getPost([
            'email', 'phone', 'address', 'kra_pin', 'ppb_license_no', 'receipt_footer',
            'receipt_name', 'receipt_payment_details', 'expiry_critical_days', 'expiry_warning_days', 'expiry_watch_days',
        ]);
        foreach (['email', 'phone', 'address', 'kra_pin', 'ppb_license_no', 'receipt_footer', 'receipt_name'] as $key) {
            $post[$key] = trim((string) ($post[$key] ?? '')) ?: null;
        }
        $post['receipt_payment_details'] = trim((string) ($post['receipt_payment_details'] ?? '')) ?: null;
        if ($post['receipt_name'] !== null && mb_strlen($post['receipt_name']) > 150) {
            return redirect()->back()->withInput()->with('error', 'Receipt shop name cannot exceed 150 characters.');
        }
        if ($post['receipt_payment_details'] !== null && mb_strlen($post['receipt_payment_details']) > 500) {
            return redirect()->back()->withInput()->with('error', 'Receipt payment details cannot exceed 500 characters.');
        }
        foreach (['expiry_critical_days', 'expiry_warning_days', 'expiry_watch_days'] as $key) {
            $post[$key] = max(0, min(3650, (int) ($post[$key] ?? 0)));
        }
        if (! empty($post['email']) && ! filter_var($post['email'], FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('error', 'Enter a valid email address.');
        }
        if ((int) $post['expiry_critical_days'] > (int) $post['expiry_warning_days'] ||
            (int) $post['expiry_warning_days'] > (int) $post['expiry_watch_days']) {
            return redirect()->back()->with('error', 'Expiry thresholds must increase in critical, warning, then watch order.');
        }

        if (! model(TenantsModel::class)->skipValidation()->update($tenantId, $post)) {
            return redirect()->back()->withInput()->with('error', 'Could not save pharmacy settings.');
        }

        return redirect()->to('settings')->with('message', 'Pharmacy settings updated.');
    }
}
