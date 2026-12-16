<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testRoundHalfUp(): void
    {
        $this->assertSame('1.24', Money::round('1.235'));
        $this->assertSame('1.23', Money::round('1.2349'));
        $this->assertSame('-1.24', Money::round('-1.235'));
        $this->assertSame('0.00', Money::round('-0.004'));
        $this->assertSame('3', Money::round('2.5', 0));
    }

    public function testNoFloatDrift(): void
    {
        // 0.1 + 0.2 must be exactly 0.3
        $this->assertSame('0.30', Money::round(Money::add('0.1', '0.2')));
        $this->assertSame(0, Money::cmp(Money::add('0.1', '0.2'), '0.3'));
    }

    public function testPercent(): void
    {
        $this->assertSame('180.00', Money::round(Money::percent('1000', '18')));
        $this->assertSame('2.50', Money::round(Money::percent('1000', '0.25')));
    }

    public function testIndianFormat(): void
    {
        $this->assertSame('12,34,567.89', Money::format('1234567.891'));
        $this->assertSame('999.00', Money::format('999'));
        $this->assertSame('-1,00,000.00', Money::format('-100000'));
    }

    public function testRejectsGarbage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Money::n('12abc');
    }

    public function testDivisionByZero(): void
    {
        $this->expectException(\DivisionByZeroError::class);
        Money::div('1', '0');
    }
}
