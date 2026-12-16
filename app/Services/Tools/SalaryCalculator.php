<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;
use App\Core\ValidationException;

/** CTC to take-home (in-hand) salary for India. */
final class SalaryCalculator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('ctc', 'Annual CTC', 'money', '', ['required' => true]),
            self::f('fy', 'Financial year', 'select', '2026-27', ['options' => array_slice(IncomeTaxRules::YEARS, 0, 2, true)]),
            self::f('regime', 'Tax regime', 'select', 'new', ['options' => ['new' => 'New regime (default)', 'old' => 'Old regime']]),
            self::f('basic_pct', 'Basic salary (% of CTC)', 'percent', '50', ['max' => '100', 'help' => 'The labour codes require wages (basic + DA) to be at least 50% of pay.']),
            self::f('hra_pct', 'HRA (% of basic)', 'percent', '50', ['max' => '100']),
            self::f('pf_mode', 'Provident fund', 'select', 'capped', ['options' => ['capped' => '12% of basic, capped at the wage ceiling', 'full' => '12% of full basic', 'none' => 'No PF']]),
            self::f('pf_ceiling', 'PF wage ceiling (per month)', 'money', '25000', ['help' => 'Rs 25,000 from 17-Sep-2026 (earlier Rs 15,000).']),
            self::f('gratuity', 'CTC includes gratuity (4.81% of basic)', 'check', true),
            self::f('professional_tax', 'Professional tax (per month)', 'money', '200', ['help' => 'Depends on your state; 0 in states without PT.']),
            self::f('rent', 'Rent paid (per month)', 'money', '0', ['group' => 'Old regime only']),
            self::f('metro', 'City for HRA', 'select', 'other', ['group' => 'Old regime only', 'options' => ['metro' => 'Metro (50%)', 'other' => 'Other city (40%)']]),
            self::f('sec_80c_other', '80C investments besides PF (per year)', 'money', '0', ['group' => 'Old regime only']),
            self::f('other_deductions', 'Other deductions (80D etc., per year)', 'money', '0', ['group' => 'Old regime only']),
        ];
    }

    public function compute(array $in): array
    {
        $ctc = $in['ctc'];
        if (Money::cmp($ctc, '0') <= 0) {
            throw new ValidationException(['ctc' => 'Enter your annual CTC.']);
        }
        $basic = Money::percent($ctc, $in['basic_pct']);
        $basicM = Money::div($basic, '12');
        $pfBaseM = match ($in['pf_mode']) {
            'capped' => Fmt::min($basicM, $in['pf_ceiling']),
            'full' => $basicM,
            default => '0',
        };
        $pf = Money::round(Money::mul(Money::percent($pfBaseM, '12'), '12'));
        $gratuity = $in['gratuity'] ? Money::round(Money::percent($basic, '4.81')) : '0';

        $gross = Money::sub(Money::sub($ctc, $pf), $gratuity);
        // ESI applies when gross monthly wages are Rs 21,000 or less (employer 3.25%, employee 0.75%).
        $esiEmployer = '0';
        $esiEmployee = '0';
        $grossIfEsi = Money::div($gross, '1.0325');
        if (Money::cmp(Money::div($grossIfEsi, '12'), '21000') <= 0) {
            $gross = $grossIfEsi;
            $esiEmployer = Money::round(Money::percent($gross, '3.25'));
            $esiEmployee = Money::round(Money::percent($gross, '0.75'));
        }
        $gross = Money::round($gross);
        $hra = Money::percent($basic, $in['hra_pct']);
        $special = Money::sub(Money::sub($gross, $basic), $hra);
        if (Money::isNegative($special)) {
            throw new ValidationException(['basic_pct' => 'Basic and HRA are more than the gross salary. Lower the basic or HRA percentage.']);
        }
        $pt = Fmt::min(Money::mul($in['professional_tax'], '12'), '2500');

        $taxIn = ['fy' => $in['fy'], 'age' => 'below60', 'salary' => $gross, 'other_income' => '0', 'employer_nps' => '0',
            'hra_exemption' => '0', 'professional_tax' => $pt, 'sec_80c' => Money::add($pf, $in['sec_80c_other']), 'sec_80d' => '0',
            'home_loan_interest' => '0', 'nps_80ccd1b' => '0', 'other_deductions' => $in['other_deductions']];
        if ($in['regime'] === 'old' && Money::cmp($in['rent'], '0') > 0) {
            $taxIn['hra_exemption'] = HraCalculator::exemption(Money::div($basic, '12'), Money::div($hra, '12'), $in['rent'], '12', $in['metro'] === 'metro')['exempt'];
        }
        $tax = IncomeTaxCalculator::regime($in['regime'], $taxIn)['tax']['total'];

        $deductions = Money::sum([$pf, $esiEmployee, $pt, $tax]);
        $net = Money::sub($gross, $deductions);
        $m = static fn (string $v): string => Fmt::rs(Money::div($v, '12'));
        $rows = [
            ['Basic salary', $m($basic), Fmt::rs($basic)],
            ['HRA', $m($hra), Fmt::rs($hra)],
            ['Special allowance', $m($special), Fmt::rs($special)],
            ['Gross salary', $m($gross), Fmt::rs($gross)],
            ['Employee PF (12%)', '- ' . $m($pf), '- ' . Fmt::rs($pf)],
            ['Employee ESI (0.75%)', '- ' . $m($esiEmployee), '- ' . Fmt::rs($esiEmployee)],
            ['Professional tax', '- ' . $m($pt), '- ' . Fmt::rs($pt)],
            ['Income tax (' . $in['regime'] . ' regime)', '- ' . $m($tax), '- ' . Fmt::rs($tax)],
            ['Take-home salary', $m($net), Fmt::rs($net)],
        ];
        $employer = [
            ['Employer PF (12%)', $m($pf), Fmt::rs($pf)],
            ['Employer ESI (3.25%)', $m($esiEmployer), Fmt::rs($esiEmployer)],
            ['Gratuity provision (4.81%)', $m($gratuity), Fmt::rs($gratuity)],
        ];
        return [
            'highlights' => [['Monthly in-hand salary', Fmt::rs0(Money::div($net, '12'))], ['Annual take-home', Fmt::rs0($net)], ['Monthly gross', Fmt::rs0(Money::div($gross, '12'))]],
            'tables' => [
                ['title' => 'Salary breakup', 'columns' => ['Component', 'Monthly', 'Annual'], 'rows' => $rows],
                ['title' => 'Employer costs included in CTC', 'columns' => ['Component', 'Monthly', 'Annual'], 'rows' => $employer],
            ],
            'notes' => [
                'Estimate. Actual payroll depends on your employer\'s salary structure, state professional tax slabs and declarations.',
                'Employee PF is counted under 80C in the old regime. ESI applies only when gross pay is Rs 21,000 per month or less.',
            ],
        ];
    }

    public function about(): array
    {
        return [['CTC vs in-hand salary', 'CTC (cost to company) includes the employer\'s PF, ESI and gratuity, which never reach your bank account. Take-home pay is your gross salary minus your own PF, ESI, professional tax and income tax (TDS).']];
    }
}
