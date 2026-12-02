<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class TenantContextTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        \App\Libraries\TenantContext::clear();
        parent::tearDown();
    }

    public function testTenantContextFailsClosedWithoutTenant(): void
    {
        $this->expectException(RuntimeException::class);
        \App\Libraries\TenantContext::tenantId();
    }

    public function testOwnerCanSeeAllBranchesButStaffCannot(): void
    {
        \App\Libraries\TenantContext::set(10, 3, 99, 'owner');
        $this->assertFalse(\App\Libraries\TenantContext::restrictsBranch());

        \App\Libraries\TenantContext::set(10, 3, 100, 'cashier');
        $this->assertTrue(\App\Libraries\TenantContext::restrictsBranch());
        $this->assertSame(3, \App\Libraries\TenantContext::requireBranchId());
    }
}
