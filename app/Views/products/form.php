<?php $v = static fn (string $k, string $d = '') => old($k, isset($p[$k]) ? (string) $p[$k] : $d);
$rateNow = old('gst_rate', $p ? App\Services\Inventory::qty($p['gst_rate']) : '18'); ?>
<div class="page-head"><h2><?= e($p ? 'Edit ' . $p['name'] : 'New product or service') ?></h2></div>
<section class="card">
  <form method="post" action="<?= e(url($p ? '/products/' . (int) $p['id'] : '/products')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="grid-3">
      <div><label for="item_type">Type</label>
        <select id="item_type" name="item_type"><option value="goods" <?= $v('item_type', 'goods') === 'goods' ? 'selected' : '' ?>>Goods</option><option value="service" <?= $v('item_type') === 'service' ? 'selected' : '' ?>>Service</option></select></div>
      <div><label for="name">Name</label><input id="name" name="name" value="<?= $v('name') ?>" required maxlength="190"><?= field_error('name') ?></div>
      <div><label for="sku">SKU / item code</label><input id="sku" name="sku" value="<?= $v('sku') ?>" maxlength="60"><?= field_error('sku') ?></div>
      <div><label for="hsn">HSN / SAC code</label><input id="hsn" name="hsn" value="<?= $v('hsn') ?>" maxlength="8" inputmode="numeric"><?= field_error('hsn') ?></div>
      <div><label for="unit">Unit (UQC)</label>
        <select id="unit" name="unit"><?php foreach ($units as $u): ?><option <?= $v('unit', 'NOS') === $u ? 'selected' : '' ?>><?= e($u) ?></option><?php endforeach; ?></select></div>
      <div><label for="gst_rate">GST rate</label>
        <select id="gst_rate" name="gst_rate"><?php foreach ($rates as $r): ?><option value="<?= e($r['rate']) ?>" <?= $rateNow === $r['rate'] ? 'selected' : '' ?>><?= e($r['rate']) ?>%<?= $r['is_legacy'] ? ' (legacy)' : '' ?></option><?php endforeach; ?></select><?= field_error('gst_rate') ?></div>
      <div><label for="sale_price">Sale price (Rs)</label><input id="sale_price" name="sale_price" value="<?= $v('sale_price', '0') ?>" inputmode="decimal"><?= field_error('sale_price') ?></div>
      <div><label for="purchase_price">Purchase price (Rs)</label><input id="purchase_price" name="purchase_price" value="<?= $v('purchase_price', '0') ?>" inputmode="decimal"><?= field_error('purchase_price') ?></div>
      <div><label for="price_mode">Prices are</label>
        <select id="price_mode" name="price_mode"><option value="exclusive" <?= $v('price_mode', 'exclusive') === 'exclusive' ? 'selected' : '' ?>>Excluding GST</option><option value="inclusive" <?= $v('price_mode') === 'inclusive' ? 'selected' : '' ?>>Including GST</option></select></div>
      <div><label for="cess_rate">Cess % (if any)</label><input id="cess_rate" name="cess_rate" value="<?= $v('cess_rate', '0') ?>" inputmode="decimal"><?= field_error('cess_rate') ?></div>
      <div><label for="reorder_level">Re-order level</label><input id="reorder_level" name="reorder_level" value="<?= $v('reorder_level', '0') ?>" inputmode="decimal"><?= field_error('reorder_level') ?></div>
      <?php if (!$p): ?><div><label for="opening_stock">Opening stock</label><input id="opening_stock" name="opening_stock" value="<?= old('opening_stock', '0') ?>" inputmode="decimal"><?= field_error('opening_stock') ?></div><?php endif; ?>
    </div>
    <label class="check"><input type="checkbox" name="track_stock" value="1" <?= ($p ? (int) $p['track_stock'] === 1 : true) ? 'checked' : '' ?>> Track stock for this item (goods only)</label>
    <p class="hint">Confirm the HSN/SAC code and GST rate against the current CBIC rate notifications. Changing them here does not change documents already finalized.</p>
    <button type="submit" class="btn">Save</button>
    <a class="btn btn-secondary" href="<?= e(url('/products')) ?>">Cancel</a>
  </form>
</section>
