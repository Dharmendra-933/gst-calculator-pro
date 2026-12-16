<h2>Administration</h2>
<?= App\Core\View::render('admin/_tabs', [], null) ?>
<div class="grid-2">
  <section class="card">
    <h3>Version</h3>
    <dl class="dl">
      <dt>Uploaded files</dt><dd><?= e(app_version()) ?></dd>
      <dt>Database</dt><dd><?= e($dbVersion ?: 'unknown') ?></dd>
      <dt>Pending migrations</dt><dd><?= $pending ? e(implode(', ', $pending)) : 'None' ?></dd>
    </dl>
    <?php if ($pending || $dbVersion !== app_version()): ?>
      <form method="post" action="<?= e(url('/admin/updates')) ?>" class="js-confirm" data-confirm="Apply the database update now? A backup is taken first.">
        <?= csrf_field() ?>
        <button type="submit" class="btn">Back up and apply update</button>
      </form>
      <p class="hint">Migrations only add tables and columns; existing records are kept. A full database backup is made first and listed under Backups.</p>
    <?php else: ?>
      <p class="ok">Everything is up to date.</p>
    <?php endif; ?>
  </section>
  <section class="card">
    <h3>Update history</h3>
    <table class="table">
      <thead><tr><th>Date</th><th>From &rarr; to</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($history as $h): ?>
        <tr><td><?= e((string) $h['created_at']) ?></td><td><?= e($h['from_version'] . ' → ' . $h['to_version']) ?></td>
          <td><span class="state state-<?= e(['completed' => 'ok', 'started' => 'warn', 'failed' => 'bad'][$h['status']] ?? 'warn') ?>"><?= e(ucfirst((string) $h['status'])) ?></span>
          <?php if ($h['notes']): ?><br><span class="muted small"><?= e((string) $h['notes']) ?></span><?php endif; ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <details><summary>Applied migrations</summary>
      <ul class="small"><?php foreach ($applied as $a): ?><li><code><?= e($a['version']) ?></code> <?= e((string) $a['applied_at']) ?></li><?php endforeach; ?></ul>
    </details>
  </section>
</div>
