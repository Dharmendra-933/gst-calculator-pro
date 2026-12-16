<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;
use App\Core\ValidationException;

final class NpsCalculator extends Tool
{
    public function fields(): array
    {
        return [
            self::f('age', 'Current age', 'int', '30', ['min' => '18', 'max' => '74']),
            self::f('retire_age', 'Retirement age', 'int', '60', ['min' => '40', 'max' => '75']),
            self::f('monthly', 'Monthly contribution', 'money', '5000', ['required' => true]),
            self::f('step_up', 'Yearly increase in contribution (%)', 'percent', '0', ['max' => '50']),
            self::f('existing', 'Current NPS balance', 'money', '0'),
            self::f('return', 'Expected return (% per year)', 'percent', '10', ['max' => '20']),
            self::f('subscriber', 'Subscriber type', 'select', 'citizen', ['options' => ['citizen' => 'All citizen / corporate', 'govt' => 'Government employee']]),
            self::f('annuity_pct', 'Corpus used to buy annuity (%)', 'percent', '20', ['max' => '100', 'help' => 'Minimum 20% for non-government subscribers (corpus above Rs 12 lakh), 40% for government.']),
            self::f('annuity_rate', 'Expected annuity rate (% per year)', 'percent', '6', ['max' => '15']),
        ];
    }

    public function compute(array $in): array
    {
        $years = (int) $in['retire_age'] - (int) $in['age'];
        if ($years < 1) {
            throw new ValidationException(['retire_age' => 'Retirement age must be greater than current age.']);
        }
        $minAnnuity = $in['subscriber'] === 'govt' ? '40' : '20';
        $notes = [];
        $annuityPct = $in['annuity_pct'];
        if (Money::cmp($annuityPct, $minAnnuity) < 0) {
            $annuityPct = $minAnnuity;
            $notes[] = 'Annuity raised to the ' . $minAnnuity . '% minimum for this subscriber type.';
        }
        $i = Money::div($in['return'], '1200');
        $corpus = $in['existing'];
        $contribution = $in['monthly'];
        $invested = '0';
        $table = [];
        for ($y = 1; $y <= $years; $y++) {
            $yearInvested = '0';
            for ($m = 0; $m < 12; $m++) {
                $corpus = Money::mul(Money::add($corpus, $contribution), Money::add('1', $i));
                $yearInvested = Money::add($yearInvested, $contribution);
            }
            $invested = Money::add($invested, $yearInvested);
            $table[] = [(string) ((int) $in['age'] + $y), Fmt::rs0($yearInvested), Fmt::rs0($invested), Fmt::rs0($corpus)];
            $contribution = Money::add($contribution, Money::percent($contribution, $in['step_up']));
        }
        $annuity = Money::percent($corpus, $annuityPct);
        $lump = Money::sub($corpus, $annuity);
        $pension = Money::div(Money::percent($annuity, $in['annuity_rate']), '12');
        if ($in['subscriber'] === 'citizen' && Money::cmp($corpus, '1200000') <= 0) {
            $notes[] = 'For smaller corpus amounts (around Rs 8-12 lakh or less) PFRDA allows a larger or full lump-sum withdrawal. Check the current exit rules.';
        }
        $notes[] = 'Returns are not guaranteed; NPS is market-linked. Annuity income is taxable as per your slab; check the current tax treatment of the lump sum before you withdraw.';
        return [
            'highlights' => [['Corpus at ' . $in['retire_age'], Fmt::rs0($corpus)], ['Lump sum', Fmt::rs0($lump)], ['Monthly pension', Fmt::rs0($pension)]],
            'rows' => [['Total invested', Fmt::rs0(Money::add($invested, $in['existing']))], ['Growth', Fmt::rs0(Money::sub($corpus, Money::add($invested, $in['existing'])))],
                ['Used for annuity', Fmt::rs0($annuity) . ' (' . Fmt::pct($annuityPct) . ')']],
            'tables' => [['title' => 'Year-by-year growth', 'columns' => ['Age', 'Invested this year', 'Total invested', 'Corpus'], 'rows' => $table]],
            'notes' => $notes,
        ];
    }

    public function about(): array
    {
        return [['National Pension System', 'NPS is a voluntary, market-linked retirement scheme regulated by PFRDA. At retirement, part of the corpus must buy an annuity (monthly pension) and the rest can be taken as a lump sum. From December 2025, non-government subscribers can take up to 80% as a lump sum when the corpus is above Rs 12 lakh.']];
    }
}
