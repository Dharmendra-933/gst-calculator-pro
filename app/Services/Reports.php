<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Money;

/** Financial statements computed from journal_lines (the ledger is the single source of truth). */
final class Reports
{
    /** @return array<int, array{debit:string, credit:string}> account id => sums */
    private static function sums(?string $from, string $to): array
    {
        $params = [Auth::tenantId(), $to];
        $where = 'e.company_id = ? AND e.entry_date <= ?';
        if ($from !== null) {
            $where .= ' AND e.entry_date >= ?';
            $params[] = $from;
        }
        $out = [];
        foreach (Database::fetchAll("SELECT l.account_id, SUM(l.debit) AS dr, SUM(l.credit) AS cr FROM journal_lines l JOIN journal_entries e ON e.id = l.entry_id
                                      WHERE $where GROUP BY l.account_id", $params) as $r) {
            $out[(int) $r['account_id']] = ['debit' => (string) $r['dr'], 'credit' => (string) $r['cr']];
        }
        return $out;
    }

    /** @return array{rows:list<array>, debit:string, credit:string} closing balances as at $to */
    public static function trialBalance(string $to): array
    {
        $sums = self::sums(null, $to);
        $rows = [];
        $tdr = '0';
        $tcr = '0';
        foreach (Ledger::accounts() as $a) {
            $s = $sums[(int) $a['id']] ?? null;
            if ($s === null) {
                continue;
            }
            $bal = Money::sub($s['debit'], $s['credit']);
            if (Money::isZero(Money::round($bal))) {
                continue;
            }
            $dr = Money::isNegative($bal) ? '0.00' : Money::round($bal);
            $cr = Money::isNegative($bal) ? Money::round(Money::mul($bal, '-1')) : '0.00';
            $rows[] = $a + ['debit' => $dr, 'credit' => $cr];
            $tdr = Money::add($tdr, $dr);
            $tcr = Money::add($tcr, $cr);
        }
        return ['rows' => $rows, 'debit' => Money::round($tdr), 'credit' => Money::round($tcr)];
    }

    /** @return array{income:list<array>, expense:list<array>, total_income:string, total_expense:string, profit:string} */
    public static function profitAndLoss(string $from, string $to): array
    {
        $sums = self::sums($from, $to);
        $inc = [];
        $exp = [];
        $ti = '0';
        $te = '0';
        foreach (Ledger::accounts() as $a) {
            $s = $sums[(int) $a['id']] ?? null;
            if ($s === null || !in_array($a['account_type'], ['income', 'expense'], true)) {
                continue;
            }
            if ($a['account_type'] === 'income') {
                $amt = Money::round(Money::sub($s['credit'], $s['debit']));
                if (!Money::isZero($amt)) {
                    $inc[] = $a + ['amount' => $amt];
                    $ti = Money::add($ti, $amt);
                }
            } else {
                $amt = Money::round(Money::sub($s['debit'], $s['credit']));
                if (!Money::isZero($amt)) {
                    $exp[] = $a + ['amount' => $amt];
                    $te = Money::add($te, $amt);
                }
            }
        }
        return ['income' => $inc, 'expense' => $exp, 'total_income' => Money::round($ti), 'total_expense' => Money::round($te),
            'profit' => Money::round(Money::sub($ti, $te))];
    }

    /** Balance sheet as at $to; income/expense balances appear as accumulated profit under equity. */
    public static function balanceSheet(string $to): array
    {
        $sums = self::sums(null, $to);
        $groups = ['asset' => [], 'liability' => [], 'equity' => []];
        $totals = ['asset' => '0', 'liability' => '0', 'equity' => '0'];
        $profit = '0';
        foreach (Ledger::accounts() as $a) {
            $s = $sums[(int) $a['id']] ?? null;
            if ($s === null) {
                continue;
            }
            $t = $a['account_type'];
            if ($t === 'income' || $t === 'expense') {
                $profit = Money::add($profit, Money::sub($s['credit'], $s['debit']));
                continue;
            }
            $amt = Money::round($t === 'asset' ? Money::sub($s['debit'], $s['credit']) : Money::sub($s['credit'], $s['debit']));
            if (Money::isZero($amt)) {
                continue;
            }
            $groups[$t][] = $a + ['amount' => $amt];
            $totals[$t] = Money::add($totals[$t], $amt);
        }
        $profit = Money::round($profit);
        $equity = Money::round(Money::add($totals['equity'], $profit));
        return ['groups' => $groups, 'profit' => $profit, 'assets' => Money::round($totals['asset']), 'liabilities' => Money::round($totals['liability']),
            'equity' => $equity, 'liabilities_and_equity' => Money::round(Money::add($totals['liability'], $equity))];
    }

    /** Ledger for one account (optionally one party) with opening and running balance (debit positive). */
    public static function ledger(int $accountId, string $from, string $to, ?int $partyId = null): array
    {
        $cid = Auth::tenantId();
        $pf = $partyId !== null ? ' AND l.party_id = ' . (int) $partyId : '';
        $af = $accountId > 0 ? ' AND l.account_id = ' . (int) $accountId : '';
        $opening = Money::round((string) (Database::value("SELECT COALESCE(SUM(l.debit - l.credit), 0) FROM journal_lines l JOIN journal_entries e ON e.id = l.entry_id
            WHERE e.company_id = ? AND e.entry_date < ?$af$pf", [$cid, $from]) ?? '0'));
        $rows = Database::fetchAll("SELECT e.id AS entry_id, e.entry_date, e.narration, e.source_type, e.source_id, e.is_reversal, l.debit, l.credit, a.name AS account_name
            FROM journal_lines l JOIN journal_entries e ON e.id = l.entry_id JOIN accounts a ON a.id = l.account_id
            WHERE e.company_id = ? AND e.entry_date BETWEEN ? AND ?$af$pf ORDER BY e.entry_date, e.id, l.id LIMIT 5000", [$cid, $from, $to]);
        $bal = $opening;
        $dr = '0';
        $cr = '0';
        foreach ($rows as &$r) {
            $bal = Money::round(Money::add($bal, Money::sub($r['debit'], $r['credit'])));
            $r['balance'] = $bal;
            $dr = Money::add($dr, $r['debit']);
            $cr = Money::add($cr, $r['credit']);
        }
        unset($r);
        return ['opening' => $opening, 'rows' => $rows, 'debit' => Money::round($dr), 'credit' => Money::round($cr), 'closing' => $bal];
    }

    /** Cash flow (direct method): every cash/bank movement grouped by what caused it. */
    public static function cashFlow(string $from, string $to): array
    {
        $cid = Auth::tenantId();
        $cashIds = array_map('intval', array_column(Database::fetchAll("SELECT id FROM accounts WHERE company_id = ? AND system_key IN ('cash', 'bank')", [$cid]), 'id'));
        if (!$cashIds) {
            return ['opening' => '0.00', 'lines' => [], 'net' => '0.00', 'closing' => '0.00'];
        }
        $in = implode(',', $cashIds);
        $opening = Money::round((string) (Database::value("SELECT COALESCE(SUM(l.debit - l.credit), 0) FROM journal_lines l JOIN journal_entries e ON e.id = l.entry_id
            WHERE e.company_id = ? AND e.entry_date < ? AND l.account_id IN ($in)", [$cid, $from]) ?? '0'));
        $labels = ['receipt' => 'Received from customers', 'payment' => 'Paid to suppliers', 'expense' => 'Expenses paid',
            'journal' => 'Other (journal entries)', 'sale' => 'Sales', 'purchase' => 'Purchases', 'opening' => 'Opening balances'];
        $rows = Database::fetchAll("SELECT e.source_type, SUM(l.debit) AS inflow, SUM(l.credit) AS outflow FROM journal_lines l JOIN journal_entries e ON e.id = l.entry_id
            WHERE e.company_id = ? AND e.entry_date BETWEEN ? AND ? AND l.account_id IN ($in) GROUP BY e.source_type", [$cid, $from, $to]);
        $lines = [];
        $net = '0';
        foreach ($rows as $r) {
            $n = Money::round(Money::sub($r['inflow'], $r['outflow']));
            $lines[] = ['label' => $labels[$r['source_type']] ?? $r['source_type'], 'inflow' => Money::round($r['inflow']), 'outflow' => Money::round($r['outflow']), 'net' => $n];
            $net = Money::add($net, $n);
        }
        return ['opening' => $opening, 'lines' => $lines, 'net' => Money::round($net), 'closing' => Money::round(Money::add($opening, $net))];
    }

    /** Month-wise sales and purchases totals for the dashboard / reports page. */
    public static function monthly(string $from, string $to): array
    {
        return Database::fetchAll("SELECT DATE_FORMAT(invoice_date, '%Y-%m') AS ym, kind, COUNT(*) AS docs, SUM(taxable_value) AS taxable,
                SUM(cgst + sgst + igst + cess) AS tax, SUM(grand_total) AS total
              FROM invoices WHERE company_id = ? AND status = 'final' AND invoice_date BETWEEN ? AND ?
              GROUP BY ym, kind ORDER BY ym", [Auth::tenantId(), $from, $to]);
    }
}
