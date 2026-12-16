<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\Billing;
use App\Services\IndianStates;
use App\Services\Ledger;
use App\Services\Reports;
use App\Services\Transactions;

/** Customers (/customers) and suppliers (/suppliers); "both" parties appear in each list. */
abstract class PartyController extends Controller
{
    /** 'customer' or 'supplier' */
    abstract protected function role(): string;

    protected function base(): string
    {
        return $this->role() === 'customer' ? '/customers' : '/suppliers';
    }

    protected function label(): string
    {
        return $this->role() === 'customer' ? 'Customer' : 'Supplier';
    }

    public function index(Request $request): Response
    {
        [$page, $perPage, $offset] = $this->paging($request, 25);
        $q = trim((string) $request->query('q', ''));
        $params = [Auth::tenantId()];
        $where = "p.company_id = ? AND p.party_type IN ('" . $this->role() . "', 'both') AND p.is_active = 1";
        if ($q !== '') {
            $where .= ' AND (p.name LIKE ? OR p.gstin LIKE ? OR p.phone LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        $total = (int) Database::value("SELECT COUNT(*) FROM parties p WHERE $where", $params);
        $rows = Database::fetchAll("SELECT p.*, (SELECT COALESCE(SUM(l.debit - l.credit), 0) FROM journal_lines l WHERE l.party_id = p.id) AS balance
            FROM parties p WHERE $where ORDER BY p.name LIMIT $perPage OFFSET $offset", $params);
        return $this->view('parties/index', ['title' => $this->label() . 's', 'rows' => $rows, 'total' => $total, 'page' => $page,
            'perPage' => $perPage, 'q' => $q, 'base' => $this->base(), 'label' => $this->label(), 'role' => $this->role(), 'states' => IndianStates::all()]);
    }

    public function create(Request $request): Response
    {
        return $this->view('parties/form', ['title' => 'New ' . strtolower($this->label()), 'party' => null, 'base' => $this->base(),
            'label' => $this->label(), 'role' => $this->role(), 'states' => IndianStates::all(), 'companyState' => Billing::company()['state_code']]);
    }

    public function store(Request $request): Response
    {
        $id = Transactions::createParty($request->all());
        return $this->back($this->base() . '/' . $id, 'success', $this->label() . ' saved.');
    }

    public function edit(Request $request, string $id): Response
    {
        $p = Transactions::party((int) $id) ?? throw new HttpException(404);
        return $this->view('parties/form', ['title' => 'Edit ' . $p['name'], 'party' => $p, 'base' => $this->base(), 'label' => $this->label(),
            'role' => $this->role(), 'states' => IndianStates::all(), 'companyState' => $p['state_code']]);
    }

    public function update(Request $request, string $id): Response
    {
        Transactions::updateParty((int) $id, $request->all());
        return $this->back($this->base() . '/' . (int) $id, 'success', 'Details updated.');
    }

    public function destroy(Request $request, string $id): Response
    {
        $r = Transactions::deleteParty((int) $id);
        return $this->back($this->base(), 'success', $r === 'deleted' ? $this->label() . ' deleted.'
            : $this->label() . ' has transactions, so it was hidden from lists instead of deleted (its history is kept).');
    }

    /** Party statement: ledger lines for this party across all accounts. */
    public function show(Request $request, string $id): Response
    {
        $p = Transactions::party((int) $id) ?? throw new HttpException(404);
        [$from, $to] = $this->range($request);
        $statement = Reports::ledger(0, $from, $to, (int) $p['id']);
        $docs = Database::fetchAll("SELECT id, kind, status, doc_no, invoice_date, grand_total FROM invoices WHERE company_id = ? AND party_id = ? ORDER BY invoice_date DESC, id DESC LIMIT 50",
            [Auth::tenantId(), $p['id']]);
        return $this->view('parties/show', ['title' => $p['name'], 'party' => $p, 'statement' => $statement, 'docs' => $docs, 'from' => $from, 'to' => $to,
            'base' => $this->base(), 'label' => $this->label(), 'balance' => Transactions::partyBalance((int) $p['id']), 'states' => IndianStates::all()]);
    }

    /** @return array{0:string,1:string} ?from=&to= or the current financial year */
    protected function range(Request $request): array
    {
        return self::dateRange($request);
    }

    public static function dateRange(Request $request): array
    {
        [$f, $t] = Billing::fyRange(date('Y-m-d'), (int) (Billing::company()['fy_start_month'] ?? 4));
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');
        $ok = static fn (string $d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
        $from = $ok($from) ? $from : $f;
        $to = $ok($to) ? $to : $t;
        return $from <= $to ? [$from, $to] : [$to, $from];
    }
}
