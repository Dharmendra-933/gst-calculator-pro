<section class="card">
  <h2>Installation complete</h2>
  <p>The installer is now locked (<code>storage/installed.lock</code>) and cannot run again.</p>
  <h3>Next steps</h3>
  <ol>
    <li>Add the cron job in cPanel &gt; Cron Jobs (every 5 minutes):<br>
      <code>*/5 * * * * /usr/local/bin/php <?= e($basePath) ?>/cron/cron.php &gt;/dev/null 2&gt;&amp;1</code><br>
      <span class="hint">The PHP binary path can differ; cPanel shows it on the Cron Jobs page or run <code>which php</code> in Terminal.</span></li>
    <li>Configure SMTP in <code>config/config.php</code> (see SMTP section of INSTALLATION.md) so password reset emails work.</li>
    <li>Enable AutoSSL (cPanel &gt; SSL/TLS Status) if not already active.</li>
  </ol>
  <p><a class="btn" href="<?= e(url('/login')) ?>">Go to log in</a></p>
</section>
