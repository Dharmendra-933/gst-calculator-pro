<?php
/** @var string $content  Split-screen layout for sign in / sign up / password pages. */
$registrationOpen = registration_open();
$check = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('img/brand/favicon-32.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/brand/amjam-mark.png')) ?>">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#2f58e8">
<title><?= e($title) ?> - <?= e(brand()) ?></title>
<link rel="preload" href="<?= e(asset('fonts/inter-var-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-shell">
  <aside class="auth-aside">
    <?= App\Core\View::render('partials/logo', ['href' => '/'], null) ?>
    <div class="auth-aside-body">
      <h2>Your GST work, organised in one place.</h2>
      <p>One account for your business: accurate GST maths, GSTIN checks and a history of every calculation you save.</p>
      <ul class="auth-list">
        <li><?= $check ?><span>CGST, SGST, UTGST and IGST worked out on the server with exact decimal maths</span></li>
        <li><?= $check ?><span>Multi-item bills, place-of-supply detection and CSV export</span></li>
        <li><?= $check ?><span>Separate companies and branches, each with its own roles</span></li>
        <li><?= $check ?><span>Hashed passwords, login protection and a full audit trail</span></li>
      </ul>
    </div>
    <p class="auth-aside-foot">&copy; <?= date('Y') ?> <?= e(brand()) ?></p>
  </aside>
  <div class="auth-main">
    <div class="auth-top">
      <?= App\Core\View::render('partials/logo', ['href' => '/'], null) ?>
      <span class="auth-top-links">
        <?php if (($authMode ?? '') === 'register'): ?>
          Already registered? <a href="<?= e(url('/login')) ?>">Log in</a>
        <?php elseif ($registrationOpen): ?>
          New here? <a href="<?= e(url('/register')) ?>">Create an account</a>
        <?php else: ?>
          <a href="<?= e(url('/')) ?>">Back to home</a>
        <?php endif; ?>
      </span>
    </div>
    <main id="main" class="auth-card<?= !empty($wide) ? ' wide' : '' ?>">
      <?= App\Core\View::render('partials/flash', ['flash' => $flash ?? []], null) ?>
      <?= $content ?>
    </main>
  </div>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<script src="<?= e(asset('js/auth.js')) ?>"></script>
</body>
</html>
