<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Billing;
use App\Services\GstReturns;
use App\Services\Inventory;
use PHPUnit\Framework\TestCase;

/** 0.5.0: financial-year numbering, ITC set-off order and helpers (no database needed). */
final class BusinessTest extends TestCase
{
    public function testFinancialYear(): void
    {
        $this->assertSame('2026-27', Billing::fy('2026-04-01'));
        $this->assertSame('2026-27', Billing::fy('2027-03-31'));
        $this->assertSame('2025-26', Billing::fy('2026-03-31'));
        $this->assertSame('2026-27', Billing::fy('2026-12-07'));
        $this->assertSame(['2026-04-01', '2027-03-31'], Billing::fyRange('2026-12-07'));
        $this->assertSame(['2025-04-01', '2026-03-31'], Billing::fyRange('2026-01-15'));
        $this->assertSame(['2028-04-01', '2029-03-31'], Billing::fyRange('2029-02-28')); // leap-year safe
        // Invoice numbers must stay within 16 characters: INV/2026-27/0001.
        $this->assertSame(16, strlen('INV/' . Billing::fy('2026-12-07') . '/0001'));
    }

    public function testSetOffUsesIgstCreditFirst(): void
    {
        $r = GstReturns::setOff(['igst' => '1000', 'cgst' => '500', 'sgst' => '500', 'cess' => '0'],
            ['igst' => '1500', 'cgst' => '100', 'sgst' => '0', 'cess' => '0']);
        // IGST credit 1500: 1000 against IGST, 500 against CGST; then CGST credit 100 has nothing left on CGST and IGST.
        $this->assertSame('1000.00', $r['used']['igst>igst']);
        $this->assertSame('500.00', $r['used']['igst>cgst']);
        $this->assertSame('0.00', $r['used']['igst>sgst']);
        $this->assertSame(['igst' => '0.00', 'cgst' => '0.00', 'sgst' => '500.00', 'cess' => '0.00'], $r['cash']);
        $this->assertSame('100.00', $r['balance_credit']['cgst']);
    }

    public function testCgstAndSgstCreditNeverCross(): void
    {
        $r = GstReturns::setOff(['igst' => '300', 'cgst' => '0', 'sgst' => '900', 'cess' => '50'],
            ['igst' => '0', 'cgst' => '1000', 'sgst' => '100', 'cess' => '80']);
        $this->assertSame('100.00', $r['used']['sgst>sgst']);
        $this->assertSame('300.00', $r['used']['cgst>igst']);           // CGST credit may pay IGST ...
        $this->assertSame('800.00', $r['cash']['sgst']);                 // ... but never SGST
        $this->assertSame('700.00', $r['balance_credit']['cgst']);
        $this->assertSame('0.00', $r['cash']['cess']);
        $this->assertSame('30.00', $r['balance_credit']['cess']);
    }

    public function testMonthRangeAndQuantityFormat(): void
    {
        $this->assertSame(['2027-02-01', '2027-02-28'], GstReturns::monthRange('2027-02'));
        $this->assertSame(['2028-02-01', '2028-02-29'], GstReturns::monthRange('2028-02'));
        $this->assertSame('12.5', Inventory::qty('12.500'));
        $this->assertSame('3', Inventory::qty('3.000'));
        $this->assertSame('-75', Inventory::qty('-75.000'));
        $this->assertSame('100000', GstReturns::B2CL_LIMIT);
    }
}
