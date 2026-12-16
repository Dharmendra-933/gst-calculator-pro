<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;

final class ReorderPointCalculator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('daily', 'Average daily sales (units)', 'number', '', ['required' => true]),
            self::f('lead', 'Average lead time (days)', 'number', '', ['required' => true]),
            self::f('max_daily', 'Maximum daily sales (units)', 'number', '0', ['group' => 'Safety stock', 'help' => 'Leave 0 to skip safety stock.']),
            self::f('max_lead', 'Maximum lead time (days)', 'number', '0', ['group' => 'Safety stock']),
        ];
    }

    public function compute(array $in): array
    {
        $leadDemand = Money::mul($in['daily'], $in['lead']);
        $safety = '0';
        if (Money::cmp($in['max_daily'], '0') > 0 && Money::cmp($in['max_lead'], '0') > 0) {
            $safety = Fmt::max('0', Money::sub(Money::mul($in['max_daily'], $in['max_lead']), $leadDemand));
        }
        $rop = Fmt::ceil(Money::add($leadDemand, $safety));
        return [
            'highlights' => [['Reorder point', Fmt::num($rop, 0) . ' units'], ['Safety stock', Fmt::num(Fmt::ceil($safety), 0) . ' units']],
            'rows' => [['Lead time demand', Fmt::num($leadDemand) . ' units']],
            'notes' => ['Reorder point = (average daily sales x lead time) + safety stock. Safety stock = (max daily sales x max lead time) - (average daily sales x average lead time).',
                'Place a new purchase order when stock falls to the reorder point.'],
        ];
    }

    public function about(): array
    {
        return [['What is a reorder point?', 'The reorder point is the stock level at which you should place a new order so that fresh stock arrives before you run out.']];
    }
}
