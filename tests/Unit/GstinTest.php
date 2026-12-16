<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Gstin;
use PHPUnit\Framework\TestCase;

final class GstinTest extends TestCase
{
    public function testValidChecksum(): void
    {
        $this->assertTrue(Gstin::isValid('27AAPFU0939F1ZV'));
        $this->assertTrue(Gstin::isValid(' 27aapfu0939f1zv '), 'normalises case and spaces');
    }

    public function testComputedChecksumRoundTrip(): void
    {
        $first14 = '29ABCDE1234F1Z';
        $this->assertTrue(Gstin::isValid($first14 . Gstin::checksumChar($first14)));
    }

    public function testInvalid(): void
    {
        $this->assertFalse(Gstin::isValid('27AAPFU0939F1ZX'), 'bad checksum');
        $this->assertFalse(Gstin::isValid('99AAPFU0939F1ZV'), 'unknown state');
        $this->assertFalse(Gstin::isValid('27AAPFU0939F1Z'), 'too short');
        $this->assertFalse(Gstin::isValid('27AAPFU0939F0ZV'), 'entity code 0 not allowed');
    }

    public function testInspect(): void
    {
        $i = Gstin::inspect('27AAPFU0939F1ZV');
        $this->assertTrue($i['valid']);
        $this->assertSame('27', $i['state_code']);
        $this->assertSame('Maharashtra', $i['state']);
        $this->assertSame('AAPFU0939F', $i['pan']);
    }
}
