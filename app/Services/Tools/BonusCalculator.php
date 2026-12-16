<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;

/** Statutory bonus under the Code on Wages, 2019 (replacing the Payment of Bonus Act, 1965). */
final class BonusCalculator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('wages', 'Monthly wages (basic + DA)', 'money', '', ['required' => true]),
            self::f('minimum_wage', 'Applicable minimum wage (per month, optional)', 'money', '0', ['help' => 'The bonus is worked out on Rs 7,000 or the minimum wage, whichever is higher.']),
            self::f('months', 'Months worked in the year', 'int', '12', ['min' => '1', 'max' => '12']),
            self::f('rate', 'Bonus rate (%)', 'percent', '8.33', ['min' => '8.33', 'max' => '20']),
        ];
    }

    public function compute(array $in): array
    {
        $eligible = Money::cmp($in['wages'], '21000') <= 0;
        $ceiling = Fmt::max('7000', $in['minimum_wage']);
        $calcWage = Fmt::min($in['wages'], $ceiling);
        $monthly = Money::percent($calcWage, $in['rate']);
        $annual = Money::mul($monthly, $in['months']);
        if ($eligible && Money::cmp($annual, '100') < 0) {
            $annual = '100';
        }
        if (!$eligible) {
            $monthly = $annual = '0';
        }
        return [
            'highlights' => [['Annual bonus', Fmt::rs0($annual)], ['Bonus per month', Fmt::rs($monthly)]],
            'rows' => [['Eligible (wages up to Rs 21,000)', $eligible ? 'Yes' : 'No'], ['Wage used for calculation', Fmt::rs($calcWage)], ['Bonus rate', Fmt::pct($in['rate'])]],
            'notes' => [
                'The minimum bonus is 8.33% (or Rs 100, whichever is higher) and the maximum is 20%, depending on the employer\'s allocable surplus.',
                'You must have worked at least 30 days in the year to qualify.',
                $eligible ? 'Bonus must be paid within 8 months of the close of the accounting year.' : 'Employees whose wages are above Rs 21,000 a month are not covered by statutory bonus.',
            ],
        ];
    }

    public function about(): array
    {
        return [['Statutory bonus', 'Employees earning up to Rs 21,000 a month (basic + DA) must get a yearly bonus of 8.33% to 20%. It is worked out on Rs 7,000 a month or the minimum wage, whichever is higher, even if actual wages are more. Since 21 November 2025 these rules come from the Code on Wages, 2019.']];
    }
}
