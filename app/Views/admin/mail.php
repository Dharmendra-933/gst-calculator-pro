<h2>Administration</h2>
<?= App\Core\View::render('admin/_tabs', [], null) ?>
<?php $st = $status['status']; ?>
<div class="alert <?= $st === 'ok' ? 'alert-success' : ($st === 'failed' ? 'alert-error' : 'alert-warning') ?>">
  <span><?= [
    'not_configured' => 'Email is not configured. Password resets, email verification and GST reminders cannot be sent until it is.',
    'untested' => 'Settings are saved but have not been tested. Send a test email below.',
    'ok' => 'Working: a test email was sent successfully on ' . e((string) $status['at']) . '.',
    'failed' => 'The last test on ' . e((string) $status['at']) . ' failed: ' . e($status['detail']),
  ][$st] ?></span>
</div>
<?php if (!$libraryOk): ?><div class="alert alert-error"><span>The PHPMailer library is missing (lib/PHPMailer). Re-upload the lib folder.</span></div><?php endif; ?>
<?php if (!$configWritable): ?><div class="alert alert-error"><span>config/config.php is not writable, so settings cannot be saved here. Set its permission to 640 (owner read/write).</span></div><?php endif; ?>
<div class="grid-2">
  <section class="card">
    <h3>SMTP settings</h3>
    <form method="post" action="<?= e(url('/admin/mail')) ?>" autocomplete="off">
      <?= csrf_field() ?>
      <label class="check"><input type="checkbox" name="enabled" value="1" <?= $mail['enabled'] ? 'checked' : '' ?>> Enable email</label>
      <div class="grid-2">
        <div><label for="host">SMTP server</label><input id="host" name="host" value="<?= e(old('host', $mail['host'])) ?>" placeholder="mail.yourdomain.com" required><?= field_error('host') ?></div>
        <div class="grid-2">
          <div><label for="port">Port</label><input id="port" name="port" type="number" value="<?= e(old('port', (string) $mail['port'])) ?>" required><?= field_error('port') ?></div>
          <div><label for="encryption">Security</label>
            <select id="encryption" name="encryption">
              <?php foreach (['ssl' => 'SSL (port 465)', 'tls' => 'TLS (port 587)', 'none' => 'None'] as $k => $v): ?>
                <option value="<?= e($k) ?>" <?= old('encryption', $mail['encryption']) === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select></div>
        </div>
      </div>
      <label for="username">Username (full email address)</label>
      <input id="username" name="username" value="<?= e(old('username', $mail['username'])) ?>" placeholder="noreply@yourdomain.com" autocomplete="off">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="new-password" placeholder="<?= $mail['has_password'] ? 'Saved - leave blank to keep it' : 'Email account password' ?>">
      <?php if ($mail['has_password']): ?><label class="check"><input type="checkbox" name="clear_password" value="1"> Remove the saved password</label><?php endif; ?>
      <div class="grid-2">
        <div><label for="from_email">From email</label><input id="from_email" name="from_email" type="email" value="<?= e(old('from_email', $mail['from_email'])) ?>" required><?= field_error('from_email') ?></div>
        <div><label for="from_name">From name</label><input id="from_name" name="from_name" value="<?= e(old('from_name', $mail['from_name'])) ?>" required><?= field_error('from_name') ?></div>
      </div>
      <p class="hint">The password is stored only in config/config.php (outside the public folder) and is never shown again.</p>
      <button type="submit" class="btn">Save email settings</button>
    </form>
  </section>
  <section class="card">
    <h3>Send a test email</h3>
    <form method="post" action="<?= e(url('/admin/mail/test')) ?>">
      <?= csrf_field() ?>
      <label for="to">Send to</label>
      <input id="to" name="to" type="email" value="<?= e((string) ($authUser['email'] ?? '')) ?>">
      <?= field_error('to') ?>
      <button type="submit" class="btn">Send test email</button>
    </form>
    <h3 class="mt">cPanel values</h3>
    <ol class="steps-list">
      <li>cPanel &gt; <strong>Email Accounts</strong> &gt; Create, e.g. <code>noreply@yourdomain.com</code>.</li>
      <li>Click <strong>Connect Devices</strong> next to it. Use the <em>Secure SSL/TLS Settings</em>: outgoing server (usually <code>mail.yourdomain.com</code>), SMTP port <code>465</code>, security SSL.</li>
      <li>Username is the full email address; the password is that mailbox's password.</li>
      <li>Use the same address as "From email", so your domain's SPF/DKIM checks pass (cPanel &gt; Email Deliverability).</li>
    </ol>
  </section>
</div>
