<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ExpiryStatusTest extends CIUnitTestCase
{
    public function testExpiryClassification(): void
    {
        $tenant = [
            'expiry_critical_days' => 30,
            'expiry_warning_days' => 60,
            'expiry_watch_days' => 90,
        ];

        $today = date('Y-m-d');
        $this->assertSame('expired', \App\Libraries\StockService::expiryStatus($today, $tenant));
        $this->assertSame('critical', \App\Libraries\StockService::expiryStatus(date('Y-m-d', strtotime('+10 days')), $tenant));
        $this->assertSame('warning', \App\Libraries\StockService::expiryStatus(date('Y-m-d', strtotime('+45 days')), $tenant));
        $this->assertSame('watch', \App\Libraries\StockService::expiryStatus(date('Y-m-d', strtotime('+75 days')), $tenant));
        $this->assertSame('ok', \App\Libraries\StockService::expiryStatus(date('Y-m-d', strtotime('+120 days')), $tenant));
    }
}
