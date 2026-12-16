<?= App\Core\View::render('partials/biz_tabs', ['group' => 'masters'], null) ?>
<div class="page-head">
  <h2><?= e($label) ?>s</h2>
  <?php if (can($role . 's.create')): ?><div class="actions"><a class="btn" href="<?= e(url($base . '/new')) ?>">Add <?= e(strtolower($label)) ?></a></div><?php endif; ?>
</div>
<section class="card">
  <form method="get" action="<?= e(url($base)) ?>" class="filters">
    <label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Name, GSTIN or phone">
    <button type="submit" class="btn btn-secondary">Search</button>
  </form>
  <?php if (!$rows): ?>
    <p class="empty">No <?= e(strtolower($label)) ?>s yet.<?php if (can($role . 's.create')): ?> <a href="<?= e(url($base . '/new')) ?>">Add the first one</a>.<?php endif; ?></p>
  <?php else: ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Name</th><th>GSTIN</th><th>State</th><th>Phone</th><th class="num">Balance</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $b = (string) $r['balance']; ?>
      <tr>
        <td><a href="<?= e(url($base . '/' . (int) $r['id'])) ?>"><?= e($r['name']) ?></a><?= $r['party_type'] === 'both' ? ' <span class="muted small">(customer &amp; supplier)</span>' : '' ?></td>
        <td><?= e($r['gstin'] ?: 'Unregistered') ?></td>
        <td><?= e($r['state_code'] . ' ' . ($states[$r['state_code']] ?? '')) ?></td>
        <td><?= e($r['phone'] ?? '') ?></td>
        <td class="num"><?= App\Core\Money::isZero($b) ? '-' : e(money(ltrim($b, '-'))) . (App\Core\Money::isNegative($b) ? ' <span class="muted small">payable</span>' : ' <span class="muted small">receivable</span>') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= App\Core\View::render('partials/pagination', ['page' => $page, 'perPage' => $perPage, 'total' => $total, 'path' => $base, 'query' => array_filter(['q' => $q])], null) ?>
  <?php endif; ?>
</section>
