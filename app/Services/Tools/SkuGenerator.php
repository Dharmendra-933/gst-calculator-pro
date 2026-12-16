<?php
declare(strict_types=1);

namespace App\Services\Tools;

final class SkuGenerator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('category', 'Category', 'text', '', ['max' => 40, 'help' => 'e.g. T-Shirt']),
            self::f('brand', 'Brand', 'text', '', ['max' => 40]),
            self::f('attr1', 'Attribute 1 (e.g. colour)', 'text', '', ['max' => 40]),
            self::f('attr2', 'Attribute 2 (e.g. size)', 'text', '', ['max' => 40]),
            self::f('letters', 'Letters per part', 'select', '3', ['options' => ['2' => '2', '3' => '3', '4' => '4']]),
            self::f('separator', 'Separator', 'select', '-', ['options' => ['-' => 'Hyphen (-)', '_' => 'Underscore (_)', 'none' => 'None']]),
            self::f('start', 'Starting number', 'int', '1', ['max' => '999999']),
            self::f('count', 'How many SKUs', 'int', '10', ['min' => '1', 'max' => '200']),
            self::f('digits', 'Number of digits', 'int', '4', ['min' => '1', 'max' => '8']),
        ];
    }

    public function compute(array $in): array
    {
        $parts = [];
        foreach (['category', 'brand', 'attr1', 'attr2'] as $k) {
            $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $in[$k]) ?? '');
            if ($clean !== '') {
                $parts[] = substr($clean, 0, (int) $in['letters']);
            }
        }
        $rows = [];
        $start = (int) $in['start'];
        for ($i = 0; $i < (int) $in['count']; $i++) {
            $num = str_pad((string) ($start + $i), (int) $in['digits'], '0', STR_PAD_LEFT);
            $rows[] = [(string) ($i + 1), implode($in['separator'] === 'none' ? '' : $in['separator'], array_merge($parts, [$num]))];
        }
        return [
            'highlights' => [['First SKU', $rows[0][1]]],
            'tables' => [['title' => 'Generated SKUs', 'columns' => ['#', 'SKU'], 'rows' => $rows, 'copy' => true]],
            'notes' => ['Keep SKUs short, readable and unique. Avoid letters like O and I that look like 0 and 1.'],
        ];
    }

    public function about(): array
    {
        return [['What is a SKU?', 'A Stock Keeping Unit is your own internal code for each product variant (for example T-shirt, brand, blue, medium). It makes stock counts, orders and reports easier to track.']];
    }
}
