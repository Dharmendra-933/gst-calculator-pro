<?php
$pages = max(1, (int) ceil($total / $perPage));
if ($pages <= 1) { echo '<p class="muted small">' . (int) $total . ' record(s)</p>'; return; }
$link = static fn (int $p): string => url($path) . '?' . http_build_query($query + ['page' => $p, 'per_page' => $perPage]);
?>
<nav class="pagination" aria-label="Pagination">
  <?php if ($page > 1): ?><a href="<?= e($link($page - 1)) ?>">&laquo; Previous</a><?php endif; ?>
  <span>Page <?= (int) $page ?> of <?= (int) $pages ?> (<?= (int) $total ?> records)</span>
  <?php if ($page < $pages): ?><a href="<?= e($link($page + 1)) ?>">Next &raquo;</a><?php endif; ?>
</nav>
