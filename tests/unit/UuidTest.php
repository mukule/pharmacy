<?php

use App\Libraries\Uuid;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class UuidTest extends CIUnitTestCase
{
    public function testV4UuidHasExpectedFormat(): void
    {
        $this->assertMatchesRegularExpression(
            '/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/',
            Uuid::v4(),
        );
    }

    public function testV4UuidCallsProduceDifferentIdentifiers(): void
    {
        $this->assertNotSame(Uuid::v4(), Uuid::v4());
    }
}
