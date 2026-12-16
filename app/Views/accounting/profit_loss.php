<?= App\Core\View::render('partials/biz_tabs', ['group' => 'accounts'], null) ?>
<div class="page-head"><h2>Profit &amp; loss</h2></div>
<section class="card">
  <?= App\Core\View::render('partials/range', ['path' => '/accounting/profit-loss', 'from' => $from, 'to' => $to, 'printable' => true], null) ?>
  <p class="print-only"><strong><?= e(date('d M Y', strtotime($from))) ?> to <?= e(date('d M Y', strtotime($to))) ?></strong></p>
  <div class="grid-2">
    <div><h3>Income</h3><table class="table"><tbody>
      <?php foreach ($pl['income'] as $r): ?><tr><td><?= e($r['name']) ?></td><td class="num"><?= e(money($r['amount'])) ?></td></tr><?php endforeach; ?>
      <?php if (!$pl['income']): ?><tr><td class="muted">No income in this period</td><td></td></tr><?php endif; ?>
      </tbody><tfoot><tr><th>Total income</th><td class="num"><?= e(money($pl['total_income'])) ?></td></tr></tfoot></table></div>
    <div><h3>Expenses</h3><table class="table"><tbody>
      <?php foreach ($pl['expense'] as $r): ?><tr><td><?= e($r['name']) ?></td><td class="num"><?= e(money($r['amount'])) ?></td></tr><?php endforeach; ?>
      <?php if (!$pl['expense']): ?><tr><td class="muted">No expenses in this period</td><td></td></tr><?php endif; ?>
      </tbody><tfoot><tr><th>Total expenses</th><td class="num"><?= e(money($pl['total_expense'])) ?></td></tr></tfoot></table></div>
  </div>
  <div class="stats mt"><div class="stat"><span class="stat-value<?= App\Core\Money::isNegative($pl['profit']) ? '' : '' ?>"><?= e(money($pl['profit'])) ?></span><span class="stat-label"><?= App\Core\Money::isNegative($pl['profit']) ? 'Net loss' : 'Net profit' ?></span></div></div>
  <p class="note-box">Purchases are charged to expenses when the bill is finalized. Unsold stock at the end of the period is not deducted here; your stock-tracked items are currently valued at Rs <?= e(money($stock)) ?> at purchase price (see Stock summary). Your accountant can post a closing-stock journal if you need a trading account with stock adjustment.</p>
</section>
