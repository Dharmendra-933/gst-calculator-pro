<?= App\Core\View::render('partials/biz_tabs', ['group' => 'accounts'], null) ?>
<div class="page-head"><h2>Trial balance as at <?= e(date('d M Y', strtotime($to))) ?></h2></div>
<section class="card">
  <?= App\Core\View::render('partials/range', ['path' => '/accounting/trial-balance', 'from' => $to, 'to' => $to, 'asAt' => true, 'printable' => true], null) ?>
  <?php if (!$tb['rows']): ?><p class="empty">No entries yet. Finalize an invoice or record a transaction.</p><?php else: ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Code</th><th>Account</th><th>Type</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead>
    <tbody><?php foreach ($tb['rows'] as $r): ?><tr><td><?= e($r['code']) ?></td><td><a href="<?= e(url('/accounting/ledger') . '?account=' . (int) $r['id']) ?>"><?= e($r['name']) ?></a></td><td><?= e($types[$r['account_type']]) ?></td>
      <td class="num"><?= App\Core\Money::isZero($r['debit']) ? '' : e(money($r['debit'])) ?></td><td class="num"><?= App\Core\Money::isZero($r['credit']) ? '' : e(money($r['credit'])) ?></td></tr><?php endforeach; ?></tbody>
    <tfoot><tr><th colspan="3">Total <?= $tb['debit'] === $tb['credit'] ? '<span class="state state-ok">Balanced</span>' : '<span class="state state-bad">Not balanced</span>' ?></th><td class="num"><?= e(money($tb['debit'])) ?></td><td class="num"><?= e(money($tb['credit'])) ?></td></tr></tfoot>
  </table></div><?php endif; ?>
</section>
