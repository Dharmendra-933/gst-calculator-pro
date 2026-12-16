<h2>GST Calculator</h2>
<div class="grid-2 calc">
<section class="card">
  <form id="gst-form" novalidate>
    <label for="amount">Amount (&#8377;)</label>
    <input id="amount" name="amount" inputmode="decimal" autocomplete="off" required placeholder="e.g. 1000">
    <p class="field-error" data-error="amount" hidden></p>

    <label for="rate">GST rate</label>
    <select id="rate" name="rate">
      <?php foreach ($rates as $r): ?>
        <option value="<?= e($r['rate']) ?>" <?= $r['rate'] === '18' ? 'selected' : '' ?>><?= e($r['label']) ?></option>
      <?php endforeach; ?>
      <option value="custom">Custom rate...</option>
    </select>
    <div id="custom-rate-wrap" hidden>
      <label for="custom_rate">Custom GST rate (%)</label>
      <input id="custom_rate" inputmode="decimal" autocomplete="off">
    </div>
    <p class="field-error" data-error="rate" hidden></p>

    <fieldset class="inline">
      <legend>Amount is</legend>
      <label class="check"><input type="radio" name="price_mode" value="exclusive" checked> Excluding GST (add GST)</label>
      <label class="check"><input type="radio" name="price_mode" value="inclusive"> Including GST (remove GST)</label>
    </fieldset>
    <fieldset class="inline">
      <legend>Supply</legend>
      <label class="check"><input type="radio" name="supply_type" value="intra" checked> Within state (CGST + SGST)</label>
      <label class="check"><input type="radio" name="supply_type" value="inter"> Inter-state (IGST)</label>
    </fieldset>
    <label class="check"><input type="checkbox" name="ut" value="1"> Union Territory without legislature (UTGST instead of SGST)</label>

    <details>
      <summary>Quantity, discount and cess</summary>
      <div class="grid-2">
        <div><label for="quantity">Quantity</label><input id="quantity" name="quantity" inputmode="decimal" value="1"><p class="field-error" data-error="quantity" hidden></p></div>
        <div><label for="cess_rate">Cess (%)</label><input id="cess_rate" name="cess_rate" inputmode="decimal" value="0"><p class="field-error" data-error="cess_rate" hidden></p></div>
      </div>
      <div class="grid-2">
        <div><label for="discount_type">Discount</label>
          <select id="discount_type" name="discount_type"><option value="none">None</option><option value="percent">Percent</option><option value="amount">Amount</option></select></div>
        <div><label for="discount_value">Discount value</label><input id="discount_value" name="discount_value" inputmode="decimal" value="0"><p class="field-error" data-error="discount_value" hidden></p></div>
      </div>
      <label for="cess_per_unit">Specific cess per unit (&#8377;)</label>
      <input id="cess_per_unit" name="cess_per_unit" inputmode="decimal" value="0">
    </details>
    <p class="muted small">Results are calculated on the server as you type.</p>
  </form>
</section>

<section class="card" aria-live="polite">
  <h3>Result</h3>
  <table class="table result" id="result-table">
    <tbody>
      <tr><th>Gross amount</th><td class="num" data-out="gross_amount">-</td></tr>
      <tr><th>Discount</th><td class="num" data-out="discount">-</td></tr>
      <tr><th>Taxable value</th><td class="num" data-out="taxable_value">-</td></tr>
      <tr data-row="intra"><th>CGST <span data-out="cgst_rate"></span>%</th><td class="num" data-out="cgst">-</td></tr>
      <tr data-row="intra"><th><span data-out="state_tax_label">SGST</span> <span data-out="sgst_rate"></span>%</th><td class="num" data-out="sgst">-</td></tr>
      <tr data-row="inter" hidden><th>IGST <span data-out="igst_rate"></span>%</th><td class="num" data-out="igst">-</td></tr>
      <tr><th>Cess</th><td class="num" data-out="cess">-</td></tr>
      <tr><th>Total GST + cess</th><td class="num" data-out="total_tax">-</td></tr>
      <tr class="total"><th>Total amount</th><td class="num" data-out="total">-</td></tr>
    </tbody>
  </table>
  <?php if (can('calculator.history')): ?>
  <form id="save-form" class="inline-form" novalidate>
    <label for="save_title" class="visually-hidden">Title</label>
    <input id="save_title" maxlength="190" placeholder="Title (optional)">
    <button type="submit" class="btn" id="save-btn" disabled>Save to history</button>
  </form>
  <?php endif; ?>
  <p id="save-status" class="muted small" role="status"></p>
</section>
</div>

<section class="card">
  <h3>Reverse calculation: taxable value from GST amount</h3>
  <form id="reverse-form" class="grid-3" novalidate>
    <div><label for="rev_gst">GST amount (&#8377;)</label><input id="rev_gst" name="gst_amount" inputmode="decimal"></div>
    <div><label for="rev_rate">GST rate (%)</label><input id="rev_rate" name="rate" inputmode="decimal" value="18"></div>
    <div><button type="submit" class="btn">Calculate</button></div>
  </form>
  <p class="field-error" id="reverse-error" hidden></p>
  <p id="reverse-out" aria-live="polite"></p>
</section>
