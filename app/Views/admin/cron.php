<h2>Administration</h2>
<?= App\Core\View::render('admin/_tabs', [], null) ?>
<div class="alert <?= $cron['state'] === 'ok' ? 'alert-success' : ($cron['state'] === 'warn' ? 'alert-warning' : 'alert-error') ?>">
  <span><?= $cron['last'] ? e($cron['value']) . ($cron['state'] === 'ok' ? '. The cron job is running.' : '. Runs should happen every 5 minutes; check the cron job.') : 'The cron job has never run. Add it in cPanel using the command below.' ?></span>
</div>
<div class="grid-2">
  <section class="card">
    <h3>Set up the cron job in cPanel</h3>
    <ol class="steps-list">
      <li>cPanel &gt; <strong>Advanced</strong> &gt; <strong>Cron Jobs</strong>.</li>
      <li>Common setting: <strong>Once per five minutes</strong> (<code>*/5 * * * *</code>).</li>
      <li>Command:</li>
    </ol>
    <pre class="code">/usr/local/bin/php <?= e($basePath) ?>/cron/cron.php &gt;/dev/null 2&gt;&amp;1</pre>
    <p class="hint">The folder above is where this installation runs now. If your host uses a different PHP path, use the one shown in cPanel &gt; Select PHP Version or <em>MultiPHP Manager</em>, e.g. <code>/opt/cpanel/ea-php82/root/usr/bin/php</code>. One entry is enough; the app decides which tasks are due.</p>
    <h3 class="mt">Scheduled tasks</h3>
    <table class="table">
      <thead><tr><th>Task</th><th>When</th><th>Last run</th></tr></thead>
      <tbody>
        <tr><td>Background jobs</td><td>Every run</td><td><?= e((string) ($cron['last'] ?? 'Never')) ?></td></tr>
        <tr><td>Maintenance (purge expired data)</td><td>Hourly</td><td><?= e($tasks['maintenance'] ?? 'Never') ?></td></tr>
        <tr><td>Database backup</td><td>Daily after 02:00</td><td><?= e($tasks['backup'] ?? 'Never') ?></td></tr>
        <tr><td>GST due-date reminders</td><td>Daily after 09:00</td><td><?= e($tasks['gst_reminders'] ?? 'Never') ?></td></tr>
      </tbody>
    </table>
    <p class="hint">Payment reminders and recurring invoices will be added here with the billing modules.</p>
  </section>
  <section class="card">
    <h3>Recent runs</h3>
    <?php if ($runs): ?>
    <div class="table-scroll">
    <table class="table">
      <thead><tr><th>Started</th><th>Status</th><th class="num">Time</th><th>Tasks</th></tr></thead>
      <tbody>
      <?php foreach ($runs as $r): ?>
        <tr>
          <td><?= e((string) $r['started_at']) ?></td>
          <td><span class="state state-<?= e(['ok' => 'ok', 'skipped' => 'warn', 'running' => 'warn', 'failed' => 'bad'][$r['status']] ?? 'warn') ?>"><?= e(ucfirst((string) $r['status'])) ?></span></td>
          <td class="num"><?= $r['duration_ms'] !== null ? (int) $r['duration_ms'] . ' ms' : '' ?></td>
          <td class="small"><?= e((string) $r['tasks']) ?><?php if ($r['error']): ?><br><span class="bad"><?= e((string) $r['error']) ?></span><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php else: ?>
      <p class="empty">No runs recorded yet.</p>
    <?php endif; ?>
  </section>
</div>
