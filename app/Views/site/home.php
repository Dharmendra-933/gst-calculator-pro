<?php
/** Landing page for visitors. Only features that exist today are marked "Live". */
$icon = static function (string $name): string {
    $paths = [
        'calc' => '<rect x="5" y="3" width="14" height="18" rx="2.5"/><path d="M8 7h8M8.5 11h.01M12 11h.01M15.5 11h.01M8.5 14.5h.01M12 14.5h.01M15.5 14.5h.01M8.5 18h.01M12 18h3.5"/>',
        'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
        'shield' => '<path d="M12 3 4.5 6v5.5c0 4.5 3.2 8.4 7.5 9.5 4.3-1.1 7.5-5 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
        'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
        'box' => '<path d="m21 8-9-5-9 5 9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8M12 13v8"/>',
        'book' => '<path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H20v15H5.5A1.5 1.5 0 0 0 4 19.5v-15Z"/><path d="M4 19.5A1.5 1.5 0 0 0 5.5 21H20M8 7h8M8 11h6"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 6-6"/>',
        'lock' => '<rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7a4 4 0 0 1 8 0v3.5"/>',
        'zap' => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/>',
        'india' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
    ];
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
};
$features = [
    ['calc', 'GST calculator', 'Add or remove GST at any rate and see the CGST, SGST, UTGST and IGST split straight away.', true],
    ['layers', 'Multi-item GST bills', 'Line items with discounts and cess, place-of-supply detection and a tax summary per rate.', true],
    ['shield', 'GSTIN validation', 'Checks the format, state code and check digit of any GSTIN before you put it on an invoice.', true],
    ['history', 'Saved history & CSV', 'Save calculations to your company account, search them later and export to CSV.', true],
    ['users', 'Companies, branches & roles', 'Owners, accountants and staff each get the right access, company by company.', true],
    ['doc', 'Invoices & documents', 'Free invoice, quotation, payslip, purchase order and statement templates you can print or save as PDF.', true],
    ['box', 'Inventory & billing', 'GST invoices, purchase bills, receipts, payments and expenses, with products, customers, suppliers and live stock.', true],
    ['book', 'Double-entry accounting', 'Every invoice, bill and payment posts automatically. Ledgers, trial balance, P&amp;L, balance sheet and cash flow.', true],
    ['chart', 'GST returns data', 'GSTR-1 tables with CSV export, GSTR-3B summary with ITC set-off, ITC register and e-invoice JSON preparation.', true],
];
$popular = [
    ['/free-tools/income-tax-calculator', 'Income tax calculator', 'New vs old regime for FY 2026-27, with rebate and surcharge.'],
    ['/free-tools/salary-calculator', 'Salary (in-hand) calculator', 'CTC to monthly take-home after PF, PT and TDS.'],
    ['/free-tools/invoice-generator', 'GST invoice generator', 'A printable tax invoice with amount in words.'],
    ['/free-tools/hra-calculator', 'HRA exemption calculator', 'How much of your HRA is tax-free.'],
    ['/free-tools/gratuity-calculator', 'Gratuity calculator', 'Under the new labour codes, with the ₹20 lakh limit.'],
    ['/free-tools/payslip-generator', 'Payslip generator', 'Monthly payslip with earnings and deductions.'],
];
?>
<section class="hero home-hero">
  <div class="container home-hero-grid">
    <div>
      <span class="eyebrow">Updated for the GST rates from 22 Sep 2025</span>
      <h1>GST, billing and accounts. <span class="grad">Done right.</span></h1>
      <p class="lead">Calculate GST in seconds, check GSTINs, make invoices and keep every calculation for your business in one secure place. Built for Indian businesses.</p>
      <div class="hero-actions">
        <?php if ($registrationOpen): ?>
          <a class="site-btn site-btn-lg site-btn-light" href="<?= e(url('/register')) ?>">Create free account</a>
        <?php endif; ?>
        <a class="site-btn site-btn-lg site-btn-outline-light" href="<?= e(url('/free-tools')) ?>">Explore free tools</a>
      </div>
      <ul class="hero-points">
        <li>No credit card</li>
        <li>Indian GST rules</li>
        <li>Your data stays private</li>
      </ul>
    </div>

    <section class="calc-card" aria-labelledby="calc-title">
      <div class="calc-card-head">
        <h2 id="calc-title">Quick GST calculator</h2>
        <span class="badge-live">Live</span>
      </div>
      <form id="site-calc" class="calc-fields" novalidate>
        <div class="field">
          <label for="sc-amount">Amount (&#8377;)</label>
          <input id="sc-amount" inputmode="decimal" autocomplete="off" placeholder="e.g. 10,000">
        </div>
        <div class="field">
          <label for="sc-rate">GST rate</label>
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
          <label for="sc-mode">Price is</label>
          <select id="sc-mode">
            <option value="exclusive">Before GST (add GST)</option>
            <option value="inclusive">Including GST (remove GST)</option>
          </select>
        </div>
      </form>
      <p class="calc-error" id="sc-error" role="alert" hidden></p>
      <div class="calc-result" aria-live="polite">
        <div class="res"><span class="res-value" id="sc-actual">&#8377;0</span><span class="res-label res-actual">Net amount</span></div>
        <div class="res"><span class="res-value" id="sc-gst">&#8377;0</span><span class="res-label res-gst">GST</span></div>
        <div class="res"><span class="res-value" id="sc-total">&#8377;0</span><span class="res-label res-total">Total</span></div>
      </div>
      <div class="calc-split" id="sc-split" hidden>
        <div><strong>Same state</strong><span id="sc-intra"></span></div>
        <div><strong>Other state</strong><span id="sc-inter"></span></div>
      </div>
    </section>
  </div>
</section>

<section class="trust-strip">
  <ul class="container">
    <li><?= $icon('zap') ?>Exact server-side maths</li>
    <li><?= $icon('india') ?>Made for Indian GST</li>
    <li><?= $icon('lock') ?>Secure logins &amp; private company data</li>
    <li><?= $icon('doc') ?>Print or save any document as PDF</li>
  </ul>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <span class="kicker">Everything in one place</span>
      <h2>Built for how Indian businesses work</h2>
      <p>GST tools, billing, inventory, accounting and GST return data in one account.</p>
    </div>
    <div class="feature-grid">
      <?php foreach ($features as [$ic, $h, $p, $live]): ?>
        <article class="feature">
          <span class="icon-box"><?= $icon($ic) ?></span>
          <h3><?= e($h) ?></h3>
          <p><?= $p ?></p>
          <span class="tag <?= $live ? 'tag-live' : 'tag-soon' ?>"><?= $live ? 'Live' : 'Coming soon' ?></span>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <span class="kicker">Free tools</span>
      <h2>Popular free calculators &amp; templates</h2>
      <p>No sign-up, nothing stored. Use them as often as you like.</p>
    </div>
    <div class="tool-grid">
      <?php foreach ($popular as [$href, $h, $p]): ?>
        <a class="tool-tile" href="<?= e(url($href)) ?>"><strong><?= e($h) ?></strong><span><?= e($p) ?></span></a>
      <?php endforeach; ?>
    </div>
    <p class="section-foot"><a class="site-btn site-btn-ghost" href="<?= e(url('/free-tools')) ?>">See all <?= (int) $toolCount ?> free tools</a></p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <span class="kicker">Get started</span>
      <h2>Up and running in a minute</h2>
    </div>
    <div class="how-grid">
      <div class="how-step"><h3>Create your account</h3><p>Your name, email and a password. That's it.</p></div>
      <div class="how-step"><h3>Add your business</h3><p>Business name and state, plus your GSTIN if you have one. We check it for you.</p></div>
      <div class="how-step"><h3>Start calculating</h3><p>Work out GST, save calculations and export them whenever you need.</p></div>
    </div>
  </div>
</section>

<?php if ($registrationOpen): ?>
<section class="section">
  <div class="container">
    <div class="big-cta">
      <h2>Ready to simplify GST?</h2>
      <p>Create your free account and keep all your GST calculations for your business in one place.</p>
      <div class="hero-actions">
        <a class="site-btn site-btn-lg site-btn-light" href="<?= e(url('/register')) ?>">Create free account</a>
        <a class="site-btn site-btn-lg site-btn-outline-light" href="<?= e(url('/login')) ?>">I already have an account</a>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>
