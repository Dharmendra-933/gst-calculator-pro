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

/** Parties, receipts/payments, expenses and manual journals, each with its ledger posting. */
final class Transactions
{
    public const MODES = ['cash' => 'Cash', 'bank' => 'Bank transfer', 'upi' => 'UPI', 'cheque' => 'Cheque', 'card' => 'Card'];

    // ---------- Parties ----------

    public static function party(int $id): ?array
    {
        return Database::fetch('SELECT * FROM parties WHERE id = ? AND company_id = ?', [$id, Auth::tenantId()]);
    }

    /** @return list<array> */
    public static function parties(?string $role = null): array
    {
        $sql = 'SELECT id, name, gstin, state_code, party_type FROM parties WHERE company_id = ? AND is_active = 1';
        if ($role !== null) {
            $sql .= " AND party_type IN ('$role', 'both')";
        }
        return Database::fetchAll($sql . ' ORDER BY name LIMIT 2000', [Auth::tenantId()]);
    }

    public static function validateParty(array $in, bool $creating): array
    {
        $rules = [
            'party_type' => 'required|in:customer,supplier,both',
            'name' => 'required|string|minlen:2|max:190',
            'gstin' => 'nullable|gstin',
            'state_code' => 'required|state_code',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'pincode' => 'nullable|regex:/^[1-9][0-9]{5}$/',
            'phone' => 'nullable|regex:/^[0-9+\- ]{6,20}$/',
            'email' => 'nullable|email',
        ];
        if ($creating) {
            $rules += ['opening_balance' => 'nullable|decimal|min:0|maxval:1000000000000', 'opening_type' => 'required|in:receivable,payable'];
        }
        $in['gstin'] = strtoupper(trim((string) ($in['gstin'] ?? '')));
        $d = Validator::validate($in, $rules, ['gstin' => 'GSTIN', 'state_code' => 'State', 'party_type' => 'Type']);
        if ($d['gstin'] && substr((string) $d['gstin'], 0, 2) !== $d['state_code']) {
            throw new ValidationException(['gstin' => 'The GSTIN belongs to state ' . substr((string) $d['gstin'], 0, 2) . ', but the state chosen is ' . $d['state_code'] . '.']);
        }
        return $d;
    }

    public static function createParty(array $in): int
    {
        $d = self::validateParty($in, true);
        $ob = Money::round($d['opening_balance'] ?: '0');
        return Database::transaction(static function () use ($d, $ob): int {
            $id = Database::insert('parties', [
                'company_id' => Auth::tenantId(), 'party_type' => $d['party_type'], 'name' => $d['name'], 'gstin' => $d['gstin'] ?: null,
                'state_code' => $d['state_code'], 'address' => $d['address'], 'city' => $d['city'], 'pincode' => $d['pincode'],
                'phone' => $d['phone'], 'email' => $d['email'], 'opening_balance' => $ob, 'opening_type' => $d['opening_type'], 'created_by' => Auth::id(),
            ]);
            if (Money::cmp($ob, '0') > 0) {
                $date = Billing::fyRange(date('Y-m-d'), (int) (Billing::company()['fy_start_month'] ?? 4))[0];
                $recv = $d['opening_type'] === 'receivable';
                Ledger::post($date, 'Opening balance - ' . $d['name'], 'opening', $id, $recv
                    ? [['debtors', $ob, '0', $id], ['opening', '0', $ob]]
                    : [['opening', $ob, '0'], ['creditors', '0', $ob, $id]]);
            }
            Audit::log('party.created', 'parties', $id, null, ['name' => $d['name']]);
            return $id;
        });
    }

    public static function updateParty(int $id, array $in): void
    {
        $p = self::party($id) ?? throw new HttpException(404);
        $d = self::validateParty($in, false);
        Database::update('parties', ['party_type' => $d['party_type'], 'name' => $d['name'], 'gstin' => $d['gstin'] ?: null, 'state_code' => $d['state_code'],
            'address' => $d['address'], 'city' => $d['city'], 'pincode' => $d['pincode'], 'phone' => $d['phone'], 'email' => $d['email']],
            'id = :id AND company_id = :cid', ['id' => $id, 'cid' => Auth::tenantId()]);
        Audit::log('party.updated', 'parties', $id, ['name' => $p['name']], ['name' => $d['name']]);
    }

    /** Parties with any document, payment or ledger line are kept (deactivated) instead of deleted. */
    public static function deleteParty(int $id): string
    {
        $p = self::party($id) ?? throw new HttpException(404);
        $used = Database::value('SELECT 1 FROM invoices WHERE party_id = ? LIMIT 1', [$id]) || Database::value('SELECT 1 FROM payments WHERE party_id = ? LIMIT 1', [$id])
            || Database::value('SELECT 1 FROM journal_lines WHERE party_id = ? LIMIT 1', [$id]);
        if ($used) {
            Database::update('parties', ['is_active' => 0], 'id = :id AND company_id = :cid', ['id' => $id, 'cid' => Auth::tenantId()]);
            Audit::log('party.deactivated', 'parties', $id, ['name' => $p['name']]);
            return 'deactivated';
        }
        Database::query('DELETE FROM parties WHERE id = ? AND company_id = ?', [$id, Auth::tenantId()]);
        Audit::log('party.deleted', 'parties', $id, ['name' => $p['name']]);
        return 'deleted';
    }

    /** Balance from the ledger: positive = receivable from the party, negative = payable to it. */
    public static function partyBalance(int $partyId): string
    {
        return Money::round((string) (Database::value(
            'SELECT COALESCE(SUM(l.debit - l.credit), 0) FROM journal_lines l JOIN journal_entries e ON e.id = l.entry_id WHERE e.company_id = ? AND l.party_id = ?',
            [Auth::tenantId(), $partyId]) ?? '0'));
    }

    // ---------- Receipts and payments ----------

    public static function recordPayment(string $kind, array $in): int
    {
        $d = Validator::validate($in, [
            'pay_date' => 'required|date',
            'party_id' => 'required|int',
            'invoice_id' => 'nullable|int',
            'amount' => 'required|decimal|min:0.01|maxval:1000000000000',
            'mode' => 'required|in:' . implode(',', array_keys(self::MODES)),
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:255',
        ], ['party_id' => $kind === 'receipt' ? 'Customer' : 'Supplier', 'pay_date' => 'Date']);
        $party = self::party((int) $d['party_id']);
        $want = $kind === 'receipt' ? 'customer' : 'supplier';
        if (!$party || !in_array($party['party_type'], [$want, 'both'], true)) {
            throw new ValidationException(['party_id' => 'Choose a valid ' . $want . '.']);
        }
        $amount = Money::round($d['amount']);
        return Database::transaction(static function () use ($kind, $d, $party, $amount): int {
            $invId = null;
            if ($d['invoice_id']) {
                $docKind = $kind === 'receipt' ? 'sale' : 'purchase';
                $inv = Database::fetch('SELECT * FROM invoices WHERE id = ? AND company_id = ? AND kind = ? FOR UPDATE', [(int) $d['invoice_id'], Auth::tenantId(), $docKind]);
                if (!$inv || $inv['status'] !== 'final' || (int) $inv['party_id'] !== (int) $party['id']) {
                    throw new ValidationException(['invoice_id' => 'Choose a finalized ' . ($docKind === 'sale' ? 'invoice' : 'bill') . ' of this party.']);
                }
                $due = Money::sub($inv['grand_total'], Billing::paid((int) $inv['id']));
                if (Money::cmp($amount, $due) > 0) {
                    throw new ValidationException(['amount' => 'Amount is more than the balance due (' . Money::round($due) . ').']);
                }
                $invId = (int) $inv['id'];
            }
            $no = Billing::nextNumber($kind, (string) $d['pay_date']);
            $id = Database::insert('payments', ['company_id' => Auth::tenantId(), 'kind' => $kind, 'doc_no' => $no, 'pay_date' => $d['pay_date'],
                'party_id' => (int) $party['id'], 'invoice_id' => $invId, 'amount' => $amount, 'mode' => $d['mode'],
                'reference' => $d['reference'], 'notes' => $d['notes'], 'created_by' => Auth::id()]);
            $cash = Ledger::cashOrBank((string) $d['mode']);
            $pid = (int) $party['id'];
            Ledger::post((string) $d['pay_date'], ($kind === 'receipt' ? 'Receipt ' : 'Payment ') . $no . ' - ' . $party['name'], $kind, $id, $kind === 'receipt'
                ? [[$cash, $amount, '0'], ['debtors', '0', $amount, $pid]]
                : [['creditors', $amount, '0', $pid], [$cash, '0', $amount]]);
            Audit::log($kind . '.created', 'payments', $id, null, ['doc_no' => $no, 'amount' => $amount]);
            return $id;
        });
    }

    public static function cancelPayment(string $kind, int $id): void
    {
        Database::transaction(static function () use ($kind, $id): void {
            $p = Database::fetch('SELECT * FROM payments WHERE id = ? AND kind = ? AND company_id = ? FOR UPDATE', [$id, $kind, Auth::tenantId()]);
            if (!$p) {
                throw new HttpException(404);
            }
            if ($p['status'] !== 'active') {
                throw new ValidationException(['_' => 'Already cancelled.']);
            }
            $date = max(date('Y-m-d'), (string) $p['pay_date']);
            Ledger::reverse($kind, $id, $date, 'Cancelled: ' . $p['doc_no']);
            Database::update('payments', ['status' => 'cancelled', 'cancelled_at' => date('Y-m-d H:i:s')], 'id = :id AND company_id = :cid',
                ['id' => $id, 'cid' => Auth::tenantId()]);
            Audit::log($kind . '.cancelled', 'payments', $id, ['status' => 'active'], ['status' => 'cancelled']);
        });
    }

    // ---------- Expenses ----------

    public static function recordExpense(array $in): int
    {
        $in['supplier_gstin'] = strtoupper(trim((string) ($in['supplier_gstin'] ?? '')));
        $d = Validator::validate($in, [
            'expense_date' => 'required|date',
            'account_id' => 'required|int',
            'description' => 'required|string|minlen:2|max:255',
            'payee' => 'nullable|string|max:190',
            'supplier_gstin' => 'nullable|gstin',
            'bill_no' => 'nullable|string|max:30',
            'taxable_value' => 'required|decimal|min:0.01|maxval:1000000000000',
            'gst_rate' => 'required|decimal|min:0|maxval:100',
            'supply_type' => 'required|in:intra,inter',
            'paid_from' => 'required|in:cash,bank',
        ], ['account_id' => 'Expense head', 'taxable_value' => 'Amount (before GST)', 'supplier_gstin' => 'Supplier GSTIN', 'expense_date' => 'Date']);
        $acc = Ledger::account((int) $d['account_id']);
        if (!$acc || $acc['account_type'] !== 'expense' || $acc['system_key'] === 'purchases') {
            throw new ValidationException(['account_id' => 'Choose an expense head.']);
        }
        $rates = array_column(\App\Models\GstRate::active(), 'rate');
        $rateKey = rtrim(rtrim(Money::n($d['gst_rate']), '0'), '.') ?: '0';
        if (!in_array($rateKey, $rates, true)) {
            throw new ValidationException(['gst_rate' => "GST rate $rateKey% is not in the rate list."]);
        }
        $itc = !empty($in['itc_eligible']) && $d['supplier_gstin'] && Money::cmp($d['gst_rate'], '0') > 0;
        $taxable = Money::round($d['taxable_value']);
        $intra = $d['supply_type'] === 'intra';
        $cgst = $intra ? Money::round(Money::percent($taxable, Money::div($d['gst_rate'], '2'))) : '0.00';
        $sgst = $cgst;
        $igst = $intra ? '0.00' : Money::round(Money::percent($taxable, $d['gst_rate']));
        $total = Money::round(Money::sum([$taxable, $cgst, $sgst, $igst]));
        return Database::transaction(static function () use ($d, $acc, $itc, $taxable, $cgst, $sgst, $igst, $total): int {
            $id = Database::insert('expenses', ['company_id' => Auth::tenantId(), 'expense_date' => $d['expense_date'], 'account_id' => (int) $acc['id'],
                'description' => $d['description'], 'payee' => $d['payee'], 'supplier_gstin' => $d['supplier_gstin'] ?: null, 'bill_no' => $d['bill_no'],
                'taxable_value' => $taxable, 'gst_rate' => Money::n($d['gst_rate']), 'supply_type' => $d['supply_type'], 'cgst' => $cgst, 'sgst' => $sgst,
                'igst' => $igst, 'total' => $total, 'itc_eligible' => $itc ? 1 : 0, 'paid_from' => $d['paid_from'], 'created_by' => Auth::id()]);
            Ledger::post((string) $d['expense_date'], 'Expense: ' . $d['description'], 'expense', $id, [
                [(int) $acc['id'], $itc ? $taxable : $total, '0'],
                ['itc_cgst', $itc ? $cgst : '0', '0'],
                ['itc_sgst', $itc ? $sgst : '0', '0'],
                ['itc_igst', $itc ? $igst : '0', '0'],
                [(string) $d['paid_from'], '0', $total],
            ]);
            Audit::log('expense.created', 'expenses', $id, null, ['total' => $total]);
            return $id;
        });
    }

    public static function cancelExpense(int $id): void
    {
        Database::transaction(static function () use ($id): void {
            $x = Database::fetch('SELECT * FROM expenses WHERE id = ? AND company_id = ? FOR UPDATE', [$id, Auth::tenantId()]);
            if (!$x) {
                throw new HttpException(404);
            }
            if ($x['status'] !== 'active') {
                throw new ValidationException(['_' => 'Already cancelled.']);
            }
            Ledger::reverse('expense', $id, max(date('Y-m-d'), (string) $x['expense_date']), 'Cancelled expense: ' . $x['description']);
            Database::update('expenses', ['status' => 'cancelled', 'cancelled_at' => date('Y-m-d H:i:s')], 'id = :id AND company_id = :cid',
                ['id' => $id, 'cid' => Auth::tenantId()]);
            Audit::log('expense.cancelled', 'expenses', $id);
        });
    }

    // ---------- Manual journal ----------

    /** @param array{entry_date?:string, narration?:string, lines?:array} $in */
    public static function recordJournal(array $in): int
    {
        $d = Validator::validate($in, ['entry_date' => 'required|date', 'narration' => 'required|string|minlen:3|max:255'], ['entry_date' => 'Date']);
        $lines = [];
        foreach (is_array($in['lines'] ?? null) ? $in['lines'] : [] as $i => $l) {
            if (!is_array($l) || (int) ($l['account_id'] ?? 0) === 0) {
                continue;
            }
            $acc = Ledger::account((int) $l['account_id']);
            if (!$acc) {
                throw new ValidationException(['lines' => 'Line ' . ((int) $i + 1) . ': unknown account.']);
            }
            if (in_array($acc['system_key'], ['debtors', 'creditors'], true)) {
                throw new ValidationException(['lines' => 'Use receipts and payments for customer and supplier balances (they need a party).']);
            }
            $dr = str_replace(',', '', (string) ($l['debit'] ?? '')) ?: '0';
            $cr = str_replace(',', '', (string) ($l['credit'] ?? '')) ?: '0';
            if (!Money::isNumeric($dr) || !Money::isNumeric($cr) || Money::isNegative($dr) || Money::isNegative($cr)) {
                throw new ValidationException(['lines' => 'Line ' . ((int) $i + 1) . ': amounts must be positive numbers.']);
            }
            if (!Money::isZero($dr) && !Money::isZero($cr)) {
                throw new ValidationException(['lines' => 'Line ' . ((int) $i + 1) . ': enter either a debit or a credit, not both.']);
            }
            $lines[] = [(int) $acc['id'], $dr, $cr];
        }
        $id = Ledger::post((string) $d['entry_date'], (string) $d['narration'], 'journal', null, $lines);
        Database::query('UPDATE journal_entries SET source_id = id WHERE id = ?', [$id]);
        Audit::log('journal.created', 'journal_entries', $id);
        return $id;
    }

    public static function reverseJournal(int $id): void
    {
        $e = Database::fetch("SELECT * FROM journal_entries WHERE id = ? AND company_id = ? AND source_type = 'journal' AND is_reversal = 0", [$id, Auth::tenantId()]);
        if (!$e) {
            throw new HttpException(404);
        }
        if (Database::value("SELECT 1 FROM journal_entries WHERE company_id = ? AND source_type = 'journal' AND source_id = ? AND is_reversal = 1", [Auth::tenantId(), $id])) {
            throw new ValidationException(['_' => 'This journal is already reversed.']);
        }
        Ledger::reverse('journal', $id, max(date('Y-m-d'), (string) $e['entry_date']), 'Reversal of journal #' . $id . ': ' . $e['narration']);
        Audit::log('journal.reversed', 'journal_entries', $id);
    }
}
