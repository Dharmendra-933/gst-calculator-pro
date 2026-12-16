<?php $res = $row['result']; $in = $row['input']; ?>
<h2><?= e($row['title'] ?: 'Calculation #' . (int) $row['id']) ?></h2>
<section class="card">
  <dl class="dl">
    <dt>Type</dt><dd><?= e($types[$row['calc_type']] ?? $row['calc_type']) ?></dd>
    <dt>Saved</dt><dd><?= e($row['created_at']) ?> by <?= e($row['user_name'] ?? 'deleted user') ?></dd>
    <dt>Taxable value</dt><dd>&#8377; <?= e(money($row['taxable_value'])) ?></dd>
    <dt>Tax</dt><dd>&#8377; <?= e(money($row['tax_amount'])) ?></dd>
    <dt>Total</dt><dd>&#8377; <?= e(money($row['total_amount'])) ?></dd>
  </dl>
</section>

<?php if ($row['calc_type'] === 'gst_invoice' && !empty($res['lines'])): ?>
<section class="card">
  <h3>Lines</h3>
  <div class="table-scroll">
  <table class="table">
    <thead><tr><th>#</th><th>Description</th><th>HSN</th><th class="num">Qty</th><th class="num">GST %</th><th class="num">Taxable</th><th class="num">CGST</th><th class="num">SGST/UTGST</th><th class="num">IGST</th><th class="num">Cess</th><th class="num">Total</th></tr></thead>
    <tbody>
    <?php foreach ($res['lines'] as $i => $l): ?>
      <tr><td><?= $i + 1 ?></td><td><?= e($l['description'] ?? '') ?></td><td><?= e($l['hsn'] ?? '') ?></td><td class="num"><?= e($l['quantity']) ?></td>
        <td class="num"><?= e($l['gst_rate']) ?></td><td class="num"><?= e(money($l['taxable_value'])) ?></td><td class="num"><?= e(money($l['cgst'])) ?></td>
        <td class="num"><?= e(money($l['sgst'])) ?></td><td class="num"><?= e(money($l['igst'])) ?></td><td class="num"><?= e(money($l['cess'])) ?></td><td class="num"><?= e(money($l['total'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p>Round off: <?= e(money($res['totals']['round_off'] ?? '0')) ?> &middot; Grand total: &#8377; <?= e(money($res['totals']['grand_total'] ?? '0')) ?></p>
  <p class="muted"><?= e($res['amount_in_words'] ?? '') ?></p>
</section>
<?php else: ?>
<section class="card">
  <h3>Details</h3>
  <table class="table">
    <tbody>
    <?php foreach ($res as $k => $v): if (is_array($v)) { continue; } ?>
      <tr><th><?= e(ucfirst(str_replace('_', ' ', (string) $k))) ?></th><td><?= e($v ?? '-') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>
<p><a href="<?= e(url('/history')) ?>">&laquo; Back to history</a></p>
