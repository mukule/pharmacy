<?php

use App\Libraries\Money;
use App\Libraries\StockService;
use App\Libraries\TenantContext;

if (! function_exists('money')) {
    function money(string|int|float|null $amount, bool $currency = true): string
    {
        return Money::format($amount, $currency);
    }
}

if (! function_exists('line_value')) {
    /** qty x unit price, exact (cents), returned as "1234.50". */
    function line_value(int|string $qty, string|int|float|null $unitPrice): string
    {
        return Money::fromCents((int) $qty * Money::toCents($unitPrice));
    }
}

if (! function_exists('current_tenant')) {
    function current_tenant(): ?array
    {
        return TenantContext::meta('tenant');
    }
}

if (! function_exists('current_branch')) {
    function current_branch(): ?array
    {
        return TenantContext::meta('branch');
    }
}

if (! function_exists('current_profile')) {
    function current_profile(): ?array
    {
        return TenantContext::meta('profile');
    }
}

if (! function_exists('can')) {
    function can(string $permission): bool
    {
        $user = auth()->user();

        return $user !== null && $user->can($permission);
    }
}

if (! function_exists('expiry_badge')) {
    function expiry_badge(string $expiryDate): string
    {
        $status = StockService::expiryStatus($expiryDate, current_tenant() ?? []);
        $map    = [
            'expired'  => ['danger', 'Expired'],
            'critical' => ['danger-subtle text-danger-emphasis', 'Critical'],
            'warning'  => ['warning', 'Warning'],
            'watch'    => ['info', 'Watch'],
            'ok'       => ['success-subtle text-success-emphasis', 'OK'],
        ];
        [$cls, $label] = $map[$status];

        return '<span class="badge text-bg-' . $cls . '">' . $label . '</span>';
    }
}

if (! function_exists('days_to')) {
    function days_to(string $date): int
    {
        return (int) floor((strtotime($date) - strtotime(date('Y-m-d'))) / 86400);
    }
}

if (! function_exists('nice_date')) {
    function nice_date(?string $date, bool $withTime = false): string
    {
        if (! $date) {
            return '';
        }

        return date($withTime ? 'd M Y H:i' : 'd M Y', strtotime($date));
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return ucfirst((string) $role);
    }
}
