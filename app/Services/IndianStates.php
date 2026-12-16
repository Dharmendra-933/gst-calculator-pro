<?php
declare(strict_types=1);

namespace App\Services;

/**
 * GST state / union-territory codes (first two digits of a GSTIN).
 * 'ut' = Union Territory without legislature: UTGST applies instead of SGST
 * on intra-territory supplies. Delhi, Puducherry and J&K have legislatures,
 * so SGST applies there.
 */
final class IndianStates
{
    private const STATES = [
        '01' => ['Jammu and Kashmir', 'state'],
        '02' => ['Himachal Pradesh', 'state'],
        '03' => ['Punjab', 'state'],
        '04' => ['Chandigarh', 'ut'],
        '05' => ['Uttarakhand', 'state'],
        '06' => ['Haryana', 'state'],
        '07' => ['Delhi', 'state'],
        '08' => ['Rajasthan', 'state'],
        '09' => ['Uttar Pradesh', 'state'],
        '10' => ['Bihar', 'state'],
        '11' => ['Sikkim', 'state'],
        '12' => ['Arunachal Pradesh', 'state'],
        '13' => ['Nagaland', 'state'],
        '14' => ['Manipur', 'state'],
        '15' => ['Mizoram', 'state'],
        '16' => ['Tripura', 'state'],
        '17' => ['Meghalaya', 'state'],
        '18' => ['Assam', 'state'],
        '19' => ['West Bengal', 'state'],
        '20' => ['Jharkhand', 'state'],
        '21' => ['Odisha', 'state'],
        '22' => ['Chhattisgarh', 'state'],
        '23' => ['Madhya Pradesh', 'state'],
        '24' => ['Gujarat', 'state'],
        '26' => ['Dadra and Nagar Haveli and Daman and Diu', 'ut'],
        '27' => ['Maharashtra', 'state'],
        '29' => ['Karnataka', 'state'],
        '30' => ['Goa', 'state'],
        '31' => ['Lakshadweep', 'ut'],
        '32' => ['Kerala', 'state'],
        '33' => ['Tamil Nadu', 'state'],
        '34' => ['Puducherry', 'state'],
        '35' => ['Andaman and Nicobar Islands', 'ut'],
        '36' => ['Telangana', 'state'],
        '37' => ['Andhra Pradesh', 'state'],
        '38' => ['Ladakh', 'ut'],
        '97' => ['Other Territory', 'ut'],
    ];

    /** Legacy codes still found on old GSTINs. */
    private const LEGACY = ['25' => 'Daman and Diu (merged into 26)', '28' => 'Andhra Pradesh (old, now 37)'];

    /** @return array<string,string> code => name */
    public static function all(): array
    {
        return array_map(static fn (array $s) => $s[0], self::STATES);
    }

    public static function name(string $code): ?string
    {
        return self::STATES[$code][0] ?? self::LEGACY[$code] ?? null;
    }

    public static function isUnionTerritoryWithoutLegislature(string $code): bool
    {
        return (self::STATES[$code][1] ?? '') === 'ut';
    }

    public static function isKnownCode(string $code): bool
    {
        return isset(self::STATES[$code]) || isset(self::LEGACY[$code]);
    }
}
