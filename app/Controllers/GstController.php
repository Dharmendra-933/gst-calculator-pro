<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\GstReturns;
use App\Services\IndianStates;

/** GSTR-1 / GSTR-3B preparation data and ITC register (data only; filing happens on the GST portal). */
final class GstController extends Controller
{
    private function month(Request $request): string
    {
        $m = (string) $request->query('month', '');
        if (!preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/', $m)) {
            $m = date('Y-m', strtotime('first day of last month'));
        }
        return $m;
    }

    public function gstr1(Request $request): Response
    {
        $m = $this->month($request);
        return $this->view('gst/gstr1', ['title' => 'GSTR-1 data', 'month' => $m, 'g' => GstReturns::gstr1($m), 'states' => IndianStates::all(),
            'limit' => GstReturns::B2CL_LIMIT]);
    }

    public function gstr3b(Request $request): Response
    {
        $m = $this->month($request);
        return $this->view('gst/gstr3b', ['title' => 'GSTR-3B summary', 'month' => $m, 'g' => GstReturns::gstr3b($m), 'states' => IndianStates::all()]);
    }

    public function itc(Request $request): Response
    {
        [$from, $to] = PartyController::dateRange($request);
        return $this->view('gst/itc', ['title' => 'ITC register', 'r' => GstReturns::itcRegister($from, $to), 'from' => $from, 'to' => $to]);
    }

    /** CSV of one GSTR-1 section: b2b, b2cl, b2cs, hsn_b2b, hsn_b2c. */
    public function gstr1Csv(Request $request, string $section): Response
    {
        $m = $this->month($request);
        $g = GstReturns::gstr1($m);
        $map = [
            'b2b' => [$g['b2b'], ['GSTIN of recipient' => 'gstin', 'Receiver name' => 'name', 'Invoice number' => 'doc_no', 'Invoice date' => 'date',
                'Invoice value' => 'invoice_value', 'Place of supply' => 'pos', 'Rate' => 'rate', 'Taxable value' => 'taxable_value',
                'IGST' => 'igst', 'CGST' => 'cgst', 'SGST/UTGST' => 'sgst', 'Cess' => 'cess']],
            'b2cl' => [$g['b2cl'], ['Invoice number' => 'doc_no', 'Invoice date' => 'date', 'Invoice value' => 'invoice_value', 'Place of supply' => 'pos',
                'Rate' => 'rate', 'Taxable value' => 'taxable_value', 'IGST' => 'igst', 'Cess' => 'cess']],
            'b2cs' => [$g['b2cs'], ['Place of supply' => 'pos', 'Supply type' => 'supply_type', 'Rate' => 'rate', 'Taxable value' => 'taxable_value',
                'IGST' => 'igst', 'CGST' => 'cgst', 'SGST/UTGST' => 'sgst', 'Cess' => 'cess']],
            'hsn_b2b' => [$g['hsn']['B2B'], $h = ['HSN' => 'hsn', 'Description' => 'description', 'UQC' => 'unit', 'Total quantity' => 'quantity', 'Rate' => 'rate',
                'Taxable value' => 'taxable_value', 'IGST' => 'igst', 'CGST' => 'cgst', 'SGST/UTGST' => 'sgst', 'Cess' => 'cess']],
            'hsn_b2c' => [$g['hsn']['B2C'], $h],
        ];
        if (!isset($map[$section])) {
            throw new \App\Core\HttpException(404);
        }
        [$rows, $cols] = $map[$section];
        $fh = fopen('php://temp', 'w+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, array_keys($cols), ',', '"', '\\');
        foreach ($rows as $r) {
            fputcsv($fh, array_map(static function ($k) use ($r) {
                $v = (string) ($r[$k] ?? '');
                if ($k === 'pos') {
                    $v .= '-' . (IndianStates::name($v) ?? '');
                }
                return preg_match('/^[=+\-@]/', $v) && !is_numeric($v) ? "'" . $v : $v;
            }, $cols), ',', '"', '\\');
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);
        return Response::download($csv, "gstr1-$section-$m.csv", 'text/csv; charset=utf-8');
    }
}
