<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\ValidationException;
use App\Services\Tools\Documents;
use App\Services\Tools\IncomeTaxRules;
use App\Services\Tools\Input;
use App\Services\Tools\ToolRegistry;
use PHPUnit\Framework\TestCase;

final class ToolsTest extends TestCase
{
    private function calc(string $slug, array $in): array
    {
        $tool = ToolRegistry::tool($slug);
        return $tool->compute(Input::clean($tool->fields(), $in));
    }

    private function tax(string $income, string $regime = 'new', string $fy = '2026-27', string $age = 'below60'): string
    {
        return IncomeTaxRules::tax($income, $regime, $fy, $age)['total'];
    }

    public function testNewRegimeRebateAndMarginalRelief(): void
    {
        $this->assertSame('0', $this->tax('1200000'));
        $this->assertSame('78000', $this->tax('1300000'));        // 75,000 + 4% cess
        $this->assertSame('10400', $this->tax('1210000'));        // marginal relief: 10,000 + cess
        $this->assertSame('0', $this->tax('700000', 'new', '2024-25'));
    }

    public function testOldRegime(): void
    {
        $this->assertSame('75400', $this->tax('800000', 'old'));  // 12,500 + 60,000 + 4% cess
        $this->assertSame('0', $this->tax('500000', 'old'));      // rebate 87A
        $this->assertSame('0', $this->tax('500000', 'old', '2026-27', 'super'));
    }

    public function testSurchargeAndMarginalRelief(): void
    {
        $this->assertSame('1578720', $this->tax('6000000'));      // 13.8L + 10% surcharge + cess
        $this->assertSame('1133600', $this->tax('5010000'));      // surcharge limited by marginal relief
    }

    public function testIncomeTaxToolZeroTaxAt1275Lakh(): void
    {
        $r = $this->calc('income-tax-calculator', ['salary' => '1275000']);
        $this->assertSame("\u{20B9}0", $r['highlights'][0][1]);
    }

    public function testHra(): void
    {
        $r = $this->calc('hra-calculator', ['fy' => '2026-27', 'basic' => '50000', 'hra' => '20000', 'rent' => '25000', 'city' => 'bengaluru', 'months' => '12']);
        $this->assertSame("\u{20B9}2,40,000", $r['highlights'][0][1]);
        $r = $this->calc('hra-calculator', ['fy' => '2025-26', 'basic' => '50000', 'hra' => '30000', 'rent' => '40000', 'city' => 'bengaluru', 'months' => '12']);
        $this->assertSame("\u{20B9}2,40,000", $r['highlights'][0][1]); // 40% of 6,00,000 (non-metro in FY 2025-26)
    }

    public function testGratuity(): void
    {
        $r = $this->calc('gratuity-calculator', ['wages' => '30000', 'years' => '1', 'employment' => 'fixed']);
        $this->assertSame("\u{20B9}17,308", $r['highlights'][0][1]);
        $r = $this->calc('gratuity-calculator', ['wages' => '30000', 'years' => '3', 'employment' => 'permanent']);
        $this->assertSame("\u{20B9}0", $r['highlights'][0][1]);
        $r = $this->calc('gratuity-calculator', ['wages' => '50000', 'years' => '10', 'months' => '7']); // 11 years
        $this->assertSame("\u{20B9}3,17,308", $r['highlights'][0][1]);
    }

    public function testBonusAndEps(): void
    {
        $r = $this->calc('bonus-calculator', ['wages' => '15000']);
        $this->assertSame("\u{20B9}6,997", $r['highlights'][0][1]); // 7,000 x 8.33% x 12
        $r = $this->calc('eps-pension-calculator', ['salary' => '30000', 'years' => '35', 'age' => '58']);
        $this->assertSame("\u{20B9}7,929", $r['highlights'][0][1]); // 15,000 x (35 + 2 bonus years) / 70
    }

    public function testInventoryMaths(): void
    {
        $r = $this->calc('eoq-calculator', ['demand' => '1000', 'order_cost' => '50', 'holding_cost' => '2']);
        $this->assertSame('224 units', $r['highlights'][0][1]);
        $r = $this->calc('break-even-calculator', ['fixed' => '100000', 'price' => '500', 'variable' => '300']);
        $this->assertSame('500', $r['highlights'][0][1]);
        $r = $this->calc('reorder-point-calculator', ['daily' => '20', 'lead' => '7', 'max_daily' => '30', 'max_lead' => '10']);
        $this->assertSame('300 units', $r['highlights'][0][1]);
    }

    public function testSalaryNetIsConsistent(): void
    {
        $r = $this->calc('salary-calculator', ['ctc' => '1200000']);
        $this->assertTrue(str_starts_with($r['highlights'][0][1], "\u{20B9}"));
        $this->expectException(ValidationException::class);
        $this->calc('salary-calculator', ['ctc' => '1200000', 'basic_pct' => '90', 'hra_pct' => '50']);
    }

    public function testInvalidInputRejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->calc('eoq-calculator', ['demand' => 'abc', 'order_cost' => '1', 'holding_cost' => '1']);
    }

    public function testDocumentsTotals(): void
    {
        $inv = Documents::totals('invoice-generator', ['supplier_state' => '27', 'place_of_supply' => '29', 'round_off' => true,
            'sections' => ['items' => [['amount' => '1000', 'quantity' => '2', 'rate' => '18'], ['description' => 'empty'], ['amount' => '99.5', 'rate' => '5']]]]);
        $this->assertSame('inter', $inv['supply']['supply_type']);
        $this->assertNull($inv['sections']['items'][1]);
        $last = end($inv['totals']);
        $this->assertSame("\u{20B9}2,464.00", $last['value']); // 2000+360+99.5+4.98 = 2464.48 -> 2464
        $pl = Documents::totals('profit-and-loss-template', ['sections' => ['revenue' => [['amount' => '1000']], 'cogs' => [['amount' => '400']], 'expenses' => [['amount' => '700']]]]);
        $this->assertSame('Net loss', end($pl['totals'])['label']);
        $bs = Documents::totals('balance-sheet-template', ['sections' => ['equity' => [['amount' => '500']], 'cl' => [['amount' => '500']], 'ca' => [['amount' => '1000']]]]);
        $this->assertSame('Balanced', end($bs['totals'])['value']);
        $est = Documents::totals('project-cost-estimator', ['numbers' => ['overhead_pct' => '10', 'contingency_pct' => '0', 'gst_pct' => '18'],
            'sections' => ['labour' => [['quantity' => '10', 'rate' => '1000']], 'materials' => []]]);
        $this->assertSame("\u{20B9}12,980.00", end($est['totals'])['value']);
        foreach (ToolRegistry::grouped() as $tools) {
            foreach ($tools as $t) {
                if ($t['kind'] === 'doc') {
                    $this->assertNotNull(Documents::config($t['slug']), $t['slug']);
                    Documents::totals($t['slug'], []);
                }
            }
        }
    }
}
