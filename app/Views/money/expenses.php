<?= App\Core\View::render('partials/biz_tabs', ['group' => 'billing'], null) ?>
<div class="page-head">
  <h2>Expenses</h2>
  <?php if (can('expenses.create')): ?><div class="actions"><a class="btn" href="<?= e(url('/expenses/new')) ?>">Record an expense</a></div><?php endif; ?>
</div>
<div class="stats">
  <div class="stat"><span class="stat-value"><?= e(money($sum)) ?></span><span class="stat-label">Spent in period</span></div>
  <?php foreach (array_slice($byHead, 0, 3) as $h): ?><div class="stat"><span class="stat-value"><?= e(money($h['total'])) ?></span><span class="stat-label"><?= e($h['name']) ?></span></div><?php endforeach; ?>
</div>
<section class="card">
  <?= App\Core\View::render('partials/range', ['path' => '/expenses', 'from' => $from, 'to' => $to], null) ?>
  <?php if (!$rows): ?><p class="empty">No expenses in this period.</p><?php else: ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Date</th><th>Head</th><th>Description</th><th>Paid to</th><th>Paid from</th><th class="num">GST</th><th class="num">Total</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['expense_date']) ?></td><td><?= e($r['account_name']) ?></td><td><?= e($r['description']) ?></td><td><?= e((string) $r['payee']) ?></td><td><?= e(ucfirst($r['paid_from'])) ?></td>
        <td class="num"><?= e(money(App\Core\Money::sum([$r['cgst'], $r['sgst'], $r['igst']]))) ?><?= (int) $r['itc_eligible'] ? ' <span class="muted small">ITC</span>' : '' ?></td>
        <td class="num"><?= e(money($r['total'])) ?></td><td><?= App\Core\View::render('partials/doc_status', ['status' => $r['status']], null) ?></td>
        <td><?php if ($r['status'] === 'active' && can('expenses.delete')): ?><form method="post" action="<?= e(url('/expenses/' . (int) $r['id'] . '/cancel')) ?>" class="inline-form js-confirm" data-confirm="Cancel this expense? A reversing entry will be posted."><?= csrf_field() ?><button type="submit" class="link-button danger">Cancel</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?= App\Core\View::render('partials/pagination', ['page' => $page, 'perPage' => $perPage, 'total' => $total, 'path' => '/expenses', 'query' => ['from' => $from, 'to' => $to]], null) ?>
  <?php endif; ?>
</section>
