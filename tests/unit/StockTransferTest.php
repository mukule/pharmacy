<?php

use App\Libraries\StockException;
use App\Libraries\StockService;
use App\Libraries\TenantContext;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class StockTransferTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    public function testTransferRejectsFractionalQuantityBeforeOpeningTransaction(): void
    {
        TenantContext::set(10, 3, 99, 'manager');
        $db = $this->createMock(BaseConnection::class);
        $db->expects($this->never())->method('transBegin');

        $this->expectException(StockException::class);
        $this->expectExceptionMessage('Transfer quantity must be a whole number of at least 1.');

        (new StockService($db))->transfer(1, 4, '1.5');
    }
}
