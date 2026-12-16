<div class="page-head"><h2>Record an expense</h2></div>
<section class="card">
  <form method="post" action="<?= e(url('/expenses')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="grid-3">
      <div><label for="expense_date">Date</label><input id="expense_date" name="expense_date" type="date" value="<?= old('expense_date', date('Y-m-d')) ?>" required><?= field_error('expense_date') ?></div>
      <div><label for="account_id">Expense head</label>
        <select id="account_id" name="account_id"><?php foreach ($heads as $h): ?><option value="<?= (int) $h['id'] ?>" <?= old('account_id') === (string) $h['id'] ? 'selected' : '' ?>><?= e($h['name']) ?></option><?php endforeach; ?></select><?= field_error('account_id') ?>
        <p class="hint"><a href="<?= e(url('/accounting/accounts')) ?>">Add another expense head</a></p></div>
      <div><label for="paid_from">Paid from</label><select id="paid_from" name="paid_from"><option value="bank" <?= old('paid_from', 'bank') === 'bank' ? 'selected' : '' ?>>Bank / UPI / card</option><option value="cash" <?= old('paid_from') === 'cash' ? 'selected' : '' ?>>Cash</option></select></div>
      <div><label for="description">Description</label><input id="description" name="description" value="<?= old('description') ?>" maxlength="255" required><?= field_error('description') ?></div>
      <div><label for="payee">Paid to</label><input id="payee" name="payee" value="<?= old('payee') ?>" maxlength="190"><?= field_error('payee') ?></div>
      <div><label for="bill_no">Bill / receipt no.</label><input id="bill_no" name="bill_no" value="<?= old('bill_no') ?>" maxlength="30"><?= field_error('bill_no') ?></div>
      <div><label for="taxable_value">Amount before GST (Rs)</label><input id="taxable_value" name="taxable_value" value="<?= old('taxable_value') ?>" inputmode="decimal" required><?= field_error('taxable_value') ?></div>
      <div><label for="gst_rate">GST rate on the bill</label>
        <select id="gst_rate" name="gst_rate"><?php foreach ($rates as $r): ?><option value="<?= e($r['rate']) ?>" <?= old('gst_rate', '0') === $r['rate'] ? 'selected' : '' ?>><?= e($r['rate']) ?>%</option><?php endforeach; ?></select><?= field_error('gst_rate') ?></div>
      <div><label for="supply_type">Supplier is in</label><select id="supply_type" name="supply_type"><option value="intra" <?= old('supply_type', 'intra') === 'intra' ? 'selected' : '' ?>>My state (CGST + SGST)</option><option value="inter" <?= old('supply_type') === 'inter' ? 'selected' : '' ?>>Another state (IGST)</option></select></div>
      <div><label for="supplier_gstin">Supplier GSTIN (needed for ITC)</label><input id="supplier_gstin" name="supplier_gstin" class="upper" value="<?= old('supplier_gstin') ?>" maxlength="15"><?= field_error('supplier_gstin') ?></div>
    </div>
    <label class="check"><input type="checkbox" name="itc_eligible" value="1" <?= old('itc_eligible') === '1' ? 'checked' : '' ?>> Claim input tax credit on this bill</label>
    <p class="hint">ITC is recorded only when the supplier GSTIN is given and the expense is eligible (for example, food, personal use and some vehicle costs are blocked under section 17(5)). Otherwise the GST is added to the expense.</p>
    <button type="submit" class="btn">Save expense</button>
    <a class="btn btn-secondary" href="<?= e(url('/expenses')) ?>">Cancel</a>
  </form>
</section>
