<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;

final class IncomeTaxCalculator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('fy', 'Financial year', 'select', '2026-27', ['options' => IncomeTaxRules::YEARS]),
            self::f('age', 'Age', 'select', 'below60', ['options' => IncomeTaxRules::AGES]),
            self::f('salary', 'Gross salary / pension (per year)', 'money', '', ['help' => 'Before any deductions. Leave 0 if you have no salary.']),
            self::f('other_income', 'Other income (per year)', 'money', '0', ['help' => 'Interest, rent received (after 30% deduction), business income, etc. taxed at slab rates.']),
            self::f('employer_nps', 'Employer NPS contribution, 80CCD(2)', 'money', '0', ['help' => 'Allowed in both regimes (up to 14% of basic in the new regime, 10% in the old).']),
            self::f('hra_exemption', 'HRA exemption', 'money', '0', ['group' => 'Old regime deductions', 'help' => 'Use the HRA Exemption Calculator to work this out.']),
            self::f('professional_tax', 'Professional tax paid', 'money', '0', ['group' => 'Old regime deductions', 'max' => '2500']),
            self::f('sec_80c', 'Section 80C (PF, PPF, ELSS, LIC, tuition fees...)', 'money', '0', ['group' => 'Old regime deductions', 'help' => 'Capped at 1,50,000.']),
            self::f('sec_80d', 'Section 80D (health insurance)', 'money', '0', ['group' => 'Old regime deductions']),
            self::f('home_loan_interest', 'Home loan interest, self-occupied (24b)', 'money', '0', ['group' => 'Old regime deductions', 'help' => 'Capped at 2,00,000.']),
            self::f('nps_80ccd1b', 'Own NPS contribution, 80CCD(1B)', 'money', '0', ['group' => 'Old regime deductions', 'help' => 'Capped at 50,000.']),
            self::f('other_deductions', 'Other deductions (80E, 80G, 80TTA...)', 'money', '0', ['group' => 'Old regime deductions']),
        ];
    }

    public function compute(array $in): array
    {
        $new = self::regime('new', $in);
        $old = self::regime('old', $in);
        $diff = Money::sub($old['tax']['total'], $new['tax']['total']);
        $better = Money::cmp($diff, '0') > 0 ? 'new' : (Money::isZero($diff) ? 'same' : 'old');
        $rows = [
            ['Gross income', Fmt::rs($new['gross']), Fmt::rs($old['gross'])],
            ['Standard deduction', Fmt::rs($new['std']), Fmt::rs($old['std'])],
            ['Other deductions / exemptions', Fmt::rs($new['deductions']), Fmt::rs($old['deductions'])],
            ['Taxable income', Fmt::rs($new['tax']['taxable']), Fmt::rs($old['tax']['taxable'])],
            ['Tax as per slabs', Fmt::rs($new['tax']['slab_tax']), Fmt::rs($old['tax']['slab_tax'])],
            ['Rebate u/s 87A', '- ' . Fmt::rs($new['tax']['rebate']), '- ' . Fmt::rs($old['tax']['rebate'])],
            ['Marginal relief', '- ' . Fmt::rs($new['tax']['marginal_relief']), '- ' . Fmt::rs($old['tax']['marginal_relief'])],
            ['Surcharge', Fmt::rs($new['tax']['surcharge']), Fmt::rs($old['tax']['surcharge'])],
            ['Health & education cess (4%)', Fmt::rs($new['tax']['cess']), Fmt::rs($old['tax']['cess'])],
            ['Total tax payable', Fmt::rs($new['tax']['total']), Fmt::rs($old['tax']['total'])],
            ['Monthly tax (approx. TDS)', Fmt::rs(Money::div($new['tax']['total'], '12')), Fmt::rs(Money::div($old['tax']['total'], '12'))],
        ];
        $slabRows = [];
        foreach (IncomeTaxRules::slabTable('new', $in['fy'], $in['age']) as $s) {
            $slabRows[] = [self::range($s), $s['rate'] . '%'];
        }
        $oldSlabRows = [];
        foreach (IncomeTaxRules::slabTable('old', $in['fy'], $in['age']) as $s) {
            $oldSlabRows[] = [self::range($s), $s['rate'] . '%'];
        }
        return [
            'highlights' => [
                ['New regime tax', Fmt::rs0($new['tax']['total'])],
                ['Old regime tax', Fmt::rs0($old['tax']['total'])],
                [$better === 'same' ? 'Both regimes' : 'You save with the ' . $better . ' regime', $better === 'same' ? 'Same tax' : Fmt::rs0(ltrim($diff, '-'))],
            ],
            'tables' => [
                ['title' => 'Regime comparison', 'columns' => ['', 'New regime', 'Old regime'], 'rows' => $rows],
                ['title' => 'New regime slabs (' . IncomeTaxRules::YEARS[$in['fy']] . ')', 'columns' => ['Income', 'Rate'], 'rows' => $slabRows],
                ['title' => 'Old regime slabs (' . IncomeTaxRules::AGES[$in['age']] . ')', 'columns' => ['Income', 'Rate'], 'rows' => $oldSlabRows],
            ],
            'notes' => [
                'For resident individuals. Capital gains and other special-rate income are not included.',
                'Total income and tax are rounded to the nearest Rs 10. Surcharge includes marginal relief.',
                'The new regime is the default; to use the old regime, choose it when filing (salaried) or file Form 10-IEA (business income).',
            ],
        ];
    }

    /** @return array{gross:string,std:string,deductions:string,tax:array} */
    public static function regime(string $regime, array $in): array
    {
        $cfg = IncomeTaxRules::config($regime, $in['fy'], $in['age']);
        $gross = Money::add($in['salary'], $in['other_income']);
        $std = Money::isZero($in['salary']) ? '0' : Fmt::min($cfg['std'], $in['salary']);
        $ded = $in['employer_nps'];
        if ($regime === 'old') {
            $ded = Money::sum([$ded, $in['hra_exemption'], Fmt::min($in['professional_tax'], '2500'), Fmt::min($in['sec_80c'], '150000'),
                $in['sec_80d'], Fmt::min($in['home_loan_interest'], '200000'), Fmt::min($in['nps_80ccd1b'], '50000'), $in['other_deductions']]);
        }
        $taxable = Fmt::max('0', Money::sub(Money::sub($gross, $std), $ded));
        return ['gross' => Money::round($gross), 'std' => Money::round($std), 'deductions' => Money::round($ded),
            'tax' => IncomeTaxRules::tax($taxable, $regime, $in['fy'], $in['age'])];
    }

    private static function range(array $s): string
    {
        return $s['to'] === null ? 'Above ' . Fmt::rs0($s['from']) : Fmt::rs0($s['from']) . ' - ' . Fmt::rs0($s['to']);
    }

    public function about(): array
    {
        return [
            ['Which regime should I choose?', 'The new regime has lower rates and a higher rebate but allows almost no deductions. The old regime allows HRA, 80C, 80D, home loan interest and more. If your deductions are large, the old regime can still work out cheaper. This calculator works out both so you can compare.'],
            ['Zero tax up to Rs 12.75 lakh salary', 'From FY 2025-26, under the new regime, a salaried person with income up to Rs 12,75,000 pays no tax: the Rs 75,000 standard deduction brings taxable income to Rs 12 lakh, and the Section 87A rebate of up to Rs 60,000 removes the remaining tax.'],
        ];
    }
}
