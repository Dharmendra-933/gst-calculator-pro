<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\Database;

/**
 * Calculation history. Every query is scoped to the active company (tenant isolation):
 * the company id comes from the session (Auth::tenantId()), never from user input.
 */
final class CalculationHistory
{
    public const TYPES = ['gst_line' => 'GST calculation', 'gst_invoice' => 'Multi-item calculation', 'gst_reverse' => 'Reverse GST'];

    public static function create(string $type, ?string $title, array $input, array $result, string $taxable, string $tax, string $total): int
    {
        return Database::insert('calculation_history', [
            'company_id' => Auth::tenantId(),
            'user_id' => Auth::id(),
            'calc_type' => $type,
            'title' => $title !== null && $title !== '' ? mb_substr($title, 0, 190) : null,
            'input_json' => json_encode($input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'result_json' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'taxable_value' => $taxable,
            'tax_amount' => $tax,
            'total_amount' => $total,
        ]);
    }

    public static function find(int $id): ?array
    {
        $row = Database::fetch(
            'SELECT h.*, u.name AS user_name FROM calculation_history h LEFT JOIN users u ON u.id = h.user_id
              WHERE h.id = ? AND h.company_id = ?',
            [$id, Auth::tenantId()]
        );
        if ($row) {
            $row['input'] = json_decode($row['input_json'], true) ?: [];
            $row['result'] = json_decode($row['result_json'], true) ?: [];
        }
        return $row;
    }

    /** @return array{rows:list<array>, total:int} */
    public static function paginate(int $limit, int $offset, ?string $type = null, ?string $search = null): array
    {
        [$where, $params] = self::filters($type, $search);
        $total = (int) Database::value("SELECT COUNT(*) FROM calculation_history h WHERE $where", $params);
        $rows = Database::fetchAll(
            "SELECT h.id, h.calc_type, h.title, h.taxable_value, h.tax_amount, h.total_amount, h.created_at, u.name AS user_name
               FROM calculation_history h LEFT JOIN users u ON u.id = h.user_id
              WHERE $where ORDER BY h.id DESC LIMIT :lim OFFSET :off",
            $params + ['lim' => $limit, 'off' => $offset]
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /** Stream rows in chunks (memory-efficient export). */
    public static function eachChunk(callable $fn, ?string $type = null, ?string $search = null, int $chunk = 500): void
    {
        [$where, $params] = self::filters($type, $search);
        $lastId = PHP_INT_MAX;
        while (true) {
            $rows = Database::fetchAll(
                "SELECT h.id, h.calc_type, h.title, h.taxable_value, h.tax_amount, h.total_amount, h.created_at, u.name AS user_name
                   FROM calculation_history h LEFT JOIN users u ON u.id = h.user_id
                  WHERE $where AND h.id < :last ORDER BY h.id DESC LIMIT :lim",
                $params + ['last' => $lastId, 'lim' => $chunk]
            );
            if (!$rows) {
                break;
            }
            $fn($rows);
            $lastId = (int) end($rows)['id'];
        }
    }

    public static function delete(int $id): bool
    {
        return Database::query('DELETE FROM calculation_history WHERE id = ? AND company_id = ?', [$id, Auth::tenantId()])->rowCount() > 0;
    }

    public static function stats(): array
    {
        $cid = Auth::tenantId();
        return Database::fetch(
            "SELECT COUNT(*) AS total_count,
                    COALESCE(SUM(created_at >= CURDATE()), 0) AS today_count,
                    COALESCE(SUM(tax_amount), 0) AS tax_sum,
                    COALESCE(SUM(total_amount), 0) AS total_sum
               FROM calculation_history WHERE company_id = ?",
            [$cid]
        ) ?? [];
    }

    /**
     * Saved calculations per day for the last $days days (oldest first, zero-filled).
     * @return list<array{date:string, count:int, tax:string}>
     */
    public static function daily(int $days = 14): array
    {
        $days = max(1, min(90, $days));
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $rows = Database::fetchAll(
            'SELECT DATE(created_at) AS d, COUNT(*) AS c, COALESCE(SUM(tax_amount), 0) AS t
               FROM calculation_history WHERE company_id = ? AND created_at >= ? GROUP BY DATE(created_at)',
            [Auth::tenantId(), $from . ' 00:00:00']
        );
        $by = [];
        foreach ($rows as $r) {
            $by[(string) $r['d']] = $r;
        }
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $out[] = ['date' => $d, 'count' => (int) ($by[$d]['c'] ?? 0), 'tax' => (string) ($by[$d]['t'] ?? '0.00')];
        }
        return $out;
    }

    private static function filters(?string $type, ?string $search): array
    {
        $where = 'h.company_id = :cid';
        $params = ['cid' => Auth::tenantId()];
        if ($type !== null && isset(self::TYPES[$type])) {
            $where .= ' AND h.calc_type = :type';
            $params['type'] = $type;
        }
        if ($search !== null && $search !== '') {
            $where .= ' AND h.title LIKE :q';
            $params['q'] = '%' . addcslashes(mb_substr($search, 0, 100), '%_\\') . '%';
        }
        return [$where, $params];
    }
}
