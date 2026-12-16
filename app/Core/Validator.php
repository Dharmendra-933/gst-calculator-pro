<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\Gstin;

/**
 * Server-side validation. Rules are pipe-separated strings, e.g.
 *   ['email' => 'required|email|max:190', 'amount' => 'required|decimal|min:0']
 * validate() returns the cleaned data (trimmed strings, only declared keys)
 * or throws ValidationException.
 */
final class Validator
{
    public static function validate(array $input, array $rules, array $labels = []): array
    {
        $errors = [];
        $clean = [];
        foreach ($rules as $field => $ruleString) {
            $value = $input[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }
            $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $rulesList = explode('|', $ruleString);
            $isRequired = in_array('required', $rulesList, true);
            $isEmpty = $value === null || $value === '' || $value === [];

            if ($isEmpty) {
                if ($isRequired) {
                    $errors[$field] = "$label is required.";
                }
                $clean[$field] = in_array('nullable', $rulesList, true) ? null : ($value ?? '');
                continue;
            }

            foreach ($rulesList as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $error = self::check($name, $arg, $value, $label, $input);
                if ($error !== null) {
                    $errors[$field] = $error;
                    break;
                }
            }
            $clean[$field] = $value;
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        return $clean;
    }

    private static function check(string $rule, ?string $arg, mixed $value, string $label, array $input): ?string
    {
        switch ($rule) {
            case 'required':
            case 'nullable':
                return null;
            case 'string':
                return is_string($value) ? null : "$label must be text.";
            case 'email':
                return is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) && strlen($value) <= 190 ? null : "$label must be a valid email address.";
            case 'max':
                return is_string($value) && mb_strlen($value) > (int) $arg ? "$label may not exceed $arg characters." : null;
            case 'minlen':
                return is_string($value) && mb_strlen($value) < (int) $arg ? "$label must be at least $arg characters." : null;
            case 'int':
                return filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "$label must be a whole number.";
            case 'decimal':
                return Money::isNumeric($value) ? null : "$label must be a number.";
            case 'min':
                return Money::isNumeric($value) && Money::cmp((string) $value, (string) $arg) < 0 ? "$label must be at least $arg." : null;
            case 'maxval':
                return Money::isNumeric($value) && Money::cmp((string) $value, (string) $arg) > 0 ? "$label may not exceed $arg." : null;
            case 'in':
                return in_array((string) $value, explode(',', (string) $arg), true) ? null : "$label has an invalid value.";
            case 'same':
                return ($input[$arg] ?? null) === $value ? null : "$label does not match.";
            case 'gstin':
                return Gstin::isValid((string) $value) ? null : "$label is not a valid GSTIN (format or checksum failed).";
            case 'pan':
                return preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', strtoupper((string) $value)) ? null : "$label is not a valid PAN.";
            case 'state_code':
                return array_key_exists((string) $value, \App\Services\IndianStates::all()) ? null : "$label is not a valid GST state code.";
            case 'password':
                return self::passwordStrength((string) $value, $label);
            case 'url':
                return filter_var($value, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', (string) $value) ? null : "$label must be a valid http(s) URL.";
            case 'date':
                $d = \DateTime::createFromFormat('Y-m-d', (string) $value);
                return $d && $d->format('Y-m-d') === $value ? null : "$label must be a valid date (YYYY-MM-DD).";
            case 'regex':
                return preg_match((string) $arg, (string) $value) ? null : "$label has an invalid format.";
            case 'array':
                return is_array($value) ? null : "$label must be a list.";
            default:
                throw new \LogicException("Unknown validation rule: $rule");
        }
    }

    public static function passwordStrength(string $password, string $label = 'Password'): ?string
    {
        $min = (int) Config::get('security.password_min_length', 10);
        if (mb_strlen($password) < $min) {
            return "$label must be at least $min characters.";
        }
        if (strlen($password) > 200) {
            return "$label is too long.";
        }
        $classes = (int) preg_match('/[a-z]/', $password) + (int) preg_match('/[A-Z]/', $password)
            + (int) preg_match('/\d/', $password) + (int) preg_match('/[^A-Za-z0-9]/', $password);
        return $classes >= 3 ? null : "$label must contain at least three of: lowercase, uppercase, digit, symbol.";
    }
}
