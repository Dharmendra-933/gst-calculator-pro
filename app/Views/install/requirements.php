<section class="card">
  <h2>Step 1 of 3: Server requirements</h2>
  <table class="table">
    <thead><tr><th>Check</th><th>Status</th><th>Details</th></tr></thead>
    <tbody>
    <?php foreach ($checks as $c): ?>
      <tr>
        <td><?= e($c['label']) ?><?= $c['required'] ? '' : ' <span class="muted">(optional)</span>' ?></td>
        <td class="<?= $c['ok'] ? 'ok' : ($c['required'] ? 'bad' : 'warn') ?>"><?= $c['ok'] ? 'OK' : ($c['required'] ? 'Missing' : 'Not available') ?></td>
        <td class="muted"><?= e($c['detail']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($canContinue): ?>
    <p><a class="btn" href="<?= e(url('/install/database')) ?>">Continue</a></p>
  <?php else: ?>
    <div class="alert alert-error">Fix the required items above. In cPanel use <strong>Select PHP Version</strong> (or MultiPHP Manager) to choose PHP 8.1+ and enable the missing extensions, then reload this page.</div>
    <p><a class="btn" href="<?= e(url('/install')) ?>">Re-check</a></p>
  <?php endif; ?>
</section>
