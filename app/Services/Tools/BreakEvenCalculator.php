<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;
use App\Core\ValidationException;

final class BreakEvenCalculator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('fixed', 'Fixed costs (rent, salaries... per period)', 'money', '', ['required' => true]),
            self::f('price', 'Selling price per unit', 'money', '', ['required' => true]),
            self::f('variable', 'Variable cost per unit', 'money', '', ['required' => true]),
            self::f('target', 'Target profit (optional)', 'money', '0'),
        ];
    }

    public function compute(array $in): array
    {
        $contribution = Money::sub($in['price'], $in['variable']);
        if (Money::cmp($contribution, '0') <= 0) {
            throw new ValidationException(['price' => 'Selling price must be higher than the variable cost per unit.']);
        }
        $units = Fmt::ceil(Money::div($in['fixed'], $contribution));
        $ratio = Money::div(Money::mul($contribution, '100'), $in['price']);
        $rows = [['Contribution margin per unit', Fmt::rs($contribution)], ['Contribution margin ratio', Fmt::pct($ratio)]];
        if (Money::cmp($in['target'], '0') > 0) {
            $tUnits = Fmt::ceil(Money::div(Money::add($in['fixed'], $in['target']), $contribution));
            $rows[] = ['Units needed for target profit', Fmt::num($tUnits, 0)];
            $rows[] = ['Revenue needed for target profit', Fmt::rs(Money::mul($tUnits, $in['price']))];
        }
        return [
            'highlights' => [['Break-even units', Fmt::num($units, 0)], ['Break-even revenue', Fmt::rs0(Money::mul($units, $in['price']))]],
            'rows' => $rows,
            'notes' => ['Break-even units = fixed costs / (selling price - variable cost per unit). Every unit sold beyond this point adds profit.'],
        ];
    }

    public function about(): array
    {
        return [['Break-even point', 'The break-even point is where total revenue equals total costs: you make neither a profit nor a loss. It shows the minimum sales you need to cover your costs.']];
    }
}
