<section class="card">
  <h2>Step 3 of 3: Application, business profile and administrator</h2>
  <form method="post" action="<?= e(url('/install/run')) ?>" novalidate>
    <?= csrf_field() ?>
    <fieldset>
      <legend>Application</legend>
      <label for="app_url">Application URL</label>
      <input id="app_url" name="app_url" value="<?= old('app_url', $detectedUrl) ?>" required>
      <p class="hint">Used in emailed links. Works for a main domain, subdomain or subdirectory.</p>
      <?= field_error('app_url') ?>
      <label class="check"><input type="checkbox" name="force_https" value="1" <?= $https ? 'checked' : 'disabled' ?>> Force HTTPS</label>
      <?php if (!$https): ?><p class="hint">Open the installer over https:// to enable this option.</p><?php endif; ?>
    </fieldset>
    <fieldset>
      <legend>Business profile</legend>
      <label for="company_name">Business / trade name</label>
      <input id="company_name" name="company_name" value="<?= old('company_name') ?>" required maxlength="190">
      <?= field_error('company_name') ?>
      <label for="legal_name">Legal name (as per GST registration)</label>
      <input id="legal_name" name="legal_name" value="<?= old('legal_name') ?>" maxlength="190">
      <?= field_error('legal_name') ?>
      <label for="state_code">State / UT</label>
      <select id="state_code" name="state_code" required>
        <option value="">Select...</option>
        <?php foreach ($states as $code => $name): ?>
          <option value="<?= e($code) ?>" <?= old('state_code') === (string) $code ? 'selected' : '' ?>><?= e($code . ' - ' . $name) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error('state_code') ?>
      <label for="gstin">GSTIN (optional)</label>
      <input id="gstin" name="gstin" value="<?= old('gstin') ?>" maxlength="15" class="upper">
      <?= field_error('gstin') ?>
      <label for="pan">PAN (optional)</label>
      <input id="pan" name="pan" value="<?= old('pan') ?>" maxlength="10" class="upper">
      <?= field_error('pan') ?>
      <label for="address_line1">Address</label>
      <input id="address_line1" name="address_line1" value="<?= old('address_line1') ?>" maxlength="190">
      <div class="grid-2">
        <div><label for="city">City</label><input id="city" name="city" value="<?= old('city') ?>" maxlength="100"></div>
        <div><label for="pincode">PIN code</label><input id="pincode" name="pincode" value="<?= old('pincode') ?>" maxlength="6" inputmode="numeric"><?= field_error('pincode') ?></div>
      </div>
      <div class="grid-2">
        <div><label for="phone">Phone</label><input id="phone" name="phone" value="<?= old('phone') ?>" maxlength="20"><?= field_error('phone') ?></div>
        <div><label for="company_email">Business email</label><input id="company_email" name="company_email" type="email" value="<?= old('company_email') ?>"><?= field_error('company_email') ?></div>
      </div>
    </fieldset>
    <fieldset>
      <legend>Super administrator</legend>
      <label for="admin_name">Full name</label>
      <input id="admin_name" name="admin_name" value="<?= old('admin_name') ?>" required maxlength="120">
      <?= field_error('admin_name') ?>
      <label for="admin_email">Email (used to log in)</label>
      <input id="admin_email" name="admin_email" type="email" value="<?= old('admin_email') ?>" required autocomplete="username">
      <?= field_error('admin_email') ?>
      <label for="password">Password</label>
      <input id="password" name="password" type="password" required autocomplete="new-password">
      <p class="hint">At least <?= (int) config('security.password_min_length', 10) ?> characters with three of: lowercase, uppercase, digit, symbol. There is no default password.</p>
      <?= field_error('password') ?>
      <label for="password_confirmation">Confirm password</label>
      <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
      <?= field_error('password_confirmation') ?>
    </fieldset>
    <label class="check"><input type="checkbox" name="demo" value="1"> Install demo data (a few sample calculations clearly labelled DEMO)</label>
    <button type="submit" class="btn">Install now</button>
  </form>
</section>
