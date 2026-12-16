<?= App\Core\View::render('partials/biz_tabs', ['group' => 'accounts'], null) ?>
<?php $src = ['sale' => 'Sales', 'purchase' => 'Purchases', 'receipt' => 'Receipts', 'payment' => 'Payments', 'expense' => 'Expenses', 'journal' => 'Manual journals', 'opening' => 'Opening balances']; ?>
<div class="page-head">
  <h2>Journal (day book)</h2>
  <?php if (can('accounting.journal')): ?><div class="actions"><a class="btn" href="<?= e(url('/accounting/journals/new')) ?>">New journal entry</a></div><?php endif; ?>
</div>
<section class="card">
  <?php ob_start(); ?><label for="source">Source</label><select id="source" name="source"><option value="">All</option><?php foreach ($src as $k => $t): ?><option value="<?= $k ?>" <?= $source === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select><?php $slot = ob_get_clean(); ?>
  <?= App\Core\View::render('partials/range', ['path' => '/accounting/journals', 'from' => $from, 'to' => $to, 'slot' => $slot, 'printable' => true], null) ?>
  <?php if (!$entries): ?><p class="empty">No entries in this period.</p><?php else: ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Date</th><th>#</th><th>Particulars</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead>
    <tbody><?php foreach ($entries as $en): ?>
      <tr><td><?= e($en['entry_date']) ?></td><td><?= (int) $en['id'] ?></td><td><strong><?= e($en['narration']) ?></strong><?= (int) $en['is_reversal'] ? ' <span class="state state-bad">Reversal</span>' : '' ?>
        <?php if ($en['source_type'] === 'journal' && !(int) $en['is_reversal'] && can('accounting.journal')): ?>
          <?php if (isset($reversed[(int) $en['id']])): ?> <span class="muted small">(reversed)</span><?php else: ?>
          <form method="post" action="<?= e(url('/accounting/journals/' . (int) $en['id'] . '/reverse')) ?>" class="inline-form js-confirm" data-confirm="Post a reversing entry for this journal?"><?= csrf_field() ?><button type="submit" class="link-button danger">Reverse</button></form>
          <?php endif; ?>
        <?php endif; ?></td><td></td><td></td></tr>
      <?php foreach ($lines[(int) $en['id']] ?? [] as $l): ?>
        <tr><td></td><td></td><td><?= App\Core\Money::isZero($l['debit']) ? '&nbsp;&nbsp;&nbsp;&nbsp;To ' : '' ?><?= e($l['account_name']) ?><?= $l['party_name'] ? ' <span class="muted small">(' . e($l['party_name']) . ')</span>' : '' ?></td>
          <td class="num"><?= App\Core\Money::isZero($l['debit']) ? '' : e(money($l['debit'])) ?></td><td class="num"><?= App\Core\Money::isZero($l['credit']) ? '' : e(money($l['credit'])) ?></td></tr>
      <?php endforeach; ?>
    <?php endforeach; ?></tbody>
  </table></div>
  <?= App\Core\View::render('partials/pagination', ['page' => $page, 'perPage' => $perPage, 'total' => $total, 'path' => '/accounting/journals', 'query' => array_filter(['from' => $from, 'to' => $to, 'source' => $source])], null) ?>
  <?php endif; ?>
</section>
