<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Money;
use App\Core\ValidationException;

/**
 * Double-entry bookkeeping. Every business document posts one balanced journal entry; cancelling
 * a document posts the mirror-image entry (finalized entries are never edited or deleted).
 */
final class Ledger
{
    /** Default chart of accounts: [code, name, type, system_key]. */
    public const CHART = [
        ['1000', 'Cash in hand', 'asset', 'cash'],
        ['1010', 'Bank account', 'asset', 'bank'],
        ['1100', 'Sundry debtors (customers)', 'asset', 'debtors'],
        ['1300', 'Input CGST (ITC)', 'asset', 'itc_cgst'],
        ['1301', 'Input SGST/UTGST (ITC)', 'asset', 'itc_sgst'],
        ['1302', 'Input IGST (ITC)', 'asset', 'itc_igst'],
        ['1303', 'Input cess (ITC)', 'asset', 'itc_cess'],
        ['2000', 'Sundry creditors (suppliers)', 'liability', 'creditors'],
        ['2100', 'Output CGST', 'liability', 'out_cgst'],
        ['2101', 'Output SGST/UTGST', 'liability', 'out_sgst'],
        ['2102', 'Output IGST', 'liability', 'out_igst'],
        ['2103', 'Output cess', 'liability', 'out_cess'],
        ['3000', 'Capital account', 'equity', 'capital'],
        ['3100', 'Opening balance adjustment', 'equity', 'opening'],
        ['4000', 'Sales', 'income', 'sales'],
        ['4100', 'Other income', 'income', 'other_income'],
        ['4900', 'Round off', 'income', 'round_off'],
        ['5000', 'Purchases', 'expense', 'purchases'],
        ['5100', 'Rent', 'expense', null],
        ['5110', 'Salaries and wages', 'expense', null],
        ['5120', 'Electricity', 'expense', null],
        ['5130', 'Telephone and internet', 'expense', null],
        ['5140', 'Travel and conveyance', 'expense', null],
        ['5150', 'Office expenses', 'expense', null],
        ['5160', 'Bank charges', 'expense', null],
        ['5170', 'Professional fees', 'expense', null],
        ['5180', 'Repairs and maintenance', 'expense', null],
        ['5190', 'Freight and transport', 'expense', null],
        ['5199', 'Miscellaneous expenses', 'expense', null],
    ];

    public const TYPES = ['asset' => 'Asset', 'liability' => 'Liability', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expense'];

    /** Create the default chart for a company if it has none (idempotent). */
    public static function ensureChart(int $companyId): void
    {
        foreach (self::CHART as [$code, $name, $type, $key]) {
            Database::query('INSERT IGNORE INTO accounts (company_id, code, name, account_type, system_key) VALUES (?, ?, ?, ?, ?)',
                [$companyId, $code, $name, $type, $key]);
        }
    }

    public static function accountId(string $systemKey): int
    {
        $cid = Auth::tenantId();
        $id = Database::value('SELECT id FROM accounts WHERE company_id = ? AND system_key = ?', [$cid, $systemKey]);
        if (!$id) {
            self::ensureChart($cid);
            $id = Database::value('SELECT id FROM accounts WHERE company_id = ? AND system_key = ?', [$cid, $systemKey]);
        }
        return (int) $id;
    }

    /** @return list<array> accounts of the active company */
    public static function accounts(?string $type = null): array
    {
        self::ensureChart(Auth::tenantId());
        $sql = 'SELECT * FROM accounts WHERE company_id = ?' . ($type ? ' AND account_type = ?' : '') . ' ORDER BY code';
        return Database::fetchAll($sql, $type ? [Auth::tenantId(), $type] : [Auth::tenantId()]);
    }

    public static function account(int $id): ?array
    {
        return Database::fetch('SELECT * FROM accounts WHERE id = ? AND company_id = ?', [$id, Auth::tenantId()]);
    }

    /**
     * Post a balanced entry. Lines: [systemKey|accountId, debit, credit, ?partyId]; zero lines are skipped.
     * @param list<array{0:string|int,1:string,2:string,3?:?int}> $lines
     */
    public static function post(string $date, string $narration, string $sourceType, ?int $sourceId, array $lines, bool $reversal = false): int
    {
        $rows = [];
        $dr = '0';
        $cr = '0';
        foreach ($lines as $l) {
            [$acc, $debit, $credit] = $l;
            $debit = Money::round($debit);
            $credit = Money::round($credit);
            // A negative amount on one side is the same as a positive amount on the other.
            if (Money::isNegative($debit)) {
                [$debit, $credit] = ['0.00', Money::round(Money::add($credit, Money::mul($debit, '-1')))];
            }
            if (Money::isNegative($credit)) {
                [$credit, $debit] = ['0.00', Money::round(Money::add($debit, Money::mul($credit, '-1')))];
            }
            if (Money::isZero($debit) && Money::isZero($credit)) {
                continue;
            }
            $accountId = is_int($acc) ? $acc : self::accountId($acc);
            $rows[] = [$accountId, $debit, $credit, $l[3] ?? null];
            $dr = Money::add($dr, $debit);
            $cr = Money::add($cr, $credit);
        }
        if (count($rows) < 2) {
            throw new ValidationException(['lines' => 'A journal entry needs at least two non-zero lines.']);
        }
        if (Money::cmp($dr, $cr) !== 0) {
            throw new ValidationException(['lines' => 'Debits (' . Money::round($dr) . ') and credits (' . Money::round($cr) . ') must be equal.']);
        }
        return Database::transaction(static function () use ($date, $narration, $sourceType, $sourceId, $rows, $reversal): int {
            $id = Database::insert('journal_entries', ['company_id' => Auth::tenantId(), 'entry_date' => $date, 'narration' => mb_substr($narration, 0, 255),
                'source_type' => $sourceType, 'source_id' => $sourceId, 'is_reversal' => $reversal ? 1 : 0, 'created_by' => Auth::id()]);
            foreach ($rows as [$acc, $debit, $credit, $party]) {
                Database::insert('journal_lines', ['entry_id' => $id, 'account_id' => $acc, 'party_id' => $party, 'debit' => $debit, 'credit' => $credit]);
            }
            return $id;
        });
    }

    /** Post the mirror image of every (non-reversal) entry of a source document. */
    public static function reverse(string $sourceType, int $sourceId, string $date, string $narration): void
    {
        $entries = Database::fetchAll('SELECT id FROM journal_entries WHERE company_id = ? AND source_type = ? AND source_id = ? AND is_reversal = 0',
            [Auth::tenantId(), $sourceType, $sourceId]);
        foreach ($entries as $en) {
            $lines = array_map(static fn ($l) => [(int) $l['account_id'], $l['credit'], $l['debit'], $l['party_id'] !== null ? (int) $l['party_id'] : null],
                Database::fetchAll('SELECT account_id, party_id, debit, credit FROM journal_lines WHERE entry_id = ?', [$en['id']]));
            self::post($date, $narration, $sourceType, $sourceId, $lines, true);
        }
    }

    /** Ledger account for a payment mode. */
    public static function cashOrBank(string $mode): string
    {
        return $mode === 'cash' ? 'cash' : 'bank';
    }
}
