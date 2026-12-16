<?= App\Core\View::render('partials/biz_tabs', ['group' => 'billing'], null) ?>
<?php $perm = $kind === 'sale' ? 'sales' : 'purchases'; ?>
<div class="page-head">
  <h2><?= e($title) ?></h2>
  <?php if (can($perm . '.create')): ?><div class="actions"><a class="btn" href="<?= e(url($base . '/new')) ?>">New <?= $kind === 'sale' ? 'invoice' : 'purchase bill' ?></a></div><?php endif; ?>
</div>
<div class="stats">
  <div class="stat"><span class="stat-value"><?= e(money($sum['total'])) ?></span><span class="stat-label">Finalized total in period</span></div>
  <div class="stat"><span class="stat-value"><?= e(money($sum['tax'])) ?></span><span class="stat-label"><?= $kind === 'sale' ? 'GST charged' : 'GST paid on purchases' ?></span></div>
</div>
<section class="card">
  <?php ob_start(); ?>
    <label for="f-status">Status</label>
    <select id="f-status" name="status"><option value="">All</option><?php foreach (['draft' => 'Draft', 'final' => 'Final', 'cancelled' => 'Cancelled'] as $k => $t): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select>
    <label for="f-q">Search</label><input id="f-q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Number, party or GSTIN">
  <?php $slot = ob_get_clean(); ?>
  <?= App\Core\View::render('partials/range', ['path' => $base, 'from' => $from, 'to' => $to, 'slot' => $slot], null) ?>
  <?php if (!$rows): ?>
    <p class="empty">No <?= $kind === 'sale' ? 'invoices' : 'purchase bills' ?> in this period.</p>
  <?php else: ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Date</th><th>Number</th><th><?= $kind === 'sale' ? 'Customer' : 'Supplier' ?></th><th>Status</th><th class="num">Taxable</th><th class="num">GST</th><th class="num">Total</th><th class="num">Balance due</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $tax = App\Core\Money::sum([$r['cgst'], $r['sgst'], $r['igst'], $r['cess']]); $due = App\Core\Money::sub($r['grand_total'], $r['paid']); ?>
      <tr>
        <td><?= e($r['invoice_date']) ?></td>
        <td><a href="<?= e(url($base . '/' . (int) $r['id'])) ?>"><?= e($r['doc_no'] ?: 'Draft #' . $r['id']) ?></a></td>
        <td><?= e($r['party_name']) ?></td>
        <td><?= App\Core\View::render('partials/doc_status', ['status' => $r['status']], null) ?></td>
        <td class="num"><?= e(money($r['taxable_value'])) ?></td><td class="num"><?= e(money($tax)) ?></td><td class="num"><?= e(money($r['grand_total'])) ?></td>
        <td class="num"><?= $r['status'] === 'final' ? (App\Core\Money::cmp($due, '0') > 0 ? e(money($due)) : '<span class="state state-ok">Paid</span>') : '-' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= App\Core\View::render('partials/pagination', ['page' => $page, 'perPage' => $perPage, 'total' => $total, 'path' => $base, 'query' => array_filter(['from' => $from, 'to' => $to, 'status' => $status, 'q' => $q])], null) ?>
  <?php endif; ?>
</section>
