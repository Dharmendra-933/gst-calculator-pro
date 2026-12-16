<?= App\Core\View::render('partials/biz_tabs', ['group' => 'gst'], null) ?>
<?php $h = '<th class="num">Taxable</th><th class="num">IGST</th><th class="num">CGST</th><th class="num">SGST/UTGST</th><th class="num">Cess</th>';
$c = static fn (array $r) => '<td class="num">' . e(money($r['taxable_value'])) . '</td><td class="num">' . e(money($r['igst'])) . '</td><td class="num">' . e(money($r['cgst'])) . '</td><td class="num">' . e(money($r['sgst'])) . '</td><td class="num">' . e(money($r['cess'])) . '</td>'; ?>
<div class="page-head"><h2>Input tax credit register</h2></div>
<section class="card">
  <?= App\Core\View::render('partials/range', ['path' => '/gst/itc', 'from' => $from, 'to' => $to, 'printable' => true], null) ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Date</th><th>Source</th><th>Supplier</th><th>GSTIN</th><th>Bill no.</th><th>ITC</th><?= $h ?></tr></thead>
    <tbody><?php foreach ($r['rows'] as $x): ?><tr><td><?= e($x['doc_date']) ?></td>
      <td><?= $x['source'] === 'Purchase bill' ? '<a href="' . e(url('/purchases/' . (int) $x['id'])) . '">Purchase bill</a>' : 'Expense' ?></td>
      <td><?= e((string) $x['supplier']) ?></td><td><?= e((string) $x['gstin']) ?></td><td><?= e((string) $x['doc_no']) ?></td>
      <td><?= (int) $x['itc_eligible'] ? '<span class="state state-ok">Eligible</span>' : '<span class="state state-warn">Not claimed</span>' ?></td><?= $c($x) ?></tr><?php endforeach; ?>
      <?php if (!$r['rows']): ?><tr><td colspan="11" class="muted">No purchase bills or expenses with GST in this period.</td></tr><?php endif; ?></tbody>
    <tfoot><tr><th colspan="6">Eligible ITC</th><?= $c($r['eligible']) ?></tr><tr><th colspan="6">Not claimed</th><?= $c($r['ineligible']) ?></tr></tfoot>
  </table></div>
  <p class="hint">Claim only credit that appears in your GSTR-2B and for which you hold a valid tax invoice and have received the goods or services (section 16).</p>
</section>
