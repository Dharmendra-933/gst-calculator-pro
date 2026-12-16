<?php
$oldIn = $GLOBALS['__old_input'] ?? [];
$val = static fn (string $k, $d = '') => (string) ($oldIn[$k] ?? ($doc[$k] ?? $d));
$rows = isset($oldIn['items']) && is_array($oldIn['items']) ? array_values($oldIn['items']) : array_map(static fn ($it) => [
    'product_id' => $it['product_id'], 'description' => $it['description'], 'hsn' => $it['hsn'], 'quantity' => App\Services\Inventory::qty($it['quantity']),
    'unit' => $it['unit'], 'unit_price' => $it['unit_price'], 'price_mode' => $it['price_mode'], 'discount_pct' => App\Services\Inventory::qty($it['discount_pct']),
    'gst_rate' => App\Services\Inventory::qty($it['gst_rate']), 'cess_rate' => App\Services\Inventory::qty($it['cess_rate'])], $items);
if (!$rows) { $rows = [[]]; }
$preParty = $val('party_id', (string) ($_GET['party'] ?? ''));
$isSale = $kind === 'sale';
$pos = $val('place_of_supply', $company['state_code']);
$errs = $GLOBALS['__errors'] ?? [];
$itemErrs = array_filter($errs, static fn ($k) => str_starts_with((string) $k, 'items'), ARRAY_FILTER_USE_KEY);
$row = static function (int $i, array $r) use ($rates, $units): string {
    $g = static fn (string $k, string $d = '') => e((string) ($r[$k] ?? $d));
    $rate = (string) ($r['gst_rate'] ?? '18');
    ob_start(); ?>
    <tr>
      <td class="idx"><?= $i + 1 ?></td>
      <td><select name="items[<?= $i ?>][product_id]" class="js-product" aria-label="Product"><option value="">- Free text -</option><?php if (!empty($r['product_id'])): ?><option value="<?= (int) $r['product_id'] ?>" selected>Item #<?= (int) $r['product_id'] ?></option><?php endif; ?></select>
        <input name="items[<?= $i ?>][description]" value="<?= $g('description') ?>" maxlength="200" class="w-desc" aria-label="Description" placeholder="Description"></td>
      <td><input name="items[<?= $i ?>][hsn]" value="<?= $g('hsn') ?>" maxlength="8" class="w-sm" aria-label="HSN or SAC" inputmode="numeric"></td>
      <td><input name="items[<?= $i ?>][quantity]" value="<?= $g('quantity', '1') ?>" class="w-sm" aria-label="Quantity" inputmode="decimal">
        <select name="items[<?= $i ?>][unit]" aria-label="Unit"><?php foreach ($units as $u): ?><option <?= ($r['unit'] ?? 'NOS') === $u ? 'selected' : '' ?>><?= e($u) ?></option><?php endforeach; ?></select></td>
      <td><input name="items[<?= $i ?>][unit_price]" value="<?= $g('unit_price') ?>" class="w-md" aria-label="Unit price" inputmode="decimal">
        <select name="items[<?= $i ?>][price_mode]" aria-label="Price includes GST?"><option value="exclusive">Excl. GST</option><option value="inclusive" <?= ($r['price_mode'] ?? '') === 'inclusive' ? 'selected' : '' ?>>Incl. GST</option></select></td>
      <td><input name="items[<?= $i ?>][discount_pct]" value="<?= $g('discount_pct', '0') ?>" class="w-sm" aria-label="Discount percent" inputmode="decimal"></td>
      <td><select name="items[<?= $i ?>][gst_rate]" aria-label="GST rate"><?php foreach ($rates as $rt): ?><option value="<?= e($rt['rate']) ?>" <?= $rate === $rt['rate'] ? 'selected' : '' ?>><?= e($rt['rate']) ?>%</option><?php endforeach; ?></select>
        <input name="items[<?= $i ?>][cess_rate]" value="<?= $g('cess_rate', '0') ?>" class="w-sm" aria-label="Cess percent" inputmode="decimal" title="Cess %"></td>
      <td class="num" data-line="taxable_value">-</td><td class="num" data-line="total_tax">-</td><td class="num" data-line="total">-</td>
      <td><button type="button" class="link-button js-remove">Remove</button></td>
    </tr>
    <?php return (string) ob_get_clean();
};
?>
<div class="page-head"><h2><?= e($title) ?></h2></div>
<form method="post" action="<?= e(url($doc ? $base . '/' . (int) $doc['id'] : $base)) ?>" id="inv-form" data-company-state="<?= e($company['state_code']) ?>" data-kind="<?= e($kind) ?>" data-ut-codes="<?= e(implode(',', array_filter(array_keys($states), static fn ($c) => App\Services\IndianStates::isUnionTerritoryWithoutLegislature((string) $c)))) ?>" novalidate>
<?= csrf_field() ?>
<section class="card form-section">
  <h3 class="section-title"><span>1</span><?= $isSale ? 'Customer &amp; invoice details' : 'Supplier &amp; bill details' ?></h3>
  <div class="grid-3">
    <div><label for="party_id"><?= $isSale ? 'Customer' : 'Supplier' ?></label>
      <select id="party_id" name="party_id">
        <option value=""><?= $isSale ? '- Cash / walk-in customer -' : '- Choose supplier -' ?></option>
        <?php foreach ($parties as $p): ?><option value="<?= (int) $p['id'] ?>" data-state="<?= e($p['state_code']) ?>" data-gstin="<?= e((string) $p['gstin']) ?>" <?= $preParty === (string) $p['id'] ? 'selected' : '' ?>><?= e($p['name'] . ($p['gstin'] ? ' (' . $p['gstin'] . ')' : '')) ?></option><?php endforeach; ?>
      </select><?= field_error('party_id') ?>
      <p class="hint"><a href="<?= e(url($isSale ? '/customers/new' : '/suppliers/new')) ?>">Add a new <?= $isSale ? 'customer' : 'supplier' ?></a></p></div>
    <?php if ($isSale): ?>
    <div><label for="customer_name">Customer name (walk-in only)</label><input id="customer_name" name="customer_name" value="<?= e($val('customer_name', $doc && !$doc['party_id'] ? $doc['party_name'] : '')) ?>" maxlength="190" placeholder="Cash customer"></div>
    <?php else: ?>
    <div><label for="doc_no">Supplier bill number</label><input id="doc_no" name="doc_no" value="<?= e($val('doc_no')) ?>" maxlength="16" required><?= field_error('doc_no') ?></div>
    <?php endif; ?>
    <div><label for="place_of_supply">Place of supply</label>
      <select id="place_of_supply" name="place_of_supply"><?php foreach ($states as $code => $name): ?><option value="<?= e($code) ?>" <?= $pos === (string) $code ? 'selected' : '' ?>><?= e($code . ' - ' . $name) ?></option><?php endforeach; ?></select><?= field_error('place_of_supply') ?></div>
    <div><label for="invoice_date"><?= $isSale ? 'Invoice date' : 'Bill date' ?></label><input id="invoice_date" name="invoice_date" type="date" value="<?= e($val('invoice_date', date('Y-m-d'))) ?>" required><?= field_error('invoice_date') ?></div>
    <div><label for="due_date">Due date</label><input id="due_date" name="due_date" type="date" value="<?= e($val('due_date')) ?>"><?= field_error('due_date') ?></div>
    <div>
      <label class="check"><input type="checkbox" id="sez_or_export" name="sez_or_export" value="1" <?= $val('sez_or_export') === '1' ? 'checked' : '' ?>> SEZ / export (IGST)</label>
      <label class="check"><input type="checkbox" id="round_off" name="round_off" value="1" <?= ($oldIn ? !empty($oldIn['round_off']) : (!$doc || str_ends_with((string) $doc['grand_total'], '.00'))) ? 'checked' : '' ?>> Round off to nearest rupee</label>
      <?php if (!$isSale): ?><label class="check"><input type="checkbox" name="itc_eligible" value="1" <?= $val('itc_eligible', '1') === '1' ? 'checked' : '' ?>> Input tax credit can be claimed</label><?php endif; ?>
    </div>
  </div>
  <p id="supply-info" class="muted" aria-live="polite"></p>
</section>

<section class="card form-section">
  <h3 class="section-title"><span>2</span>Items</h3>
  <?php if ($itemErrs || isset($errs['items'])): ?><div class="alert alert-error"><span><?= e(implode(' ', $itemErrs)) ?></span></div><?php endif; ?>
  <div class="table-scroll">
  <table class="table items items-form" id="items-table">
    <thead><tr><th>#</th><th>Item</th><th>HSN/SAC</th><th>Qty / unit</th><th>Price</th><th>Disc %</th><th>GST / cess %</th><th class="num">Taxable</th><th class="num">Tax</th><th class="num">Total</th><th><span class="visually-hidden">Remove</span></th></tr></thead>
    <tbody><?php foreach ($rows as $i => $r): echo $row($i, is_array($r) ? $r : []); endforeach; ?></tbody>
  </table>
  </div>
  <template id="item-row"><?= $row(999, []) ?></template>
  <p><button type="button" class="btn btn-secondary btn-add" id="add-item">+ Add line</button></p>
  <p class="field-error" id="inv-error" hidden></p>
</section>

<div class="grid-2">
  <section class="card">
    <label for="notes">Notes / terms (printed on the document)</label>
    <textarea id="notes" name="notes" rows="4" maxlength="1000"><?= e($val('notes')) ?></textarea>
  </section>
  <section class="card totals-card" aria-live="polite">
    <h3>Totals (preview)</h3>
    <table class="table result"><tbody>
      <tr><th>Taxable value</th><td class="num" data-total="taxable_value">-</td></tr>
      <tr><th>CGST</th><td class="num" data-total="cgst">-</td></tr>
      <tr><th><span class="js-state-label">SGST</span></th><td class="num" data-total="sgst">-</td></tr>
      <tr><th>IGST</th><td class="num" data-total="igst">-</td></tr>
      <tr><th>Cess</th><td class="num" data-total="cess">-</td></tr>
      <tr><th>Round off</th><td class="num" data-total="round_off">-</td></tr>
      <tr class="total"><th>Grand total</th><td class="num" data-total="grand_total">-</td></tr>
    </tbody></table>
    <p class="hint">The server recalculates every figure when you save.</p>
  </section>
</div>
<div class="inline-actions form-actions">
  <button type="submit" name="action" value="draft" class="btn btn-secondary">Save as draft</button>
  <button type="submit" name="action" value="finalize" class="btn js-finalize">Save &amp; finalize</button>
  <a class="btn btn-secondary" href="<?= e(url($doc ? $base . '/' . (int) $doc['id'] : $base)) ?>">Cancel</a>
</div>
<p class="hint">A draft can be changed or deleted. Finalizing <?= $isSale ? 'gives the invoice its number, ' : '' ?>locks it, posts it to the accounts and updates stock; after that it can only be cancelled.</p>
</form>
