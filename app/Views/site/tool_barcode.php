<section class="hero hero-small no-print">
  <h1><?= e($tool['title']) ?></h1>
  <p><?= e($tool['summary']) ?> Barcodes are drawn in your browser; download them as images or print a sheet.</p>
</section>

<section class="calc-card tool-card no-print">
  <form id="bc-form" class="tool-fields" novalidate>
    <div class="field">
      <label for="bc-format">Barcode type</label>
      <select id="bc-format">
        <option value="CODE128">Code 128 (any text, most common for shipping/internal)</option>
        <option value="EAN13">EAN-13 (retail products, 12-13 digits)</option>
        <option value="EAN8">EAN-8 (small retail products, 7-8 digits)</option>
        <option value="UPC">UPC-A (11-12 digits)</option>
        <option value="CODE39">Code 39 (A-Z, 0-9)</option>
        <option value="ITF14">ITF-14 (cartons, 13-14 digits)</option>
      </select>
    </div>
    <div class="field">
      <label for="bc-values">Values (one per line, up to 100)</label>
      <textarea id="bc-values" rows="4" placeholder="e.g. 890123456789">SKU-0001</textarea>
    </div>
    <div class="field">
      <label for="bc-width">Bar width</label>
      <select id="bc-width"><option value="1">Narrow</option><option value="2" selected>Normal</option><option value="3">Wide</option></select>
    </div>
    <div class="field">
      <label for="bc-height">Height (px)</label>
      <input id="bc-height" inputmode="numeric" value="80">
    </div>
    <div class="field field-check"><label><input type="checkbox" id="bc-text" checked> Show text below barcode</label></div>
  </form>
  <p class="help">For EAN-13, enter 12 digits and the check digit is added for you. Barcode numbers printed on retail products in India must be licensed from GS1 India.</p>
  <p class="calc-error" id="bc-error" role="alert" hidden></p>
  <p><button type="button" class="site-btn js-print">Print barcodes</button></p>
</section>

<div id="bc-output" class="barcode-sheet" aria-live="polite"></div>
