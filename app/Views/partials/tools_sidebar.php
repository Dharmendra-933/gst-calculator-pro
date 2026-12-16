<?php
use App\Services\Tools\ToolRegistry;

$groups = ToolRegistry::grouped();
$current = $currentTool ?? null;
?>
<aside class="tools-sidebar no-print" aria-label="Free tools">
  <details class="tools-menu" open>
    <summary>Free business tools</summary>
    <?php foreach ($groups as $cat => $tools): ?>
      <h3><?= e($cat) ?></h3>
      <ul>
        <?php foreach ($tools as $t): ?>
          <li><a href="<?= e(url($t['url'])) ?>" <?= $current === $t['slug'] ? 'aria-current="page"' : '' ?>><?= e($t['title']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endforeach; ?>
  </details>
  <?php if (empty($loggedIn) && !empty($registrationOpen)): ?>
    <div class="tools-sidebar-cta">
      <strong>Run your business here</strong>
      <p>Save calculations and keep your GST work in one place with a free account.</p>
      <a href="<?= e(url('/register')) ?>">Create free account</a>
    </div>
  <?php endif; ?>
</aside>
