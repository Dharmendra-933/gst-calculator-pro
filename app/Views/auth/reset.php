<h1>Choose a new password</h1>
<p class="sub">Pick a strong password you don't use anywhere else.</p>
<form method="post" action="<?= e(url('/reset-password')) ?>" class="auth-form" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <div class="field">
    <label for="password">New password</label>
    <div class="pw-wrap">
      <input type="password" id="password" name="password" required autocomplete="new-password" maxlength="200">
      <button type="button" class="pw-toggle" data-toggle="password" hidden>Show</button>
    </div>
    <div class="pw-meter" id="pw-meter" data-score="0" aria-hidden="true"><span></span></div>
    <p class="help">At least <?= (int) config('security.password_min_length', 10) ?> characters, using three of: lowercase, uppercase, digits, symbols.</p>
    <?= field_error('password') ?>
  </div>
  <div class="field">
    <label for="password_confirmation">Confirm new password</label>
    <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" maxlength="200">
    <?= field_error('password_confirmation') ?>
  </div>
  <button type="submit" class="site-btn site-btn-block">Update password</button>
</form>
