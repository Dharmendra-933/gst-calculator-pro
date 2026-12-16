<h1>Reset your password</h1>
<p class="sub">Enter the email you signed up with and we'll send you a reset link.</p>
<?php if (!$mailReady): ?>
  <div class="alert alert-warning"><span>Email (SMTP) is not set up on this installation, so reset links can't be emailed.
    Ask your administrator to reset your password. The server administrator can run
    <code>php cli/reset-password.php your@email</code> from the cPanel Terminal.</span></div>
<?php endif; ?>
<form method="post" action="<?= e(url('/forgot-password')) ?>" class="auth-form" novalidate>
  <?= csrf_field() ?>
  <div class="field">
    <label for="email">Account email</label>
    <input type="email" id="email" name="email" value="<?= old('email') ?>" required maxlength="190" autocomplete="email" placeholder="you@business.com">
    <?= field_error('email') ?>
  </div>
  <button type="submit" class="site-btn site-btn-block">Send reset link</button>
</form>
<p class="auth-alt"><a href="<?= e(url('/login')) ?>">&larr; Back to log in</a></p>
