<?php $isR = $kind === 'receipt'; $pre = null; foreach ($open as $o) { if ((int) $o['id'] === $preInvoice) { $pre = $o; } } ?>
<div class="page-head"><h2><?= e($title) ?></h2></div>
<section class="card">
  <?php if (!$parties): ?>
    <p class="empty">Add a <?= e($meta['party']) ?> first. <a href="<?= e(url($isR ? '/customers/new' : '/suppliers/new')) ?>">Add <?= e($meta['party']) ?></a></p>
  <?php else: ?>
  <form method="post" action="<?= e(url($meta['base'])) ?>" id="money-form" novalidate>
    <?= csrf_field() ?>
    <div class="grid-2">
      <div><label for="party_id"><?= $isR ? 'Received from (customer)' : 'Paid to (supplier)' ?></label>
        <select id="party_id" name="party_id" required><option value="">- Choose -</option>
          <?php foreach ($parties as $p): ?><option value="<?= (int) $p['id'] ?>" <?= old('party_id', $pre ? (string) $pre['party_id'] : '') === (string) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
        </select><?= field_error('party_id') ?></div>
      <div><label for="invoice_id">Against <?= $isR ? 'invoice' : 'bill' ?> (optional)</label>
        <select id="invoice_id" name="invoice_id"><option value="">On account (no specific <?= $isR ? 'invoice' : 'bill' ?>)</option>
          <?php foreach ($open as $o): ?><option value="<?= (int) $o['id'] ?>" data-party="<?= (int) $o['party_id'] ?>" data-due="<?= e(App\Core\Money::round($o['due'])) ?>" <?= old('invoice_id', $pre ? (string) $pre['id'] : '') === (string) $o['id'] ? 'selected' : '' ?>><?= e($o['doc_no'] . ' (' . $o['invoice_date'] . ') - due Rs ' . money($o['due'])) ?></option><?php endforeach; ?>
        </select><?= field_error('invoice_id') ?></div>
      <div><label for="amount">Amount (Rs)</label><input id="amount" name="amount" value="<?= old('amount', $pre ? App\Core\Money::round($pre['due']) : '') ?>" inputmode="decimal" required><?= field_error('amount') ?></div>
      <div><label for="pay_date">Date</label><input id="pay_date" name="pay_date" type="date" value="<?= old('pay_date', date('Y-m-d')) ?>" required><?= field_error('pay_date') ?></div>
      <div><label for="mode">Mode</label><select id="mode" name="mode"><?php foreach ($modes as $k => $t): ?><option value="<?= e($k) ?>" <?= old('mode', 'bank') === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
      <div><label for="reference">Reference (UTR / cheque no.)</label><input id="reference" name="reference" value="<?= old('reference') ?>" maxlength="100"><?= field_error('reference') ?></div>
    </div>
    <label for="notes">Notes</label><input id="notes" name="notes" value="<?= old('notes') ?>" maxlength="255">
    <p class="hint">Cash is posted to "Cash in hand"; bank, UPI, cheque and card to "Bank account". Record money only after it has actually <?= $isR ? 'been received' : 'gone out' ?>.</p>
    <button type="submit" class="btn">Save</button>
    <a class="btn btn-secondary" href="<?= e(url($meta['base'])) ?>">Cancel</a>
  </form>
  <?php endif; ?>
</section>
