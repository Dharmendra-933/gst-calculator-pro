<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;

final class RevenueForecaster extends Tool
{
    public function fields(): array
    {
        return [
            self::f('revenue', 'Current monthly revenue', 'money', '', ['required' => true]),
            self::f('growth', 'Expected monthly growth (%)', 'percent', '5', ['min' => '-50', 'max' => '100']),
            self::f('expenses', 'Current monthly expenses', 'money', '0'),
            self::f('expense_growth', 'Monthly expense growth (%)', 'percent', '2', ['min' => '-50', 'max' => '100']),
            self::f('months', 'Months to forecast', 'int', '12', ['min' => '1', 'max' => '60']),
        ];
    }

    public function compute(array $in): array
    {
        $rev = $in['revenue'];
        $exp = $in['expenses'];
        $tRev = $tExp = '0';
        $rows = [];
        for ($m = 1; $m <= (int) $in['months']; $m++) {
            $profit = Money::sub($rev, $exp);
            $tRev = Money::add($tRev, $rev);
            $tExp = Money::add($tExp, $exp);
            $rows[] = ['Month ' . $m, Fmt::rs0($rev), Fmt::rs0($exp), Fmt::rs0($profit)];
            $rev = Money::add($rev, Money::percent($rev, $in['growth']));
            $exp = Money::add($exp, Money::percent($exp, $in['expense_growth']));
        }
        $tProfit = Money::sub($tRev, $tExp);
        return [
            'highlights' => [['Total revenue', Fmt::rs0($tRev)], ['Total profit', Fmt::rs0($tProfit)], ['Last month revenue', $rows[count($rows) - 1][1]]],
            'tables' => [['title' => 'Monthly forecast', 'columns' => ['Month', 'Revenue', 'Expenses', 'Profit'], 'rows' => $rows]],
            'notes' => ['A projection based on constant growth rates, not a guarantee. Revise it as actual figures come in.'],
        ];
    }

    public function about(): array
    {
        return [['Revenue forecasting', 'Forecasting helps you plan hiring, stock purchases and cash needs. Start from current monthly revenue and a realistic growth rate based on your recent months.']];
    }
}
