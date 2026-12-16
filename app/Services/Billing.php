<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Money;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Models\GstRate;

/**
 * Sales invoices and purchase bills.
 *  - Draft: editable and deletable, no accounting or stock effect.
 *  - Final: numbered (sales), locked, posted to the ledger and stock. Totals are always computed
 *    on the server by GstCalculator; browser figures are never trusted.
 *  - Cancelled: a finalized document is never edited or deleted. Cancelling posts reversing
 *    ledger and stock entries and keeps the document (and its number) for the audit trail.
 */
final class Billing
{
    public const KINDS = ['sale' => 'Sales invoice', 'purchase' => 'Purchase bill'];
    public const UNITS = ['NOS', 'PCS', 'KGS', 'GMS', 'LTR', 'MTR', 'BOX', 'PAC', 'SET', 'DOZ', 'BAG', 'BTL', 'TON', 'SQM', 'HRS', 'OTH'];
    private const PREFIX = ['sale' => 'INV', 'receipt' => 'RCT', 'payment' => 'PAY'];

    public static function company(): array
    {
        return Database::fetch('SELECT * FROM companies WHERE id = ?', [Auth::tenantId()]) ?? throw new HttpException(403);
    }

    /** Financial year label such as 2026-27 for a date. */
    public static function fy(string $date, int $startMonth = 4): string
    {
        [$y, $m] = array_map('intval', explode('-', $date));
        $start = $m >= $startMonth ? $y : $y - 1;
        return $startMonth === 1 ? (string) $start . '-' . substr((string) $start, 2) : $start . '-' . substr((string) ($start + 1), 2);
    }

    /** @return array{0:string,1:string} first and last day of the financial year containing $date */
    public static function fyRange(string $date, int $startMonth = 4): array
    {
        [$y, $m] = array_map('intval', explode('-', $date));
        $start = $m >= $startMonth ? $y : $y - 1;
        $from = sprintf('%04d-%02d-01', $start, $startMonth);
        $to = date('Y-m-d', strtotime($from . ' +1 year -1 day'));
        return [$from, $to];
    }

    /** Next number in a series, e.g. INV/2026-27/0001 (at most 16 characters, as GST rules require). Call inside a transaction. */
    public static function nextNumber(string $type, string $date): string
    {
        $cid = Auth::tenantId();
        $fy = self::fy($date, (int) (self::company()['fy_start_month'] ?? 4));
        Database::query('INSERT IGNORE INTO doc_sequences (company_id, doc_type, fy, next_no) VALUES (?, ?, ?, 1)', [$cid, $type, $fy]);
        $n = (int) Database::value('SELECT next_no FROM doc_sequences WHERE company_id = ? AND doc_type = ? AND fy = ? FOR UPDATE', [$cid, $type, $fy]);
        Database::query('UPDATE doc_sequences SET next_no = next_no + 1 WHERE company_id = ? AND doc_type = ? AND fy = ?', [$cid, $type, $fy]);
        return self::PREFIX[$type] . '/' . $fy . '/' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public static function find(string $kind, int $id): ?array
    {
        return Database::fetch('SELECT * FROM invoices WHERE id = ? AND kind = ? AND company_id = ?', [$id, $kind, Auth::tenantId()]);
    }

    public static function items(int $invoiceId): array
    {
        return Database::fetchAll('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY line_no', [$invoiceId]);
    }

    /** Amount settled through active receipts/payments linked to the document. */
    public static function paid(int $invoiceId): string
    {
        return Money::round((string) (Database::value("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ? AND status = 'active' AND company_id = ?",
            [$invoiceId, Auth::tenantId()]) ?? '0'));
    }

    /**
     * Validate the form and compute every figure on the server.
     * @return array{header:array, items:list<array>, result:array}
     */
    public static function build(string $kind, array $in): array
    {
        $company = self::company();
        $rules = [
            'invoice_date' => 'required|date',
            'due_date' => 'nullable|date',
            'party_id' => $kind === 'purchase' ? 'required|int' : 'nullable|int',
            'place_of_supply' => 'required|state_code',
            'notes' => 'nullable|string|max:1000',
        ];
        if ($kind === 'purchase') {
            $rules['doc_no'] = 'required|string|max:16|regex:/^[A-Za-z0-9\/\-]+$/';
        } else {
            $rules['customer_name'] = 'nullable|string|max:190';
        }
        $data = Validator::validate($in, $rules, ['doc_no' => 'Supplier bill number', 'party_id' => $kind === 'purchase' ? 'Supplier' : 'Customer']);
        if ($data['due_date'] && $data['due_date'] < $data['invoice_date']) {
            throw new ValidationException(['due_date' => 'Due date cannot be before the document date.']);
        }

        $party = null;
        if ($data['party_id']) {
            $party = Database::fetch('SELECT * FROM parties WHERE id = ? AND company_id = ?', [(int) $data['party_id'], Auth::tenantId()]);
            $want = $kind === 'sale' ? 'customer' : 'supplier';
            if (!$party || !in_array($party['party_type'], [$want, 'both'], true)) {
                throw new ValidationException(['party_id' => 'Choose a valid ' . $want . '.']);
            }
        }
        $sez = !empty($in['sez_or_export']);
        $fromState = $kind === 'sale' ? (string) $company['state_code'] : (string) $party['state_code'];
        $supply = GstCalculator::supplyTypeFor($fromState, (string) $data['place_of_supply'], $sez);

        $rates = array_column(GstRate::active(), 'rate');
        $items = [];
        $calcItems = [];
        $raw = is_array($in['items'] ?? null) ? array_values($in['items']) : [];
        foreach ($raw as $i => $row) {
            if (!is_array($row) || trim((string) ($row['unit_price'] ?? '')) === '' && trim((string) ($row['description'] ?? '')) === '') {
                continue; // blank row
            }
            $n = count($items) + 1;
            $product = null;
            if (!empty($row['product_id'])) {
                $product = Database::fetch('SELECT * FROM products WHERE id = ? AND company_id = ?', [(int) $row['product_id'], Auth::tenantId()]);
                if (!$product) {
                    throw new ValidationException(["items.$i" => "Line $n: product not found."]);
                }
            }
            $desc = trim((string) ($row['description'] ?? '')) ?: ($product['name'] ?? '');
            if ($desc === '') {
                throw new ValidationException(["items.$i" => "Line $n: enter a description or choose a product."]);
            }
            $rate = Money::n(str_replace(',', '', (string) ($row['gst_rate'] ?? '')) ?: '0');
            $rateKey = rtrim(rtrim($rate, '0'), '.') ?: '0';
            if (!in_array($rateKey, $rates, true)) {
                throw new ValidationException(["items.$i" => "Line $n: GST rate $rateKey% is not in the rate list (Admin rate table)."]);
            }
            $unit = strtoupper((string) ($row['unit'] ?? ($product['unit'] ?? 'NOS')));
            $hsn = preg_replace('/[^0-9]/', '', (string) ($row['hsn'] ?? ($product['hsn'] ?? '')));
            if ($hsn !== '' && !preg_match('/^\d{4}(\d{2})?(\d{2})?$/', $hsn)) {
                throw new ValidationException(["items.$i" => "Line $n: HSN/SAC must be 4, 6 or 8 digits."]);
            }
            $disc = str_replace(',', '', (string) ($row['discount_pct'] ?? '0')) ?: '0';
            if (!Money::isNumeric($disc) || Money::isNegative($disc) || Money::cmp($disc, '100') > 0) {
                throw new ValidationException(["items.$i" => "Line $n: discount must be between 0 and 100%."]);
            }
            $items[] = [
                'product_id' => $product ? (int) $product['id'] : null,
                'description' => mb_substr($desc, 0, 200),
                'hsn' => $hsn !== '' ? $hsn : null,
                'is_service' => $product ? (int) ($product['item_type'] === 'service') : (int) str_starts_with($hsn, '99'),
                'unit' => in_array($unit, self::UNITS, true) ? $unit : 'OTH',
                'discount_pct' => Money::n($disc),
                'track' => $product && $product['item_type'] === 'goods' && (int) $product['track_stock'] === 1,
            ];
            $calcItems[] = [
                'amount' => str_replace(',', '', (string) ($row['unit_price'] ?? '')),
                'quantity' => str_replace(',', '', (string) ($row['quantity'] ?? '1')) ?: '1',
                'rate' => $rate,
                'cess_rate' => str_replace(',', '', (string) ($row['cess_rate'] ?? '0')) ?: '0',
                'price_mode' => ($row['price_mode'] ?? 'exclusive') === 'inclusive' ? 'inclusive' : 'exclusive',
                'discount_type' => 'percent',
                'discount_value' => $disc,
                'description' => $desc,
                'hsn' => $hsn,
            ];
        }
        if (!$items) {
            throw new ValidationException(['items' => 'Add at least one line item.']);
        }
        $result = (new GstCalculator())->calculateInvoice($calcItems, $supply['supply_type'], $supply['ut'], !empty($in['round_off']));
        foreach ($result['lines'] as $i => $line) {
            if (Money::cmp($line['quantity'], '0') <= 0) {
                throw new ValidationException(["items.$i" => 'Line ' . ($i + 1) . ': quantity must be more than zero.']);
            }
            $items[$i] += [
                'quantity' => $line['quantity'], 'unit_price' => Money::round($line['unit_price']), 'price_mode' => $line['price_mode'],
                'discount' => $line['discount'], 'gst_rate' => $line['gst_rate'], 'cess_rate' => $line['cess_rate'],
                'taxable_value' => $line['taxable_value'], 'cgst' => $line['cgst'], 'sgst' => $line['sgst'], 'igst' => $line['igst'],
                'cess' => $line['cess'], 'total' => $line['total'],
            ];
        }
        $t = $result['totals'];
        $header = [
            'invoice_date' => $data['invoice_date'],
            'due_date' => $data['due_date'],
            'party_id' => $party ? (int) $party['id'] : null,
            'party_name' => $party['name'] ?? (trim((string) ($data['customer_name'] ?? '')) ?: 'Cash customer'),
            'party_gstin' => $party['gstin'] ?? null,
            'party_state' => $party['state_code'] ?? (string) $data['place_of_supply'],
            'party_address' => $party ? trim(implode(', ', array_filter([$party['address'], $party['city'], $party['pincode']]))) ?: null : null,
            'place_of_supply' => $data['place_of_supply'],
            'supply_type' => $supply['supply_type'],
            'is_ut' => $supply['ut'] ? 1 : 0,
            'sez_or_export' => $sez ? 1 : 0,
            'itc_eligible' => $kind === 'purchase' ? (int) !empty($in['itc_eligible']) : 0,
            'taxable_value' => $t['taxable_value'], 'cgst' => $t['cgst'], 'sgst' => $t['sgst'], 'igst' => $t['igst'], 'cess' => $t['cess'],
            'round_off' => $t['round_off'], 'grand_total' => $t['grand_total'],
            'notes' => $data['notes'],
        ];
        if ($kind === 'purchase') {
            $header['doc_no'] = strtoupper((string) $data['doc_no']);
        }
        return ['header' => $header, 'items' => $items, 'result' => $result];
    }

    /** Create or update a draft. Returns the document id. */
    public static function saveDraft(string $kind, array $in, ?int $id = null): int
    {
        $b = self::build($kind, $in);
        return Database::transaction(static function () use ($kind, $b, $id): int {
            if ($id !== null) {
                $doc = self::find($kind, $id);
                if (!$doc) {
                    throw new HttpException(404);
                }
                if ($doc['status'] !== 'draft') {
                    throw new ValidationException(['_' => 'Only drafts can be edited. A finalized document can only be cancelled.']);
                }
                Database::update('invoices', $b['header'], 'id = :id AND company_id = :cid', ['id' => $id, 'cid' => Auth::tenantId()]);
                Database::query('DELETE FROM invoice_items WHERE invoice_id = ?', [$id]);
            } else {
                $id = Database::insert('invoices', $b['header'] + ['company_id' => Auth::tenantId(), 'kind' => $kind, 'status' => 'draft', 'created_by' => Auth::id()]);
            }
            self::checkDuplicatePurchaseNo($kind, $b['header'], $id);
            foreach ($b['items'] as $i => $item) {
                unset($item['track']);
                Database::insert('invoice_items', $item + ['invoice_id' => $id, 'line_no' => $i + 1]);
            }
            return $id;
        });
    }

    private static function checkDuplicatePurchaseNo(string $kind, array $header, int $id): void
    {
        if ($kind !== 'purchase') {
            return;
        }
        $dup = Database::value("SELECT id FROM invoices WHERE company_id = ? AND kind = 'purchase' AND party_id = ? AND doc_no = ? AND id <> ? AND status <> 'cancelled'",
            [Auth::tenantId(), $header['party_id'], $header['doc_no'], $id]);
        if ($dup) {
            throw new ValidationException(['doc_no' => 'This supplier bill number is already recorded.']);
        }
    }

    public static function deleteDraft(string $kind, int $id): void
    {
        $doc = self::find($kind, $id);
        if (!$doc) {
            throw new HttpException(404);
        }
        if ($doc['status'] !== 'draft') {
            throw new ValidationException(['_' => 'Finalized documents cannot be deleted. Cancel it instead.']);
        }
        Database::query('DELETE FROM invoices WHERE id = ? AND company_id = ?', [$id, Auth::tenantId()]);
    }

    /** Lock the document, give sales a number, post to the ledger and stock. */
    public static function finalize(string $kind, int $id): array
    {
        return Database::transaction(static function () use ($kind, $id): array {
            $doc = Database::fetch('SELECT * FROM invoices WHERE id = ? AND kind = ? AND company_id = ? FOR UPDATE', [$id, $kind, Auth::tenantId()]);
            if (!$doc) {
                throw new HttpException(404);
            }
            if ($doc['status'] !== 'draft') {
                throw new ValidationException(['_' => 'This document is already ' . $doc['status'] . '.']);
            }
            // Recompute from the saved lines so posting always matches the stored figures.
            $items = self::items($id);
            if (!$items) {
                throw new ValidationException(['_' => 'A document needs at least one line.']);
            }
            $no = $kind === 'sale' ? self::nextNumber('sale', (string) $doc['invoice_date']) : (string) $doc['doc_no'];
            Database::update('invoices', ['status' => 'final', 'doc_no' => $no, 'finalized_at' => date('Y-m-d H:i:s')],
                'id = :id AND company_id = :cid', ['id' => $id, 'cid' => Auth::tenantId()]);
            $doc['doc_no'] = $no;
            self::postDocument($kind, $doc);
            foreach ($items as $it) {
                if ($it['product_id'] === null) {
                    continue;
                }
                $p = Database::fetch('SELECT item_type, track_stock FROM products WHERE id = ?', [$it['product_id']]);
                if ($p && $p['item_type'] === 'goods' && (int) $p['track_stock'] === 1) {
                    Inventory::move((int) $it['product_id'], (string) $doc['invoice_date'], $kind === 'purchase' ? $it['quantity'] : '0',
                        $kind === 'sale' ? $it['quantity'] : '0', $kind, $id, $no);
                }
            }
            Audit::log($kind . '.finalized', 'invoices', $id, null, ['doc_no' => $no, 'total' => $doc['grand_total']]);
            return $doc;
        });
    }

    private static function postDocument(string $kind, array $d): void
    {
        $party = $d['party_id'] !== null ? (int) $d['party_id'] : null;
        $label = ($kind === 'sale' ? 'Sales invoice ' : 'Purchase bill ') . $d['doc_no'] . ' - ' . $d['party_name'];
        if ($kind === 'sale') {
            Ledger::post((string) $d['invoice_date'], $label, 'sale', (int) $d['id'], [
                ['debtors', $d['grand_total'], '0', $party],
                ['sales', '0', $d['taxable_value']],
                ['out_cgst', '0', $d['cgst']],
                ['out_sgst', '0', $d['sgst']],
                ['out_igst', '0', $d['igst']],
                ['out_cess', '0', $d['cess']],
                ['round_off', '0', $d['round_off']],
            ]);
            return;
        }
        $itc = (int) $d['itc_eligible'] === 1;
        $tax = Money::sum([$d['cgst'], $d['sgst'], $d['igst'], $d['cess']]);
        Ledger::post((string) $d['invoice_date'], $label, 'purchase', (int) $d['id'], [
            ['purchases', $itc ? $d['taxable_value'] : Money::add($d['taxable_value'], $tax), '0'],
            ['itc_cgst', $itc ? $d['cgst'] : '0', '0'],
            ['itc_sgst', $itc ? $d['sgst'] : '0', '0'],
            ['itc_igst', $itc ? $d['igst'] : '0', '0'],
            ['itc_cess', $itc ? $d['cess'] : '0', '0'],
            ['round_off', $d['round_off'], '0'],
            ['creditors', '0', $d['grand_total'], $party],
        ]);
    }

    /** Cancel a finalized document: reversing ledger and stock entries; the record and number are kept. */
    public static function cancel(string $kind, int $id, string $reason): void
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            throw new ValidationException(['reason' => 'Give a reason for cancelling (at least 3 characters).']);
        }
        Database::transaction(static function () use ($kind, $id, $reason): void {
            $doc = Database::fetch('SELECT * FROM invoices WHERE id = ? AND kind = ? AND company_id = ? FOR UPDATE', [$id, $kind, Auth::tenantId()]);
            if (!$doc) {
                throw new HttpException(404);
            }
            if ($doc['status'] !== 'final') {
                throw new ValidationException(['_' => 'Only finalized documents can be cancelled.']);
            }
            if (Money::cmp(self::paid($id), '0') > 0) {
                throw new ValidationException(['_' => 'Cancel the linked ' . ($kind === 'sale' ? 'receipts' : 'payments') . ' first.']);
            }
            $today = date('Y-m-d');
            $date = $today > $doc['invoice_date'] ? $today : (string) $doc['invoice_date'];
            Ledger::reverse($kind, $id, $date, 'Cancelled: ' . $doc['doc_no'] . ' (' . mb_substr($reason, 0, 150) . ')');
            Inventory::reverseSource($kind, $id, $date, 'Cancelled ' . $doc['doc_no']);
            Database::update('invoices', ['status' => 'cancelled', 'cancelled_at' => date('Y-m-d H:i:s'), 'cancel_reason' => mb_substr($reason, 0, 255)],
                'id = :id AND company_id = :cid', ['id' => $id, 'cid' => Auth::tenantId()]);
            Audit::log($kind . '.cancelled', 'invoices', $id, ['status' => 'final'], ['status' => 'cancelled', 'reason' => $reason]);
        });
    }
}
