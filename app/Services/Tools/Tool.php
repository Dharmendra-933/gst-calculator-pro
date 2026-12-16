<?php
declare(strict_types=1);

namespace App\Services\Tools;

/**
 * A free calculator tool. Field definitions drive both the form (rendered
 * generically) and server-side validation; compute() returns a generic result:
 *   ['highlights' => [[label, value]], 'rows' => [[label, value, strong?]],
 *    'tables' => [['title', 'columns' => [], 'rows' => [[]]]], 'notes' => [string]]
 * All money values are formatted on the server (Money::format).
 */
abstract class Tool
{
    /**
     * Field: [name, label, type (money|number|percent|int|select|text|check), default, options?, help?, min?, max?, group?]
     * Use the f() helper for readability.
     */
    abstract public function fields(): array;

    abstract public function compute(array $in): array;

    /** Explanatory content: list of [heading, paragraph] pairs (plain text). */
    public function about(): array
    {
        return [];
    }

    protected static function f(string $name, string $label, string $type = 'money', mixed $default = '', array $extra = []): array
    {
        return ['name' => $name, 'label' => $label, 'type' => $type, 'default' => $default] + $extra;
    }
}
