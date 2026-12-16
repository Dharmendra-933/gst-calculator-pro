<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;
use App\Core\ValidationException;

/** Validates raw tool input against Tool::fields() definitions. */
final class Input
{
    /** Upper bound for any number field without its own max (Rs 1 lakh crore); keeps BCMath results in range. */
    public const DEFAULT_MAX = '1000000000000';
    public const DEFAULT_MAX_LABEL = '10,00,00,00,00,000';

    public static function clean(array $fields, array $raw): array
    {
        $out = [];
        $errors = [];
        foreach ($fields as $f) {
            $name = $f['name'];
            $v = $raw[$name] ?? null;
            if (is_string($v)) {
                $v = trim($v);
            }
            switch ($f['type']) {
                case 'check':
                    $out[$name] = filter_var($v ?? $f['default'], FILTER_VALIDATE_BOOLEAN);
                    break;
                case 'select':
                    $v = ($v === null || $v === '') ? (string) $f['default'] : (string) $v;
                    if (!array_key_exists($v, $f['options'])) {
                        $errors[$name] = $f['label'] . ' has an invalid value.';
                    }
                    $out[$name] = $v;
                    break;
                case 'text':
                    $v = (string) ($v ?? $f['default']);
                    if (mb_strlen($v) > (int) ($f['max'] ?? 100)) {
                        $errors[$name] = $f['label'] . ' is too long.';
                    }
                    $out[$name] = $v;
                    break;
                default: // money, number, percent, int
                    if ($v === null || $v === '') {
                        $v = (string) $f['default'];
                    }
                    $v = str_replace(',', '', (string) $v);
                    if ($v === '') {
                        if (!empty($f['required'])) {
                            $errors[$name] = $f['label'] . ' is required.';
                        }
                        $out[$name] = '0';
                        break;
                    }
                    if (!Money::isNumeric($v) || ($f['type'] === 'int' && !preg_match('/^-?\d+$/', $v))) {
                        $errors[$name] = $f['label'] . ($f['type'] === 'int' ? ' must be a whole number.' : ' must be a number.');
                        $out[$name] = '0';
                        break;
                    }
                    $min = $f['min'] ?? '0';
                    if (Money::cmp($v, $min) < 0) {
                        $errors[$name] = $f['label'] . ' must be at least ' . $min . '.';
                    } elseif (Money::cmp($v, $f['max'] ?? self::DEFAULT_MAX) > 0) {
                        $errors[$name] = $f['label'] . ' cannot be more than ' . ($f['max'] ?? self::DEFAULT_MAX_LABEL) . '.';
                    }
                    $out[$name] = Money::n($v);
            }
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        return $out;
    }
}
