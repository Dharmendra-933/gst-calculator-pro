<?php
/** @var string $content */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$isTools = str_starts_with((string) $path, url('/free-tools'));
$isGst = $path === url('/free-gst-calculator');
$registrationOpen = registration_open();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('img/brand/favicon-32.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/brand/amjam-mark.png')) ?>">
<meta name="base-path" content="<?= e(base_path_prefix()) ?>">
<meta name="theme-color" content="#2f58e8">
<meta name="description" content="<?= e($tool['summary'] ?? $metaDescription ?? 'Free GST calculator and business tools for India: income tax, salary, HRA, gratuity, invoices, payslips and more. No sign-up needed.') ?>">
<title><?= e($pageTitle ?? ($title . ' - Free | ' . brand())) ?></title>
<link rel="preload" href="<?= e(asset('fonts/inter-var-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
</head>
<body class="site">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <div class="site-header-inner">
    <?= App\Core\View::render('partials/logo', ['href' => '/'], null) ?>
    <nav class="site-nav" aria-label="Site">
      <a href="<?= e(url('/free-gst-calculator')) ?>" <?= $isGst ? 'aria-current="page"' : '' ?>>GST Calculator</a>
      <a href="<?= e(url('/free-tools')) ?>" <?= $isTools ? 'aria-current="page"' : '' ?>>Free tools</a>
      <a href="<?= e(url('/free-tools/income-tax-calculator')) ?>">Income tax</a>
      <a href="<?= e(url('/free-tools/invoice-generator')) ?>">Invoice maker</a>
      <span class="nav-actions">
        <?php if (!empty($loggedIn)): ?>
          <a class="site-btn" href="<?= e(url('/dashboard')) ?>">Open dashboard</a>
        <?php else: ?>
          <a class="text-link" href="<?= e(url('/login')) ?>">Log in</a>
          <?php if ($registrationOpen): ?><a class="site-btn" href="<?= e(url('/register')) ?>">Sign up free</a><?php endif; ?>
        <?php endif; ?>
      </span>
    </nav>
    <details class="mobile-menu">
      <summary aria-label="Menu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></summary>
      <div class="mobile-panel">
        <a href="<?= e(url('/free-gst-calculator')) ?>">GST Calculator</a>
        <a href="<?= e(url('/free-tools')) ?>">All free tools</a>
        <a href="<?= e(url('/free-tools/income-tax-calculator')) ?>">Income tax calculator</a>
        <a href="<?= e(url('/free-tools/invoice-generator')) ?>">Invoice maker</a>
        <?php if (!empty($loggedIn)): ?>
          <a class="site-btn" href="<?= e(url('/dashboard')) ?>">Open dashboard</a>
        <?php else: ?>
          <a href="<?= e(url('/login')) ?>">Log in</a>
          <?php if ($registrationOpen): ?><a class="site-btn" href="<?= e(url('/register')) ?>">Sign up free</a><?php endif; ?>
        <?php endif; ?>
      </div>
    </details>
  </div>
</header>
<?php if (!empty($fullWidth)): ?>
  <main id="main"><?= $content ?></main>
<?php else: ?>
<div class="site-shell">
  <?= App\Core\View::render('partials/tools_sidebar', ['currentTool' => $currentTool ?? null, 'loggedIn' => $loggedIn ?? false, 'registrationOpen' => $registrationOpen], null) ?>
  <main id="main" class="site-main"><?= $content ?></main>
</div>
<?php endif; ?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <?= App\Core\View::render('partials/logo', ['href' => '/'], null) ?>
        <p>GST, billing and accounting software for Indian businesses. The free tools need no sign-up, and nothing you type into them is saved.</p>
        <ul class="footer-contact">
          <?php if (brand('website') !== ''): ?><li><a href="<?= e(brand('website')) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://(www\.)?#', '', brand('website'))) ?></a></li><?php endif; ?>
          <?php if (brand('phone') !== ''): ?><li><a href="tel:<?= e(preg_replace('/[^\d+]/', '', brand('phone'))) ?>"><?= e(brand('phone')) ?></a></li><?php endif; ?>
          <?php if (brand('email') !== ''): ?><li><a href="mailto:<?= e(brand('email')) ?>"><?= e(brand('email')) ?></a></li><?php endif; ?>
          <?php if (brand('location') !== ''): ?><li><?= e(brand('location')) ?></li><?php endif; ?>
        </ul>
      </div>
      <div>
        <h4>GST</h4>
        <ul>
          <li><a href="<?= e(url('/free-gst-calculator')) ?>">GST calculator</a></li>
          <li><a href="<?= e(url('/free-gst-calculator#reverse')) ?>">Reverse GST</a></li>
          <li><a href="<?= e(url('/free-gst-calculator#gstin')) ?>">GSTIN checker</a></li>
          <li><a href="<?= e(url('/free-tools/invoice-generator')) ?>">GST invoice</a></li>
        </ul>
      </div>
      <div>
        <h4>Popular tools</h4>
        <ul>
          <li><a href="<?= e(url('/free-tools/income-tax-calculator')) ?>">Income tax</a></li>
          <li><a href="<?= e(url('/free-tools/salary-calculator')) ?>">Salary / in-hand pay</a></li>
          <li><a href="<?= e(url('/free-tools/hra-calculator')) ?>">HRA exemption</a></li>
          <li><a href="<?= e(url('/free-tools')) ?>">All free tools</a></li>
        </ul>
      </div>
      <div>
        <h4>Account</h4>
        <ul>
          <?php if (!empty($loggedIn)): ?>
            <li><a href="<?= e(url('/dashboard')) ?>">Dashboard</a></li>
          <?php else: ?>
            <?php if ($registrationOpen): ?><li><a href="<?= e(url('/register')) ?>">Create free account</a></li><?php endif; ?>
            <li><a href="<?= e(url('/login')) ?>">Log in</a></li>
            <li><a href="<?= e(url('/forgot-password')) ?>">Forgot password</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e(brand()) ?> &middot; <?= e(brand('product')) ?></span>
      <span>Results are estimates. Check current rules and official notifications before you rely on them.</span>
    </div>
  </div>
</footer>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($scripts ?? [] as $s): ?>
<script src="<?= e(asset('js/' . $s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
