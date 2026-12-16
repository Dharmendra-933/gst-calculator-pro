<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Money;
use App\Core\ValidationException;

/**
 * Server-side GST computation engine (single source of truth for tax maths).
 *
 * Rules implemented:
 *  - Intra-state supply: CGST + SGST (or UTGST in a Union Territory without legislature),
 *    each at half the GST rate. Inter-state supply (incl. SEZ / export): IGST at full rate.
 *  - Each tax head is computed on the taxable value and rounded half-up to 2 decimals.
 *  - Compensation cess: optional ad-valorem % and/or specific amount per unit.
 *  - Tax-inclusive prices: taxable value = price * 100 / (100 + GST% + cess%), after removing any
 *    specific cess. Tax heads are then computed on that taxable value and the taxable value
 *    absorbs the final paise of rounding so taxable + taxes == the inclusive price exactly.
 *  - Discount (percent or amount) is applied before tax (pre-supply discount shown on invoice).
 *  - Invoice round-off to the nearest rupee is optional and reported separately.
 *
 * Rates are inputs, not hardcoded; the admin-maintained gst_rates table provides the choices.
 */
final class GstCalculator
{
    public const SUPPLY_INTRA = 'intra';
    public const SUPPLY_INTER = 'inter';

    /**
     * @param array{amount:mixed, rate:mixed, quantity?:mixed, price_mode?:string, supply_type?:string,
     *   ut?:bool, cess_rate?:mixed, cess_per_unit?:mixed, discount_type?:string, discount_value?:mixed} $in
     */
    public function calculateLine(array $in): array
    {
        $in = $this->validateLine($in);
        $qty = $in['quantity'];
        $rate = $in['rate'];
        $cessRate = $in['cess_rate'];
        $specificCess = Money::mul($in['cess_per_unit'], $qty);

        $gross = Money::mul($in['amount'], $qty);
        $discount = match ($in['discount_type']) {
            'percent' => Money::round(Money::percent($gross, $in['discount_value'])),
            'amount' => Money::round($in['discount_value']),
            default => '0.00',
        };
        if (Money::cmp($discount, $gross) > 0) {
            throw new ValidationException(['discount_value' => 'Discount cannot exceed the line value.']);
        }
        $afterDiscount = Money::sub($gross, $discount);

        if ($in['price_mode'] === 'inclusive') {
            $base = Money::sub($afterDiscount, $specificCess);
            if (Money::isNegative($base)) {
                throw new ValidationException(['cess_per_unit' => 'Specific cess exceeds the inclusive price.']);
            }
            $divisor = Money::add('100', Money::add($rate, $cessRate));
            $taxable = Money::round(Money::div(Money::mul($base, '100'), $divisor));
            $heads = $this->taxHeads($taxable, $rate, $cessRate, $specificCess, $in['supply_type']);
            // Absorb rounding into the taxable value so the total equals the inclusive price.
            $target = Money::round($afterDiscount);
            $taxable = Money::round(Money::sub($target, $heads['total_tax']));
            $total = $target;
        } else {
            $taxable = Money::round($afterDiscount);
            $heads = $this->taxHeads($taxable, $rate, $cessRate, $specificCess, $in['supply_type']);
            $total = Money::round(Money::add($taxable, $heads['total_tax']));
        }

        $intra = $in['supply_type'] === self::SUPPLY_INTRA;
        return [
            'price_mode' => $in['price_mode'],
            'supply_type' => $in['supply_type'],
            'state_tax_label' => $intra ? ($in['ut'] ? 'UTGST' : 'SGST') : null,
            'quantity' => $this->trim($qty),
            'unit_price' => $this->trim($in['amount']),
            'gross_amount' => Money::round($gross),
            'discount' => $discount,
            'taxable_value' => $taxable,
            'gst_rate' => $this->trim($rate),
            'cgst_rate' => $intra ? $this->trim(Money::div($rate, '2')) : '0',
            'sgst_rate' => $intra ? $this->trim(Money::div($rate, '2')) : '0',
            'igst_rate' => $intra ? '0' : $this->trim($rate),
            'cess_rate' => $this->trim($cessRate),
            'cgst' => $heads['cgst'],
            'sgst' => $heads['sgst'],
            'igst' => $heads['igst'],
            'cess' => $heads['cess'],
            'gst_amount' => $heads['gst'],
            'total_tax' => $heads['total_tax'],
            'total' => $total,
        ];
    }

    /**
     * Multi-line calculation (advanced calculator / invoice preview).
     * @param list<array> $items
     */
    public function calculateInvoice(array $items, string $supplyType, bool $ut = false, bool $roundOff = true): array
    {
        if ($items === [] || count($items) > 500) {
            throw new ValidationException(['items' => 'Provide between 1 and 500 line items.']);
        }
        $lines = [];
        $totals = array_fill_keys(['gross_amount', 'discount', 'taxable_value', 'cgst', 'sgst', 'igst', 'cess', 'total_tax', 'total'], '0');
        $rateSummary = [];
        foreach (array_values($items) as $i => $item) {
            if (!is_array($item)) {
                throw new ValidationException(["items.$i" => 'Invalid line item.']);
            }
            $item['supply_type'] = $supplyType;
            $item['ut'] = $ut;
            try {
                $line = $this->calculateLine($item);
            } catch (ValidationException $e) {
                $errs = [];
                foreach ($e->getErrors() as $k => $msg) {
                    $errs["items.$i.$k"] = 'Line ' . ($i + 1) . ': ' . $msg;
                }
                throw new ValidationException($errs);
            }
            $line['description'] = mb_substr(trim((string) ($item['description'] ?? '')), 0, 200);
            $line['hsn'] = preg_replace('/[^0-9A-Za-z]/', '', (string) ($item['hsn'] ?? '')) ?: null;
            $lines[] = $line;
            foreach ($totals as $k => $v) {
                $totals[$k] = Money::add($v, $line[$k]);
            }
            $key = $line['gst_rate'] . '|' . $line['cess_rate'];
            $rateSummary[$key] ??= ['gst_rate' => $line['gst_rate'], 'cess_rate' => $line['cess_rate'], 'taxable_value' => '0',
                'cgst' => '0', 'sgst' => '0', 'igst' => '0', 'cess' => '0', 'total_tax' => '0'];
            foreach (['taxable_value', 'cgst', 'sgst', 'igst', 'cess', 'total_tax'] as $k) {
                $rateSummary[$key][$k] = Money::add($rateSummary[$key][$k], $line[$k]);
            }
        }
        $totals = array_map(static fn ($v) => Money::round($v), $totals);
        foreach ($rateSummary as &$r) {
            foreach (['taxable_value', 'cgst', 'sgst', 'igst', 'cess', 'total_tax'] as $k) {
                $r[$k] = Money::round($r[$k]);
            }
        }
        unset($r);

        $roundOffAmount = '0.00';
        $grand = $totals['total'];
        if ($roundOff) {
            $rounded = Money::round($totals['total'], 0);
            $roundOffAmount = Money::round(Money::sub($rounded, $totals['total']));
            $grand = Money::round($rounded);
        }
        $intra = $supplyType === self::SUPPLY_INTRA;
        return [
            'supply_type' => $supplyType,
            'state_tax_label' => $intra ? ($ut ? 'UTGST' : 'SGST') : null,
            'lines' => $lines,
            'rate_summary' => array_values($rateSummary),
            'totals' => $totals + ['round_off' => $roundOffAmount, 'grand_total' => $grand],
            'amount_in_words' => NumberToWords::rupees($grand),
        ];
    }

    /** Reverse: taxable value from a known GST amount and rate. */
    public function taxableFromTax(mixed $gstAmount, mixed $rate): array
    {
        $errors = [];
        if (!Money::isNumeric($gstAmount) || Money::isNegative($gstAmount)) {
            $errors['gst_amount'] = 'GST amount must be a non-negative number.';
        }
        if (!Money::isNumeric($rate) || Money::cmp($rate, '0') <= 0 || Money::cmp($rate, '100') > 0) {
            $errors['rate'] = 'Rate must be greater than 0 and at most 100.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        $taxable = Money::round(Money::div(Money::mul($gstAmount, '100'), $rate));
        return [
            'gst_amount' => Money::round($gstAmount),
            'gst_rate' => $this->trim(Money::n($rate)),
            'taxable_value' => $taxable,
            'total' => Money::round(Money::add($taxable, $gstAmount)),
        ];
    }

    /** Determine intra/inter-state from supplier state and place of supply (both 2-digit codes). */
    public static function supplyTypeFor(string $supplierState, string $placeOfSupply, bool $sezOrExport = false): array
    {
        $intra = !$sezOrExport && $supplierState === $placeOfSupply;
        return [
            'supply_type' => $intra ? self::SUPPLY_INTRA : self::SUPPLY_INTER,
            'ut' => $intra && IndianStates::isUnionTerritoryWithoutLegislature($placeOfSupply),
        ];
    }

    private function taxHeads(string $taxable, string $rate, string $cessRate, string $specificCess, string $supplyType): array
    {
        if ($supplyType === self::SUPPLY_INTRA) {
            $half = Money::div($rate, '2');
            $cgst = Money::round(Money::percent($taxable, $half));
            $sgst = $cgst;
            $igst = '0.00';
        } else {
            $cgst = $sgst = '0.00';
            $igst = Money::round(Money::percent($taxable, $rate));
        }
        $cess = Money::round(Money::add(Money::percent($taxable, $cessRate), $specificCess));
        $gst = Money::round(Money::sum([$cgst, $sgst, $igst]));
        return [
            'cgst' => $cgst, 'sgst' => $sgst, 'igst' => $igst, 'cess' => $cess, 'gst' => $gst,
            'total_tax' => Money::round(Money::add($gst, $cess)),
        ];
    }

    private function validateLine(array $in): array
    {
        $errors = [];
        $num = static function (string $key, mixed $default, bool $allowZero = true) use (&$in, &$errors): string {
            $v = $in[$key] ?? $default;
            if (is_string($v)) {
                $v = trim(str_replace(',', '', $v));
            }
            if ($v === '' || $v === null) {
                $v = $default;
            }
            if (!Money::isNumeric($v)) {
                $errors[$key] = 'Must be a number.';
                return '0';
            }
            $n = Money::n($v);
            if (Money::isNegative($n) || (!$allowZero && Money::isZero($n))) {
                $errors[$key] = $allowZero ? 'Cannot be negative.' : 'Must be greater than zero.';
            }
            return $n;
        };
        $out = [
            'amount' => $num('amount', null),
            'quantity' => $num('quantity', '1', false),
            'rate' => $num('rate', null),
            'cess_rate' => $num('cess_rate', '0'),
            'cess_per_unit' => $num('cess_per_unit', '0'),
            'discount_value' => $num('discount_value', '0'),
        ];
        if (!isset($errors['rate']) && Money::cmp($out['rate'], '100') > 0) {
            $errors['rate'] = 'GST rate cannot exceed 100%.';
        }
        if (!isset($errors['cess_rate']) && Money::cmp($out['cess_rate'], '400') > 0) {
            $errors['cess_rate'] = 'Cess rate is out of range.';
        }
        if (!isset($errors['amount']) && Money::cmp($out['amount'], '999999999999') > 0) {
            $errors['amount'] = 'Amount is too large.';
        }
        $out['price_mode'] = in_array($in['price_mode'] ?? 'exclusive', ['exclusive', 'inclusive'], true) ? ($in['price_mode'] ?? 'exclusive') : null;
        if ($out['price_mode'] === null) {
            $errors['price_mode'] = 'Price mode must be exclusive or inclusive.';
        }
        $out['supply_type'] = $in['supply_type'] ?? self::SUPPLY_INTRA;
        if (!in_array($out['supply_type'], [self::SUPPLY_INTRA, self::SUPPLY_INTER], true)) {
            $errors['supply_type'] = 'Supply type must be intra or inter.';
        }
        $out['discount_type'] = $in['discount_type'] ?? 'none';
        if (!in_array($out['discount_type'], ['none', 'percent', 'amount'], true)) {
            $errors['discount_type'] = 'Invalid discount type.';
        } elseif ($out['discount_type'] === 'percent' && Money::cmp($out['discount_value'], '100') > 0) {
            $errors['discount_value'] = 'Discount percent cannot exceed 100.';
        }
        $out['ut'] = filter_var($in['ut'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($errors) {
            throw new ValidationException($errors);
        }
        return $out;
    }

    /** "18.000000" -> "18", "0.250000" -> "0.25" */
    private function trim(string $v): string
    {
        if (!str_contains($v, '.')) {
            return $v;
        }
        $v = rtrim(rtrim($v, '0'), '.');
        return $v === '' || $v === '-0' ? '0' : $v;
    }
}
