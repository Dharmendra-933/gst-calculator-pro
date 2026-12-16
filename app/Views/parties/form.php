<?php $v = static fn (string $k, string $d = '') => old($k, $party[$k] ?? $d); $type = $party['party_type'] ?? $role; ?>
<div class="page-head"><h2><?= e($party ? 'Edit ' . $party['name'] : 'New ' . strtolower($label)) ?></h2></div>
<section class="card">
  <form method="post" action="<?= e(url($party ? $base . '/' . (int) $party['id'] : $base)) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="grid-2">
      <div><label for="name">Name</label><input id="name" name="name" value="<?= $v('name') ?>" required maxlength="190"><?= field_error('name') ?></div>
      <div><label for="party_type">Type</label>
        <select id="party_type" name="party_type">
          <?php foreach (['customer' => 'Customer', 'supplier' => 'Supplier', 'both' => 'Customer and supplier'] as $k => $t): ?>
            <option value="<?= e($k) ?>" <?= old('party_type', $type) === $k ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select><?= field_error('party_type') ?></div>
      <div><label for="gstin">GSTIN <span class="muted small">(leave blank if unregistered)</span></label><input id="gstin" name="gstin" class="upper" value="<?= $v('gstin') ?>" maxlength="15" autocomplete="off"><?= field_error('gstin') ?></div>
      <div><label for="state_code">State</label>
        <select id="state_code" name="state_code">
          <?php foreach ($states as $code => $name): ?><option value="<?= e($code) ?>" <?= old('state_code', $party['state_code'] ?? $companyState) === (string) $code ? 'selected' : '' ?>><?= e($code . ' - ' . $name) ?></option><?php endforeach; ?>
        </select><?= field_error('state_code') ?></div>
      <div><label for="address">Address</label><input id="address" name="address" value="<?= $v('address') ?>" maxlength="255"><?= field_error('address') ?></div>
      <div><label for="city">City</label><input id="city" name="city" value="<?= $v('city') ?>" maxlength="100"><?= field_error('city') ?></div>
      <div><label for="pincode">PIN code</label><input id="pincode" name="pincode" value="<?= $v('pincode') ?>" maxlength="6" inputmode="numeric"><?= field_error('pincode') ?></div>
      <div><label for="phone">Phone</label><input id="phone" name="phone" value="<?= $v('phone') ?>" maxlength="20"><?= field_error('phone') ?></div>
      <div><label for="email">Email</label><input id="email" name="email" type="email" value="<?= $v('email') ?>" maxlength="190"><?= field_error('email') ?></div>
    </div>
    <?php if (!$party): ?>
    <div class="grid-2">
      <div><label for="opening_balance">Opening balance (Rs)</label><input id="opening_balance" name="opening_balance" value="<?= old('opening_balance', '0') ?>" inputmode="decimal"><?= field_error('opening_balance') ?></div>
      <div><label for="opening_type">Opening balance is</label>
        <select id="opening_type" name="opening_type">
          <option value="receivable" <?= old('opening_type', $role === 'customer' ? 'receivable' : 'payable') === 'receivable' ? 'selected' : '' ?>>Receivable (they owe you)</option>
          <option value="payable" <?= old('opening_type', $role === 'customer' ? 'receivable' : 'payable') === 'payable' ? 'selected' : '' ?>>Payable (you owe them)</option>
        </select></div>
    </div>
    <p class="hint">The opening balance is posted once, dated the first day of the current financial year, and cannot be edited later (post a journal entry to correct it).</p>
    <?php endif; ?>
    <button type="submit" class="btn">Save</button>
    <a class="btn btn-secondary" href="<?= e(url($party ? $base . '/' . (int) $party['id'] : $base)) ?>">Cancel</a>
  </form>
</section>
