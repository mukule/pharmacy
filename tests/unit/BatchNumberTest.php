<?php

use App\Libraries\StockService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BatchNumberTest extends CIUnitTestCase
{
    public function testGeneratedBatchNumberHasExpectedFormat(): void
    {
        $this->assertMatchesRegularExpression(
            '/\AAUTO-\d{8}-[A-F0-9]{16}\z/',
            StockService::generateBatchNumber(),
        );
    }

    public function testGeneratedBatchNumbersAreDifferent(): void
    {
        $this->assertNotSame(StockService::generateBatchNumber(), StockService::generateBatchNumber());
    }

    public function testBlankBatchNumberIsGeneratedAndManualNumberIsPreserved(): void
    {
        $generated = StockService::resolveBatchNumber('  ');

        $this->assertMatchesRegularExpression('/\AAUTO-\d{8}-[A-F0-9]{16}\z/', $generated);
        $this->assertSame('SUPPLIER-LOT-42', StockService::resolveBatchNumber(' SUPPLIER-LOT-42 '));
    }
}
