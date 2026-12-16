<?php /** Brand logo: AMJAM "AS" mark + name. $href optional. */ ?>
<a class="site-logo" href="<?= e(url($href ?? '/')) ?>" aria-label="<?= e(brand()) ?> home">
  <?= App\Core\View::render('partials/logo_mark', [], null) ?>
  <span class="logo-text"><strong><?= e(brand()) ?></strong><span><?= e(brand('product')) ?> &middot; <?= e(brand('tagline')) ?></span></span>
</a>
