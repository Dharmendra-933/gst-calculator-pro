<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;
use App\Core\ValidationException;

final class WholesalePriceCalculator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('cost', 'Cost per unit (excluding GST)', 'money', '', ['required' => true]),
            self::f('mode', 'Pricing method', 'select', 'markup', ['options' => ['markup' => 'Markup on cost', 'margin' => 'Profit margin on selling price']]),
            self::f('percent', 'Markup / margin (%)', 'percent', '20', ['max' => '1000']),
            self::f('gst', 'GST rate (%)', 'select', '18', ['options' => ['0' => '0%', '3' => '3%', '5' => '5%', '18' => '18%', '40' => '40%', '12' => '12% (old slab)', '28' => '28% (old slab)']]),
            self::f('retail_markup', 'Retail markup on wholesale price (%)', 'percent', '30', ['max' => '1000', 'help' => 'Used to suggest a retail selling price.']),
        ];
    }

    public function compute(array $in): array
    {
        if ($in['mode'] === 'margin') {
            if (Money::cmp($in['percent'], '100') >= 0) {
                throw new ValidationException(['percent' => 'Margin must be below 100%.']);
            }
            $price = Money::div($in['cost'], Money::div(Money::sub('100', $in['percent']), '100'));
        } else {
            $price = Money::add($in['cost'], Money::percent($in['cost'], $in['percent']));
        }
        $price = Money::round($price);
        $profit = Money::sub($price, $in['cost']);
        $gst = Money::round(Money::percent($price, $in['gst']));
        $retail = Money::round(Money::add($price, Money::percent($price, $in['retail_markup'])));
        $retailGst = Money::round(Money::add($retail, Money::percent($retail, $in['gst'])));
        $margin = Money::isZero($price) ? '0' : Money::div(Money::mul($profit, '100'), $price);
        $markup = Money::isZero($in['cost']) ? '0' : Money::div(Money::mul($profit, '100'), $in['cost']);
        return [
            'highlights' => [['Wholesale price (excl. GST)', Fmt::rs($price)], ['Wholesale price incl. GST', Fmt::rs(Money::add($price, $gst))], ['Suggested retail price incl. GST', Fmt::rs($retailGst)]],
            'rows' => [['Profit per unit', Fmt::rs($profit)], ['Markup on cost', Fmt::pct($markup)], ['Margin on price', Fmt::pct($margin)], ['GST on wholesale price', Fmt::rs($gst)], ['Retail price excl. GST', Fmt::rs($retail)]],
            'notes' => ['Markup is profit as a % of cost; margin is profit as a % of selling price. A 25% markup is the same as a 20% margin.',
                'For packaged goods, the retail price you print must not exceed the MRP and must include all taxes.'],
        ];
    }

    public function about(): array
    {
        return [['Wholesale pricing', 'Set wholesale prices that cover your cost and leave room for the retailer\'s margin. GST is charged on top of the wholesale price, and the retailer can claim it as input tax credit.']];
    }
}
