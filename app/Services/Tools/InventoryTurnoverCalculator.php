<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;
use App\Core\ValidationException;

final class InventoryTurnoverCalculator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('cogs', 'Cost of goods sold for the period', 'money', '', ['required' => true]),
            self::f('opening', 'Opening inventory value', 'money', '', ['required' => true]),
            self::f('closing', 'Closing inventory value', 'money', '', ['required' => true]),
            self::f('days', 'Days in the period', 'int', '365', ['min' => '1', 'max' => '3660']),
        ];
    }

    public function compute(array $in): array
    {
        $avg = Money::div(Money::add($in['opening'], $in['closing']), '2');
        if (Money::cmp($avg, '0') <= 0) {
            throw new ValidationException(['opening' => 'Average inventory must be greater than zero.']);
        }
        $ratio = Money::div($in['cogs'], $avg);
        $daysOnHand = Money::isZero($ratio) ? null : Money::div($in['days'], $ratio);
        return [
            'highlights' => [['Inventory turnover ratio', Fmt::num($ratio) . ' times'], ['Days of inventory on hand', $daysOnHand === null ? '-' : Fmt::num($daysOnHand, 1) . ' days']],
            'rows' => [['Average inventory', Fmt::rs($avg)]],
            'notes' => ['Turnover = cost of goods sold / average inventory, where average = (opening + closing) / 2. A higher ratio means stock sells faster.'],
        ];
    }

    public function about(): array
    {
        return [['Inventory turnover', 'This ratio shows how many times you sell and replace your stock in a period. A low ratio can mean overstocking or slow-moving items; a very high one can mean frequent stock-outs.']];
    }
}
