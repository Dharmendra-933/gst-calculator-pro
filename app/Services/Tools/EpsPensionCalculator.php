<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;

/** EPS monthly pension: pensionable salary x pensionable service / 70. */
final class EpsPensionCalculator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('salary', 'Average monthly basic + DA (last 60 months)', 'money', '', ['required' => true]),
            self::f('ceiling', 'Pensionable salary limit', 'select', '15000', ['options' => ['15000' => 'Rs 15,000 (standard)', '25000' => 'Rs 25,000 (revised wage ceiling)', 'none' => 'No limit (higher pension option)'],
                'help' => 'The EPF wage ceiling rose to Rs 25,000 from 17-Sep-2026. Check with EPFO how it applies to your pension.']),
            self::f('years', 'Years of EPS service', 'int', '', ['required' => true, 'max' => '50']),
            self::f('months', 'Extra months', 'int', '0', ['max' => '11']),
            self::f('age', 'Age when pension starts', 'int', '58', ['min' => '50', 'max' => '60']),
        ];
    }

    public function compute(array $in): array
    {
        $actual = Money::add($in['years'], Money::div($in['months'], '12'));
        $eligible = Money::cmp($actual, '10') >= 0;
        $service = (int) $in['years'] + ((int) $in['months'] >= 6 ? 1 : 0);
        $bonus = $service >= 20 ? 2 : 0;
        $salary = $in['ceiling'] === 'none' ? $in['salary'] : Fmt::min($in['salary'], $in['ceiling']);
        $pension = Money::div(Money::mul($salary, (string) ($service + $bonus)), '70');
        $age = (int) $in['age'];
        $adjust = 'None (pension at 58)';
        if ($age < 58) {
            $pension = Money::mul($pension, bcpow('0.96', (string) (58 - $age), Money::SCALE));
            $adjust = 'Reduced by 4% for each year before 58 (' . (58 - $age) . ' years)';
        } elseif ($age > 58) {
            $pension = Money::mul($pension, bcpow('1.04', (string) ($age - 58), Money::SCALE));
            $adjust = 'Increased by 4% for each year deferred after 58';
        }
        $notes = [];
        if ($eligible && $age >= 58 && Money::cmp($pension, '1000') < 0) {
            $pension = '1000';
            $notes[] = 'The minimum EPS pension of Rs 1,000 per month applies.';
        }
        if (!$eligible) {
            $pension = '0';
            $notes[] = 'Monthly pension needs at least 10 years of service. With less, you can take a withdrawal benefit instead.';
        }
        $notes[] = 'Service of 6 months or more is rounded up to a full year. 2 bonus years are added after 20 years of service.';
        $notes[] = 'Service under different wage ceilings may be calculated in parts by EPFO. Treat this as an estimate.';
        return [
            'highlights' => [['Estimated monthly pension', Fmt::rs0($pension)]],
            'rows' => [['Pensionable salary', Fmt::rs($salary)], ['Pensionable service', ($service + $bonus) . ' years' . ($bonus ? ' (incl. 2 bonus years)' : '')],
                ['Age adjustment', $adjust], ['Eligible for monthly pension', $eligible ? 'Yes' : 'No']],
            'notes' => $notes,
        ];
    }

    public function about(): array
    {
        return [['EPS pension formula', 'Under the Employees\' Pension Scheme, monthly pension = pensionable salary x pensionable service / 70. Pensionable salary is the average basic + DA of the last 60 months, capped at the wage ceiling unless you chose the higher pension option.']];
    }
}
