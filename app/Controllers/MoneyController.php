<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Money;
use App\Core\Request;
use App\Core\Response;
use App\Models\GstRate;
use App\Services\Ledger;
use App\Services\Transactions;

/** Receipts from customers (/receipts), payments to suppliers (/payments) and expenses (/expenses). */
final class MoneyController extends Controller
{
    private const META = [
        'receipt' => ['base' => '/receipts', 'title' => 'Receipts', 'party' => 'customer', 'doc' => 'sale'],
        'payment' => ['base' => '/payments', 'title' => 'Payments to suppliers', 'party' => 'supplier', 'doc' => 'purchase'],
    ];

    private function list(Request $request, string $kind): Response
    {
        [$page, $perPage, $offset] = $this->paging($request, 25);
        [$from, $to] = PartyController::dateRange($request);
        $params = [Auth::tenantId(), $kind, $from, $to];
        $where = 'p.company_id = ? AND p.kind = ? AND p.pay_date BETWEEN ? AND ?';
        $total = (int) Database::value("SELECT COUNT(*) FROM payments p WHERE $where", $params);
        $rows = Database::fetchAll("SELECT p.*, pa.name AS party_name, i.doc_no AS invoice_no FROM payments p JOIN parties pa ON pa.id = p.party_id
            LEFT JOIN invoices i ON i.id = p.invoice_id WHERE $where ORDER BY p.pay_date DESC, p.id DESC LIMIT $perPage OFFSET $offset", $params);
        $sum = (string) Database::value("SELECT COALESCE(SUM(amount), 0) FROM payments p WHERE $where AND p.status = 'active'", $params);
        return $this->view('money/index', ['title' => self::META[$kind]['title'], 'rows' => $rows, 'total' => $total, 'page' => $page, 'perPage' => $perPage,
            'from' => $from, 'to' => $to, 'sum' => $sum, 'kind' => $kind, 'meta' => self::META[$kind], 'modes' => Transactions::MODES]);
    }

    private function form(Request $request, string $kind): Response
    {
        $m = self::META[$kind];
        $open = Database::fetchAll("SELECT i.id, i.doc_no, i.invoice_date, i.party_id, i.grand_total,
                i.grand_total - (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.invoice_id = i.id AND p.status = 'active') AS due
              FROM invoices i WHERE i.company_id = ? AND i.kind = ? AND i.status = 'final' HAVING due > 0 ORDER BY i.invoice_date, i.id LIMIT 1000",
            [Auth::tenantId(), $m['doc']]);
        return $this->view('money/form', ['title' => $kind === 'receipt' ? 'Record a receipt' : 'Record a payment', 'kind' => $kind, 'meta' => $m,
            'parties' => Transactions::parties($m['party']), 'open' => $open, 'modes' => Transactions::MODES,
            'preInvoice' => (int) $request->query('invoice', 0), 'scripts' => ['money-form.js']]);
    }

    private function save(Request $request, string $kind): Response
    {
        $id = Transactions::recordPayment($kind, $request->all());
        $no = Database::value('SELECT doc_no FROM payments WHERE id = ?', [$id]);
        return $this->back(self::META[$kind]['base'], 'success', ($kind === 'receipt' ? 'Receipt ' : 'Payment ') . $no . ' recorded and posted.');
    }

    private function cancel(string $kind, string $id): Response
    {
        Transactions::cancelPayment($kind, (int) $id);
        return $this->back(self::META[$kind]['base'], 'success', 'Cancelled. A reversing entry was posted.');
    }

    public function receipts(Request $r): Response { return $this->list($r, 'receipt'); }
    public function newReceipt(Request $r): Response { return $this->form($r, 'receipt'); }
    public function storeReceipt(Request $r): Response { return $this->save($r, 'receipt'); }
    public function cancelReceipt(Request $r, string $id): Response { return $this->cancel('receipt', $id); }
    public function payments(Request $r): Response { return $this->list($r, 'payment'); }
    public function newPayment(Request $r): Response { return $this->form($r, 'payment'); }
    public function storePayment(Request $r): Response { return $this->save($r, 'payment'); }
    public function cancelPayment(Request $r, string $id): Response { return $this->cancel('payment', $id); }

    // ---------- Expenses ----------

    public function expenses(Request $request): Response
    {
        [$page, $perPage, $offset] = $this->paging($request, 25);
        [$from, $to] = PartyController::dateRange($request);
        $params = [Auth::tenantId(), $from, $to];
        $where = 'x.company_id = ? AND x.expense_date BETWEEN ? AND ?';
        $total = (int) Database::value("SELECT COUNT(*) FROM expenses x WHERE $where", $params);
        $rows = Database::fetchAll("SELECT x.*, a.name AS account_name FROM expenses x JOIN accounts a ON a.id = x.account_id WHERE $where
            ORDER BY x.expense_date DESC, x.id DESC LIMIT $perPage OFFSET $offset", $params);
        $byHead = Database::fetchAll("SELECT a.name, SUM(x.total) AS total FROM expenses x JOIN accounts a ON a.id = x.account_id
            WHERE $where AND x.status = 'active' GROUP BY a.id ORDER BY total DESC", $params);
        return $this->view('money/expenses', ['title' => 'Expenses', 'rows' => $rows, 'total' => $total, 'page' => $page, 'perPage' => $perPage,
            'from' => $from, 'to' => $to, 'byHead' => $byHead, 'sum' => Money::round(Money::sum(array_column($byHead, 'total')))]);
    }

    public function newExpense(Request $request): Response
    {
        $heads = array_values(array_filter(Ledger::accounts('expense'), static fn ($a) => $a['system_key'] !== 'purchases' && (int) $a['is_active'] === 1));
        return $this->view('money/expense_form', ['title' => 'Record an expense', 'heads' => $heads, 'rates' => GstRate::active()]);
    }

    public function storeExpense(Request $request): Response
    {
        Transactions::recordExpense($request->all());
        return $this->back('/expenses', 'success', 'Expense recorded and posted.');
    }

    public function cancelExpense(Request $request, string $id): Response
    {
        Transactions::cancelExpense((int) $id);
        return $this->back('/expenses', 'success', 'Expense cancelled. A reversing entry was posted.');
    }
}
