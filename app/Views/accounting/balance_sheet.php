<?= App\Core\View::render('partials/biz_tabs', ['group' => 'accounts'], null) ?>
<?php $names = ['liability' => 'Liabilities', 'equity' => 'Capital', 'asset' => 'Assets']; ?>
<div class="page-head"><h2>Balance sheet as at <?= e(date('d M Y', strtotime($to))) ?></h2></div>
<section class="card">
  <?= App\Core\View::render('partials/range', ['path' => '/accounting/balance-sheet', 'from' => $to, 'to' => $to, 'asAt' => true, 'printable' => true], null) ?>
  <div class="grid-2">
    <div>
      <h3>Capital &amp; liabilities</h3>
      <table class="table"><tbody>
        <?php foreach ($bs['groups']['equity'] as $r): ?><tr><td><?= e($r['name']) ?></td><td class="num"><?= e(money($r['amount'])) ?></td></tr><?php endforeach; ?>
        <tr><td>Profit &amp; loss (accumulated)</td><td class="num"><?= e(money($bs['profit'])) ?></td></tr>
        <?php foreach ($bs['groups']['liability'] as $r): ?><tr><td><?= e($r['name']) ?></td><td class="num"><?= e(money($r['amount'])) ?></td></tr><?php endforeach; ?>
      </tbody><tfoot><tr><th>Total</th><td class="num"><?= e(money($bs['liabilities_and_equity'])) ?></td></tr></tfoot></table>
    </div>
    <div>
      <h3>Assets</h3>
      <table class="table"><tbody>
        <?php foreach ($bs['groups']['asset'] as $r): ?><tr><td><?= e($r['name']) ?></td><td class="num"><?= e(money($r['amount'])) ?></td></tr><?php endforeach; ?>
        <?php if (!$bs['groups']['asset']): ?><tr><td class="muted">No assets recorded</td><td></td></tr><?php endif; ?>
      </tbody><tfoot><tr><th>Total</th><td class="num"><?= e(money($bs['assets'])) ?></td></tr></tfoot></table>
    </div>
  </div>
  <p><?= $bs['assets'] === $bs['liabilities_and_equity'] ? '<span class="state state-ok">Balanced</span>' : '<span class="state state-bad">Not balanced</span>' ?></p>
  <p class="hint">Built from your ledger. Negative figures mean the account has the opposite balance (for example, an overdrawn bank shows as a negative asset). Stock in hand is not included (see the note on the Profit &amp; loss page).</p>
</section>
