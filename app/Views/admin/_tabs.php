<?php
$tabs = ['/admin' => 'Health', '/admin/settings' => 'Settings', '/admin/mail' => 'Email', '/admin/cron' => 'Cron',
    '/admin/backups' => 'Backups', '/admin/updates' => 'Updates', '/admin/logs' => 'Error log'];
$cur = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
?>
<nav class="admin-tabs" aria-label="Administration">
  <?php foreach ($tabs as $path => $label): $href = url($path); ?>
    <a href="<?= e($href) ?>" <?= $cur === $href ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
