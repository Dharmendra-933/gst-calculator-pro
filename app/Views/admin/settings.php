<h2>Administration</h2>
<?= App\Core\View::render('admin/_tabs', [], null) ?>
<form method="post" action="<?= e(url('/admin/settings')) ?>">
  <?= csrf_field() ?>
  <div class="grid-2">
    <section class="card">
      <h3>Sign-up</h3>
      <label class="check"><input type="checkbox" name="registration_enabled" value="1" <?= $values['registration_enabled'] ? 'checked' : '' ?>> Allow public sign-up at /register</label>
      <p class="hint">When off, the sign-up page returns "not found" and every sign-up link is hidden. Existing users can still log in.</p>
      <label class="check"><input type="checkbox" name="registration_require_verification" value="1" <?= $values['registration_require_verification'] ? 'checked' : '' ?>> Require new users to confirm their email</label>
      <p class="hint"><?= $mailReady ? 'Active: new users must click the link in their email before using the app.'
        : '<span class="warn">Not active yet:</span> email (SMTP) is not configured, so verification cannot be sent. It switches on automatically once email works.' ?></p>
    </section>
    <section class="card">
      <h3>GST reminders</h3>
      <label class="check"><input type="checkbox" name="gst_reminders_enabled" value="1" <?= $values['gst_reminders_enabled'] ? 'checked' : '' ?>> Email upcoming GST due dates to company owners and accountants</label>
      <label for="gst_reminder_days">Send this many days before the due date</label>
      <input type="number" id="gst_reminder_days" name="gst_reminder_days" min="1" max="15" value="<?= (int) $values['gst_reminder_days'] ?>">
      <?= field_error('gst_reminder_days') ?>
      <label for="mail_max_per_run">Maximum emails per cron run</label>
      <input type="number" id="mail_max_per_run" name="mail_max_per_run" min="1" max="500" value="<?= (int) $values['mail_max_per_run'] ?>">
      <p class="hint">Keeps you under your host's hourly email limit (often 100-500 per hour on shared hosting). Remaining reminders go out on the next run.</p>
      <?= field_error('mail_max_per_run') ?>
    </section>
    <section class="card">
      <h3>Backups</h3>
      <label class="check"><input type="checkbox" name="backup_daily_enabled" value="1" <?= $values['backup_daily_enabled'] ? 'checked' : '' ?>> Back up the database every day (after 2 am, needs the cron job)</label>
      <label for="backup_keep">Scheduled backups to keep</label>
      <input type="number" id="backup_keep" name="backup_keep" min="1" max="60" value="<?= (int) $values['backup_keep'] ?>">
      <p class="hint">Older scheduled backups are deleted automatically. Manual and pre-update backups are kept until you delete them.</p>
      <?= field_error('backup_keep') ?>
    </section>
  </div>
  <button type="submit" class="btn">Save settings</button>
</form>
