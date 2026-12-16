<?php
use App\Core\Money;
$isSale = $kind === 'sale';
$perm = $isSale ? 'sales' : 'purchases';
$intra = $doc['supply_type'] === 'intra';
$stLabel = (int) $doc['is_ut'] === 1 ? 'UTGST' : 'SGST';
$due = Money::sub($doc['grand_total'], $paid);
$heading = $isSale ? 'Tax invoice' : 'Purchase bill';
?>
<div class="page-head no-print">
  <h2><?= e($doc['doc_no'] ?: 'Draft ' . $noun . ' #' . $doc['id']) ?> <?= App\Core\View::render('partials/doc_status', ['status' => $doc['status']], null) ?></h2>
  <div class="actions">
    <a class="btn btn-secondary" href="<?= e(url($base)) ?>">All <?= $isSale ? 'invoices' : 'bills' ?></a>
    <button type="button" class="btn btn-secondary js-print">Print / PDF</button>
    <?php if ($doc['status'] === 'draft'): ?>
      <?php if (can($perm . '.edit')): ?><a class="btn btn-secondary" href="<?= e(url($base . '/' . (int) $doc['id'] . '/edit')) ?>">Edit draft</a><?php endif; ?>
      <?php if (can($perm . '.create')): ?>
        <form method="post" action="<?= e(url($base . '/' . (int) $doc['id'] . '/finalize')) ?>" class="inline-form js-confirm" data-confirm="Finalize? It will be locked and posted to the accounts.">
          <?= csrf_field() ?><button type="submit" class="btn">Finalize</button></form>
      <?php endif; ?>
      <?php if (can($perm . '.edit')): ?>
        <form method="post" action="<?= e(url($base . '/' . (int) $doc['id'] . '/delete')) ?>" class="inline-form js-confirm" data-confirm="Delete this draft?">
          <?= csrf_field() ?><button type="submit" class="btn btn-secondary">Delete draft</button></form>
      <?php endif; ?>
    <?php elseif ($doc['status'] === 'final'): ?>
      <?php if (Money::cmp($due, '0') > 0 && can('payments.create')): ?>
        <a class="btn" href="<?= e(url(($isSale ? '/receipts/new' : '/payments/new') . '?invoice=' . (int) $doc['id'])) ?>"><?= $isSale ? 'Record receipt' : 'Record payment' ?></a>
      <?php endif; ?>
      <?php if ($isSale && $doc['party_gstin'] && can('gst.einvoice')): ?><a class="btn btn-secondary" href="<?= e(url('/sales/' . (int) $doc['id'] . '/einvoice.json')) ?>">e-Invoice JSON</a><?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php if ($doc['status'] === 'cancelled'): ?>
  <div class="alert alert-error"><span>Cancelled on <?= e((string) $doc['cancelled_at']) ?>: <?= e((string) $doc['cancel_reason']) ?>. Reversing entries were posted; this copy is kept for your records.</span></div>
<?php elseif ($doc['status'] === 'draft'): ?>
  <div class="alert alert-warning"><span>Draft: not yet posted to accounts or stock<?= $isSale ? ', and it has no invoice number' : '' ?>.</span></div>
<?php endif; ?>

<section class="card doc-paper">
  <div class="card-head doc-head">
    <div>
      <h3><?= e($isSale ? $company['legal_name'] ?: $company['name'] : $doc['party_name']) ?></h3>
      <?php if ($isSale): ?>
        <p class="muted small"><?= e(trim(implode(', ', array_filter([$company['address_line1'], $company['address_line2'], $company['city'], $company['pincode']])))) ?>
          <?= $company['gstin'] ? '<br>GSTIN: ' . e($company['gstin']) : '' ?><br>State: <?= e($company['state_code'] . ' - ' . ($states[$company['state_code']] ?? '')) ?>
          <?= $company['phone'] ? ' &middot; ' . e($company['phone']) : '' ?></p>
      <?php endif; ?>
    </div>
    <div class="doc-title"><strong><?= e(strtoupper($heading)) ?></strong><?= $isSale ? '<span>Original for recipient</span>' : '' ?></div>
  </div>
  <dl class="doc-meta">
    <div><dt><?= $isSale ? 'Invoice no.' : 'Supplier bill no.' ?></dt><dd><?= e($doc['doc_no'] ?: '(assigned on finalize)') ?></dd></div>
    <div><dt>Date</dt><dd><?= e(date('d-m-Y', strtotime((string) $doc['invoice_date']))) ?></dd></div>
    <?php if ($doc['due_date']): ?><div><dt>Due date</dt><dd><?= e(date('d-m-Y', strtotime((string) $doc['due_date']))) ?></dd></div><?php endif; ?>
    <div><dt>Place of supply</dt><dd><?= e($doc['place_of_supply'] . ' - ' . ($states[$doc['place_of_supply']] ?? '')) ?></dd></div>
    <div><dt>Supply</dt><dd><?= $intra ? 'Intra-state (CGST + ' . $stLabel . ')' : 'Inter-state (IGST)' ?><?= (int) $doc['sez_or_export'] ? ', SEZ/export' : '' ?></dd></div>
    <?php if (!$isSale): ?><div><dt>Input tax credit</dt><dd><?= (int) $doc['itc_eligible'] ? 'Eligible' : 'Not claimed' ?></dd></div><?php endif; ?>
  </dl>
  <div class="doc-parties">
    <div><h4><?= $isSale ? 'Bill to' : 'Supplier' ?></h4>
      <p><strong><?= e($doc['party_name']) ?></strong><br><?= e((string) $doc['party_address']) ?>
        <br>GSTIN: <?= e($doc['party_gstin'] ?: 'Unregistered') ?> &middot; State: <?= e($doc['party_state'] . ' - ' . ($states[$doc['party_state']] ?? '')) ?></p></div>
    <?php if (!$isSale): ?><div><h4>Received by</h4><p><strong><?= e($company['name']) ?></strong><?= $company['gstin'] ? '<br>GSTIN: ' . e($company['gstin']) : '' ?></p></div><?php endif; ?>
  </div>

  <div class="table-scroll"><table class="table">
    <thead><tr><th>#</th><th>Description</th><th>HSN/SAC</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Disc.</th><th class="num">Taxable</th><th class="num">GST %</th>
      <?php if ($intra): ?><th class="num">CGST</th><th class="num"><?= $stLabel ?></th><?php else: ?><th class="num">IGST</th><?php endif; ?><?= Money::isZero($doc['cess']) ? '' : '<th class="num">Cess</th>' ?><th class="num">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr><td><?= (int) $it['line_no'] ?></td><td><?= e($it['description']) ?></td><td><?= e((string) $it['hsn']) ?></td>
        <td class="num"><?= e(App\Services\Inventory::qty($it['quantity']) . ' ' . $it['unit']) ?></td>
        <td class="num"><?= e(money($it['unit_price'])) ?><?= $it['price_mode'] === 'inclusive' ? '<br><span class="muted small">incl. GST</span>' : '' ?></td>
        <td class="num"><?= Money::isZero($it['discount']) ? '-' : e(money($it['discount'])) ?></td><td class="num"><?= e(money($it['taxable_value'])) ?></td>
        <td class="num"><?= e(App\Services\Inventory::qty($it['gst_rate'])) ?>%</td>
        <?php if ($intra): ?><td class="num"><?= e(money($it['cgst'])) ?></td><td class="num"><?= e(money($it['sgst'])) ?></td><?php else: ?><td class="num"><?= e(money($it['igst'])) ?></td><?php endif; ?>
        <?= Money::isZero($doc['cess']) ? '' : '<td class="num">' . e(money($it['cess'])) . '</td>' ?>
        <td class="num"><?= e(money($it['total'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>

  <div class="grid-2 mt doc-foot">
    <div>
      <h4 class="doc-sub">Tax summary</h4>
      <div class="table-scroll"><table class="table"><thead><tr><th>HSN/SAC</th><th class="num">Rate</th><th class="num">Taxable</th><?= $intra ? '<th class="num">CGST</th><th class="num">' . $stLabel . '</th>' : '<th class="num">IGST</th>' ?></tr></thead>
        <tbody><?php foreach ($taxSummary as $t): ?><tr><td><?= e((string) $t['hsn']) ?></td><td class="num"><?= e(App\Services\Inventory::qty($t['rate'])) ?>%</td><td class="num"><?= e(money($t['taxable_value'])) ?></td>
          <?= $intra ? '<td class="num">' . e(money($t['cgst'])) . '</td><td class="num">' . e(money($t['sgst'])) . '</td>' : '<td class="num">' . e(money($t['igst'])) . '</td>' ?></tr><?php endforeach; ?></tbody></table></div>
      <p class="words"><span>Amount in words</span><?= e($words) ?></p>
      <?php if ($doc['notes']): ?><p class="note-box"><?= nl2br(e((string) $doc['notes'])) ?></p><?php endif; ?>
    </div>
    <div class="doc-total"><table class="table result"><tbody>
      <tr><th>Taxable value</th><td class="num"><?= e(money($doc['taxable_value'])) ?></td></tr>
      <?php if ($intra): ?><tr><th>CGST</th><td class="num"><?= e(money($doc['cgst'])) ?></td></tr><tr><th><?= $stLabel ?></th><td class="num"><?= e(money($doc['sgst'])) ?></td></tr>
      <?php else: ?><tr><th>IGST</th><td class="num"><?= e(money($doc['igst'])) ?></td></tr><?php endif; ?>
      <?php if (!Money::isZero($doc['cess'])): ?><tr><th>Cess</th><td class="num"><?= e(money($doc['cess'])) ?></td></tr><?php endif; ?>
      <?php if (!Money::isZero($doc['round_off'])): ?><tr><th>Round off</th><td class="num"><?= e(money($doc['round_off'])) ?></td></tr><?php endif; ?>
      <tr class="total"><th>Grand total</th><td class="num">&#8377; <?= e(money($doc['grand_total'])) ?></td></tr>
      <?php if ($doc['status'] === 'final'): ?>
        <tr class="no-print"><th><?= $isSale ? 'Received' : 'Paid' ?></th><td class="num"><?= e(money($paid)) ?></td></tr>
        <tr class="no-print due"><th>Balance due</th><td class="num"><?= e(money($due)) ?></td></tr>
      <?php endif; ?>
    </tbody></table></div>
  </div>
  <?php if ($isSale): ?><p class="mt sign-off">For <?= e($company['name']) ?><span class="sign-line">Authorised signatory</span></p><?php endif; ?>
</section>

<?php if ($payments): ?>
<section class="card no-print">
  <h3><?= $isSale ? 'Receipts' : 'Payments' ?> against this <?= e($noun) ?></h3>
  <div class="table-scroll"><table class="table"><thead><tr><th>Date</th><th>Number</th><th>Mode</th><th>Status</th><th class="num">Amount</th></tr></thead>
    <tbody><?php foreach ($payments as $p): ?><tr><td><?= e($p['pay_date']) ?></td><td><?= e($p['doc_no']) ?></td><td><?= e(App\Services\Transactions::MODES[$p['mode']] ?? $p['mode']) ?></td>
      <td><?= App\Core\View::render('partials/doc_status', ['status' => $p['status']], null) ?></td><td class="num"><?= e(money($p['amount'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
</section>
<?php endif; ?>

<?php if ($doc['status'] === 'final' && can($perm . '.cancel')): ?>
<section class="card no-print">
  <h3>Cancel this <?= e($noun) ?></h3>
  <p class="hint">Finalized documents are never edited or deleted. Cancelling posts reversing accounting and stock entries and keeps this record<?= $isSale ? ' and its number' : '' ?>. <?= $isSale ? 'If you already reported it in GSTR-1 or generated an IRN, also cancel or amend it on the GST portal / IRP.' : '' ?></p>
  <form method="post" action="<?= e(url($base . '/' . (int) $doc['id'] . '/cancel')) ?>" class="js-confirm" data-confirm="Cancel this <?= e($noun) ?>? This cannot be undone." novalidate>
    <?= csrf_field() ?>
    <label for="reason">Reason</label><input id="reason" name="reason" maxlength="255" required><?= field_error('reason') ?>
    <button type="submit" class="btn btn-secondary">Cancel <?= e($noun) ?></button>
  </form>
</section>
<?php endif; ?>
