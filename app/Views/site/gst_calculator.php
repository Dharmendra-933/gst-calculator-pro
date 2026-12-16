<section class="hero">
  <svg class="hero-deco hero-deco-left" viewBox="0 0 64 64" aria-hidden="true"><rect x="10" y="6" width="44" height="52" rx="6"/><rect x="17" y="13" width="30" height="10" rx="2"/><circle cx="22" cy="32" r="3"/><circle cx="32" cy="32" r="3"/><circle cx="42" cy="32" r="3"/><circle cx="22" cy="44" r="3"/><circle cx="32" cy="44" r="3"/><circle cx="42" cy="44" r="3"/></svg>
  <svg class="hero-deco hero-deco-right" viewBox="0 0 64 64" aria-hidden="true"><line x1="14" y1="54" x2="50" y2="10"/><circle cx="18" cy="16" r="7"/><circle cx="46" cy="48" r="7"/></svg>
  <h1>Free GST Calculator</h1>
  <p>Add GST to a price or take it out of a GST-inclusive price in seconds. Free, with no sign-up, built for Indian businesses.</p>
</section>

<section class="calc-card" aria-labelledby="calc-title">
  <h2 id="calc-title" class="visually-hidden">GST calculator</h2>
  <form id="site-calc" class="calc-fields" novalidate>
    <div class="field">
      <label for="sc-amount">Amount (&#8377;)</label>
      <input id="sc-amount" inputmode="decimal" autocomplete="off" placeholder="Enter amount">
    </div>
    <div class="field">
      <label for="sc-rate">GST %</label>
      <select id="sc-rate">
        <?php foreach ($rates as $r): ?>
          <option value="<?= e($r['rate']) ?>" <?= $r['rate'] === '18' ? 'selected' : '' ?>><?= e($r['rate']) ?>%</option>
        <?php endforeach; ?>
        <?php if ($legacyRates): ?>
          <optgroup label="Old slabs (before 22 Sep 2025)">
            <?php foreach ($legacyRates as $r): ?><option value="<?= e($r['rate']) ?>"><?= e($r['rate']) ?>%</option><?php endforeach; ?>
          </optgroup>
        <?php endif; ?>
        <option value="custom">Other rate...</option>
      </select>
      <input id="sc-custom-rate" class="custom-rate" inputmode="decimal" placeholder="Enter GST %" aria-label="Custom GST rate" hidden>
    </div>
    <div class="field">
      <label for="sc-mode">Tax</label>
      <select id="sc-mode">
        <option value="exclusive">Exclusive (add GST)</option>
        <option value="inclusive">Inclusive (remove GST)</option>
      </select>
    </div>
  </form>
  <p class="calc-error" id="sc-error" role="alert" hidden></p>

  <div class="calc-result" aria-live="polite">
    <div class="res"><span class="res-value" id="sc-actual">&#8377;0</span><span class="res-label res-actual">Actual Amount</span></div>
    <span class="res-op" aria-hidden="true">+</span>
    <div class="res"><span class="res-value" id="sc-gst">&#8377;0</span><span class="res-label res-gst">GST Amount</span></div>
    <span class="res-op" aria-hidden="true">=</span>
    <div class="res"><span class="res-value" id="sc-total">&#8377;0</span><span class="res-label res-total">Total Amount</span></div>
  </div>
  <div class="calc-split" id="sc-split" hidden>
    <div><strong>Within the same state</strong><span id="sc-intra"></span></div>
    <div><strong>Between two states</strong><span id="sc-inter"></span></div>
  </div>
</section>

<div class="site-content">
  <section>
    <h2>What is GST?</h2>
    <p>The Goods and Services Tax (GST) is India's single indirect tax on the supply of goods and services. It came into force on 1 July 2017 and replaced many separate central and state taxes, such as central excise, service tax and state VAT. GST is collected at each stage of the supply chain, and registered businesses can claim credit for the GST they paid on their purchases (input tax credit).</p>
  </section>

  <section class="steps-box">
    <h2>How to use this GST calculator</h2>
    <p>Fill in three fields. The result updates as you type.</p>
    <ol class="steps">
      <li><span class="step-no">1</span><p>Type the price of the goods or service in <strong>Amount</strong>.</p></li>
      <li><span class="step-no">2</span><p>Choose the GST rate that applies to the item in <strong>GST %</strong>. Use "Other rate" for any special rate.</p></li>
      <li><span class="step-no">3</span><p>In <strong>Tax</strong>, say whether the amount already includes GST.</p></li>
      <li class="step-note"><span class="step-dot"></span><p><strong>Exclusive:</strong> GST is added on top of your amount, and you see the final price the customer pays.</p></li>
      <li class="step-note"><span class="step-dot"></span><p><strong>Inclusive:</strong> GST is taken out of your amount, and you see the original price before tax.</p></li>
    </ol>
  </section>

  <section>
    <h2>GST formula</h2>
    <div class="formula-grid">
      <div class="formula">
        <h3>Adding GST (exclusive price)</h3>
        <p><code>GST = Amount &times; Rate &divide; 100</code></p>
        <p><code>Total = Amount + GST</code></p>
        <p class="eg">Example: &#8377;1,000 at 18% &rarr; GST &#8377;180, total &#8377;1,180</p>
      </div>
      <div class="formula">
        <h3>Removing GST (inclusive price)</h3>
        <p><code>Actual = Amount &times; 100 &divide; (100 + Rate)</code></p>
        <p><code>GST = Amount &minus; Actual</code></p>
        <p class="eg">Example: &#8377;1,180 at 18% &rarr; actual &#8377;1,000, GST &#8377;180</p>
      </div>
    </div>
  </section>

  <section>
    <h2>GST rates in India</h2>
    <p>From 22 September 2025 most goods and services fall under two main rates, <strong>5%</strong> and <strong>18%</strong>. Specified luxury and sin goods are taxed at <strong>40%</strong>, and many essential items are <strong>exempt (0%)</strong>. A few special rates still apply: 3% for gold, silver and jewellery, 0.25% for rough precious stones, and 1.5% for cut and polished diamonds. The old 12% and 28% slabs no longer apply as general slabs, but they are still in the calculator for working out older invoices.</p>
    <p class="note">The rate for a product depends on its HSN code (or SAC code for services). Always confirm the current rate from official CBIC notifications before you invoice.</p>
  </section>

  <section>
    <h2>Types of GST</h2>
    <div class="types-grid">
      <article class="type-card"><h3>CGST</h3><p><strong>Central GST</strong> is charged on a sale within the same state and goes to the central government. It is always charged together with SGST or UTGST, each at half of the total GST rate.</p></article>
      <article class="type-card"><h3>SGST</h3><p><strong>State GST</strong> is charged on a sale within the same state and goes to that state's government. At 18% GST, for example, the bill shows 9% CGST and 9% SGST.</p></article>
      <article class="type-card"><h3>IGST</h3><p><strong>Integrated GST</strong> is charged at the full rate when goods or services go from one state to another, and on imports. The centre collects it and shares it with the destination state.</p></article>
      <article class="type-card"><h3>UTGST</h3><p><strong>Union Territory GST</strong> replaces SGST in union territories that have no legislature: Chandigarh, Ladakh, Lakshadweep, Andaman and Nicobar Islands, and Dadra and Nagar Haveli and Daman and Diu. It is charged together with CGST.</p></article>
    </div>
  </section>

  <section id="reverse" class="tool-box">
    <h2>Reverse GST calculator</h2>
    <p>Know only the GST amount? Find the taxable value and the total.</p>
    <form id="site-reverse" class="calc-fields two" novalidate>
      <div class="field"><label for="rv-gst">GST amount (&#8377;)</label><input id="rv-gst" inputmode="decimal" autocomplete="off" placeholder="e.g. 180"></div>
      <div class="field"><label for="rv-rate">GST %</label><input id="rv-rate" inputmode="decimal" value="18"></div>
      <div class="field field-btn"><button type="submit" class="site-btn">Calculate</button></div>
    </form>
    <p class="calc-error" id="rv-error" role="alert" hidden></p>
    <p class="tool-out" id="rv-out" aria-live="polite"></p>
  </section>

  <section id="gstin" class="tool-box">
    <h2>GSTIN format checker</h2>
    <p>Checks the 15-character structure, the state code and the check digit of a GSTIN.</p>
    <form id="site-gstin" class="calc-fields two" novalidate>
      <div class="field"><label for="gs-in">GSTIN</label><input id="gs-in" class="upper" maxlength="15" autocomplete="off" placeholder="e.g. 27AAPFU0939F1ZV"></div>
      <div class="field field-btn"><button type="submit" class="site-btn">Check</button></div>
    </form>
    <div class="tool-out" id="gs-out" aria-live="polite"></div>
    <p class="note">This check does not confirm that the business is registered. To confirm that, use the official <a href="https://services.gst.gov.in/services/searchtp" target="_blank" rel="noopener noreferrer">GST portal taxpayer search</a>.</p>
  </section>

  <section class="cta-box">
    <h2>Need more than a calculator?</h2>
    <p>With a free account you get multi-item GST bills with CGST/SGST/IGST summaries, place-of-supply detection, saved calculation history and CSV export. Billing and accounting are on the way.</p>
    <?php if (!empty($loggedIn)): ?>
      <a class="site-btn site-btn-lg site-btn-light" href="<?= e(url('/dashboard')) ?>">Open dashboard</a>
    <?php else: ?>
      <?php if (registration_open()): ?><a class="site-btn site-btn-lg site-btn-light" href="<?= e(url('/register')) ?>">Create free account</a><?php endif; ?>
      <a class="site-btn site-btn-lg site-btn-outline-light" href="<?= e(url('/login')) ?>">Log in</a>
    <?php endif; ?>
  </section>
</div>
