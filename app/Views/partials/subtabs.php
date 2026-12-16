<?php
/** Section tabs (same look as the admin tabs). @var array<string,array{0:string,1:string}> $tabs path => [label, permission] */
$cur = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
?>
<nav class="admin-tabs" aria-label="Section">
  <?php foreach ($tabs as $path => [$label, $perm]): if (!can($perm)) { continue; } $href = url($path); ?>
    <a href="<?= e($href) ?>" <?= $cur === $href ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
