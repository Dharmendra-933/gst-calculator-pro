<h2>Administration</h2>
<?= App\Core\View::render('admin/_tabs', [], null) ?>
<section class="stats">
  <div class="stat"><span class="stat-label">Users</span><span class="stat-value"><?= (int) $counts['users'] ?></span></div>
  <div class="stat"><span class="stat-label">New users (7 days)</span><span class="stat-value"><?= (int) $counts['users_7d'] ?></span></div>
  <div class="stat"><span class="stat-label">Companies</span><span class="stat-value"><?= (int) $counts['companies'] ?></span></div>
  <div class="stat"><span class="stat-label">Saved calculations</span><span class="stat-value"><?= (int) $counts['calculations'] ?></span></div>
</section>
<?php $bad = count(array_filter($checks, fn ($c) => $c['state'] === 'bad')); $warn = count(array_filter($checks, fn ($c) => $c['state'] === 'warn')); ?>
<section class="card">
  <div class="card-head">
    <div><h3>System health</h3><p class="muted small"><?= $bad ? $bad . ' problem(s)' : 'No problems' ?><?= $warn ? ', ' . $warn . ' warning(s)' : '' ?> &middot; checked <?= e(date('j M Y, H:i')) ?></p></div>
  </div>
  <div class="table-scroll">
  <table class="table">
    <thead><tr><th>Check</th><th>Status</th><th>Value</th><th>What to do</th></tr></thead>
    <tbody>
    <?php foreach ($checks as $c): ?>
      <tr>
        <td><?= e($c['label']) ?></td>
        <td><span class="state state-<?= e($c['state']) ?>"><?= e(['ok' => 'OK', 'warn' => 'Warning', 'bad' => 'Problem'][$c['state']]) ?></span></td>
        <td><?= e($c['value']) ?></td>
        <td class="muted small"><?= $c['state'] === 'ok' ? '' : e($c['help']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
