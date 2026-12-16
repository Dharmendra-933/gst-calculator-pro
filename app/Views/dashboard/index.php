<?php
$first = explode(' ', trim((string) ($authUser['name'] ?? '')))[0] ?? '';
$hour = (int) date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$svg = static fn (string $p): string => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>';
$ic = [
    'calc' => '<rect x="5" y="3" width="14" height="18" rx="2.5"/><path d="M8 7h8M8.5 11h.01M12 11h.01M15.5 11h.01M8.5 14.5h.01M12 14.5h.01M15.5 14.5h.01"/>',
    'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
    'shield' => '<path d="M12 3 4.5 6v5.5c0 4.5 3.2 8.4 7.5 9.5 4.3-1.1 7.5-5 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/>',
    'download' => '<path d="M12 4v11m0 0-4-4m4 4 4-4M5 19h14"/>',
    'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
    'rupee' => '<path d="M7 5h10M7 9h10M13 19 7.5 13H10a4 4 0 0 0 0-8"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'home' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5Z"/>',
    'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
    'phone' => '<path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
    'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    'chat' => '<path d="M4 20l1.3-3.9A8 8 0 1 1 8 19.3L4 20Z"/>',
];

// ---- Activity chart (single series, inline SVG; heights are SVG attributes so the strict CSP allows them) ----
$chart = null;
if ($daily) {
    $W = 700; $H = 290; $padL = 34; $padR = 8; $padT = 14; $padB = 28;
    $max = max(array_column($daily, 'count'));
    $step = $max <= 4 ? 1 : (int) ceil($max / 4);
    $top = max(4, $step * (int) ceil(max(1, $max) / $step));
    $n = count($daily);
    $slot = ($W - $padL - $padR) / $n;
    $barW = min(28, $slot - 6);
    $plotH = $H - $padT - $padB;
    $y = static fn (float $v): float => $padT + $plotH - ($v / $top) * $plotH;
    $chart = compact('W', 'H', 'padL', 'padR', 'padT', 'padB', 'top', 'step', 'slot', 'barW', 'plotH', 'y', 'n');
    $total14 = array_sum(array_column($daily, 'count'));
}
?>
<section class="welcome">
  <div class="welcome-row">
    <div>
      <h2><?= e($greet . ($first !== '' ? ', ' . $first : '')) ?></h2>
      <p><?= $company ? e($company['name']) . ' &middot; ' . e((string) $stateName) : 'Welcome to ' . e(brand()) . '.' ?></p>
    </div>
    <p class="welcome-date"><?= e(date('l, j F Y')) ?></p>
  </div>
  <?php if (can('calculator.use')): ?>
    <p>
      <a class="btn" href="<?= e(url('/calculator')) ?>">New GST calculation</a>
      <a class="btn btn-secondary" href="<?= e(url('/calculator/advanced')) ?>">Multi-item bill</a>
    </p>
  <?php endif; ?>
</section>

<?php if ($stats): ?>
<section class="stats">
  <div class="stat"><span class="stat-label">Saved calculations</span><span class="stat-value"><?= (int) $stats['total_count'] ?></span></div>
  <div class="stat"><span class="stat-label">Saved today</span><span class="stat-value"><?= (int) $stats['today_count'] ?></span></div>
  <div class="stat"><span class="stat-label">Tax in saved calculations</span><span class="stat-value">&#8377;<?= e(money($stats['tax_sum'])) ?></span></div>
  <div class="stat"><span class="stat-label">Value incl. GST</span><span class="stat-value">&#8377;<?= e(money($stats['total_sum'])) ?></span></div>
</section>
<?php endif; ?>

<div class="dash-grid">
  <?php if ($chart): ?>
  <section class="card dash-wide">
    <div class="card-head">
      <div>
        <h3>Saved calculations per day</h3>
        <p class="muted small">Last 14 days &middot; <?= (int) $total14 ?> in total</p>
      </div>
      <a class="small" href="<?= e(url('/history')) ?>">Open history &rarr;</a>
    </div>
    <div class="chart" id="activity-chart">
      <svg viewBox="0 0 <?= $chart['W'] ?> <?= $chart['H'] ?>" role="img" aria-label="Bar chart of saved calculations per day for the last 14 days">
        <?php for ($v = 0; $v <= $chart['top']; $v += $chart['step']): $gy = round($chart['y']($v), 1); ?>
          <line class="grid" x1="<?= $chart['padL'] ?>" x2="<?= $chart['W'] - $chart['padR'] ?>" y1="<?= $gy ?>" y2="<?= $gy ?>"/>
          <text class="axis" x="<?= $chart['padL'] - 8 ?>" y="<?= $gy + 4 ?>" text-anchor="end"><?= $v ?></text>
        <?php endfor; ?>
        <?php foreach ($daily as $i => $d):
            $cx = $chart['padL'] + $chart['slot'] * $i + $chart['slot'] / 2;
            $x = round($cx - $chart['barW'] / 2, 1);
            $bw = round($chart['barW'], 1);
            $base = $chart['padT'] + $chart['plotH'];
            $label = date('j M', strtotime($d['date']));
            $tip = date('D, j M', strtotime($d['date'])) . ': ' . $d['count'] . ' saved, tax ₹' . money($d['tax']); ?>
          <g class="bar-hit" tabindex="0" data-tip="<?= e($tip) ?>">
            <rect class="hit" x="<?= round($cx - $chart['slot'] / 2, 1) ?>" y="<?= $chart['padT'] ?>" width="<?= round($chart['slot'], 1) ?>" height="<?= $chart['plotH'] ?>"/>
            <?php if ($d['count'] > 0):
                $h = $chart['plotH'] * $d['count'] / $chart['top']; $r = min(4, $bw / 2, $h);
                $top = round($base - $h, 1); ?>
              <path class="bar" d="M<?= $x ?>,<?= $base ?>V<?= round($top + $r, 1) ?>Q<?= $x ?>,<?= $top ?> <?= round($x + $r, 1) ?>,<?= $top ?>H<?= round($x + $bw - $r, 1) ?>Q<?= round($x + $bw, 1) ?>,<?= $top ?> <?= round($x + $bw, 1) ?>,<?= round($top + $r, 1) ?>V<?= $base ?>Z"/>
            <?php endif; ?>
            <?php if ($i % 2 === ($chart['n'] - 1) % 2): ?>
              <text class="axis" x="<?= round($cx, 1) ?>" y="<?= $chart['H'] - 8 ?>" text-anchor="middle"><?= e($label) ?></text>
            <?php endif; ?>
          </g>
        <?php endforeach; ?>
        <line class="baseline" x1="<?= $chart['padL'] ?>" x2="<?= $chart['W'] - $chart['padR'] ?>" y1="<?= $chart['padT'] + $chart['plotH'] ?>" y2="<?= $chart['padT'] + $chart['plotH'] ?>"/>
      </svg>
      <div class="chart-tip" id="chart-tip" role="status" hidden></div>
      <?php if ($total14 === 0): ?><p class="chart-empty">No calculations saved in the last 14 days.</p><?php endif; ?>
    </div>
    <details class="chart-table">
      <summary>Show as table</summary>
      <table class="table">
        <thead><tr><th>Date</th><th class="num">Saved</th><th class="num">Tax</th></tr></thead>
        <tbody>
          <?php foreach (array_reverse($daily) as $d): ?>
            <tr><td><?= e(date('D, j M Y', strtotime($d['date']))) ?></td><td class="num"><?= (int) $d['count'] ?></td><td class="num">&#8377;<?= e(money($d['tax'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </details>
  </section>
  <?php endif; ?>

  <section class="card">
    <div class="card-head">
      <div>
        <h3>Upcoming GST due dates</h3>
        <p class="muted small">Standard dates<?= $stateName ? ' for ' . e((string) $stateName) : '' ?></p>
      </div>
    </div>
    <ul class="deadlines">
      <?php foreach ($deadlines as $d): $soon = $d['days'] <= 3; ?>
        <li>
          <span class="dl-date<?= $soon ? ' soon' : '' ?>"><strong><?= e(date('j', strtotime($d['date']))) ?></strong><span><?= e(date('M', strtotime($d['date']))) ?></span></span>
          <span class="dl-body"><strong><?= e($d['form']) ?></strong><span><?= e($d['period']) ?> &middot; <?= e($d['who']) ?></span></span>
          <span class="dl-days<?= $soon ? ' soon' : '' ?>"><?= $d['days'] === 0 ? 'Today' : ($d['days'] === 1 ? 'Tomorrow' : 'in ' . (int) $d['days'] . ' days') ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="hint">Dates can be extended by notification. Confirm on <a href="https://www.gst.gov.in/" target="_blank" rel="noopener noreferrer">gst.gov.in</a> before you file.</p>
  </section>

  <?php if (can('calculator.use')): ?>
  <section class="card">
    <h3>Quick actions</h3>
    <div class="quick-grid">
      <a class="quick" href="<?= e(url('/calculator')) ?>"><?= $svg($ic['calc']) ?><span><strong>GST calculator</strong><span>Add or remove GST</span></span></a>
      <a class="quick" href="<?= e(url('/calculator/advanced')) ?>"><?= $svg($ic['layers']) ?><span><strong>Multi-item bill</strong><span>Lines, cess, place of supply</span></span></a>
      <a class="quick" href="<?= e(url('/calculator/gstin')) ?>"><?= $svg($ic['shield']) ?><span><strong>Validate a GSTIN</strong><span>Format, state and check digit</span></span></a>
      <?php if (can('calculator.history')): ?>
        <a class="quick" href="<?= e(url('/history/export.csv')) ?>"><?= $svg($ic['download']) ?><span><strong>Export history</strong><span>Download all as CSV</span></span></a>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($company): ?>
  <section class="card">
    <h3>Your business</h3>
    <dl class="dl">
      <dt>Name</dt><dd><?= e($company['name']) ?></dd>
      <?php if ($company['legal_name']): ?><dt>Legal name</dt><dd><?= e($company['legal_name']) ?></dd><?php endif; ?>
      <dt>GSTIN</dt><dd><?= $company['gstin'] ? e($company['gstin']) : '<span class="muted">Not added</span>' ?></dd>
      <?php if ($company['gstin']): ?><dt>PAN</dt><dd><?= e(substr((string) $company['gstin'], 2, 10)) ?></dd><?php endif; ?>
      <dt>State</dt><dd><?= e($company['state_code'] . ' - ' . $stateName) ?></dd>
      <?php if ($currentRole): ?><dt>Your role</dt><dd class="cap"><?= e($currentRole) ?></dd><?php endif; ?>
    </dl>
  </section>
  <?php endif; ?>

  <section class="card">
    <div class="card-head"><h3>GST rates at a glance</h3><span class="pill">From 22 Sep 2025</span></div>
    <ul class="rate-list">
      <?php foreach ($rates as $r): ?>
        <li><span class="rate-chip"><?= e($r['rate']) ?>%</span><span><?= e(preg_match('/^[\d.]+%\s*\((.+)\)$/', $r['label'], $m) ? ucfirst($m[1]) : preg_replace('/\s*\([\d.]+%\)$/', '', $r['label'])) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <p class="hint">The rate depends on the item's HSN/SAC code. 12% and 28% remain only for older invoices.</p>
  </section>

  <section class="card dash-wide">
    <div class="card-head"><h3>Recent calculations</h3><?php if ($recent): ?><a class="small" href="<?= e(url('/history')) ?>">View all &rarr;</a><?php endif; ?></div>
    <?php if ($recent): ?>
    <div class="table-scroll">
    <table class="table">
      <thead><tr><th>Date</th><th>Title</th><th class="num">Tax</th><th class="num">Total</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $r): ?>
        <tr>
          <td><?= e(date('j M Y, H:i', strtotime((string) $r['created_at']))) ?></td>
          <td><a href="<?= e(url('/history/' . (int) $r['id'])) ?>"><?= e($r['title'] ?: 'Untitled') ?></a></td>
          <td class="num">&#8377;<?= e(money($r['tax_amount'])) ?></td>
          <td class="num">&#8377;<?= e(money($r['total_amount'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php else: ?>
      <p class="empty">No saved calculations yet. Use the GST calculator and click <strong>Save to history</strong> to keep a record here.</p>
    <?php endif; ?>
  </section>

  <section class="card">
    <h3>Free business tools</h3>
    <div class="tool-links">
      <a href="<?= e(url('/free-tools/invoice-generator')) ?>"><?= $svg($ic['doc']) ?>GST invoice</a>
      <a href="<?= e(url('/free-tools/quote-generator')) ?>"><?= $svg($ic['doc']) ?>Quotation</a>
      <a href="<?= e(url('/free-tools/income-tax-calculator')) ?>"><?= $svg($ic['rupee']) ?>Income tax</a>
      <a href="<?= e(url('/free-tools/salary-calculator')) ?>"><?= $svg($ic['user']) ?>Salary in-hand</a>
      <a href="<?= e(url('/free-tools/payslip-generator')) ?>"><?= $svg($ic['doc']) ?>Payslip</a>
      <a href="<?= e(url('/free-tools/hra-calculator')) ?>"><?= $svg($ic['home']) ?>HRA exemption</a>
    </div>
    <p class="hint"><a href="<?= e(url('/free-tools')) ?>">See all free tools &rarr;</a></p>
  </section>
</div>


<section class="support">
  <div class="support-text">
    <span class="logo-mark"><img src="<?= e(asset('img/brand/amjam-mark.png')) ?>" alt="" width="38" height="38"></span>
    <div>
      <h3>Need help? Talk to <?= e(brand()) ?></h3>
      <p>Questions about the software, GST setup or growing your business online? We're here to help.</p>
    </div>
  </div>
  <div class="support-links">
    <?php if (brand('website') !== ''): ?><a href="<?= e(brand('website')) ?>" target="_blank" rel="noopener"><?= $svg($ic['globe']) ?><?= e(preg_replace('#^https?://(www\.)?#', '', brand('website'))) ?></a><?php endif; ?>
    <?php if (brand('whatsapp') !== ''): ?><a href="https://wa.me/<?= e(preg_replace('/\D/', '', brand('whatsapp'))) ?>" target="_blank" rel="noopener noreferrer"><?= $svg($ic['chat']) ?>WhatsApp</a><?php endif; ?>
    <?php if (brand('phone') !== ''): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', brand('phone'))) ?>"><?= $svg($ic['phone']) ?><?= e(brand('phone')) ?></a><?php endif; ?>
    <?php if (brand('email') !== ''): ?><a href="mailto:<?= e(brand('email')) ?>"><?= $svg($ic['mail']) ?><?= e(brand('email')) ?></a><?php endif; ?>
  </div>
</section>

<?php if ($authUser['is_super_admin']):
    $cron = App\Services\SystemHealth::cron(); $mailSt = App\Services\Mailer::status()['status']; ?>
<section class="card">
  <div class="card-head"><h3>System status</h3><a class="small" href="<?= e(url('/admin')) ?>">Open administration &rarr;</a></div>
  <dl class="dl">
    <dt>Version</dt><dd><?= e(app_version()) ?></dd>
    <dt>Cron job</dt><dd><span class="state state-<?= e($cron['state']) ?>"><?= e($cron['value']) ?></span><?= $cron['last'] ? '' : ' <a href="' . e(url('/admin/cron')) . '">Set it up</a>' ?></dd>
    <dt>SMTP email</dt><dd><span class="state state-<?= $mailSt === 'ok' ? 'ok' : ($mailSt === 'failed' ? 'bad' : 'warn') ?>"><?= e(['not_configured' => 'Not configured', 'untested' => 'Not tested', 'ok' => 'Working (test sent)', 'failed' => 'Test failed'][$mailSt]) ?></span>
      <?= $mailSt === 'ok' ? '' : ' <a href="' . e(url('/admin/mail')) . '">Configure</a>' ?></dd>
    <dt>Public sign-up</dt><dd><?= registration_open() ? 'Open (anyone can create an account)' : 'Closed' ?> <a href="<?= e(url('/admin/settings')) ?>">Change</a></dd>
  </dl>
</section>
<?php endif; ?>
