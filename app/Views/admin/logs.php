<h2>Administration</h2>
<?= App\Core\View::render('admin/_tabs', [], null) ?>
<section class="card">
  <div class="card-head">
    <div><h3>Application log</h3><p class="muted small">Newest entries first. Passwords and tokens are removed before anything is logged.</p></div>
    <?php if ($files): ?>
    <form method="get" action="<?= e(url('/admin/logs')) ?>" class="inline-form js-autosubmit">
      <label for="file" class="visually-hidden">Log file</label>
      <select id="file" name="file">
        <?php foreach ($files as $f): ?><option value="<?= e($f) ?>" <?= $f === $pick ? 'selected' : '' ?>><?= e($f) ?></option><?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-secondary">Show</button>
    </form>
    <?php endif; ?>
  </div>
  <?php if ($lines): ?>
    <pre class="code log"><?php foreach ($lines as $l): ?><?= e($l) . "\n" ?><?php endforeach; ?></pre>
  <?php else: ?>
    <p class="empty">No log entries.</p>
  <?php endif; ?>
</section>
