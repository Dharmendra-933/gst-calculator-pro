<h2>Calculation history</h2>
<section class="card">
  <form method="get" action="<?= e(url('/history')) ?>" class="filters">
    <label for="f-type">Type</label>
    <select id="f-type" name="type">
      <option value="">All</option>
      <?php foreach ($types as $k => $label): ?><option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <label for="f-q">Title contains</label>
    <input id="f-q" name="q" value="<?= e($q) ?>" maxlength="100">
    <button type="submit" class="btn btn-secondary">Filter</button>
    <a class="btn btn-secondary" href="<?= e(url('/history/export.csv') . '?' . http_build_query(array_filter(['type' => $type, 'q' => $q]))) ?>">Export CSV</a>
  </form>
  <?php if (!$rows): ?>
    <p class="muted">No saved calculations yet.</p>
  <?php else: ?>
  <div class="table-scroll">
  <table class="table">
    <thead><tr><th>#</th><th>Date</th><th>Type</th><th>Title</th><th class="num">Taxable</th><th class="num">Tax</th><th class="num">Total</th><th>User</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= (int) $r['id'] ?></td>
        <td><?= e($r['created_at']) ?></td>
        <td><?= e($types[$r['calc_type']] ?? $r['calc_type']) ?></td>
        <td><a href="<?= e(url('/history/' . (int) $r['id'])) ?>"><?= e($r['title'] ?: 'Untitled') ?></a></td>
        <td class="num"><?= e(money($r['taxable_value'])) ?></td>
        <td class="num"><?= e(money($r['tax_amount'])) ?></td>
        <td class="num"><?= e(money($r['total_amount'])) ?></td>
        <td><?= e($r['user_name'] ?? '-') ?></td>
        <td>
          <?php if (can('calculator.history_delete')): ?>
          <form method="post" action="<?= e(url('/history/' . (int) $r['id'] . '/delete')) ?>" class="inline-form js-confirm" data-confirm="Delete this calculation?">
            <?= csrf_field() ?><button type="submit" class="link-button danger">Delete</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?= App\Core\View::render('partials/pagination', ['page' => $page, 'perPage' => $perPage, 'total' => $total, 'path' => '/history', 'query' => array_filter(['type' => $type, 'q' => $q])], null) ?>
  <?php endif; ?>
</section>
