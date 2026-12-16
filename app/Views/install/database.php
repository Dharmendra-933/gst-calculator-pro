<section class="card narrow">
  <h2>Step 2 of 3: Database</h2>
  <p class="muted">Create the database and user in cPanel &gt; MySQL Database Wizard first, and give the user ALL PRIVILEGES on the database.</p>
  <form method="post" action="<?= e(url('/install/database')) ?>" novalidate>
    <?= csrf_field() ?>
    <label for="db_host">Database host</label>
    <input id="db_host" name="db_host" value="<?= old('db_host', $db['host'] ?? 'localhost') ?>" required>
    <?= field_error('db_host') ?>
    <label for="db_port">Port</label>
    <input id="db_port" name="db_port" inputmode="numeric" value="<?= old('db_port', (string) ($db['port'] ?? 3306)) ?>" required>
    <?= field_error('db_port') ?>
    <label for="db_name">Database name</label>
    <input id="db_name" name="db_name" value="<?= old('db_name', $db['name'] ?? '') ?>" required placeholder="cpaneluser_gst">
    <?= field_error('db_name') ?>
    <label for="db_user">Database user</label>
    <input id="db_user" name="db_user" value="<?= old('db_user', $db['user'] ?? '') ?>" required autocomplete="off">
    <?= field_error('db_user') ?>
    <label for="db_pass">Database password</label>
    <input type="password" id="db_pass" name="db_pass" autocomplete="new-password">
    <?= field_error('db_pass') ?>
    <button type="submit" class="btn">Test connection and continue</button>
  </form>
</section>
