<?php
/** @var string $content */
$userName = (string) ($authUser['name'] ?? '');
$initials = strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($userName)) ?: [], 0, 2))));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('img/brand/favicon-32.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/brand/amjam-mark.png')) ?>">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-path" content="<?= e(base_path_prefix()) ?>">
<meta name="theme-color" content="#0b1320">
<title><?= e($title) ?> - <?= e(brand()) ?></title>
<link rel="preload" href="<?= e(asset('fonts/inter-var-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="app">
  <nav class="sidenav" aria-label="Main">
    <a class="sidenav-brand" href="<?= e(url('/dashboard')) ?>">
      <?= App\Core\View::render('partials/logo_mark', [], null) ?>
      <span><strong><?= e(brand()) ?></strong><span><?= e(brand('product')) ?></span></span>
    </a>
    <?= App\Core\View::render('partials/nav', [], null) ?>
    <div class="sidenav-foot">v<?= e(app_version()) ?> &middot; <a href="<?= e(url('/free-tools')) ?>">Free tools</a></div>
  </nav>
  <div class="main">
    <header class="topbar">
      <div class="topbar-left">
        <?php if (count($companies) > 1): ?>
          <form method="post" action="<?= e(url('/company/switch')) ?>" class="inline-form js-autosubmit">
            <?= csrf_field() ?>
            <label for="company_id" class="visually-hidden">Active company</label>
            <select name="company_id" id="company_id">
              <?php foreach ($companies as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === $currentCompanyId ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="btn">Switch</button></noscript>
          </form>
        <?php elseif ($companies): ?>
          <span class="company-chip"><?= e($companies[0]['name']) ?></span>
        <?php endif; ?>
      </div>
      <div class="topbar-right">
        <span class="user-chip">
          <span class="avatar" aria-hidden="true"><?= e($initials ?: '?') ?></span>
          <span class="user-meta"><strong><?= e($userName) ?></strong><?php if ($currentRole): ?><span><?= e($currentRole) ?></span><?php endif; ?></span>
        </span>
        <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form">
          <?= csrf_field() ?>
          <button type="submit" class="link-button">Log out</button>
        </form>
      </div>
    </header>
    <main id="main" class="content">
      <?= App\Core\View::render('partials/flash', ['flash' => $flash], null) ?>
      <?= $content ?>
    </main>
    <footer class="footer"><?= e(brand()) ?> &middot; <?= e(brand('product')) ?> v<?= e(app_version()) ?> &middot; Calculations are for assistance; verify rates against official GST notifications.</footer>
  </div>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($scripts ?? [] as $s): ?>
<script src="<?= e(asset('js/' . $s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
