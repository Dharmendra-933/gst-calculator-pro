<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Money;

/**
 * Return-preparation data from finalized documents. This is preparation help, not filing:
 * the GST portal is the authority, and the user files and pays there.
 */
final class GstReturns
{
    /**
     * B2C (unregistered) inter-state invoices above this value go to GSTR-1 table 5 (B2CL).
     * Rs 1,00,000 from 1 Aug 2024 (rule 59, amended by Notification 12/2024-Central Tax).
     */
    public const B2CL_LIMIT = '100000';

    /** @return array{0:string,1:string} first and last date of a YYYY-MM month */
    public static function monthRange(string $ym): array
    {
        $from = $ym . '-01';
        return [$from, date('Y-m-t', strtotime($from))];
    }

    private static function saleLines(string $from, string $to): array
    {
        return Database::fetchAll(
            "SELECT i.id, i.doc_no, i.invoice_date, i.party_name, i.party_gstin, i.place_of_supply, i.supply_type, i.sez_or_export, i.grand_total,
                    it.hsn, it.description, it.unit, it.quantity, it.gst_rate, it.taxable_value, it.cgst, it.sgst, it.igst, it.cess
               FROM invoices i JOIN invoice_items it ON it.invoice_id = i.id
              WHERE i.company_id = ? AND i.kind = 'sale' AND i.status = 'final' AND i.invoice_date BETWEEN ? AND ?
              ORDER BY i.invoice_date, i.doc_no, it.line_no", [Auth::tenantId(), $from, $to]);
    }

    private static function add(array &$bucket, array $l): void
    {
        foreach (['taxable_value', 'cgst', 'sgst', 'igst', 'cess'] as $k) {
            $bucket[$k] = Money::round(Money::add($bucket[$k] ?? '0', $l[$k]));
        }
    }

    public static function gstr1(string $ym): array
    {
        [$from, $to] = self::monthRange($ym);
        $b2b = [];
        $b2cl = [];
        $b2cs = [];
        $nil = [];
        $hsn = ['B2B' => [], 'B2C' => []];
        foreach (self::saleLines($from, $to) as $l) {
            $reg = !empty($l['party_gstin']);
            $rate = rtrim(rtrim((string) $l['gst_rate'], '0'), '.') ?: '0';
            $hk = ($l['hsn'] ?: '-') . '|' . $rate;
            $hsn[$reg ? 'B2B' : 'B2C'][$hk] ??= ['hsn' => $l['hsn'] ?: '-', 'description' => $l['description'], 'unit' => $l['unit'], 'rate' => $rate, 'quantity' => '0'];
            $hsn[$reg ? 'B2B' : 'B2C'][$hk]['quantity'] = Money::add($hsn[$reg ? 'B2B' : 'B2C'][$hk]['quantity'], $l['quantity']);
            self::add($hsn[$reg ? 'B2B' : 'B2C'][$hk], $l);

            if (Money::isZero($l['gst_rate'])) {
                $nk = ($reg ? 'Registered' : 'Unregistered') . ' - ' . ($l['supply_type'] === 'intra' ? 'intra-state' : 'inter-state');
                $nil[$nk] ??= ['label' => $nk];
                self::add($nil[$nk], $l);
                continue;
            }
            if ($reg) {
                $k = $l['id'] . '|' . $rate;
                $b2b[$k] ??= ['doc_no' => $l['doc_no'], 'date' => $l['invoice_date'], 'gstin' => $l['party_gstin'], 'name' => $l['party_name'],
                    'pos' => $l['place_of_supply'], 'invoice_value' => $l['grand_total'], 'rate' => $rate];
                self::add($b2b[$k], $l);
            } elseif ($l['supply_type'] === 'inter' && Money::cmp($l['grand_total'], self::B2CL_LIMIT) > 0) {
                $k = $l['id'] . '|' . $rate;
                $b2cl[$k] ??= ['doc_no' => $l['doc_no'], 'date' => $l['invoice_date'], 'pos' => $l['place_of_supply'], 'invoice_value' => $l['grand_total'], 'rate' => $rate];
                self::add($b2cl[$k], $l);
            } else {
                $k = $l['place_of_supply'] . '|' . $rate . '|' . $l['supply_type'];
                $b2cs[$k] ??= ['pos' => $l['place_of_supply'], 'rate' => $rate, 'supply_type' => $l['supply_type']];
                self::add($b2cs[$k], $l);
            }
        }
        foreach ($hsn as &$h) {
            foreach ($h as &$row) {
                $row['quantity'] = Inventory::qty(Money::round($row['quantity'], 3));
            }
            unset($row);
            ksort($h);
            $h = array_values($h);
        }
        unset($h);
        $docs = Database::fetchAll("SELECT MIN(doc_no) AS from_no, MAX(doc_no) AS to_no, COUNT(*) AS total, SUM(status = 'cancelled') AS cancelled
            FROM invoices WHERE company_id = ? AND kind = 'sale' AND status IN ('final', 'cancelled') AND invoice_date BETWEEN ? AND ?", [Auth::tenantId(), $from, $to]);
        return ['from' => $from, 'to' => $to, 'b2b' => array_values($b2b), 'b2cl' => array_values($b2cl), 'b2cs' => array_values($b2cs),
            'nil' => array_values($nil), 'hsn' => $hsn, 'docs' => (int) ($docs[0]['total'] ?? 0) > 0 ? $docs[0] : null];
    }

    /** ITC from finalized purchase bills and expenses marked eligible, by document date. */
    public static function itcRegister(string $from, string $to): array
    {
        $cid = Auth::tenantId();
        $rows = Database::fetchAll("SELECT 'Purchase bill' AS source, id, doc_no, invoice_date AS doc_date, party_name AS supplier, party_gstin AS gstin,
                taxable_value, cgst, sgst, igst, cess, itc_eligible
              FROM invoices WHERE company_id = ? AND kind = 'purchase' AND status = 'final' AND invoice_date BETWEEN ? AND ?
            UNION ALL
            SELECT 'Expense', id, bill_no, expense_date, COALESCE(payee, description), supplier_gstin, taxable_value, cgst, sgst, igst, 0, itc_eligible
              FROM expenses WHERE company_id = ? AND status = 'active' AND expense_date BETWEEN ? AND ? AND (cgst + sgst + igst) > 0
            ORDER BY doc_date, source", [$cid, $from, $to, $cid, $from, $to]);
        $eligible = [];
        $ineligible = [];
        foreach ($rows as $r) {
            if ((int) $r['itc_eligible'] === 1) {
                self::add($eligible, $r);
            } else {
                self::add($ineligible, $r);
            }
        }
        return ['rows' => $rows, 'eligible' => $eligible + array_fill_keys(['taxable_value', 'cgst', 'sgst', 'igst', 'cess'], '0.00'),
            'ineligible' => $ineligible + array_fill_keys(['taxable_value', 'cgst', 'sgst', 'igst', 'cess'], '0.00')];
    }

    public static function gstr3b(string $ym): array
    {
        [$from, $to] = self::monthRange($ym);
        $zero = array_fill_keys(['taxable_value', 'cgst', 'sgst', 'igst', 'cess'], '0.00');
        $out = $zero;
        $nil = $zero;
        $interUnreg = [];
        foreach (self::saleLines($from, $to) as $l) {
            if (Money::isZero($l['gst_rate'])) {
                self::add($nil, $l);
                continue;
            }
            self::add($out, $l);
            if (empty($l['party_gstin']) && $l['supply_type'] === 'inter') {
                $interUnreg[$l['place_of_supply']] ??= ['pos' => $l['place_of_supply']] + $zero;
                self::add($interUnreg[$l['place_of_supply']], $l);
            }
        }
        $itc = self::itcRegister($from, $to)['eligible'];
        return ['from' => $from, 'to' => $to, 'outward' => $out, 'nil' => $nil, 'inter_unregistered' => array_values($interUnreg), 'itc' => $itc,
            'setoff' => self::setOff(['igst' => $out['igst'], 'cgst' => $out['cgst'], 'sgst' => $out['sgst'], 'cess' => $out['cess']],
                ['igst' => $itc['igst'], 'cgst' => $itc['cgst'], 'sgst' => $itc['sgst'], 'cess' => $itc['cess']])];
    }

    /**
     * Indicative ITC set-off (sections 49, 49A, 49B and rule 88A):
     * IGST credit first against IGST, then CGST, then SGST/UTGST; CGST credit against CGST then IGST;
     * SGST credit against SGST then IGST; CGST and SGST credit never cross; cess only against cess.
     * @param array{igst:string,cgst:string,sgst:string,cess:string} $liab
     * @param array{igst:string,cgst:string,sgst:string,cess:string} $credit
     */
    public static function setOff(array $liab, array $credit): array
    {
        $l = array_map(static fn ($v) => Money::round($v), $liab);
        $c = array_map(static fn ($v) => Money::round($v), $credit);
        $used = array_fill_keys(['igst>igst', 'igst>cgst', 'igst>sgst', 'cgst>cgst', 'cgst>igst', 'sgst>sgst', 'sgst>igst', 'cess>cess'], '0.00');
        $use = static function (string $from, string $to) use (&$l, &$c, &$used): void {
            $amt = Money::cmp($c[$from], $l[$to]) < 0 ? $c[$from] : $l[$to];
            if (Money::cmp($amt, '0') <= 0) {
                return;
            }
            $c[$from] = Money::round(Money::sub($c[$from], $amt));
            $l[$to] = Money::round(Money::sub($l[$to], $amt));
            $used["$from>$to"] = Money::round(Money::add($used["$from>$to"], $amt));
        };
        $use('igst', 'igst');
        $use('igst', 'cgst');
        $use('igst', 'sgst');
        $use('cgst', 'cgst');
        $use('sgst', 'sgst');
        $use('cgst', 'igst');
        $use('sgst', 'igst');
        $use('cess', 'cess');
        return ['cash' => $l, 'balance_credit' => $c, 'used' => $used];
    }

    /**
     * e-Invoice JSON (INV-01 schema 1.1 field names) for upload to the Invoice Registration Portal.
     * Only prepares data: the IRN and signed QR come from the IRP, never from this application.
     * @return array{json:?array, errors:list<string>}
     */
    public static function einvoice(array $inv, array $items, array $company): array
    {
        $errors = [];
        if (empty($company['gstin'])) {
            $errors[] = 'Your company GSTIN is missing (company profile).';
        }
        if (empty($company['address_line1']) || empty($company['city']) || empty($company['pincode'])) {
            $errors[] = 'Your company address, city and PIN code are required.';
        }
        if (empty($inv['party_gstin'])) {
            $errors[] = 'e-Invoices are for registered buyers (B2B): the customer has no GSTIN.';
        }
        $party = $inv['party_id'] ? Transactions::party((int) $inv['party_id']) : null;
        if (!$party || empty($party['address']) || empty($party['city']) || empty($party['pincode'])) {
            $errors[] = 'The customer\'s address, city and PIN code are required.';
        }
        foreach ($items as $it) {
            if (empty($it['hsn'])) {
                $errors[] = 'Line ' . $it['line_no'] . ' has no HSN/SAC code.';
            }
        }
        if ($inv['status'] !== 'final') {
            $errors[] = 'Only finalized invoices can be reported.';
        }
        if ($errors) {
            return ['json' => null, 'errors' => $errors];
        }
        $f = static fn ($v) => (float) Money::round($v);
        $q = static fn ($v) => (float) Money::round($v, 3);
        $list = [];
        foreach ($items as $it) {
            $gross = Money::round(Money::add($it['taxable_value'], $it['discount']));
            $list[] = [
                'SlNo' => (string) $it['line_no'], 'PrdDesc' => $it['description'], 'IsServc' => (int) $it['is_service'] === 1 ? 'Y' : 'N',
                'HsnCd' => $it['hsn'], 'Qty' => $q($it['quantity']), 'Unit' => $it['unit'],
                'UnitPrice' => $f(Money::div($gross, $it['quantity'])), 'TotAmt' => $f($gross), 'Discount' => $f($it['discount']),
                'AssAmt' => $f($it['taxable_value']), 'GstRt' => (float) Money::round($it['gst_rate'], 3),
                'IgstAmt' => $f($it['igst']), 'CgstAmt' => $f($it['cgst']), 'SgstAmt' => $f($it['sgst']),
                'CesRt' => (float) Money::round($it['cess_rate'], 3), 'CesAmt' => $f($it['cess']), 'TotItemVal' => $f($it['total']),
            ];
        }
        $json = [
            'Version' => '1.1',
            'TranDtls' => ['TaxSch' => 'GST', 'SupTyp' => (int) $inv['sez_or_export'] === 1 ? 'SEZWOP' : 'B2B', 'RegRev' => 'N'],
            'DocDtls' => ['Typ' => 'INV', 'No' => $inv['doc_no'], 'Dt' => date('d/m/Y', strtotime((string) $inv['invoice_date']))],
            'SellerDtls' => ['Gstin' => $company['gstin'], 'LglNm' => $company['legal_name'] ?: $company['name'], 'Addr1' => $company['address_line1'],
                'Loc' => $company['city'], 'Pin' => (int) $company['pincode'], 'Stcd' => $company['state_code']],
            'BuyerDtls' => ['Gstin' => $inv['party_gstin'], 'LglNm' => $inv['party_name'], 'Pos' => $inv['place_of_supply'], 'Addr1' => $party['address'],
                'Loc' => $party['city'], 'Pin' => (int) $party['pincode'], 'Stcd' => $party['state_code']],
            'ItemList' => $list,
            'ValDtls' => ['AssVal' => $f($inv['taxable_value']), 'CgstVal' => $f($inv['cgst']), 'SgstVal' => $f($inv['sgst']), 'IgstVal' => $f($inv['igst']),
                'CesVal' => $f($inv['cess']), 'RndOffAmt' => $f($inv['round_off']), 'TotInvVal' => $f($inv['grand_total'])],
        ];
        return ['json' => $json, 'errors' => []];
    }
}
