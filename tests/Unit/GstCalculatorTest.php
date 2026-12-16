<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Money;
use App\Core\ValidationException;
use App\Services\GstCalculator;
use PHPUnit\Framework\TestCase;

final class GstCalculatorTest extends TestCase
{
    private GstCalculator $calc;

    protected function setUp(): void
    {
        $this->calc = new GstCalculator();
    }

    public function testExclusiveIntraState(): void
    {
        $r = $this->calc->calculateLine(['amount' => '1000', 'rate' => '18']);
        $this->assertSame('1000.00', $r['taxable_value']);
        $this->assertSame('90.00', $r['cgst']);
        $this->assertSame('90.00', $r['sgst']);
        $this->assertSame('0.00', $r['igst']);
        $this->assertSame('1180.00', $r['total']);
        $this->assertSame('9', $r['cgst_rate']);
        $this->assertSame('SGST', $r['state_tax_label']);
    }

    public function testExclusiveInterState(): void
    {
        $r = $this->calc->calculateLine(['amount' => '2500', 'rate' => '5', 'supply_type' => 'inter']);
        $this->assertSame('125.00', $r['igst']);
        $this->assertSame('0.00', $r['cgst']);
        $this->assertSame('2625.00', $r['total']);
        $this->assertNull($r['state_tax_label']);
    }

    public function testUnionTerritoryLabel(): void
    {
        $r = $this->calc->calculateLine(['amount' => '100', 'rate' => '18', 'ut' => true]);
        $this->assertSame('UTGST', $r['state_tax_label']);
    }

    public function testInclusiveTotalsAreExact(): void
    {
        // Many awkward inclusive prices: taxable + tax must always equal the entered price.
        foreach (['99.99', '1', '0.05', '1234.56', '7777.77', '100000', '59.5'] as $price) {
            foreach (['3', '5', '18', '40', '0.25', '28'] as $rate) {
                foreach (['intra', 'inter'] as $supply) {
                    $r = $this->calc->calculateLine(['amount' => $price, 'rate' => $rate, 'price_mode' => 'inclusive', 'supply_type' => $supply]);
                    $this->assertSame(Money::round($price), $r['total'], "total $price@$rate");
                    $this->assertSame(Money::round($price), Money::round(Money::add($r['taxable_value'], $r['total_tax'])), "sum $price@$rate/$supply");
                    $this->assertSame($r['cgst'], $r['sgst'], 'CGST must equal SGST');
                }
            }
        }
    }

    public function testInclusiveStandardCase(): void
    {
        $r = $this->calc->calculateLine(['amount' => '1180', 'rate' => '18', 'price_mode' => 'inclusive']);
        $this->assertSame('1000.00', $r['taxable_value']);
        $this->assertSame('180.00', $r['total_tax']);
    }

    public function testDiscountPercentAndQuantity(): void
    {
        $r = $this->calc->calculateLine(['amount' => '250.50', 'quantity' => '4', 'rate' => '18', 'discount_type' => 'percent', 'discount_value' => '10']);
        $this->assertSame('1002.00', $r['gross_amount']);
        $this->assertSame('100.20', $r['discount']);
        $this->assertSame('901.80', $r['taxable_value']);
        $this->assertSame('81.16', $r['cgst']); // 901.80 * 9% = 81.162
        $this->assertSame('1064.12', $r['total']);
    }

    public function testCessAdValoremAndSpecific(): void
    {
        $r = $this->calc->calculateLine(['amount' => '1000', 'rate' => '28', 'cess_rate' => '12', 'cess_per_unit' => '2', 'quantity' => '1']);
        $this->assertSame('122.00', $r['cess']);
        $this->assertSame('402.00', $r['total_tax']);
        $this->assertSame('1402.00', $r['total']);
    }

    public function testZeroRated(): void
    {
        $r = $this->calc->calculateLine(['amount' => '500', 'rate' => '0']);
        $this->assertSame('0.00', $r['total_tax']);
        $this->assertSame('500.00', $r['total']);
    }

    public function testRejectsInvalidInput(): void
    {
        foreach ([['amount' => '-5', 'rate' => '18'], ['amount' => 'abc', 'rate' => '18'], ['amount' => '10', 'rate' => '101'],
                  ['amount' => '10', 'rate' => '18', 'quantity' => '0'], ['amount' => '10', 'rate' => '18', 'discount_type' => 'amount', 'discount_value' => '11'],
                  ['amount' => '10', 'rate' => '18', 'supply_type' => 'x']] as $bad) {
            $threw = false;
            try {
                $this->calc->calculateLine($bad);
            } catch (ValidationException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'should reject ' . json_encode($bad));
        }
    }

    public function testInvoiceTotalsRateSummaryAndRoundOff(): void
    {
        $r = $this->calc->calculateInvoice([
            ['amount' => '250.50', 'rate' => '18', 'quantity' => '3'],
            ['amount' => '1000', 'rate' => '40', 'discount_type' => 'percent', 'discount_value' => '10'],
            ['amount' => '100', 'rate' => '18'],
        ], 'intra', false, true);
        $t = $r['totals'];
        $this->assertSame('1751.50', $t['taxable_value']);
        $this->assertSame('256.64', $t['cgst']); // 67.64 + 180.00 + 9.00
        $this->assertSame('2264.78', $t['total']);
        $this->assertSame('0.22', $t['round_off']);
        $this->assertSame('2265.00', $t['grand_total']);
        $this->assertCount(2, $r['rate_summary']);
        $this->assertSame('Two Thousand Two Hundred Sixty Five Rupees Only', $r['amount_in_words']);
    }

    public function testRoundOffDown(): void
    {
        $r = $this->calc->calculateInvoice([['amount' => '100.40', 'rate' => '0']], 'inter', false, true);
        $this->assertSame('-0.40', $r['totals']['round_off']);
        $this->assertSame('100.00', $r['totals']['grand_total']);
    }

    public function testReverse(): void
    {
        $r = $this->calc->taxableFromTax('180', '18');
        $this->assertSame('1000.00', $r['taxable_value']);
        $this->assertSame('1180.00', $r['total']);
    }

    public function testSupplyTypeDetermination(): void
    {
        $this->assertSame(['supply_type' => 'intra', 'ut' => false], GstCalculator::supplyTypeFor('27', '27'));
        $this->assertSame(['supply_type' => 'inter', 'ut' => false], GstCalculator::supplyTypeFor('27', '29'));
        $this->assertSame(['supply_type' => 'intra', 'ut' => true], GstCalculator::supplyTypeFor('04', '04'));
        $this->assertSame(['supply_type' => 'intra', 'ut' => false], GstCalculator::supplyTypeFor('07', '07'), 'Delhi uses SGST');
        $this->assertSame(['supply_type' => 'inter', 'ut' => false], GstCalculator::supplyTypeFor('27', '27', true), 'SEZ is inter-state');
    }
}
