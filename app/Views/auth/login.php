<h1>Welcome back</h1>
<p class="sub">Log in to your <?= e(brand()) ?> account.</p>
<form method="post" action="<?= e(url('/login')) ?>" class="auth-form" novalidate>
  <?= csrf_field() ?>
  <div class="field">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= old('email') ?>" required autocomplete="username" maxlength="190" placeholder="you@business.com" autofocus>
    <?= field_error('email') ?>
  </div>
  <div class="field">
    <div class="label-row"><label for="password">Password</label><a href="<?= e(url('/forgot-password')) ?>">Forgot password?</a></div>
    <div class="pw-wrap">
      <input type="password" id="password" name="password" required autocomplete="current-password" maxlength="200">
      <button type="button" class="pw-toggle" data-toggle="password" hidden>Show</button>
    </div>
    <?= field_error('password') ?>
  </div>
  <button type="submit" class="site-btn site-btn-block">Log in</button>
</form>
<?php if (registration_open()): ?>
  <p class="auth-alt">Don't have an account? <a href="<?= e(url('/register')) ?>">Sign up free</a></p>
<?php endif; ?>
