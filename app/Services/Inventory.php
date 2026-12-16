<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Money;

/** Stock ledger: quantities only move through stock_movements rows (never by overwriting a balance). */
final class Inventory
{
    public static function move(int $productId, string $date, string $in, string $out, string $source, ?int $sourceId, ?string $note): void
    {
        Database::insert('stock_movements', ['company_id' => Auth::tenantId(), 'product_id' => $productId, 'move_date' => $date,
            'qty_in' => Money::n($in), 'qty_out' => Money::n($out), 'source_type' => $source, 'source_id' => $sourceId,
            'note' => $note !== null ? mb_substr($note, 0, 255) : null, 'created_by' => Auth::id()]);
    }

    /** Mirror every movement of a cancelled document. */
    public static function reverseSource(string $source, int $sourceId, string $date, string $note): void
    {
        $rows = Database::fetchAll('SELECT product_id, qty_in, qty_out FROM stock_movements WHERE company_id = ? AND source_type = ? AND source_id = ?',
            [Auth::tenantId(), $source, $sourceId]);
        foreach ($rows as $r) {
            self::move((int) $r['product_id'], $date, (string) $r['qty_out'], (string) $r['qty_in'], 'cancel', $sourceId, $note);
        }
    }

    public static function stockOf(int $productId): string
    {
        return (string) (Database::value('SELECT COALESCE(SUM(qty_in - qty_out), 0) FROM stock_movements WHERE company_id = ? AND product_id = ?',
            [Auth::tenantId(), $productId]) ?? '0');
    }

    /** @return list<array> products with current stock and value at purchase price */
    public static function summary(?string $search = null, bool $lowOnly = false): array
    {
        $params = [Auth::tenantId()];
        $where = "p.company_id = ? AND p.item_type = 'goods' AND p.track_stock = 1 AND p.is_active = 1";
        if ($search !== null && $search !== '') {
            $where .= ' AND (p.name LIKE ? OR p.sku LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        $rows = Database::fetchAll(
            "SELECT p.id, p.name, p.sku, p.hsn, p.unit, p.purchase_price, p.reorder_level,
                    COALESCE(SUM(m.qty_in), 0) AS qty_in, COALESCE(SUM(m.qty_out), 0) AS qty_out
               FROM products p LEFT JOIN stock_movements m ON m.product_id = p.id AND m.company_id = p.company_id
              WHERE $where GROUP BY p.id ORDER BY p.name LIMIT 1000", $params);
        $out = [];
        foreach ($rows as $r) {
            $r['stock'] = Money::sub($r['qty_in'], $r['qty_out']);
            $r['value'] = Money::round(Money::mul($r['stock'], $r['purchase_price']));
            $r['low'] = Money::cmp($r['reorder_level'], '0') > 0 && Money::cmp($r['stock'], $r['reorder_level']) <= 0;
            if (!$lowOnly || $r['low']) {
                $out[] = $r;
            }
        }
        return $out;
    }

    public static function movements(int $productId, int $limit = 200): array
    {
        return Database::fetchAll('SELECT * FROM stock_movements WHERE company_id = ? AND product_id = ? ORDER BY move_date DESC, id DESC LIMIT ' . max(1, $limit),
            [Auth::tenantId(), $productId]);
    }

    /** Format a quantity without trailing zeros (12.500 -> 12.5). */
    public static function qty(mixed $q): string
    {
        $s = Money::n($q);
        return str_contains($s, '.') ? (rtrim(rtrim($s, '0'), '.') ?: '0') : $s;
    }
}
