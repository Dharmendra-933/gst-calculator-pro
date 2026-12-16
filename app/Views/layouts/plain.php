<?php /** @var string $content */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('img/brand/favicon-32.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/brand/amjam-mark.png')) ?>">
<meta name="robots" content="noindex">
<title><?= e($title ?? brand()) ?> - <?= e(brand()) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="plain">
<main class="plain-main">
  <p class="plain-brand"><?= App\Core\View::render('partials/logo_mark', [], null) ?><?= e(brand()) ?></p>
  <?= App\Core\View::render('partials/flash', ['flash' => $flash ?? []], null) ?>
  <?= $content ?>
</main>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
