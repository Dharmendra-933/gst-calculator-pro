<?php
declare(strict_types=1);

namespace App\Services;

/**
 * GSTIN structure and checksum validation (offline). This confirms the number is
 * well-formed; it does NOT confirm registration status, which can only be checked
 * on the official GST portal (https://services.gst.gov.in/services/searchtp).
 *
 * Format: 2-digit state code + 10-char PAN + entity number + 'Z' (default) + check char.
 */
final class Gstin
{
    private const CHARS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public static function normalize(string $gstin): string
    {
        return strtoupper(preg_replace('/\s+/', '', $gstin) ?? '');
    }

    public static function isValidFormat(string $gstin): bool
    {
        $g = self::normalize($gstin);
        // Regular taxpayer format. Position 14 is 'Z' for most registrations.
        return preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z][A-Z][0-9A-Z]$/', $g) === 1
            && IndianStates::isKnownCode(substr($g, 0, 2));
    }

    public static function checksumChar(string $first14): string
    {
        $sum = 0;
        $len = strlen(self::CHARS);
        for ($i = 0; $i < 14; $i++) {
            $value = strpos(self::CHARS, $first14[$i]);
            if ($value === false) {
                throw new \InvalidArgumentException('Invalid GSTIN character.');
            }
            $factor = ($i % 2 === 0) ? 1 : 2;
            $product = $value * $factor;
            $sum += intdiv($product, $len) + ($product % $len);
        }
        $check = ($len - ($sum % $len)) % $len;
        return self::CHARS[$check];
    }

    public static function isValid(string $gstin): bool
    {
        $g = self::normalize($gstin);
        if (!self::isValidFormat($g)) {
            return false;
        }
        return self::checksumChar(substr($g, 0, 14)) === $g[14];
    }

    /** @return array{valid:bool, gstin:string, state_code?:string, state?:string|null, pan?:string, message:string} */
    public static function inspect(string $gstin): array
    {
        $g = self::normalize($gstin);
        if (strlen($g) !== 15) {
            return ['valid' => false, 'gstin' => $g, 'message' => 'GSTIN must be exactly 15 characters.'];
        }
        if (!self::isValidFormat($g)) {
            return ['valid' => false, 'gstin' => $g, 'message' => 'GSTIN format is invalid.'];
        }
        $expected = self::checksumChar(substr($g, 0, 14));
        $ok = $expected === $g[14];
        return [
            'valid' => $ok,
            'gstin' => $g,
            'state_code' => substr($g, 0, 2),
            'state' => IndianStates::name(substr($g, 0, 2)),
            'pan' => substr($g, 2, 10),
            'message' => $ok
                ? 'Format and checksum are valid. Verify registration status on the GST portal.'
                : 'Checksum failed (last character should be ' . $expected . '). Please re-check the number.',
        ];
    }
}
