<h1>Create your free account</h1>
<p class="sub">Set up your login and your business. It takes about a minute.</p>
<form method="post" action="<?= e(url('/register')) ?>" class="auth-form" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="_ft" value="<?= e($formToken) ?>">
  <div class="hp-field" aria-hidden="true">
    <label for="website">Leave this field empty</label>
    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
  </div>

  <p class="form-section-title">About you</p>
  <div class="field">
    <label for="name">Full name</label>
    <input id="name" name="name" value="<?= old('name') ?>" required maxlength="120" autocomplete="name" placeholder="e.g. Priya Sharma">
    <?= field_error('name') ?>
  </div>
  <div class="field">
    <label for="email">Work email</label>
    <input type="email" id="email" name="email" value="<?= old('email') ?>" required maxlength="190" autocomplete="email" placeholder="you@business.com">
    <?= field_error('email') ?>
  </div>
  <div class="grid-2">
    <div class="field">
      <label for="password">Password</label>
      <div class="pw-wrap">
        <input type="password" id="password" name="password" required autocomplete="new-password" maxlength="200" aria-describedby="pw-help">
        <button type="button" class="pw-toggle" data-toggle="password" hidden>Show</button>
      </div>
      <div class="pw-meter" id="pw-meter" data-score="0" aria-hidden="true"><span></span></div>
      <?= field_error('password') ?>
    </div>
    <div class="field">
      <label for="password_confirmation">Confirm password</label>
      <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" maxlength="200">
      <?= field_error('password_confirmation') ?>
    </div>
  </div>
  <p class="help" id="pw-help">At least <?= (int) config('security.password_min_length', 10) ?> characters, using three of: lowercase, uppercase, digits, symbols.</p>

  <p class="form-section-title">Your business</p>
  <div class="field">
    <label for="company_name">Business name</label>
    <input id="company_name" name="company_name" value="<?= old('company_name') ?>" required maxlength="190" autocomplete="organization" placeholder="e.g. Sharma Traders">
    <?= field_error('company_name') ?>
  </div>
  <div class="grid-2">
    <div class="field">
      <label for="state_code">State / UT</label>
      <select id="state_code" name="state_code" required>
        <option value="">Select state</option>
        <?php foreach ($states as $code => $name): ?>
          <option value="<?= e($code) ?>" <?= old('state_code') === (string) $code ? 'selected' : '' ?>><?= e($name) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error('state_code') ?>
    </div>
    <div class="field">
      <label for="gstin">GSTIN <span class="help">(optional)</span></label>
      <input id="gstin" name="gstin" class="upper" value="<?= old('gstin') ?>" maxlength="15" autocomplete="off" placeholder="15 characters">
      <?= field_error('gstin') ?>
    </div>
  </div>

  <label class="check-row">
    <input type="checkbox" name="terms" value="1" <?= old('terms') === '1' ? 'checked' : '' ?> required>
    <span>I agree to use this service lawfully and understand that calculations are aids. I will check rates against official GST notifications.</span>
  </label>
  <?= field_error('terms') ?>

  <button type="submit" class="site-btn site-btn-block">Create account</button>
</form>
<p class="auth-alt">Already have an account? <a href="<?= e(url('/login')) ?>">Log in</a></p>
