<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;

final class HraCalculator extends Tool
{
    private const CITIES = ['delhi' => 'Delhi', 'mumbai' => 'Mumbai', 'kolkata' => 'Kolkata', 'chennai' => 'Chennai',
        'bengaluru' => 'Bengaluru', 'hyderabad' => 'Hyderabad', 'pune' => 'Pune', 'ahmedabad' => 'Ahmedabad', 'other' => 'Any other city'];
    private const METRO_OLD = ['delhi', 'mumbai', 'kolkata', 'chennai'];

    public function fields(): array
    {
        return [
            self::f('fy', 'Financial year', 'select', '2026-27', ['options' => ['2026-27' => 'FY 2026-27', '2025-26' => 'FY 2025-26']]),
            self::f('basic', 'Basic salary + DA (per month)', 'money', '', ['required' => true]),
            self::f('hra', 'HRA received (per month)', 'money', '', ['required' => true]),
            self::f('rent', 'Rent paid (per month)', 'money', '', ['required' => true]),
            self::f('city', 'City where you live', 'select', 'other', ['options' => self::CITIES]),
            self::f('months', 'Months of rent paid', 'int', '12', ['min' => '1', 'max' => '12']),
        ];
    }

    public static function isMetro50(string $city, string $fy): bool
    {
        if ($city === 'other') {
            return false;
        }
        return $fy === '2025-26' ? in_array($city, self::METRO_OLD, true) : true;
    }

    /** @return array{exempt:string,taxable:string,a:string,b:string,c:string,pct:string} annual figures */
    public static function exemption(string $basicM, string $hraM, string $rentM, string $months, bool $metro50): array
    {
        $salary = Money::mul($basicM, $months);
        $hra = Money::mul($hraM, $months);
        $rent = Money::mul($rentM, $months);
        $pct = $metro50 ? '50' : '40';
        $a = $hra;
        $b = Fmt::max('0', Money::sub($rent, Money::percent($salary, '10')));
        $c = Money::percent($salary, $pct);
        $exempt = Fmt::min($a, $b, $c);
        return ['exempt' => Money::round($exempt), 'taxable' => Money::round(Money::sub($hra, $exempt)),
            'a' => Money::round($a), 'b' => Money::round($b), 'c' => Money::round($c), 'pct' => $pct, 'rent' => Money::round($rent)];
    }

    public function compute(array $in): array
    {
        $metro = self::isMetro50($in['city'], $in['fy']);
        $r = self::exemption($in['basic'], $in['hra'], $in['rent'], $in['months'], $metro);
        $notes = ['HRA exemption is available only under the old tax regime.'];
        if (Money::cmp($r['rent'], '100000') > 0) {
            $notes[] = 'Annual rent is above Rs 1,00,000, so you must give your employer the landlord\'s PAN.';
        }
        if (in_array($in['city'], ['bengaluru', 'hyderabad', 'pune', 'ahmedabad'], true)) {
            $notes[] = $in['fy'] === '2025-26'
                ? 'For FY 2025-26 this city is treated as non-metro (40%). From FY 2026-27 it qualifies for 50% under the Income-tax Rules, 2026.'
                : 'From FY 2026-27 this city qualifies for the 50% limit under the Income-tax Rules, 2026.';
        }
        return [
            'highlights' => [['HRA exempt (per year)', Fmt::rs0($r['exempt'])], ['HRA taxable (per year)', Fmt::rs0($r['taxable'])]],
            'tables' => [['title' => 'Exemption is the lowest of these three', 'columns' => ['Rule', 'Amount (per year)'], 'rows' => [
                ['Actual HRA received', Fmt::rs($r['a'])],
                ['Rent paid minus 10% of basic + DA', Fmt::rs($r['b'])],
                [$r['pct'] . '% of basic + DA (' . ($metro ? 'metro' : 'non-metro') . ')', Fmt::rs($r['c'])],
            ]]],
            'notes' => $notes,
        ];
    }

    public function about(): array
    {
        return [['How HRA exemption works', 'The exempt part of House Rent Allowance is the lowest of: (1) the HRA actually received, (2) rent paid minus 10% of basic salary plus DA, and (3) 50% of basic plus DA in a metro city, or 40% elsewhere. The rest of the HRA is taxable. From FY 2026-27 the 50% list has eight cities: Delhi, Mumbai, Kolkata, Chennai, Bengaluru, Hyderabad, Pune and Ahmedabad.']];
    }
}
