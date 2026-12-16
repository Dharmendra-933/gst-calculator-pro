<section class="card narrow">
  <h2>Change password</h2>
  <form method="post" action="<?= e(url('/account/password')) ?>" novalidate>
    <?= csrf_field() ?>
    <label for="current_password">Current password</label>
    <input type="password" id="current_password" name="current_password" required autocomplete="current-password" maxlength="200">
    <?= field_error('current_password') ?>
    <label for="password">New password</label>
    <input type="password" id="password" name="password" required autocomplete="new-password" maxlength="200">
    <p class="hint">At least <?= (int) config('security.password_min_length', 10) ?> characters with three of: lowercase, uppercase, digit, symbol.</p>
    <?= field_error('password') ?>
    <label for="password_confirmation">Confirm new password</label>
    <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" maxlength="200">
    <?= field_error('password_confirmation') ?>
    <button type="submit" class="btn">Change password</button>
  </form>
</section>

<section class="card narrow">
  <h2>Email notifications</h2>
  <form method="post" action="<?= e(url('/account/notifications')) ?>">
    <?= csrf_field() ?>
    <label class="check"><input type="checkbox" name="notify_gst_reminders" value="1" <?= !isset($authUser['notify_gst_reminders']) || $authUser['notify_gst_reminders'] ? 'checked' : '' ?>> Email me before GST due dates (owners and accountants)</label>
    <p class="hint">Sent a few days before standard GST return and payment dates, only when email is set up on this site.</p>
    <button type="submit" class="btn">Save preference</button>
  </form>
</section>
