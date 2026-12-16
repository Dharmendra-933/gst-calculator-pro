<?= App\Core\View::render('partials/biz_tabs', ['group' => 'gst'], null) ?>
<?php $row = static fn (string $label, array $r, bool $taxable = true) => '<tr><td>' . e($label) . '</td><td class="num">' . ($taxable ? e(money($r['taxable_value'])) : '') . '</td><td class="num">' . e(money($r['igst'])) . '</td><td class="num">' . e(money($r['cgst'])) . '</td><td class="num">' . e(money($r['sgst'])) . '</td><td class="num">' . e(money($r['cess'])) . '</td></tr>';
$so = $g['setoff']; ?>
<div class="page-head"><h2>GSTR-3B summary for <?= e(date('F Y', strtotime($month . '-01'))) ?></h2></div>
<div class="alert alert-warning"><span>Indicative figures from your finalized documents. Before filing, match input tax credit with GSTR-2B on the portal: only credit that appears there (and meets section 16) can be claimed. Reverse charge, credit notes and interest/late fee are not computed here.</span></div>
<section class="card"><?= App\Core\View::render('gst/_month', ['path' => '/gst/gstr3b', 'month' => $month], null) ?>
  <h3>3.1 Outward supplies</h3>
  <div class="table-scroll"><table class="table"><thead><tr><th>Nature of supply</th><th class="num">Taxable value</th><th class="num">IGST</th><th class="num">CGST</th><th class="num">SGST/UTGST</th><th class="num">Cess</th></tr></thead>
    <tbody><?= $row('(a) Outward taxable supplies (other than zero rated, nil rated and exempted)', $g['outward']) ?>
      <tr><td>(c) Other outward supplies (nil rated, exempted)</td><td class="num"><?= e(money($g['nil']['taxable_value'])) ?></td><td></td><td></td><td></td><td></td></tr></tbody></table></div>

  <h3 class="mt">3.2 Inter-state supplies to unregistered persons</h3>
  <?php if (!$g['inter_unregistered']): ?><p class="muted">None.</p><?php else: ?>
  <table class="table"><thead><tr><th>Place of supply</th><th class="num">Taxable value</th><th class="num">IGST</th></tr></thead>
    <tbody><?php foreach ($g['inter_unregistered'] as $r): ?><tr><td><?= e($r['pos'] . '-' . ($states[$r['pos']] ?? '')) ?></td><td class="num"><?= e(money($r['taxable_value'])) ?></td><td class="num"><?= e(money($r['igst'])) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>

  <h3 class="mt">4 Eligible ITC (from purchase bills and expenses marked eligible)</h3>
  <table class="table"><thead><tr><th>Details</th><th class="num"></th><th class="num">IGST</th><th class="num">CGST</th><th class="num">SGST/UTGST</th><th class="num">Cess</th></tr></thead>
    <tbody><?= $row('(A)(5) All other ITC', $g['itc'], false) ?></tbody></table>

  <h3 class="mt">Indicative tax payment</h3>
  <table class="table"><thead><tr><th></th><th class="num">IGST</th><th class="num">CGST</th><th class="num">SGST/UTGST</th><th class="num">Cess</th></tr></thead>
    <tbody>
      <tr><td>Tax liability</td><td class="num"><?= e(money($g['outward']['igst'])) ?></td><td class="num"><?= e(money($g['outward']['cgst'])) ?></td><td class="num"><?= e(money($g['outward']['sgst'])) ?></td><td class="num"><?= e(money($g['outward']['cess'])) ?></td></tr>
      <tr><td>Paid through ITC</td>
        <td class="num"><?= e(money(App\Core\Money::sum([$so['used']['igst>igst'], $so['used']['cgst>igst'], $so['used']['sgst>igst']]))) ?></td>
        <td class="num"><?= e(money(App\Core\Money::sum([$so['used']['igst>cgst'], $so['used']['cgst>cgst']]))) ?></td>
        <td class="num"><?= e(money(App\Core\Money::sum([$so['used']['igst>sgst'], $so['used']['sgst>sgst']]))) ?></td>
        <td class="num"><?= e(money($so['used']['cess>cess'])) ?></td></tr>
    </tbody>
    <tfoot>
      <tr><th>Payable in cash</th><td class="num"><?= e(money($so['cash']['igst'])) ?></td><td class="num"><?= e(money($so['cash']['cgst'])) ?></td><td class="num"><?= e(money($so['cash']['sgst'])) ?></td><td class="num"><?= e(money($so['cash']['cess'])) ?></td></tr>
      <tr><th>ITC carried forward</th><td class="num"><?= e(money($so['balance_credit']['igst'])) ?></td><td class="num"><?= e(money($so['balance_credit']['cgst'])) ?></td><td class="num"><?= e(money($so['balance_credit']['sgst'])) ?></td><td class="num"><?= e(money($so['balance_credit']['cess'])) ?></td></tr>
    </tfoot></table>
  <p class="hint">Set-off order used: IGST credit first against IGST, then CGST, then SGST/UTGST; CGST credit against CGST then IGST; SGST/UTGST credit against SGST/UTGST then IGST; cess only against cess (sections 49, 49A, 49B and rule 88A). Opening credit balances in your electronic credit ledger are not included. The portal computes the final set-off.</p>
</section>
