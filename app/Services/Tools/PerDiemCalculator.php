<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;

final class PerDiemCalculator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('days', 'Number of travel days (including first and last day)', 'int', '', ['required' => true, 'min' => '1', 'max' => '365']),
            self::f('daily', 'Daily allowance for meals & incidentals', 'money', '', ['required' => true]),
            self::f('partial_pct', 'First / last day payable (%)', 'percent', '75', ['max' => '100']),
            self::f('nights', 'Hotel nights', 'int', '0', ['max' => '365']),
            self::f('lodging', 'Lodging allowance per night', 'money', '0'),
            self::f('meals_provided', 'Deduction for meals already provided', 'money', '0'),
            self::f('advance', 'Advance already paid', 'money', '0'),
        ];
    }

    public function compute(array $in): array
    {
        $days = (int) $in['days'];
        $partialDays = $days >= 2 ? 2 : 1;
        $fullDays = max(0, $days - 2);
        $partialAmt = Money::mul(Money::percent($in['daily'], $in['partial_pct']), (string) $partialDays);
        $fullAmt = Money::mul($in['daily'], (string) $fullDays);
        $mie = Money::add($partialAmt, $fullAmt);
        $lodging = Money::mul($in['lodging'], $in['nights']);
        $total = Fmt::max('0', Money::sub(Money::add($mie, $lodging), $in['meals_provided']));
        $balance = Money::sub($total, $in['advance']);
        return [
            'highlights' => [['Total per diem', Fmt::rs($total)], [Money::isNegative($balance) ? 'To be returned by employee' : 'Balance payable to employee', Fmt::rs(ltrim($balance, '-'))]],
            'rows' => [['Full days (' . $fullDays . ')', Fmt::rs($fullAmt)], ['First/last days (' . $partialDays . ' at ' . Fmt::pct($in['partial_pct']) . ')', Fmt::rs($partialAmt)],
                ['Lodging (' . $in['nights'] . ' nights)', Fmt::rs($lodging)], ['Less meals provided', '- ' . Fmt::rs($in['meals_provided'])]],
            'notes' => ['Per diem rates depend on your company travel policy and city category.'],
        ];
    }

    public function about(): array
    {
        return [['Per diem', 'A per diem is a fixed daily allowance for meals, lodging and small expenses on business travel. It avoids collecting a bill for every small expense.']];
    }
}
