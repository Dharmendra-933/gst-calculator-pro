<h2>Advanced GST Calculator (multi-item)</h2>
<form id="adv-form" novalidate>
<section class="card">
  <div class="grid-3">
    <div>
      <label for="supplier_state">Supplier state</label>
      <select id="supplier_state" name="supplier_state">
        <?php foreach ($states as $code => $name): ?>
          <option value="<?= e($code) ?>" <?= (string) $code === $companyState ? 'selected' : '' ?>><?= e($code . ' - ' . $name) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="place_of_supply">Place of supply</label>
      <select id="place_of_supply" name="place_of_supply">
        <?php foreach ($states as $code => $name): ?>
          <option value="<?= e($code) ?>" <?= (string) $code === $companyState ? 'selected' : '' ?>><?= e($code . ' - ' . $name) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="check"><input type="checkbox" id="sez_or_export" name="sez_or_export" value="1"> SEZ / export (IGST)</label>
      <label class="check"><input type="checkbox" id="round_off" name="round_off" value="1" checked> Round off total to nearest rupee</label>
    </div>
  </div>
  <p id="supply-info" class="muted" aria-live="polite"></p>
</section>

<section class="card">
  <div class="table-scroll">
  <table class="table items" id="items-table">
    <thead>
      <tr><th>#</th><th>Description</th><th>HSN/SAC</th><th>Qty</th><th>Unit price</th><th>Price</th><th>Disc. %</th><th>GST %</th><th>Cess %</th><th class="num">Taxable</th><th class="num">Tax</th><th class="num">Total</th><th><span class="visually-hidden">Remove</span></th></tr>
    </thead>
    <tbody></tbody>
  </table>
  </div>
  <template id="item-row">
    <tr>
      <td class="idx"></td>
      <td><input name="description" maxlength="200" aria-label="Description"></td>
      <td><input name="hsn" maxlength="8" class="w-sm" aria-label="HSN or SAC code"></td>
      <td><input name="quantity" value="1" inputmode="decimal" class="w-sm" aria-label="Quantity"></td>
      <td><input name="amount" inputmode="decimal" class="w-md" aria-label="Unit price"></td>
      <td><select name="price_mode" aria-label="Price mode"><option value="exclusive">Excl. GST</option><option value="inclusive">Incl. GST</option></select></td>
      <td><input name="discount_value" value="0" inputmode="decimal" class="w-sm" aria-label="Discount percent"></td>
      <td><select name="rate" aria-label="GST rate">
        <?php foreach ($rates as $r): ?><option value="<?= e($r['rate']) ?>" <?= $r['rate'] === '18' ? 'selected' : '' ?>><?= e($r['rate']) ?>%<?= $r['is_legacy'] ? ' (legacy)' : '' ?></option><?php endforeach; ?>
      </select></td>
      <td><input name="cess_rate" value="0" inputmode="decimal" class="w-sm" aria-label="Cess percent"></td>
      <td class="num" data-line="taxable_value">-</td>
      <td class="num" data-line="total_tax">-</td>
      <td class="num" data-line="total">-</td>
      <td><button type="button" class="link-button js-remove">Remove</button></td>
    </tr>
  </template>
  <p><button type="button" class="btn btn-secondary btn-add" id="add-item">+ Add line</button></p>
  <p class="field-error" id="adv-error" hidden></p>
</section>
</form>

<div class="grid-2">
<section class="card">
  <h3>Rate-wise summary</h3>
  <div class="table-scroll">
  <table class="table" id="rate-summary">
    <thead><tr><th>GST %</th><th class="num">Taxable</th><th class="num">CGST</th><th class="num"><span class="js-state-label">SGST</span></th><th class="num">IGST</th><th class="num">Cess</th></tr></thead>
    <tbody></tbody>
  </table>
  </div>
</section>
<section class="card" aria-live="polite">
  <h3>Totals</h3>
  <table class="table result">
    <tbody>
      <tr><th>Gross</th><td class="num" data-total="gross_amount">-</td></tr>
      <tr><th>Discount</th><td class="num" data-total="discount">-</td></tr>
      <tr><th>Taxable value</th><td class="num" data-total="taxable_value">-</td></tr>
      <tr><th>CGST</th><td class="num" data-total="cgst">-</td></tr>
      <tr><th><span class="js-state-label">SGST</span></th><td class="num" data-total="sgst">-</td></tr>
      <tr><th>IGST</th><td class="num" data-total="igst">-</td></tr>
      <tr><th>Cess</th><td class="num" data-total="cess">-</td></tr>
      <tr><th>Round off</th><td class="num" data-total="round_off">-</td></tr>
      <tr class="total"><th>Grand total</th><td class="num" data-total="grand_total">-</td></tr>
    </tbody>
  </table>
  <p id="amount-words" class="muted"></p>
  <?php if (can('calculator.history')): ?>
  <form id="adv-save-form" class="inline-form" novalidate>
    <label for="adv_title" class="visually-hidden">Title</label>
    <input id="adv_title" maxlength="190" placeholder="Title (optional)">
    <button type="submit" class="btn" id="adv-save-btn" disabled>Save to history</button>
  </form>
  <?php endif; ?>
  <p id="adv-save-status" class="muted small" role="status"></p>
</section>
</div>
