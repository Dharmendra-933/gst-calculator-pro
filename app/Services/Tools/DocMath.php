<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;
use App\Core\ValidationException;

/** Safe access to document rows sent by the browser. */
final class DocMath
{
    public function __construct(private array $sections)
    {
    }

    public static function num(mixed $v, string $what): ?string
    {
        if (is_string($v)) {
            $v = str_replace(',', '', trim($v));
        }
        if ($v === null || $v === '') {
            return null;
        }
        if (!Money::isNumeric($v)) {
            throw new ValidationException(['number' => "$what must be a number."]);
        }
        return Money::n($v);
    }

    /** @return list<array> */
    public function rows(string $key): array
    {
        $rows = $this->sections[$key] ?? [];
        if (!is_array($rows) || count($rows) > 300) {
            throw new ValidationException(['rows' => 'Too many rows (maximum 300).']);
        }
        return array_values(array_map(static fn ($r) => is_array($r) ? $r : [], $rows));
    }

    public function sum(string $key, string $field = 'amount'): string
    {
        $t = '0';
        foreach ($this->rows($key) as $r) {
            $t = Money::add($t, self::num($r[$field] ?? null, 'Amount') ?? '0');
        }
        return Money::round($t);
    }
}
