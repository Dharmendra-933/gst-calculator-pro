<?= App\Core\View::render('partials/biz_tabs', ['group' => 'accounts'], null) ?>
<?php use App\Core\Money;
$months = [];
foreach ($monthly as $m) { $months[$m['ym']][$m['kind']] = $m; }
$sales = Money::sum(array_map(static fn ($m) => $m['sale']['total'] ?? '0', $months));
$purch = Money::sum(array_map(static fn ($m) => $m['purchase']['total'] ?? '0', $months));
$recv = Money::sum(array_map(static fn ($p) => Money::isNegative($p['balance']) ? '0' : $p['balance'], $parties));
$pay = Money::sum(array_map(static fn ($p) => Money::isNegative($p['balance']) ? Money::mul($p['balance'], '-1') : '0', $parties)); ?>
<div class="page-head"><h2>Business overview</h2></div>
<div class="stats">
  <div class="stat"><span class="stat-value"><?= e(money($sales)) ?></span><span class="stat-label">Sales (incl. GST)</span></div>
  <div class="stat"><span class="stat-value"><?= e(money($purch)) ?></span><span class="stat-label">Purchases (incl. GST)</span></div>
  <div class="stat"><span class="stat-value"><?= e(money($recv)) ?></span><span class="stat-label">Receivable now</span></div>
  <div class="stat"><span class="stat-value"><?= e(money($pay)) ?></span><span class="stat-label">Payable now</span></div>
</div>
<section class="card">
  <h3>Month by month</h3>
  <?= App\Core\View::render('partials/range', ['path' => '/reports', 'from' => $from, 'to' => $to, 'printable' => true], null) ?>
  <?php if (!$months): ?><p class="empty">No finalized invoices or bills in this period.</p><?php else: ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Month</th><th class="num">Invoices</th><th class="num">Sales taxable</th><th class="num">GST on sales</th><th class="num">Bills</th><th class="num">Purchases taxable</th><th class="num">GST on purchases</th></tr></thead>
    <tbody><?php foreach ($months as $ym => $m): $s = $m['sale'] ?? null; $p = $m['purchase'] ?? null; ?>
      <tr><td><?= e(date('M Y', strtotime($ym . '-01'))) ?></td><td class="num"><?= (int) ($s['docs'] ?? 0) ?></td><td class="num"><?= e(money($s['taxable'] ?? '0')) ?></td><td class="num"><?= e(money($s['tax'] ?? '0')) ?></td>
        <td class="num"><?= (int) ($p['docs'] ?? 0) ?></td><td class="num"><?= e(money($p['taxable'] ?? '0')) ?></td><td class="num"><?= e(money($p['tax'] ?? '0')) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div><?php endif; ?>
</section>
<section class="card">
  <h3>Outstanding balances</h3>
  <?php if (!$parties): ?><p class="empty">No outstanding customer or supplier balances.</p><?php else: ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Party</th><th class="num">Receivable</th><th class="num">Payable</th></tr></thead>
    <tbody><?php foreach ($parties as $p): $neg = Money::isNegative($p['balance']); $base = $p['party_type'] === 'supplier' ? '/suppliers/' : '/customers/'; ?>
      <tr><td><a href="<?= e(url($base . (int) $p['id'])) ?>"><?= e($p['name']) ?></a></td><td class="num"><?= $neg ? '' : e(money($p['balance'])) ?></td><td class="num"><?= $neg ? e(money(Money::mul($p['balance'], '-1'))) : '' ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div><?php endif; ?>
</section>
