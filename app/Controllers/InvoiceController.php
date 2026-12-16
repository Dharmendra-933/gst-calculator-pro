<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\GstRate;
use App\Services\Billing;
use App\Services\GstReturns;
use App\Services\IndianStates;
use App\Services\NumberToWords;
use App\Services\Transactions;

/** Sales invoices (/sales) and purchase bills (/purchases). */
abstract class InvoiceController extends Controller
{
    abstract protected function kind(): string;

    protected function base(): string
    {
        return $this->kind() === 'sale' ? '/sales' : '/purchases';
    }

    protected function noun(): string
    {
        return $this->kind() === 'sale' ? 'invoice' : 'bill';
    }

    private function doc(string $id): array
    {
        return Billing::find($this->kind(), (int) $id) ?? throw new HttpException(404);
    }

    public function index(Request $request): Response
    {
        [$page, $perPage, $offset] = $this->paging($request, 25);
        [$from, $to] = PartyController::dateRange($request);
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));
        $params = [Auth::tenantId(), $this->kind(), $from, $to];
        $where = 'i.company_id = ? AND i.kind = ? AND i.invoice_date BETWEEN ? AND ?';
        if (in_array($status, ['draft', 'final', 'cancelled'], true)) {
            $where .= ' AND i.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where .= ' AND (i.doc_no LIKE ? OR i.party_name LIKE ? OR i.party_gstin LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        $total = (int) Database::value("SELECT COUNT(*) FROM invoices i WHERE $where", $params);
        $rows = Database::fetchAll("SELECT i.*, (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.invoice_id = i.id AND p.status = 'active') AS paid
            FROM invoices i WHERE $where ORDER BY i.invoice_date DESC, i.id DESC LIMIT $perPage OFFSET $offset", $params);
        $sum = Database::fetch("SELECT COALESCE(SUM(grand_total), 0) AS total, COALESCE(SUM(cgst + sgst + igst + cess), 0) AS tax FROM invoices i WHERE $where AND i.status = 'final'", $params);
        return $this->view('invoices/index', ['title' => $this->kind() === 'sale' ? 'Sales invoices' : 'Purchase bills', 'rows' => $rows, 'total' => $total,
            'page' => $page, 'perPage' => $perPage, 'from' => $from, 'to' => $to, 'status' => $status, 'q' => $q, 'sum' => $sum,
            'kind' => $this->kind(), 'base' => $this->base(), 'noun' => $this->noun()]);
    }

    private function form(?array $doc, array $items): Response
    {
        $company = Billing::company();
        return $this->view('invoices/form', [
            'title' => ($doc ? 'Edit draft ' : 'New ') . ($this->kind() === 'sale' ? 'sales invoice' : 'purchase bill'),
            'doc' => $doc, 'items' => $items, 'kind' => $this->kind(), 'base' => $this->base(), 'noun' => $this->noun(),
            'parties' => Transactions::parties($this->kind() === 'sale' ? 'customer' : 'supplier'),
            'states' => IndianStates::all(), 'rates' => GstRate::active(), 'units' => Billing::UNITS, 'company' => $company,
            'scripts' => ['invoice-form.js'],
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form(null, []);
    }

    public function edit(Request $request, string $id): Response
    {
        $doc = $this->doc($id);
        if ($doc['status'] !== 'draft') {
            Session::flash('error', 'Finalized documents are locked. Cancel it and issue a new one if it is wrong.');
            return Response::redirect(url($this->base() . '/' . (int) $id));
        }
        return $this->form($doc, Billing::items((int) $id));
    }

    public function store(Request $request): Response
    {
        $id = Billing::saveDraft($this->kind(), $request->all());
        return $this->afterSave($request, $id);
    }

    public function update(Request $request, string $id): Response
    {
        Billing::saveDraft($this->kind(), $request->all(), (int) $id);
        return $this->afterSave($request, (int) $id);
    }

    private function afterSave(Request $request, int $id): Response
    {
        if ($request->input('action') === 'finalize' && can($this->kind() === 'sale' ? 'sales.create' : 'purchases.create')) {
            $doc = Billing::finalize($this->kind(), $id);
            return $this->back($this->base() . '/' . $id, 'success', ucfirst($this->noun()) . ' ' . $doc['doc_no'] . ' finalized and posted to the accounts.');
        }
        return $this->back($this->base() . '/' . $id, 'success', 'Draft saved. It has no effect on accounts or stock until you finalize it.');
    }

    public function show(Request $request, string $id): Response
    {
        $doc = $this->doc($id);
        $items = Billing::items((int) $id);
        $payments = Database::fetchAll('SELECT * FROM payments WHERE invoice_id = ? AND company_id = ? ORDER BY pay_date, id', [(int) $id, Auth::tenantId()]);
        $taxSummary = [];
        foreach ($items as $it) {
            $k = $it['hsn'] . '|' . $it['gst_rate'];
            $taxSummary[$k] ??= ['hsn' => $it['hsn'], 'rate' => $it['gst_rate'], 'taxable_value' => '0', 'cgst' => '0', 'sgst' => '0', 'igst' => '0', 'cess' => '0'];
            foreach (['taxable_value', 'cgst', 'sgst', 'igst', 'cess'] as $f) {
                $taxSummary[$k][$f] = \App\Core\Money::round(\App\Core\Money::add($taxSummary[$k][$f], $it[$f]));
            }
        }
        return $this->view('invoices/show', ['title' => ($doc['doc_no'] ?: 'Draft ' . $this->noun()), 'doc' => $doc, 'items' => $items,
            'payments' => $payments, 'paid' => Billing::paid((int) $id), 'company' => Billing::company(), 'taxSummary' => array_values($taxSummary),
            'words' => NumberToWords::rupees($doc['grand_total']), 'kind' => $this->kind(), 'base' => $this->base(), 'noun' => $this->noun(),
            'states' => IndianStates::all()]);
    }

    public function finalize(Request $request, string $id): Response
    {
        $doc = Billing::finalize($this->kind(), (int) $id);
        return $this->back($this->base() . '/' . (int) $id, 'success', ucfirst($this->noun()) . ' ' . $doc['doc_no'] . ' finalized and posted to the accounts.');
    }

    public function cancel(Request $request, string $id): Response
    {
        Billing::cancel($this->kind(), (int) $id, (string) $request->input('reason', ''));
        return $this->back($this->base() . '/' . (int) $id, 'success', ucfirst($this->noun()) . ' cancelled. Reversing entries were posted; the original stays on record.');
    }

    public function destroy(Request $request, string $id): Response
    {
        Billing::deleteDraft($this->kind(), (int) $id);
        Audit::log($this->kind() . '.draft_deleted', 'invoices', (int) $id);
        return $this->back($this->base(), 'success', 'Draft deleted.');
    }

    /** e-Invoice JSON for the IRP (sales only). */
    public function einvoice(Request $request, string $id): Response
    {
        $doc = $this->doc($id);
        $r = GstReturns::einvoice($doc, Billing::items((int) $id), Billing::company());
        if ($r['errors']) {
            Session::flash('error', 'e-Invoice JSON not created: ' . implode(' ', $r['errors']));
            return Response::redirect(url($this->base() . '/' . (int) $id));
        }
        Audit::log('sale.einvoice_json', 'invoices', (int) $id);
        return Response::download(json_encode([$r['json']], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'einvoice-' . preg_replace('/[^A-Za-z0-9-]/', '-', (string) $doc['doc_no']) . '.json', 'application/json');
    }
}
