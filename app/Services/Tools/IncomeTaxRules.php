<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;

/**
 * Indian income tax for resident individuals, income taxed at normal slab rates.
 *
 * FY 2025-26 and FY 2026-27 (Budget 2025; unchanged by Budget 2026; Income-tax Act 2025 from 1-Apr-2026):
 *  New regime: 0-4L nil, 4-8L 5%, 8-12L 10%, 12-16L 15%, 16-20L 20%, 20-24L 25%, >24L 30%;
 *   standard deduction 75,000; rebate up to 60,000 if total income <= 12L with marginal relief.
 *  Old regime: 2.5L/3L/5L basic exemption by age; 5% / 20% / 30%; standard deduction 50,000;
 *   rebate up to 12,500 if total income <= 5L.
 * FY 2024-25: new regime 0-3L, 3-7L 5%, 7-10L 10%, 10-12L 15%, 12-15L 20%, >15L 30%; rebate 25,000 up to 7L.
 * Surcharge 10/15/25/37% above 50L/1Cr/2Cr/5Cr (new regime capped at 25%), with marginal relief.
 * Health & education cess 4%. Total income and tax rounded to the nearest Rs 10 (s.288A/288B).
 */
final class IncomeTaxRules
{
    public const YEARS = ['2026-27' => 'FY 2026-27 (AY 2027-28)', '2025-26' => 'FY 2025-26 (AY 2026-27)', '2024-25' => 'FY 2024-25 (AY 2025-26)'];
    public const AGES = ['below60' => 'Below 60 years', 'senior' => '60 to 79 years (senior citizen)', 'super' => '80 years or more (super senior)'];

    private const NEW_2025 = [[400000, 0], [800000, 5], [1200000, 10], [1600000, 15], [2000000, 20], [2400000, 25], [null, 30]];
    private const NEW_2024 = [[300000, 0], [700000, 5], [1000000, 10], [1200000, 15], [1500000, 20], [null, 30]];
    private const OLD = [
        'below60' => [[250000, 0], [500000, 5], [1000000, 20], [null, 30]],
        'senior' => [[300000, 0], [500000, 5], [1000000, 20], [null, 30]],
        'super' => [[500000, 0], [1000000, 20], [null, 30]],
    ];
    private const SURCHARGE_OLD = [[5000000, 0], [10000000, 10], [20000000, 15], [50000000, 25], [null, 37]];
    private const SURCHARGE_NEW = [[5000000, 0], [10000000, 10], [20000000, 15], [null, 25]];

    public static function config(string $regime, string $fy, string $age): array
    {
        if ($regime === 'new') {
            $is2024 = $fy === '2024-25';
            return [
                'slabs' => $is2024 ? self::NEW_2024 : self::NEW_2025,
                'std' => '75000',
                'rebate_limit' => $is2024 ? '700000' : '1200000',
                'rebate_max' => $is2024 ? '25000' : '60000',
                'marginal_rebate' => true,
                'surcharge' => self::SURCHARGE_NEW,
            ];
        }
        return [
            'slabs' => self::OLD[$age] ?? self::OLD['below60'],
            'std' => '50000',
            'rebate_limit' => '500000',
            'rebate_max' => '12500',
            'marginal_rebate' => false,
            'surcharge' => self::SURCHARGE_OLD,
        ];
    }

    /** @return list<array{from:string,to:?string,rate:int}> for display */
    public static function slabTable(string $regime, string $fy, string $age): array
    {
        $out = [];
        $from = '0';
        foreach (self::config($regime, $fy, $age)['slabs'] as [$upto, $rate]) {
            $out[] = ['from' => $from, 'to' => $upto === null ? null : (string) $upto, 'rate' => $rate];
            $from = (string) $upto;
        }
        return $out;
    }

    public static function slabTax(string $income, array $slabs): string
    {
        $tax = '0';
        $lower = '0';
        foreach ($slabs as [$upto, $rate]) {
            if (Money::cmp($income, $lower) <= 0) {
                break;
            }
            $top = $upto === null ? $income : Fmt::min($income, (string) $upto);
            $tax = Money::add($tax, Money::percent(Money::sub($top, $lower), (string) $rate));
            if ($upto === null) {
                break;
            }
            $lower = (string) $upto;
        }
        return $tax;
    }

    private static function surchargeRate(string $income, array $table): array
    {
        $lower = '0';
        foreach ($table as [$upto, $rate]) {
            if ($upto === null || Money::cmp($income, (string) $upto) <= 0) {
                return [$rate, $lower];
            }
            $lower = (string) $upto;
        }
        return [0, '0'];
    }

    /** Round to the nearest 10 rupees. */
    public static function round10(string $v): string
    {
        return Money::round(Money::mul(Money::round(Money::div($v, '10'), 0), '10'), 0);
    }

    /**
     * @param string $income total taxable income (after deductions)
     * @return array{taxable:string, slab_tax:string, rebate:string, marginal_relief:string, surcharge:string, cess:string, total:string}
     */
    public static function tax(string $income, string $regime, string $fy, string $age): array
    {
        $cfg = self::config($regime, $fy, $age);
        $income = Money::isNegative($income) ? '0' : self::round10($income);
        $slabTax = self::slabTax($income, $cfg['slabs']);
        $rebate = '0';
        $marginal = '0';
        if (Money::cmp($income, $cfg['rebate_limit']) <= 0) {
            $rebate = Fmt::min($slabTax, $cfg['rebate_max']);
        } elseif ($cfg['marginal_rebate']) {
            // Tax payable may not exceed the income above the rebate limit.
            $excess = Money::sub($income, $cfg['rebate_limit']);
            if (Money::cmp($slabTax, $excess) > 0) {
                $marginal = Money::sub($slabTax, $excess);
            }
        }
        $taxAfterRebate = Money::sub(Money::sub($slabTax, $rebate), $marginal);

        [$rate, $threshold] = self::surchargeRate($income, $cfg['surcharge']);
        $surcharge = Money::percent($taxAfterRebate, (string) $rate);
        if ($rate > 0) {
            // Marginal relief: extra tax + surcharge cannot exceed income above the threshold.
            [$prevRate] = self::surchargeRate($threshold, $cfg['surcharge']);
            $taxAtThreshold = self::slabTax($threshold, $cfg['slabs']);
            $limit = Money::add(Money::add($taxAtThreshold, Money::percent($taxAtThreshold, (string) $prevRate)), Money::sub($income, $threshold));
            if (Money::cmp(Money::add($taxAfterRebate, $surcharge), $limit) > 0) {
                $surcharge = Fmt::max('0', Money::sub($limit, $taxAfterRebate));
            }
        }
        $beforeCess = Money::add($taxAfterRebate, $surcharge);
        $cess = Money::percent($beforeCess, '4');
        return [
            'taxable' => $income,
            'slab_tax' => Money::round($slabTax),
            'rebate' => Money::round($rebate),
            'marginal_relief' => Money::round($marginal),
            'surcharge' => Money::round($surcharge),
            'surcharge_rate' => (string) $rate,
            'cess' => Money::round($cess),
            'total' => self::round10(Money::add($beforeCess, $cess)),
        ];
    }
}
