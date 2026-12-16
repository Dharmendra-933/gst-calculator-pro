<?= App\Core\View::render('partials/biz_tabs', ['group' => 'billing'], null) ?>
<?php $isR = $kind === 'receipt'; ?>
<div class="page-head">
  <h2><?= e($meta['title']) ?></h2>
  <?php if (can('payments.create')): ?><div class="actions"><a class="btn" href="<?= e(url($meta['base'] . '/new')) ?>"><?= $isR ? 'Record a receipt' : 'Record a payment' ?></a></div><?php endif; ?>
</div>
<div class="stats"><div class="stat"><span class="stat-value"><?= e(money($sum)) ?></span><span class="stat-label"><?= $isR ? 'Received in period' : 'Paid in period' ?></span></div></div>
<section class="card">
  <?= App\Core\View::render('partials/range', ['path' => $meta['base'], 'from' => $from, 'to' => $to], null) ?>
  <?php if (!$rows): ?><p class="empty">Nothing recorded in this period.</p><?php else: ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Date</th><th>Number</th><th><?= $isR ? 'Customer' : 'Supplier' ?></th><th>Against</th><th>Mode</th><th>Reference</th><th>Status</th><th class="num">Amount</th><th></th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['pay_date']) ?></td><td><?= e($r['doc_no']) ?></td><td><?= e($r['party_name']) ?></td>
        <td><?= $r['invoice_id'] ? '<a href="' . e(url(($isR ? '/sales/' : '/purchases/') . (int) $r['invoice_id'])) . '">' . e((string) $r['invoice_no']) . '</a>' : '<span class="muted">On account</span>' ?></td>
        <td><?= e($modes[$r['mode']] ?? $r['mode']) ?></td><td><?= e((string) $r['reference']) ?></td>
        <td><?= App\Core\View::render('partials/doc_status', ['status' => $r['status']], null) ?></td><td class="num"><?= e(money($r['amount'])) ?></td>
        <td><?php if ($r['status'] === 'active' && can('payments.delete')): ?>
          <form method="post" action="<?= e(url($meta['base'] . '/' . (int) $r['id'] . '/cancel')) ?>" class="inline-form js-confirm" data-confirm="Cancel <?= e($r['doc_no']) ?>? A reversing entry will be posted."><?= csrf_field() ?><button type="submit" class="link-button danger">Cancel</button></form>
        <?php endif; ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?= App\Core\View::render('partials/pagination', ['page' => $page, 'perPage' => $perPage, 'total' => $total, 'path' => $meta['base'], 'query' => ['from' => $from, 'to' => $to]], null) ?>
  <?php endif; ?>
</section>
