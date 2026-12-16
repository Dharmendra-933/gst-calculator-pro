<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Money;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Models\GstRate;
use App\Services\Billing;
use App\Services\Inventory;

final class ProductController extends Controller
{
    private static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM products WHERE id = ? AND company_id = ?', [$id, Auth::tenantId()]);
    }

    public function index(Request $request): Response
    {
        [$page, $perPage, $offset] = $this->paging($request, 25);
        $q = trim((string) $request->query('q', ''));
        $params = [Auth::tenantId()];
        $where = 'p.company_id = ? AND p.is_active = 1';
        if ($q !== '') {
            $where .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.hsn LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        $total = (int) Database::value("SELECT COUNT(*) FROM products p WHERE $where", $params);
        $rows = Database::fetchAll("SELECT p.*, (SELECT COALESCE(SUM(m.qty_in - m.qty_out), 0) FROM stock_movements m WHERE m.product_id = p.id) AS stock
            FROM products p WHERE $where ORDER BY p.name LIMIT $perPage OFFSET $offset", $params);
        return $this->view('products/index', ['title' => 'Products & services', 'rows' => $rows, 'total' => $total, 'page' => $page, 'perPage' => $perPage, 'q' => $q]);
    }

    public function create(Request $request): Response
    {
        return $this->view('products/form', ['title' => 'New product or service', 'p' => null, 'rates' => GstRate::active(), 'units' => Billing::UNITS]);
    }

    public function edit(Request $request, string $id): Response
    {
        $p = self::find((int) $id) ?? throw new HttpException(404);
        return $this->view('products/form', ['title' => 'Edit ' . $p['name'], 'p' => $p, 'rates' => GstRate::active(), 'units' => Billing::UNITS]);
    }

    private function validated(Request $request, bool $creating, ?int $id = null): array
    {
        $in = $request->all();
        $rules = [
            'item_type' => 'required|in:goods,service',
            'name' => 'required|string|minlen:2|max:190',
            'sku' => 'nullable|string|max:60|regex:/^[A-Za-z0-9._\-\/]+$/',
            'hsn' => 'nullable|regex:/^\d{4}(\d{2})?(\d{2})?$/',
            'unit' => 'required|in:' . implode(',', Billing::UNITS),
            'sale_price' => 'nullable|decimal|min:0|maxval:1000000000000',
            'purchase_price' => 'nullable|decimal|min:0|maxval:1000000000000',
            'price_mode' => 'required|in:exclusive,inclusive',
            'gst_rate' => 'required|decimal',
            'cess_rate' => 'nullable|decimal|min:0|maxval:400',
            'reorder_level' => 'nullable|decimal|min:0|maxval:1000000000',
        ];
        if ($creating) {
            $rules['opening_stock'] = 'nullable|decimal|min:0|maxval:1000000000';
        }
        $d = Validator::validate($in, $rules, ['hsn' => 'HSN/SAC code', 'sku' => 'SKU / item code']);
        $rate = rtrim(rtrim(Money::n($d['gst_rate']), '0'), '.') ?: '0';
        if (!in_array($rate, array_column(GstRate::active(), 'rate'), true)) {
            throw new ValidationException(['gst_rate' => 'Choose a rate from the list.']);
        }
        if ($d['sku'] && Database::value('SELECT id FROM products WHERE company_id = ? AND sku = ? AND id <> ?', [Auth::tenantId(), $d['sku'], $id ?? 0])) {
            throw new ValidationException(['sku' => 'Another item already uses this SKU.']);
        }
        $row = [
            'item_type' => $d['item_type'], 'name' => $d['name'], 'sku' => $d['sku'] ?: null, 'hsn' => $d['hsn'] ?: null, 'unit' => $d['unit'],
            'sale_price' => Money::round($d['sale_price'] ?: '0'), 'purchase_price' => Money::round($d['purchase_price'] ?: '0'),
            'price_mode' => $d['price_mode'], 'gst_rate' => $rate, 'cess_rate' => Money::n($d['cess_rate'] ?: '0'),
            'track_stock' => $d['item_type'] === 'goods' && !empty($in['track_stock']) ? 1 : 0,
            'reorder_level' => Money::n($d['reorder_level'] ?: '0'),
        ];
        if ($creating) {
            $row['opening_stock'] = Money::n($d['opening_stock'] ?: '0');
        }
        return $row;
    }

    public function store(Request $request): Response
    {
        $row = $this->validated($request, true);
        Database::transaction(static function () use ($row): int {
            $id = Database::insert('products', $row + ['company_id' => Auth::tenantId()]);
            if ($row['track_stock'] && Money::cmp($row['opening_stock'], '0') > 0) {
                Inventory::move($id, date('Y-m-d'), $row['opening_stock'], '0', 'opening', $id, 'Opening stock');
            }
            Audit::log('product.created', 'products', $id, null, ['name' => $row['name']]);
            return $id;
        });
        return $this->back('/products', 'success', $row['name'] . ' added.');
    }

    public function update(Request $request, string $id): Response
    {
        $p = self::find((int) $id) ?? throw new HttpException(404);
        $row = $this->validated($request, false, (int) $id);
        Database::update('products', $row, 'id = :id AND company_id = :cid', ['id' => (int) $id, 'cid' => Auth::tenantId()]);
        Audit::log('product.updated', 'products', (int) $id, ['name' => $p['name'], 'sale_price' => $p['sale_price'], 'gst_rate' => $p['gst_rate']],
            ['name' => $row['name'], 'sale_price' => $row['sale_price'], 'gst_rate' => $row['gst_rate']]);
        return $this->back('/products', 'success', 'Saved. Finalized documents keep the price and rate they were issued with.');
    }

    public function destroy(Request $request, string $id): Response
    {
        $p = self::find((int) $id) ?? throw new HttpException(404);
        if (Database::value('SELECT 1 FROM invoice_items WHERE product_id = ? LIMIT 1', [(int) $id])) {
            Database::update('products', ['is_active' => 0], 'id = :id AND company_id = :cid', ['id' => (int) $id, 'cid' => Auth::tenantId()]);
            Audit::log('product.deactivated', 'products', (int) $id, ['name' => $p['name']]);
            return $this->back('/products', 'success', 'This item is used in documents, so it was hidden from lists instead of deleted.');
        }
        Database::query('DELETE FROM products WHERE id = ? AND company_id = ?', [(int) $id, Auth::tenantId()]);
        Audit::log('product.deleted', 'products', (int) $id, ['name' => $p['name']]);
        return $this->back('/products', 'success', 'Item deleted.');
    }

    // ---------- Inventory ----------

    public function stock(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $low = $request->query('low') === '1';
        $rows = Inventory::summary($q, $low);
        $value = Money::round(Money::sum(array_column($rows, 'value')));
        return $this->view('products/stock', ['title' => 'Stock summary', 'rows' => $rows, 'q' => $q, 'low' => $low, 'value' => $value]);
    }

    public function movements(Request $request, string $id): Response
    {
        $p = self::find((int) $id) ?? throw new HttpException(404);
        return $this->view('products/movements', ['title' => 'Stock: ' . $p['name'], 'p' => $p, 'rows' => Inventory::movements((int) $id),
            'stock' => Inventory::stockOf((int) $id)]);
    }

    /** Manual stock correction (damage, count difference). Recorded as its own movement with a reason. */
    public function adjust(Request $request, string $id): Response
    {
        $p = self::find((int) $id) ?? throw new HttpException(404);
        if ($p['item_type'] !== 'goods' || !(int) $p['track_stock']) {
            throw new ValidationException(['_' => 'Stock is not tracked for this item.']);
        }
        $d = Validator::validate($request->all(), ['direction' => 'required|in:in,out', 'quantity' => 'required|decimal|min:0.001|maxval:1000000000',
            'move_date' => 'required|date', 'note' => 'required|string|minlen:3|max:255'], ['note' => 'Reason', 'move_date' => 'Date']);
        $in = $d['direction'] === 'in';
        Inventory::move((int) $id, (string) $d['move_date'], $in ? $d['quantity'] : '0', $in ? '0' : $d['quantity'], 'adjustment', null, (string) $d['note']);
        Audit::log('stock.adjusted', 'products', (int) $id, null, ['direction' => $d['direction'], 'quantity' => $d['quantity'], 'reason' => $d['note']]);
        return $this->back('/products/' . (int) $id . '/stock', 'success', 'Stock adjusted.');
    }

    /** Product list for the invoice form (JSON). */
    public function lookup(Request $request): Response
    {
        $rows = Database::fetchAll("SELECT id, name, sku, hsn, unit, item_type, sale_price, purchase_price, price_mode, gst_rate, cess_rate
            FROM products WHERE company_id = ? AND is_active = 1 ORDER BY name LIMIT 2000", [Auth::tenantId()]);
        foreach ($rows as &$r) {
            $r['gst_rate'] = rtrim(rtrim((string) $r['gst_rate'], '0'), '.') ?: '0';
            $r['cess_rate'] = rtrim(rtrim((string) $r['cess_rate'], '0'), '.') ?: '0';
        }
        return $this->ok(['products' => $rows]);
    }
}
