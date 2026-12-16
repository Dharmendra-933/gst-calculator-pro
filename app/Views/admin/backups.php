<h2>Administration</h2>
<?= App\Core\View::render('admin/_tabs', [], null) ?>
<section class="card">
  <div class="card-head">
    <div>
      <h3>Database backups</h3>
      <p class="muted small">Stored in storage/backups (not reachable from the web). Daily backups: <?= $daily ? 'on, keeping ' . (int) $keep : 'off' ?>.
        Free disk space: <?= $free === null ? 'unknown' : e(App\Services\SystemHealth::size($free)) ?>.</p>
    </div>
    <form method="post" action="<?= e(url('/admin/backups')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="btn">Back up now</button>
    </form>
  </div>
  <?php if ($list): ?>
  <div class="table-scroll">
  <table class="table">
    <thead><tr><th>Created</th><th>Type</th><th>Status</th><th class="num">Size</th><th class="num">Rows</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $b): ?>
      <tr>
        <td><?= e((string) $b['created_at']) ?><?= $b['user_name'] ? '<br><span class="muted small">by ' . e($b['user_name']) . '</span>' : '' ?></td>
        <td><?= e(['manual' => 'Manual', 'scheduled' => 'Scheduled', 'pre_update' => 'Before update'][$b['trigger_type']] ?? '') ?></td>
        <td><span class="state state-<?= e(['ok' => 'ok', 'running' => 'warn', 'failed' => 'bad'][$b['status']]) ?>"><?= e(ucfirst((string) $b['status'])) ?></span>
          <?php if ($b['error']): ?><br><span class="bad small"><?= e((string) $b['error']) ?></span><?php endif; ?></td>
        <td class="num"><?= $b['status'] === 'ok' ? e(App\Services\SystemHealth::size((int) $b['size_bytes'])) : '' ?></td>
        <td class="num"><?= $b['status'] === 'ok' ? number_format((int) $b['rows_count']) : '' ?></td>
        <td class="num">
          <?php if ($b['status'] === 'ok'): ?><a href="<?= e(url('/admin/backups/' . (int) $b['id'] . '/download')) ?>">Download</a><?php endif; ?>
          <form method="post" action="<?= e(url('/admin/backups/' . (int) $b['id'] . '/delete')) ?>" class="inline-form js-confirm" data-confirm="Delete this backup file?">
            <?= csrf_field() ?><button type="submit" class="link-button danger">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php else: ?>
    <p class="empty">No backups yet. Click <strong>Back up now</strong>.</p>
  <?php endif; ?>
  <h3 class="mt">Restoring a backup</h3>
  <p class="hint">Download the .sql.gz file, then in cPanel &gt; phpMyAdmin select the database &gt; <strong>Import</strong> &gt; choose the file. Restoring replaces the current data with the backup's data, so take a fresh backup first. Keep a copy of important backups off the server.</p>
</section>
