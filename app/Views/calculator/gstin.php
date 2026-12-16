<h2>GSTIN Validator</h2>
<section class="card narrow">
  <form id="gstin-form" novalidate>
    <label for="gstin">GSTIN</label>
    <input id="gstin" name="gstin" maxlength="15" class="upper" autocomplete="off" required>
    <button type="submit" class="btn">Validate</button>
  </form>
  <div id="gstin-out" aria-live="polite"></div>
  <p class="muted small">This check is done offline: it confirms the format, state code and checksum only.
    To confirm that a GSTIN is registered and active, use the official
    <a href="https://services.gst.gov.in/services/searchtp" target="_blank" rel="noopener noreferrer">GST portal taxpayer search</a>.</p>
</section>
