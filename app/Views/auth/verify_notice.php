<h1>Confirm your email</h1>
<p class="sub">We sent a confirmation link to <strong><?= e($email) ?></strong>. Click it to finish setting up your account. The link is valid for 24 hours.</p>
<form method="post" action="<?= e(url('/verify-email/resend')) ?>" class="auth-form">
  <?= csrf_field() ?>
  <button type="submit" class="site-btn site-btn-block">Send the link again</button>
</form>
<form method="post" action="<?= e(url('/logout')) ?>" class="auth-form">
  <?= csrf_field() ?>
  <p class="auth-alt">Wrong address or another account? <button type="submit" class="text-link">Log out</button></p>
</form>
<p class="help">Can't find it? Check your spam or promotions folder.</p>
