<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Services\Billing;
use App\Services\Ledger;
use App\Services\Reports;
use App\Services\Transactions;

final class AccountingController extends Controller
{
    public function accounts(Request $request): Response
    {
        $tb = Reports::trialBalance('9999-12-31');
        $bal = [];
        foreach ($tb['rows'] as $r) {
            $bal[(int) $r['id']] = $r;
        }
        return $this->view('accounting/accounts', ['title' => 'Chart of accounts', 'accounts' => Ledger::accounts(), 'bal' => $bal, 'types' => Ledger::TYPES]);
    }

    public function storeAccount(Request $request): Response
    {
        $d = Validator::validate($request->all(), ['code' => 'required|regex:/^[0-9]{3,6}$/', 'name' => 'required|string|minlen:2|max:120',
            'account_type' => 'required|in:' . implode(',', array_keys(Ledger::TYPES))], ['account_type' => 'Type']);
        Ledger::ensureChart(Auth::tenantId());
        if (Database::value('SELECT 1 FROM accounts WHERE company_id = ? AND code = ?', [Auth::tenantId(), $d['code']])) {
            throw new ValidationException(['code' => 'This code is already used.']);
        }
        $id = Database::insert('accounts', ['company_id' => Auth::tenantId(), 'code' => $d['code'], 'name' => $d['name'], 'account_type' => $d['account_type']]);
        Audit::log('account.created', 'accounts', $id, null, $d);
        return $this->back('/accounting/accounts', 'success', 'Account added.');
    }

    public function journals(Request $request): Response
    {
        [$page, $perPage, $offset] = $this->paging($request, 25);
        [$from, $to] = PartyController::dateRange($request);
        $source = (string) $request->query('source', '');
        $params = [Auth::tenantId(), $from, $to];
        $where = 'e.company_id = ? AND e.entry_date BETWEEN ? AND ?';
        if (in_array($source, ['sale', 'purchase', 'receipt', 'payment', 'expense', 'journal', 'opening'], true)) {
            $where .= ' AND e.source_type = ?';
            $params[] = $source;
        }
        $total = (int) Database::value("SELECT COUNT(*) FROM journal_entries e WHERE $where", $params);
        $entries = Database::fetchAll("SELECT e.* FROM journal_entries e WHERE $where ORDER BY e.entry_date DESC, e.id DESC LIMIT $perPage OFFSET $offset", $params);
        $lines = [];
        if ($entries) {
            $ids = implode(',', array_map(static fn ($e) => (int) $e['id'], $entries));
            foreach (Database::fetchAll("SELECT l.*, a.name AS account_name, p.name AS party_name FROM journal_lines l JOIN accounts a ON a.id = l.account_id
                    LEFT JOIN parties p ON p.id = l.party_id WHERE l.entry_id IN ($ids) ORDER BY l.id") as $l) {
                $lines[(int) $l['entry_id']][] = $l;
            }
        }
        $reversed = array_flip(array_map('intval', array_column(Database::fetchAll("SELECT source_id FROM journal_entries WHERE company_id = ? AND source_type = 'journal' AND is_reversal = 1",
            [Auth::tenantId()]), 'source_id')));
        return $this->view('accounting/journals', ['title' => 'Journal (day book)', 'entries' => $entries, 'lines' => $lines, 'total' => $total, 'page' => $page,
            'perPage' => $perPage, 'from' => $from, 'to' => $to, 'source' => $source, 'reversed' => $reversed]);
    }

    public function newJournal(Request $request): Response
    {
        $accounts = array_values(array_filter(Ledger::accounts(), static fn ($a) => !in_array($a['system_key'], ['debtors', 'creditors'], true)));
        return $this->view('accounting/journal_form', ['title' => 'New journal entry', 'accounts' => $accounts, 'scripts' => ['journal-form.js']]);
    }

    public function storeJournal(Request $request): Response
    {
        $id = Transactions::recordJournal($request->all());
        return $this->back('/accounting/journals', 'success', 'Journal entry #' . $id . ' posted.');
    }

    public function reverseJournal(Request $request, string $id): Response
    {
        Transactions::reverseJournal((int) $id);
        return $this->back('/accounting/journals', 'success', 'Journal reversed.');
    }

    public function ledger(Request $request): Response
    {
        [$from, $to] = PartyController::dateRange($request);
        $accounts = Ledger::accounts();
        $accountId = (int) $request->query('account', 0);
        $acc = $accountId ? Ledger::account($accountId) : null;
        if ($accountId && !$acc) {
            throw new HttpException(404);
        }
        return $this->view('accounting/ledger', ['title' => $acc ? 'Ledger: ' . $acc['name'] : 'Ledger', 'accounts' => $accounts, 'acc' => $acc,
            'ledger' => $acc ? Reports::ledger((int) $acc['id'], $from, $to) : null, 'from' => $from, 'to' => $to]);
    }

    public function trialBalance(Request $request): Response
    {
        [, $to] = PartyController::dateRange($request);
        return $this->view('accounting/trial_balance', ['title' => 'Trial balance', 'tb' => Reports::trialBalance($to), 'to' => $to, 'types' => Ledger::TYPES]);
    }

    public function profitLoss(Request $request): Response
    {
        [$from, $to] = PartyController::dateRange($request);
        return $this->view('accounting/profit_loss', ['title' => 'Profit & loss', 'pl' => Reports::profitAndLoss($from, $to), 'from' => $from, 'to' => $to,
            'stock' => \App\Core\Money::round(\App\Core\Money::sum(array_column(\App\Services\Inventory::summary(), 'value')))]);
    }

    public function balanceSheet(Request $request): Response
    {
        [, $to] = PartyController::dateRange($request);
        return $this->view('accounting/balance_sheet', ['title' => 'Balance sheet', 'bs' => Reports::balanceSheet($to), 'to' => $to]);
    }

    public function cashFlow(Request $request): Response
    {
        [$from, $to] = PartyController::dateRange($request);
        return $this->view('accounting/cash_flow', ['title' => 'Cash flow', 'cf' => Reports::cashFlow($from, $to), 'from' => $from, 'to' => $to]);
    }

    /** Overview: month-wise sales/purchases, receivables, payables. */
    public function reports(Request $request): Response
    {
        [$from, $to] = PartyController::dateRange($request);
        $cid = Auth::tenantId();
        $parties = Database::fetchAll("SELECT p.id, p.name, p.party_type, SUM(l.debit - l.credit) AS balance FROM journal_lines l JOIN journal_entries e ON e.id = l.entry_id
            JOIN parties p ON p.id = l.party_id WHERE e.company_id = ? GROUP BY p.id HAVING balance <> 0 ORDER BY balance DESC", [$cid]);
        return $this->view('accounting/reports', ['title' => 'Business reports', 'monthly' => Reports::monthly($from, $to), 'parties' => $parties,
            'from' => $from, 'to' => $to, 'fy' => Billing::fy($from, (int) (Billing::company()['fy_start_month'] ?? 4))]);
    }
}
