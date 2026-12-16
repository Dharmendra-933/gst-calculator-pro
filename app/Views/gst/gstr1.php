<?= App\Core\View::render('partials/biz_tabs', ['group' => 'gst'], null) ?>
<?php
$sn = static fn (string $c) => e($c . '-' . ($states[$c] ?? ''));
$head = static fn () => '<th class="num">Taxable</th><th class="num">IGST</th><th class="num">CGST</th><th class="num">SGST/UTGST</th><th class="num">Cess</th>';
$cells = static fn (array $r) => '<td class="num">' . e(money($r['taxable_value'])) . '</td><td class="num">' . e(money($r['igst'])) . '</td><td class="num">' . e(money($r['cgst'])) . '</td><td class="num">' . e(money($r['sgst'])) . '</td><td class="num">' . e(money($r['cess'])) . '</td>';
$csv = static fn (string $s) => can('gst.returns') ? ' <a class="btn btn-secondary no-print" href="' . e(url('/gst/gstr1/' . $s . '.csv') . '?month=' . $month) . '">CSV</a>' : '';
?>
<div class="page-head"><h2>GSTR-1 data for <?= e(date('F Y', strtotime($month . '-01'))) ?></h2></div>
<div class="alert alert-warning"><span>Preparation data from your finalized sales invoices. File GSTR-1 yourself on the GST portal (or through the offline tool) and check every figure there. Credit/debit notes, exports and amendments are not covered yet; add them on the portal.</span></div>
<section class="card"><?= App\Core\View::render('gst/_month', ['path' => '/gst/gstr1', 'month' => $month], null) ?>

<div class="card-head"><h3>4A - B2B invoices (registered buyers)</h3><?= $csv('b2b') ?></div>
<?php if (!$g['b2b']): ?><p class="muted">None.</p><?php else: ?><div class="table-scroll"><table class="table">
  <thead><tr><th>GSTIN</th><th>Buyer</th><th>Invoice</th><th>Date</th><th class="num">Invoice value</th><th>Place of supply</th><th class="num">Rate</th><?= $head() ?></tr></thead>
  <tbody><?php foreach ($g['b2b'] as $r): ?><tr><td><?= e($r['gstin']) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['doc_no']) ?></td><td><?= e($r['date']) ?></td><td class="num"><?= e(money($r['invoice_value'])) ?></td><td><?= $sn($r['pos']) ?></td><td class="num"><?= e($r['rate']) ?>%</td><?= $cells($r) ?></tr><?php endforeach; ?></tbody>
</table></div><?php endif; ?>

<div class="card-head mt"><h3>5 - B2C large (inter-state, invoice value above Rs <?= e(App\Core\Money::format($limit, 0)) ?>)</h3><?= $csv('b2cl') ?></div>
<?php if (!$g['b2cl']): ?><p class="muted">None.</p><?php else: ?><div class="table-scroll"><table class="table">
  <thead><tr><th>Invoice</th><th>Date</th><th class="num">Invoice value</th><th>Place of supply</th><th class="num">Rate</th><?= $head() ?></tr></thead>
  <tbody><?php foreach ($g['b2cl'] as $r): ?><tr><td><?= e($r['doc_no']) ?></td><td><?= e($r['date']) ?></td><td class="num"><?= e(money($r['invoice_value'])) ?></td><td><?= $sn($r['pos']) ?></td><td class="num"><?= e($r['rate']) ?>%</td><?= $cells($r) ?></tr><?php endforeach; ?></tbody>
</table></div><?php endif; ?>

<div class="card-head mt"><h3>7 - B2C small (summary by place of supply and rate)</h3><?= $csv('b2cs') ?></div>
<?php if (!$g['b2cs']): ?><p class="muted">None.</p><?php else: ?><div class="table-scroll"><table class="table">
  <thead><tr><th>Place of supply</th><th>Supply</th><th class="num">Rate</th><?= $head() ?></tr></thead>
  <tbody><?php foreach ($g['b2cs'] as $r): ?><tr><td><?= $sn($r['pos']) ?></td><td><?= $r['supply_type'] === 'intra' ? 'Intra-state' : 'Inter-state' ?></td><td class="num"><?= e($r['rate']) ?>%</td><?= $cells($r) ?></tr><?php endforeach; ?></tbody>
</table></div><?php endif; ?>

<h3 class="mt">8 - 0% lines (nil-rated / exempt / non-GST)</h3>
<?php if (!$g['nil']): ?><p class="muted">None.</p><?php else: ?><table class="table"><thead><tr><th>Category</th><th class="num">Value</th></tr></thead>
  <tbody><?php foreach ($g['nil'] as $r): ?><tr><td><?= e($r['label']) ?></td><td class="num"><?= e(money($r['taxable_value'])) ?></td></tr><?php endforeach; ?></tbody></table>
  <p class="hint">Split these into nil-rated, exempted and non-GST supplies yourself when filing; the app records only that the rate was 0%.</p><?php endif; ?>

<?php foreach (['B2B' => 'hsn_b2b', 'B2C' => 'hsn_b2c'] as $part => $sec): ?>
<div class="card-head mt"><h3>12 - HSN summary (<?= $part ?>)</h3><?= $csv($sec) ?></div>
<?php if (!$g['hsn'][$part]): ?><p class="muted">None.</p><?php else: ?><div class="table-scroll"><table class="table">
  <thead><tr><th>HSN/SAC</th><th>Description</th><th>UQC</th><th class="num">Quantity</th><th class="num">Rate</th><?= $head() ?></tr></thead>
  <tbody><?php foreach ($g['hsn'][$part] as $r): ?><tr><td><?= e($r['hsn']) ?></td><td><?= e($r['description']) ?></td><td><?= e($r['unit']) ?></td><td class="num"><?= e(App\Services\Inventory::qty($r['quantity'])) ?></td><td class="num"><?= e($r['rate']) ?>%</td><?= $cells($r) ?></tr><?php endforeach; ?></tbody>
</table></div><?php endif; ?>
<?php endforeach; ?>

<h3 class="mt">13 - Documents issued</h3>
<?php if (!$g['docs']): ?><p class="muted">No invoices issued in this period.</p><?php else: ?>
<table class="table"><thead><tr><th>Nature</th><th>From</th><th>To</th><th class="num">Total</th><th class="num">Cancelled</th><th class="num">Net issued</th></tr></thead>
  <tbody><tr><td>Invoices for outward supply</td><td><?= e($g['docs']['from_no']) ?></td><td><?= e($g['docs']['to_no']) ?></td><td class="num"><?= (int) $g['docs']['total'] ?></td><td class="num"><?= (int) $g['docs']['cancelled'] ?></td><td class="num"><?= (int) $g['docs']['total'] - (int) $g['docs']['cancelled'] ?></td></tr></tbody></table>
<?php endif; ?>
</section>
