<div class="page-head"><h2>Business profile</h2></div>
<section class="card">
  <p class="hint">These details print on your invoices and are needed for e-invoice JSON. The state (<?= e($c['state_code'] . ' - ' . ($states[$c['state_code']] ?? '')) ?>) decides CGST/SGST or IGST on every document, so it cannot be changed here.</p>
  <form method="post" action="<?= e(url('/company/profile')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="grid-2">
      <div><label for="name">Business (trade) name</label><input id="name" name="name" value="<?= old('name', $c['name']) ?>" required maxlength="190"><?= field_error('name') ?></div>
      <div><label for="legal_name">Legal name (as per PAN)</label><input id="legal_name" name="legal_name" value="<?= old('legal_name', (string) $c['legal_name']) ?>" maxlength="190"><?= field_error('legal_name') ?></div>
      <div><label for="gstin">GSTIN</label><input id="gstin" name="gstin" class="upper" value="<?= old('gstin', (string) $c['gstin']) ?>" maxlength="15" autocomplete="off"><?= field_error('gstin') ?></div>
      <div><label for="phone">Phone</label><input id="phone" name="phone" value="<?= old('phone', (string) $c['phone']) ?>" maxlength="20"><?= field_error('phone') ?></div>
      <div><label for="address_line1">Address line 1</label><input id="address_line1" name="address_line1" value="<?= old('address_line1', (string) $c['address_line1']) ?>" maxlength="190"><?= field_error('address_line1') ?></div>
      <div><label for="address_line2">Address line 2</label><input id="address_line2" name="address_line2" value="<?= old('address_line2', (string) $c['address_line2']) ?>" maxlength="190"><?= field_error('address_line2') ?></div>
      <div><label for="city">City</label><input id="city" name="city" value="<?= old('city', (string) $c['city']) ?>" maxlength="100"><?= field_error('city') ?></div>
      <div><label for="pincode">PIN code</label><input id="pincode" name="pincode" value="<?= old('pincode', (string) $c['pincode']) ?>" maxlength="6" inputmode="numeric"><?= field_error('pincode') ?></div>
      <div><label for="email">Email</label><input id="email" name="email" type="email" value="<?= old('email', (string) $c['email']) ?>" maxlength="190"><?= field_error('email') ?></div>
    </div>
    <button type="submit" class="btn">Save profile</button>
  </form>
</section>
