<?php $labels = ['opening' => 'Opening stock', 'sale' => 'Sale', 'purchase' => 'Purchase', 'adjustment' => 'Adjustment', 'cancel' => 'Cancellation']; ?>
<div class="page-head"><h2><?= e($p['name']) ?></h2><div class="actions"><a class="btn btn-secondary" href="<?= e(url('/inventory')) ?>">Stock summary</a></div></div>
<div class="stats"><div class="stat"><span class="stat-value"><?= e(App\Services\Inventory::qty($stock) . ' ' . $p['unit']) ?></span><span class="stat-label">In stock now</span></div></div>
<div class="grid-2">
<section class="card">
  <h3>Movements</h3>
  <?php if (!$rows): ?><p class="empty">No movements yet.</p><?php else: ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Date</th><th>Type</th><th>Note</th><th class="num">In</th><th class="num">Out</th></tr></thead>
    <tbody><?php foreach ($rows as $m): ?>
      <tr><td><?= e($m['move_date']) ?></td><td><?= e($labels[$m['source_type']] ?? $m['source_type']) ?></td><td><?= e($m['note'] ?? '') ?></td>
        <td class="num"><?= App\Core\Money::isZero($m['qty_in']) ? '' : e(App\Services\Inventory::qty($m['qty_in'])) ?></td>
        <td class="num"><?= App\Core\Money::isZero($m['qty_out']) ? '' : e(App\Services\Inventory::qty($m['qty_out'])) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div><?php endif; ?>
</section>
<?php if (can('inventory.adjust')): ?>
<section class="card">
  <h3>Adjust stock</h3>
  <p class="hint">For damage, theft or a physical count difference. Sales and purchases update stock automatically when finalized.</p>
  <form method="post" action="<?= e(url('/products/' . (int) $p['id'] . '/adjust')) ?>" novalidate>
    <?= csrf_field() ?>
    <label for="direction">Direction</label>
    <select id="direction" name="direction"><option value="out">Reduce stock</option><option value="in">Increase stock</option></select>
    <label for="quantity">Quantity</label><input id="quantity" name="quantity" inputmode="decimal" required><?= field_error('quantity') ?>
    <label for="move_date">Date</label><input id="move_date" name="move_date" type="date" value="<?= e(date('Y-m-d')) ?>" required><?= field_error('move_date') ?>
    <label for="note">Reason</label><input id="note" name="note" maxlength="255" required><?= field_error('note') ?>
    <button type="submit" class="btn">Save adjustment</button>
  </form>
</section>
<?php endif; ?>
</div>
