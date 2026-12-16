<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;
use App\Core\ValidationException;
use App\Services\GstCalculator;
use App\Services\IndianStates;
use App\Services\NumberToWords;

/**
 * Printable document generators. The browser builds the document from the config
 * below; the server computes every total (POST /api/public/doc/{slug}). Nothing is stored.
 *
 * Modes: gst (tax invoice / quotation / PO), simple (receipt, expense report), estimate (project cost),
 * payslip, pl / bs / cf (financial statements), none (packing slip), label (shipping label).
 */
final class Documents
{
    private static function party(string $key, string $label, bool $gst = true, bool $state = true): array
    {
        $fields = [['name' => 'name', 'label' => 'Name'], ['name' => 'address', 'label' => 'Address', 'type' => 'textarea']];
        if ($gst) {
            $fields[] = ['name' => 'gstin', 'label' => 'GSTIN', 'upper' => true];
        }
        if ($state) {
            $fields[] = ['name' => 'state', 'label' => 'State', 'type' => 'state'];
        }
        $fields[] = ['name' => 'contact', 'label' => 'Phone / email'];
        return ['key' => $key, 'label' => $label, 'fields' => $fields];
    }

    private const GST_COLUMNS = [
        ['name' => 'description', 'label' => 'Item / description', 'type' => 'text', 'wide' => true],
        ['name' => 'hsn', 'label' => 'HSN/SAC', 'type' => 'text'],
        ['name' => 'quantity', 'label' => 'Qty', 'type' => 'num', 'default' => '1'],
        ['name' => 'amount', 'label' => 'Rate', 'type' => 'num'],
        ['name' => 'discount_value', 'label' => 'Disc %', 'type' => 'num', 'default' => '0'],
        ['name' => 'rate', 'label' => 'GST %', 'type' => 'gst'],
    ];
    private const GST_COMPUTED = [['key' => 'taxable_value', 'label' => 'Taxable'], ['key' => 'total_tax', 'label' => 'GST'], ['key' => 'total', 'label' => 'Amount']];

    private static function labelled(string $label): array
    {
        return ['name' => 'label', 'label' => $label, 'type' => 'text', 'wide' => true];
    }

    private static function amount(): array
    {
        return ['name' => 'amount', 'label' => 'Amount', 'type' => 'num'];
    }

    /** Section of "label + amount" rows with preset labels (statements, payslip). */
    private static function listSection(string $key, string $title, string $label, array $preset): array
    {
        return ['key' => $key, 'title' => $title, 'columns' => [self::labelled($label), self::amount()], 'rows' => 0,
            'preset' => array_map(static fn ($l) => ['label' => $l], $preset)];
    }

    private static function gstDoc(string $heading, array $blocks, array $meta, array $footer, string $signature): array
    {
        return ['mode' => 'gst', 'heading' => $heading, 'logo' => true, 'signature' => $signature, 'blocks' => $blocks, 'meta' => $meta,
            'sections' => [['key' => 'items', 'columns' => self::GST_COLUMNS, 'computed' => self::GST_COMPUTED, 'rows' => 3]],
            'footer' => $footer, 'round_off' => true];
    }

    public static function config(string $slug): ?array
    {
        $notes = ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'];
        $terms = ['name' => 'terms', 'label' => 'Terms & conditions', 'type' => 'textarea'];
        $bank = ['name' => 'bank', 'label' => 'Bank details / UPI ID for payment', 'type' => 'textarea'];
        $date = static fn (string $name, string $label) => ['name' => $name, 'label' => $label, 'type' => 'date'];
        $business = static fn (bool $gstin = true) => ['key' => 'company', 'label' => 'Business', 'fields' => array_merge(
            [['name' => 'name', 'label' => 'Business name']], $gstin ? [['name' => 'gstin', 'label' => 'GSTIN', 'upper' => true]] : [])];

        $c = match ($slug) {
            'invoice-generator' => self::gstDoc('TAX INVOICE',
                [self::party('from', 'Supplier (from)'), self::party('to', 'Bill to (recipient)')],
                [['name' => 'number', 'label' => 'Invoice No.', 'default' => 'INV-0001'], $date('date', 'Invoice date'), $date('due', 'Due date'),
                    ['name' => 'reverse_charge', 'label' => 'Reverse charge', 'type' => 'select', 'options' => ['No', 'Yes']]],
                [$bank, $notes, $terms], 'Authorised signatory'),
            'quote-generator' => self::gstDoc('QUOTATION',
                [self::party('from', 'From'), self::party('to', 'Quotation for')],
                [['name' => 'number', 'label' => 'Quote No.', 'default' => 'QT-0001'], $date('date', 'Quote date'), $date('valid', 'Valid until')],
                [$notes, $terms], 'For the supplier'),
            'purchase-order-generator' => self::gstDoc('PURCHASE ORDER',
                [self::party('to', 'Buyer (ship to)'), self::party('from', 'Vendor (supplier)')],
                [['name' => 'number', 'label' => 'PO No.', 'default' => 'PO-0001'], $date('date', 'PO date'), $date('delivery', 'Delivery date'),
                    ['name' => 'payment', 'label' => 'Payment terms', 'default' => 'Net 30 days']],
                [$notes, $terms], 'Authorised signatory'),
            'receipt-generator' => ['mode' => 'simple', 'heading' => 'PAYMENT RECEIPT', 'logo' => true, 'signature' => 'Received by',
                'blocks' => [self::party('from', 'Received by', true, false), self::party('to', 'Received from', false, false)],
                'meta' => [['name' => 'number', 'label' => 'Receipt No.', 'default' => 'RCPT-0001'], $date('date', 'Date'),
                    ['name' => 'mode', 'label' => 'Payment mode', 'type' => 'select', 'options' => ['Cash', 'UPI', 'Bank transfer (NEFT/IMPS/RTGS)', 'Cheque', 'Card']],
                    ['name' => 'reference', 'label' => 'Transaction / cheque ref.']],
                'sections' => [['key' => 'items', 'columns' => [['name' => 'description', 'label' => 'Towards (invoice / purpose)', 'type' => 'text', 'wide' => true], self::amount()], 'rows' => 1]],
                'footer' => [$notes]],
            'expense-report-generator' => ['mode' => 'simple', 'heading' => 'EXPENSE REPORT', 'logo' => true, 'signature' => 'Approved by',
                'blocks' => [
                    ['key' => 'emp', 'label' => 'Employee', 'fields' => [['name' => 'name', 'label' => 'Name'], ['name' => 'id', 'label' => 'Employee ID'], ['name' => 'dept', 'label' => 'Department']]],
                    ['key' => 'company', 'label' => 'Company', 'fields' => [['name' => 'name', 'label' => 'Company'], ['name' => 'manager', 'label' => 'Manager'], ['name' => 'purpose', 'label' => 'Purpose']]],
                ],
                'meta' => [['name' => 'number', 'label' => 'Report No.', 'default' => 'EXP-0001'], $date('from', 'Period from'), $date('to', 'Period to')],
                'sections' => [['key' => 'items', 'rows' => 4, 'columns' => [
                    ['name' => 'date', 'label' => 'Date', 'type' => 'date'],
                    ['name' => 'category', 'label' => 'Category', 'type' => 'select', 'options' => ['Travel', 'Lodging', 'Meals', 'Fuel', 'Local conveyance', 'Office supplies', 'Phone / internet', 'Client entertainment', 'Other']],
                    ['name' => 'description', 'label' => 'Description', 'type' => 'text', 'wide' => true], self::amount()]]],
                'extra_numbers' => [['name' => 'advance', 'label' => 'Less: advance received', 'default' => '0']],
                'footer' => [$notes]],
            'project-cost-estimator' => ['mode' => 'estimate', 'heading' => 'PROJECT COST ESTIMATE', 'logo' => true, 'signature' => 'Prepared by',
                'blocks' => [self::party('from', 'Prepared by', true, false),
                    ['key' => 'project', 'label' => 'Project', 'fields' => [['name' => 'name', 'label' => 'Project name'], ['name' => 'client', 'label' => 'Client'], ['name' => 'scope', 'label' => 'Scope', 'type' => 'textarea']]]],
                'meta' => [['name' => 'number', 'label' => 'Estimate No.', 'default' => 'EST-0001'], $date('date', 'Date'), $date('valid', 'Valid until')],
                'sections' => [
                    ['key' => 'labour', 'title' => 'Labour / tasks', 'rows' => 3, 'computed' => [['key' => 'amount', 'label' => 'Amount']],
                        'columns' => [['name' => 'description', 'label' => 'Task', 'type' => 'text', 'wide' => true], ['name' => 'quantity', 'label' => 'Hours', 'type' => 'num'], ['name' => 'rate', 'label' => 'Rate / hour', 'type' => 'num']]],
                    ['key' => 'materials', 'title' => 'Materials & other costs', 'rows' => 2, 'computed' => [['key' => 'amount', 'label' => 'Amount']],
                        'columns' => [['name' => 'description', 'label' => 'Item', 'type' => 'text', 'wide' => true], ['name' => 'quantity', 'label' => 'Qty', 'type' => 'num'], ['name' => 'rate', 'label' => 'Unit cost', 'type' => 'num']]],
                ],
                'extra_numbers' => [['name' => 'overhead_pct', 'label' => 'Overhead (%)', 'default' => '10'], ['name' => 'contingency_pct', 'label' => 'Contingency (%)', 'default' => '5'], ['name' => 'gst_pct', 'label' => 'GST (%)', 'default' => '18']],
                'footer' => [$notes, $terms]],
            'payslip-generator' => ['mode' => 'payslip', 'heading' => 'PAYSLIP', 'logo' => true, 'signature' => 'Authorised signatory',
                'blocks' => [
                    ['key' => 'company', 'label' => 'Employer', 'fields' => [['name' => 'name', 'label' => 'Company name'], ['name' => 'address', 'label' => 'Address', 'type' => 'textarea']]],
                    ['key' => 'emp', 'label' => 'Employee', 'fields' => [['name' => 'name', 'label' => 'Name'], ['name' => 'id', 'label' => 'Employee ID'], ['name' => 'designation', 'label' => 'Designation'],
                        ['name' => 'pan', 'label' => 'PAN', 'upper' => true], ['name' => 'uan', 'label' => 'UAN (PF)'], ['name' => 'bank', 'label' => 'Bank A/c']]],
                ],
                'meta' => [['name' => 'period', 'label' => 'Pay period', 'type' => 'month'], $date('paydate', 'Pay date'),
                    ['name' => 'days', 'label' => 'Paid days', 'default' => '30'], ['name' => 'lop', 'label' => 'Loss of pay days', 'default' => '0']],
                'sections' => [
                    self::listSection('earnings', 'Earnings', 'Earning', ['Basic', 'House rent allowance', 'Special allowance', 'Conveyance allowance']),
                    self::listSection('deductions', 'Deductions', 'Deduction', ['Provident fund', 'Professional tax', 'Income tax (TDS)']),
                ],
                'footer' => [$notes]],
            'packing-slip-generator' => ['mode' => 'none', 'heading' => 'PACKING SLIP', 'logo' => true, 'signature' => 'Packed by',
                'blocks' => [self::party('from', 'Ship from', false, false), self::party('to', 'Ship to', false, false)],
                'meta' => [['name' => 'order', 'label' => 'Order No.', 'default' => 'SO-0001'], $date('date', 'Ship date'),
                    ['name' => 'courier', 'label' => 'Courier'], ['name' => 'tracking', 'label' => 'Tracking No.'], ['name' => 'boxes', 'label' => 'No. of boxes', 'default' => '1']],
                'sections' => [['key' => 'items', 'rows' => 3, 'columns' => [['name' => 'sku', 'label' => 'SKU', 'type' => 'text'],
                    ['name' => 'description', 'label' => 'Item description', 'type' => 'text', 'wide' => true],
                    ['name' => 'ordered', 'label' => 'Ordered', 'type' => 'num'], ['name' => 'quantity', 'label' => 'Shipped', 'type' => 'num']]]],
                'footer' => [$notes]],
            'shipping-label-generator' => ['mode' => 'label', 'heading' => 'SHIPPING LABEL', 'barcode' => 'tracking',
                'blocks' => [
                    ['key' => 'to', 'label' => 'Deliver to', 'fields' => [['name' => 'name', 'label' => 'Name'], ['name' => 'address', 'label' => 'Address', 'type' => 'textarea'],
                        ['name' => 'pincode', 'label' => 'PIN code'], ['name' => 'phone', 'label' => 'Phone']]],
                    ['key' => 'from', 'label' => 'From (return address)', 'fields' => [['name' => 'name', 'label' => 'Name'], ['name' => 'address', 'label' => 'Address', 'type' => 'textarea'], ['name' => 'phone', 'label' => 'Phone']]],
                ],
                'meta' => [['name' => 'order', 'label' => 'Order No.'], ['name' => 'courier', 'label' => 'Courier'], ['name' => 'tracking', 'label' => 'Tracking / AWB No.'],
                    ['name' => 'weight', 'label' => 'Weight (kg)'], ['name' => 'cod', 'label' => 'COD amount (if any)'], $date('date', 'Ship date')],
                'sections' => []],
            'profit-and-loss-template' => ['mode' => 'pl', 'heading' => 'PROFIT AND LOSS STATEMENT', 'blocks' => [$business()],
                'meta' => [$date('from', 'Period from'), $date('to', 'Period to')],
                'sections' => [
                    self::listSection('revenue', 'Revenue from operations', 'Item', ['Sales of goods', 'Sales of services']),
                    self::listSection('cogs', 'Cost of goods sold', 'Item', ['Opening stock', 'Purchases', 'Direct expenses (freight, wages)', 'Less: closing stock (enter as negative)']),
                    self::listSection('expenses', 'Operating expenses', 'Item', ['Salaries and wages', 'Rent', 'Electricity and utilities', 'Marketing', 'Depreciation', 'Other expenses']),
                    self::listSection('other_income', 'Other income', 'Item', ['Interest received']),
                    self::listSection('finance', 'Finance costs and taxes', 'Item', ['Interest paid', 'Income tax']),
                ],
                'footer' => [$notes]],
            'balance-sheet-template' => ['mode' => 'bs', 'heading' => 'BALANCE SHEET', 'blocks' => [$business()],
                'meta' => [$date('asof', 'As at')],
                'sections' => [
                    self::listSection('equity', 'Equity (owner\'s funds)', 'Item', ['Capital / share capital', 'Reserves and surplus (retained earnings)']),
                    self::listSection('ncl', 'Non-current liabilities', 'Item', ['Long-term loans']),
                    self::listSection('cl', 'Current liabilities', 'Item', ['Trade payables (creditors)', 'GST payable', 'Short-term loans', 'Other current liabilities']),
                    self::listSection('nca', 'Non-current assets', 'Item', ['Property, plant and equipment (net)', 'Long-term investments']),
                    self::listSection('ca', 'Current assets', 'Item', ['Inventory', 'Trade receivables (debtors)', 'Cash and bank', 'GST input credit', 'Other current assets']),
                ],
                'footer' => [$notes]],
            'cash-flow-template' => ['mode' => 'cf', 'heading' => 'CASH FLOW STATEMENT', 'blocks' => [$business(false)],
                'meta' => [$date('from', 'Period from'), $date('to', 'Period to')],
                'sections' => [
                    self::listSection('operating', 'Operating activities (enter outflows as negative)', 'Item', ['Net profit before tax', 'Add: depreciation', 'Change in receivables', 'Change in inventory', 'Change in payables', 'Income tax paid']),
                    self::listSection('investing', 'Investing activities', 'Item', ['Purchase of fixed assets', 'Sale of fixed assets', 'Interest received']),
                    self::listSection('financing', 'Financing activities', 'Item', ['Capital introduced', 'Loans taken', 'Loans repaid', 'Interest paid', 'Drawings / dividends']),
                ],
                'extra_numbers' => [['name' => 'opening_cash', 'label' => 'Opening cash and bank balance', 'default' => '0']],
                'footer' => [$notes]],
            default => null,
        };
        if ($c === null) {
            return null;
        }
        return $c + ['slug' => $slug, 'states' => IndianStates::all(), 'footer' => [], 'extra_numbers' => [], 'logo' => false, 'signature' => null, 'round_off' => false];
    }

    /**
     * Compute totals for a document.
     * $input: ['sections' => [key => list<row>], 'numbers' => [name => value], 'supplier_state', 'place_of_supply', 'round_off']
     */
    public static function totals(string $slug, array $input): array
    {
        $cfg = self::config($slug);
        if ($cfg === null) {
            throw new ValidationException(['slug' => 'Unknown document.']);
        }
        $sections = is_array($input['sections'] ?? null) ? $input['sections'] : [];
        $numbers = is_array($input['numbers'] ?? null) ? $input['numbers'] : [];
        $calc = new DocMath($sections);
        $line = static fn (string $label, string $value, bool $strong = false) => ['label' => $label, 'value' => Fmt::rs($value), 'strong' => $strong];
        $words = static fn (string $v) => NumberToWords::rupees($v);
        $number = static fn (string $name, string $label) => DocMath::num($numbers[$name] ?? null, $label) ?? '0';

        switch ($cfg['mode']) {
            case 'gst':
                return self::gstTotals($calc, $cfg, $input, $line);

            case 'simple':
                $total = $calc->sum('items');
                $totals = [$line('Total', $total, true)];
                if (isset($numbers['advance'])) {
                    $advance = $number('advance', 'Advance');
                    $net = Money::round(Money::sub($total, $advance));
                    $totals[] = $line('Less: advance received', $advance);
                    $totals[] = $line(Money::isNegative($net) ? 'Payable back by employee' : 'Amount to be reimbursed', ltrim($net, '-'), true);
                    return ['totals' => $totals, 'words' => $words(ltrim($net, '-'))];
                }
                return ['totals' => $totals, 'words' => $words($total)];

            case 'estimate':
                $out = [];
                $direct = '0';
                foreach (['labour', 'materials'] as $key) {
                    $out[$key] = [];
                    foreach ($calc->rows($key) as $r) {
                        $q = DocMath::num($r['quantity'] ?? null, 'Quantity');
                        $rate = DocMath::num($r['rate'] ?? null, 'Rate');
                        if ($q === null || $rate === null) {
                            $out[$key][] = null;
                            continue;
                        }
                        $a = Money::round(Money::mul($q, $rate));
                        $direct = Money::add($direct, $a);
                        $out[$key][] = ['amount' => Fmt::num($a)];
                    }
                }
                $overhead = Money::round(Money::percent($direct, $number('overhead_pct', 'Overhead')));
                $contingency = Money::round(Money::percent(Money::add($direct, $overhead), $number('contingency_pct', 'Contingency')));
                $beforeTax = Money::sum([$direct, $overhead, $contingency]);
                $gst = Money::round(Money::percent($beforeTax, $number('gst_pct', 'GST')));
                $grand = Money::add($beforeTax, $gst);
                return ['sections' => $out, 'words' => $words($grand), 'totals' => [
                    $line('Direct costs', $direct), $line('Overhead', $overhead), $line('Contingency', $contingency),
                    $line('Estimate before GST', $beforeTax), $line('GST', $gst), $line('Total estimate', $grand, true)]];

            case 'payslip':
                $earn = $calc->sum('earnings');
                $ded = $calc->sum('deductions');
                $net = Money::sub($earn, $ded);
                return ['totals' => [$line('Gross earnings', $earn), $line('Total deductions', $ded), $line('Net pay', $net, true)], 'words' => $words($net)];

            case 'pl':
                $rev = $calc->sum('revenue');
                $cogs = $calc->sum('cogs');
                $exp = $calc->sum('expenses');
                $gross = Money::sub($rev, $cogs);
                $op = Money::sub($gross, $exp);
                $net = Money::round(Money::sub(Money::add($op, $calc->sum('other_income')), $calc->sum('finance')));
                return ['words' => '', 'totals' => [
                    $line('Total revenue', $rev), $line('Cost of goods sold', $cogs), $line('Gross profit', $gross, true),
                    $line('Operating expenses', $exp), $line('Operating profit (EBIT)', $op, true),
                    $line('Other income', $calc->sum('other_income')), $line('Finance costs and taxes', $calc->sum('finance')),
                    $line(Money::isNegative($net) ? 'Net loss' : 'Net profit', ltrim($net, '-'), true)]];

            case 'bs':
                $eq = $calc->sum('equity');
                $liab = Money::add($calc->sum('ncl'), $calc->sum('cl'));
                $assets = Money::add($calc->sum('nca'), $calc->sum('ca'));
                $el = Money::add($eq, $liab);
                $diff = Money::round(Money::sub($assets, $el));
                return ['words' => '', 'totals' => [
                    $line('Total assets', $assets, true), $line('Total equity', $eq), $line('Total liabilities', $liab),
                    $line('Total equity and liabilities', $el, true),
                    ['label' => Money::isZero($diff) ? 'Balance sheet tallies' : 'Difference (assets minus equity and liabilities)',
                        'value' => Money::isZero($diff) ? 'Balanced' : Fmt::rs($diff), 'strong' => true]]];

            case 'cf':
                $o = $calc->sum('operating');
                $iv = $calc->sum('investing');
                $f = $calc->sum('financing');
                $change = Money::sum([$o, $iv, $f]);
                $open = $number('opening_cash', 'Opening cash');
                return ['words' => '', 'totals' => [
                    $line('Net cash from operating activities', $o), $line('Net cash from investing activities', $iv),
                    $line('Net cash from financing activities', $f), $line('Net change in cash', $change, true),
                    $line('Opening cash and bank', $open), $line('Closing cash and bank', Money::add($open, $change), true)]];

            case 'none':
                $q = $calc->sum('items', 'quantity');
                return ['words' => '', 'totals' => [['label' => 'Total quantity shipped', 'value' => Fmt::num($q, str_contains(rtrim(rtrim($q, '0'), '.'), '.') ? 2 : 0), 'strong' => true]]];

            default:
                return ['totals' => [], 'words' => ''];
        }
    }

    private static function gstTotals(DocMath $calc, array $cfg, array $input, callable $line): array
    {
        $supplier = (string) ($input['supplier_state'] ?? '');
        $pos = (string) ($input['place_of_supply'] ?? '');
        $supply = isset($cfg['states'][$supplier], $cfg['states'][$pos])
            ? GstCalculator::supplyTypeFor($supplier, $pos) : ['supply_type' => 'intra', 'ut' => false];
        $rows = $calc->rows('items');
        $lines = array_fill(0, count($rows), null);
        $items = [];
        $index = [];
        foreach ($rows as $i => $r) {
            if (DocMath::num($r['amount'] ?? null, 'Rate') === null) {
                continue;
            }
            $index[] = $i;
            $items[] = ['description' => (string) ($r['description'] ?? ''), 'hsn' => (string) ($r['hsn'] ?? ''),
                'quantity' => ($r['quantity'] ?? '') === '' ? '1' : $r['quantity'], 'amount' => $r['amount'], 'rate' => ($r['rate'] ?? '') === '' ? '0' : $r['rate'],
                'discount_type' => 'percent', 'discount_value' => ($r['discount_value'] ?? '') === '' ? '0' : $r['discount_value']];
        }
        if (!$items) {
            return ['sections' => ['items' => $lines], 'totals' => [], 'words' => '', 'supply' => $supply];
        }
        $res = (new GstCalculator())->calculateInvoice($items, $supply['supply_type'], $supply['ut'], !empty($input['round_off']));
        foreach ($res['lines'] as $k => $l) {
            $lines[$index[$k]] = ['taxable_value' => Fmt::num($l['taxable_value']), 'total_tax' => Fmt::num($l['total_tax']), 'total' => Fmt::num($l['total'])];
        }
        $t = $res['totals'];
        $totals = [];
        if (Money::cmp($t['discount'], '0') > 0) {
            $totals[] = $line('Discount', $t['discount']);
        }
        $totals[] = $line('Taxable value', $t['taxable_value']);
        foreach ($res['rate_summary'] as $rs) {
            if (Money::isZero($rs['gst_rate'])) {
                continue;
            }
            if ($supply['supply_type'] === 'intra') {
                $half = Fmt::pct(Money::div($rs['gst_rate'], '2'));
                $totals[] = $line('CGST @ ' . $half, $rs['cgst']);
                $totals[] = $line(($supply['ut'] ? 'UTGST' : 'SGST') . ' @ ' . $half, $rs['sgst']);
            } else {
                $totals[] = $line('IGST @ ' . Fmt::pct($rs['gst_rate']), $rs['igst']);
            }
        }
        if (!Money::isZero($t['round_off'])) {
            $totals[] = $line('Round off', $t['round_off']);
        }
        $totals[] = $line('Total', $t['grand_total'], true);
        return ['sections' => ['items' => $lines], 'totals' => $totals, 'words' => $res['amount_in_words'], 'supply' => $supply];
    }
}
