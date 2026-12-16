<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;
use App\Core\ValidationException;

final class EoqCalculator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('demand', 'Annual demand (units)', 'number', '', ['required' => true]),
            self::f('order_cost', 'Cost per order', 'money', '', ['required' => true]),
            self::f('holding_cost', 'Holding cost per unit per year', 'money', '', ['required' => true]),
        ];
    }

    public function compute(array $in): array
    {
        if (Money::cmp($in['holding_cost'], '0') <= 0 || Money::cmp($in['demand'], '0') <= 0) {
            throw new ValidationException(['holding_cost' => 'Demand and holding cost must be greater than zero.']);
        }
        $eoq = bcsqrt(Money::div(Money::mul(Money::mul('2', $in['demand']), $in['order_cost']), $in['holding_cost']), Money::SCALE);
        if (Money::isZero($eoq)) {
            throw new ValidationException(['order_cost' => 'Cost per order must be greater than zero.']);
        }
        $orders = Money::div($in['demand'], $eoq);
        $orderingCost = Money::mul($orders, $in['order_cost']);
        $holding = Money::mul(Money::div($eoq, '2'), $in['holding_cost']);
        return [
            'highlights' => [['Economic order quantity', Fmt::num($eoq, 0) . ' units'], ['Orders per year', Fmt::num($orders, 1)], ['Total yearly cost', Fmt::rs0(Money::add($orderingCost, $holding))]],
            'rows' => [['Days between orders', Fmt::num(Money::div('365', $orders), 1)], ['Annual ordering cost', Fmt::rs($orderingCost)], ['Annual holding cost', Fmt::rs($holding)]],
            'notes' => ['EOQ = square root of (2 x annual demand x cost per order / holding cost per unit). At EOQ the ordering and holding costs are equal.'],
        ];
    }

    public function about(): array
    {
        return [['Economic Order Quantity', 'EOQ is the order size that keeps the total of ordering costs (transport, paperwork) and holding costs (storage, insurance, capital) as low as possible.']];
    }
}
