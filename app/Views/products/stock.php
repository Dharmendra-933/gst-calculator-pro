<?= App\Core\View::render('partials/biz_tabs', ['group' => 'masters'], null) ?>
<div class="page-head"><h2>Stock summary</h2></div>
<div class="stats">
  <div class="stat"><span class="stat-value"><?= e(money($value)) ?></span><span class="stat-label">Stock value at purchase price</span></div>
  <div class="stat"><span class="stat-value"><?= count($rows) ?></span><span class="stat-label"><?= $low ? 'Items at or below re-order level' : 'Tracked items' ?></span></div>
</div>
<section class="card">
  <form method="get" action="<?= e(url('/inventory')) ?>" class="filters">
    <label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" maxlength="100">
    <label class="check"><input type="checkbox" name="low" value="1" <?= $low ? 'checked' : '' ?>> Only items to re-order</label>
    <button type="submit" class="btn btn-secondary">Show</button>
    <button type="button" class="btn btn-secondary js-print">Print / PDF</button>
  </form>
  <?php if (!$rows): ?><p class="empty">No stock-tracked items<?= $low ? ' below their re-order level' : '' ?>.</p><?php else: ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Item</th><th>SKU</th><th class="num">In</th><th class="num">Out</th><th class="num">In stock</th><th class="num">Re-order at</th><th class="num">Value</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td><a href="<?= e(url('/products/' . (int) $r['id'] . '/stock')) ?>"><?= e($r['name']) ?></a><?= $r['low'] ? ' <span class="state state-warn">Re-order</span>' : '' ?></td>
        <td><?= e($r['sku'] ?? '') ?></td>
        <td class="num"><?= e(App\Services\Inventory::qty($r['qty_in'])) ?></td><td class="num"><?= e(App\Services\Inventory::qty($r['qty_out'])) ?></td>
        <td class="num<?= App\Core\Money::isNegative($r['stock']) ? ' neg' : '' ?>"><strong><?= e(App\Services\Inventory::qty($r['stock']) . ' ' . $r['unit']) ?></strong></td>
        <td class="num"><?= e(App\Services\Inventory::qty($r['reorder_level'])) ?></td><td class="num"><?= e(money($r['value'])) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <p class="hint">Value = quantity in stock x the item's current purchase price. Negative stock means more was sold than recorded as bought; record the purchase bill or an adjustment.</p>
  <?php endif; ?>
</section>
