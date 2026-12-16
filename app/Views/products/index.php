<?= App\Core\View::render('partials/biz_tabs', ['group' => 'masters'], null) ?>
<div class="page-head">
  <h2>Products &amp; services</h2>
  <?php if (can('products.create')): ?><div class="actions"><a class="btn" href="<?= e(url('/products/new')) ?>">Add item</a></div><?php endif; ?>
</div>
<section class="card">
  <form method="get" action="<?= e(url('/products')) ?>" class="filters">
    <label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Name, SKU or HSN">
    <button type="submit" class="btn btn-secondary">Search</button>
  </form>
  <?php if (!$rows): ?>
    <p class="empty">No items yet.<?php if (can('products.create')): ?> <a href="<?= e(url('/products/new')) ?>">Add your first product or service</a>.<?php endif; ?></p>
  <?php else: ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Name</th><th>SKU</th><th>HSN/SAC</th><th class="num">GST</th><th class="num">Sale price</th><th class="num">Stock</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $tracked = $r['item_type'] === 'goods' && (int) $r['track_stock'] === 1; ?>
      <tr>
        <td><?= e($r['name']) ?><?= $r['item_type'] === 'service' ? ' <span class="muted small">(service)</span>' : '' ?></td>
        <td><?= e($r['sku'] ?? '') ?></td><td><?= e($r['hsn'] ?? '') ?></td>
        <td class="num"><?= e(App\Services\Inventory::qty($r['gst_rate'])) ?>%</td>
        <td class="num"><?= e(money($r['sale_price'])) ?><?= $r['price_mode'] === 'inclusive' ? ' <span class="muted small">incl.</span>' : '' ?></td>
        <td class="num<?= $tracked && App\Core\Money::isNegative($r['stock']) ? ' neg' : '' ?>"><?= $tracked ? e(App\Services\Inventory::qty($r['stock']) . ' ' . $r['unit']) : '-' ?></td>
        <td class="inline-actions">
          <?php if (can('products.edit')): ?><a href="<?= e(url('/products/' . (int) $r['id'] . '/edit')) ?>">Edit</a><?php endif; ?>
          <?php if ($tracked && can('inventory.view')): ?><a href="<?= e(url('/products/' . (int) $r['id'] . '/stock')) ?>">Stock</a><?php endif; ?>
          <?php if (can('products.delete')): ?>
            <form method="post" action="<?= e(url('/products/' . (int) $r['id'] . '/delete')) ?>" class="inline-form js-confirm" data-confirm="Delete this item?"><?= csrf_field() ?><button type="submit" class="link-button danger">Delete</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= App\Core\View::render('partials/pagination', ['page' => $page, 'perPage' => $perPage, 'total' => $total, 'path' => '/products', 'query' => array_filter(['q' => $q])], null) ?>
  <?php endif; ?>
</section>
