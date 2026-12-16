<?php $perm = $label === 'Customer' ? 'customers' : 'suppliers'; ?>
<div class="page-head">
  <h2><?= e($party['name']) ?></h2>
  <div class="actions">
    <?php if ($label === 'Customer' && can('sales.create')): ?><a class="btn" href="<?= e(url('/sales/new') . '?party=' . (int) $party['id']) ?>">New invoice</a><?php endif; ?>
    <?php if ($label === 'Supplier' && can('purchases.create')): ?><a class="btn" href="<?= e(url('/purchases/new') . '?party=' . (int) $party['id']) ?>">New purchase bill</a><?php endif; ?>
    <?php if (can($perm . '.edit')): ?><a class="btn btn-secondary" href="<?= e(url($base . '/' . (int) $party['id'] . '/edit')) ?>">Edit</a><?php endif; ?>
    <?php if (can($perm . '.delete')): ?>
      <form method="post" action="<?= e(url($base . '/' . (int) $party['id'] . '/delete')) ?>" class="inline-form js-confirm" data-confirm="Delete this <?= e(strtolower($label)) ?>? If it has transactions it will be hidden instead.">
        <?= csrf_field() ?><button type="submit" class="btn btn-secondary">Delete</button></form>
    <?php endif; ?>
  </div>
</div>
<div class="stats">
  <div class="stat"><span class="stat-value"><?= e(money(ltrim($balance, '-'))) ?></span><span class="stat-label"><?= App\Core\Money::isNegative($balance) ? 'You owe them' : 'They owe you' ?></span></div>
  <div class="stat"><span class="stat-value"><?= e($party['gstin'] ?: 'Unregistered') ?></span><span class="stat-label">GSTIN</span></div>
  <div class="stat"><span class="stat-value"><?= e($party['state_code']) ?></span><span class="stat-label"><?= e($states[$party['state_code']] ?? 'State') ?></span></div>
</div>
<section class="card">
  <h3>Statement</h3>
  <?= App\Core\View::render('partials/range', ['path' => $base . '/' . (int) $party['id'], 'from' => $from, 'to' => $to, 'printable' => true], null) ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Date</th><th>Particulars</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance</th></tr></thead>
    <tbody>
      <tr><td><?= e($from) ?></td><td>Opening balance</td><td></td><td></td><td class="num"><?= e(money($statement['opening'])) ?></td></tr>
      <?php foreach ($statement['rows'] as $r): ?>
      <tr><td><?= e($r['entry_date']) ?></td><td><?= e($r['narration']) ?></td><td class="num"><?= App\Core\Money::isZero($r['debit']) ? '' : e(money($r['debit'])) ?></td>
        <td class="num"><?= App\Core\Money::isZero($r['credit']) ? '' : e(money($r['credit'])) ?></td><td class="num"><?= e(money($r['balance'])) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="2">Closing balance (debit = receivable)</th><td class="num"><?= e(money($statement['debit'])) ?></td><td class="num"><?= e(money($statement['credit'])) ?></td><td class="num"><?= e(money($statement['closing'])) ?></td></tr></tfoot>
  </table></div>
</section>
<?php if ($docs): ?>
<section class="card">
  <h3>Recent documents</h3>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Date</th><th>Type</th><th>Number</th><th>Status</th><th class="num">Total</th></tr></thead>
    <tbody><?php foreach ($docs as $d): ?>
      <tr><td><?= e($d['invoice_date']) ?></td><td><?= $d['kind'] === 'sale' ? 'Sales invoice' : 'Purchase bill' ?></td>
        <td><a href="<?= e(url(($d['kind'] === 'sale' ? '/sales/' : '/purchases/') . (int) $d['id'])) ?>"><?= e($d['doc_no'] ?: 'Draft #' . $d['id']) ?></a></td>
        <td><?= App\Core\View::render('partials/doc_status', ['status' => $d['status']], null) ?></td><td class="num"><?= e(money($d['grand_total'])) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</section>
<?php endif; ?>
<p class="muted small"><?= e(trim(implode(', ', array_filter([$party['address'], $party['city'], $party['pincode'], $party['phone'], $party['email']])))) ?></p>
