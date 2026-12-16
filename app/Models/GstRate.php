<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class GstRate
{
    /** Active rates for dropdowns, current first, legacy last. */
    public static function active(): array
    {
        $rows = Database::fetchAll('SELECT rate, label, is_legacy FROM gst_rates WHERE is_active = 1 ORDER BY is_legacy, sort_order, rate');
        foreach ($rows as &$r) {
            $r['rate'] = rtrim(rtrim((string) $r['rate'], '0'), '.') ?: '0';
            $r['is_legacy'] = (bool) $r['is_legacy'];
        }
        return $rows;
    }
}
