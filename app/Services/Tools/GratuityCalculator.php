<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;

/** Gratuity under the Code on Social Security, 2020 (in force 21-Nov-2025) / Payment of Gratuity Act rules. */
final class GratuityCalculator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('wages', 'Last drawn monthly wages (basic + DA)', 'money', '', ['required' => true]),
            self::f('remuneration', 'Total monthly remuneration (optional)', 'money', '0', ['help' => 'Used for the 50% wage rule: if basic + DA is below half of total pay, the difference is added to wages.']),
            self::f('years', 'Years of service', 'int', '', ['required' => true, 'max' => '60']),
            self::f('months', 'Extra months of service', 'int', '0', ['max' => '11']),
            self::f('employment', 'Employment type', 'select', 'permanent', ['options' => ['permanent' => 'Permanent employee (5 years needed)', 'fixed' => 'Fixed-term employee (1 year needed)']]),
            self::f('covered', 'Employer covered by gratuity law', 'select', 'yes', ['options' => ['yes' => 'Yes (10 or more employees)', 'no' => 'No']]),
        ];
    }

    public function compute(array $in): array
    {
        $notes = [];
        $wages = $in['wages'];
        if (Money::cmp($in['remuneration'], '0') > 0) {
            $half = Money::div($in['remuneration'], '2');
            if (Money::cmp($wages, $half) < 0) {
                $wages = $half;
                $notes[] = 'Basic + DA is below 50% of total pay, so wages are taken as 50% of pay (' . Fmt::rs($half) . ') under the labour codes.';
            }
        }
        $actual = Money::add($in['years'], Money::div($in['months'], '12'));
        $need = $in['employment'] === 'fixed' ? '1' : '5';
        $eligible = Money::cmp($actual, $need) >= 0;
        $covered = $in['covered'] === 'yes';
        // Covered: part-year over 6 months counts as a full year. Not covered: completed years only.
        $years = $covered && (int) $in['months'] > 6 ? (string) ((int) $in['years'] + 1) : (string) (int) $in['years'];
        $divisor = $covered ? '26' : '30';
        $amount = $eligible ? Money::round(Money::div(Money::mul(Money::mul($wages, '15'), $years), $divisor)) : '0.00';
        $exempt = Fmt::min($amount, '2000000');
        $taxable = Money::sub($amount, $exempt);
        if (!$eligible) {
            $notes[] = 'Not yet eligible: needs ' . $need . ' year(s) of continuous service. (Not needed on death or disablement.)';
        }
        $notes[] = $covered
            ? 'Formula: wages x 15 x years / 26. Service above 6 months is counted as a full year.'
            : 'Employer not covered: wages (average of the last 10 months) x 15 x completed years / 30.';
        $notes[] = 'Up to Rs 20 lakh is tax-free for private-sector employees. Gratuity of government employees is fully exempt.';
        return [
            'highlights' => [['Gratuity payable', Fmt::rs0($amount)], ['Tax-free part', Fmt::rs0($exempt)], ['Taxable part', Fmt::rs0($taxable)]],
            'rows' => [['Wages used', Fmt::rs($wages)], ['Years counted', $years], ['Eligible', $eligible ? 'Yes' : 'No']],
            'notes' => $notes,
        ];
    }

    public function about(): array
    {
        return [['What is gratuity?', 'Gratuity is a lump sum an employer pays when an employee leaves after continuous service, as thanks for that service. Under the labour codes in force from 21 November 2025, fixed-term employees qualify after one year, while permanent employees still need five years.']];
    }
}
