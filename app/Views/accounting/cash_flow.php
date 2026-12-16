<?= App\Core\View::render('partials/biz_tabs', ['group' => 'accounts'], null) ?>
<div class="page-head"><h2>Cash flow</h2></div>
<section class="card">
  <?= App\Core\View::render('partials/range', ['path' => '/accounting/cash-flow', 'from' => $from, 'to' => $to, 'printable' => true], null) ?>
  <table class="table">
    <thead><tr><th>Cash and bank</th><th class="num">Money in</th><th class="num">Money out</th><th class="num">Net</th></tr></thead>
    <tbody>
      <tr><td>Opening balance (<?= e($from) ?>)</td><td></td><td></td><td class="num"><?= e(money($cf['opening'])) ?></td></tr>
      <?php foreach ($cf['lines'] as $l): ?><tr><td><?= e($l['label']) ?></td><td class="num"><?= e(money($l['inflow'])) ?></td><td class="num"><?= e(money($l['outflow'])) ?></td><td class="num<?= App\Core\Money::isNegative($l['net']) ? ' neg' : '' ?>"><?= e(money($l['net'])) ?></td></tr><?php endforeach; ?>
      <?php if (!$cf['lines']): ?><tr><td colspan="4" class="muted">No cash or bank movements in this period.</td></tr><?php endif; ?>
    </tbody>
    <tfoot><tr><th>Net change</th><td></td><td></td><td class="num"><?= e(money($cf['net'])) ?></td></tr><tr><th>Closing balance (<?= e($to) ?>)</th><td></td><td></td><td class="num"><?= e(money($cf['closing'])) ?></td></tr></tfoot>
  </table>
  <p class="hint">Direct method: every movement on "Cash in hand" and "Bank account", grouped by what caused it.</p>
</section>
