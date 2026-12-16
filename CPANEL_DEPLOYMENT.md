# cPanel Deployment

Nothing runs permanently except Apache and PHP, which your hosting already provides. There is no Node.js, no daemon and no build step.

## Deployment layouts

### Option 1 - Subdomain or addon domain (recommended)
Create the subdomain (cPanel > Domains). Set its **Document Root** to `gst-calculator-pro/public`. Only `public/` is then reachable from the web, and `app/`, `config/` and `storage/` sit outside the web root.

### Option 2 - Main domain
cPanel > Domains > (primary domain) > Manage lets you change the document root on many hosts. Point it to `gst-calculator-pro/public`.
If your host does not allow that, use Option 3 inside `public_html`.

### Option 3 - Subdirectory (e.g. `https://example.com/gst/`)
Extract the whole package into `public_html/gst/`. The root `.htaccess`:
- forwards every request into `public/`;
- returns **403** for `app/`, `config/`, `storage/`, `database/`, `cron/`, `cli/`, `vendor/`, `tests/`, `*.md` and `*.sql`.

Every folder also has its own deny-all `.htaccess` as a second layer. After installing, check that `https://example.com/gst/config/config.php` and `https://example.com/gst/storage/installed.lock` both return 403.

URLs, cookies and redirects adapt to the subdirectory automatically (they are derived from `SCRIPT_NAME`).

## Step-by-step
1. Upload the ZIP with File Manager and extract it.
2. MySQL Database Wizard: create the database and user, and grant ALL PRIVILEGES.
3. Set the document root (Option 1/2), or use Option 3.
4. Select PHP Version: choose PHP 8.2 or 8.3 and enable `pdo_mysql`, `bcmath`, `mbstring`, `openssl`, `zlib` (backups), `fileinfo`, `zip`, `gd`.
5. SSL/TLS Status: run AutoSSL.
6. Open `/install` and complete the wizard (see INSTALLATION.md).
7. Cron Jobs: add the every-5-minutes command (see "Cron job" below).
8. Log in, then set up email in Admin > Email (see "Email / SMTP" below) and check Admin > System health.

## Git Version Control (optional)
You can clone the repository with cPanel > Git Version Control and deploy from it. `config/config.php`, `storage/installed.lock` and `vendor/` are git-ignored, so pulls never overwrite your settings.

## Cron job (required for backups, reminders and the job queue)
Placeholders: `CPANEL_USER` = your cPanel username; `APP_DIR` = the folder you extracted the app into (e.g. `/home/CPANEL_USER/gst-calculator-pro`).

1. cPanel > **Cron Jobs**. Under "Add New Cron Job", choose **Once Per Five Minutes** (`*/5 * * * *`).
2. Command (Admin > Cron shows this line with your real path filled in):
   ```
   /usr/local/bin/php APP_DIR/cron/cron.php >/dev/null 2>&1
   ```
   If your host runs several PHP versions, use the one selected for the site, e.g. `/opt/cpanel/ea-php83/root/usr/bin/php`. cPanel > Terminal: `ls /opt/cpanel/` lists them.
3. Optional: put your email in "Cron Email" only while testing. Remove it afterwards, or you get an email every 5 minutes.
4. Wait 5 to 10 minutes, then open **Admin > Cron**. It is working only when "Recent runs" shows a run with status **ok**. Until then the dashboard and Admin show cron as "Never run".

What one cron line does:

| Task | When | Notes |
|---|---|---|
| Job queue | every run | background jobs, retries |
| Maintenance | hourly | purges expired logins, reset tokens, old sessions, cron logs older than 30 days |
| Database backup | once a day, first run after 02:00 | keeps the newest N scheduled backups (Admin > Settings, default 7) |
| GST reminders | once a day, first run after 09:00 | only when email works and reminders are on |

To test by hand in Terminal: `php APP_DIR/cron/cron.php --task=backup --task=maintenance`

## Email / SMTP (required for verification, password resets and reminders)
1. cPanel > **Email Accounts** > Create, e.g. `noreply@YOUR_DOMAIN`, with a strong password.
2. On that account, click **Connect Devices** and note the "Secure SSL/TLS Settings": outgoing server (usually `mail.YOUR_DOMAIN`) and SMTP port (465).
3. In the app: **Admin > Email**. Enter:
   - SMTP server: `mail.YOUR_DOMAIN`
   - Port: `465`, Security `SSL`. If 465 is blocked, use `587` with `TLS`.
   - Username: the full address `noreply@YOUR_DOMAIN`
   - Password: `EMAIL_ACCOUNT_PASSWORD` (it is saved only in `config/config.php` and never shown again)
   - From email: the same address. From name: e.g. AMJAM Solutions.
   - Tick "Enable email" and save.
4. Click **Send test email** to an inbox you can check. Email counts as working only when the page shows "Test email sent" **and** the message arrives (check spam too).
5. Deliverability: in cPanel > **Email Deliverability**, repair or enable SPF and DKIM for the domain.
6. Hosts limit emails per hour. Set "Maximum emails per cron run" in Admin > Settings below that limit.

When email is working and "Require new users to confirm their email" is on (Admin > Settings), new sign-ups must click the link in their email before using the app. Existing users are not affected.

## Backups
- **In the app:** Admin > Backups > "Back up now". Daily backups run automatically through the cron job. Files are `.sql.gz` in `APP_DIR/storage/backups/`, which is not web-accessible.
- **Download copies off the server regularly** (Admin > Backups > Download). A backup on the same server does not protect against losing the account.
- **cPanel > Backup** (full home directory + database) is still recommended before major changes.

### Restoring a backup (replaces the whole database)
1. Take a fresh backup of the current state first.
2. cPanel > phpMyAdmin > select the database > **Import** > choose the `.sql.gz` file > Go.
   Terminal alternative: `gunzip < BACKUP_FILE.sql.gz | mysql -u DB_USER -p DB_NAME`
3. The file drops and recreates each table, so everything after the backup time is lost. That is why the app has no one-click restore.

## Updating safely (keeps all existing data)
Release ZIPs never contain `config/config.php`, `storage/installed.lock`, sessions, logs, uploads or backups, so extracting over your installation cannot overwrite your settings or data.

1. **Back up:** Admin > Backups > Back up now, then Download it. A cPanel > Backup of the home directory is also recommended.
2. Upload `gst-calculator-pro-VERSION.zip` to `APP_DIR` with File Manager. Optionally compare its SHA-256 with the `.sha256` file.
3. Select the ZIP > **Extract** into `APP_DIR`, and confirm overwriting existing files. Do not delete the folder first.
4. Log in as super admin and open **Admin > Updates**. It lists pending database migrations. Click **Back up and apply update**:
   - It takes a pre-update backup first. If the backup fails, the update stops and nothing is changed.
   - Then it applies the migrations and records the new version.
   - Terminal alternative: `php APP_DIR/cli/migrate.php` (lists pending), then `php APP_DIR/cli/migrate.php --yes`.
5. Check Admin > System health: migrations "Up to date", version files = database.

Migrations only add tables and columns. They never delete business data. Every update is recorded in the `app_updates` table.

**Rollback:** restore the pre-update backup (see "Restoring a backup"), then re-extract the previous release ZIP.

### Upgrading to 0.5.1
- Design-only release: no migration. Upload the files over 0.5.0 (keep `config/config.php` and `storage/`), then hard-refresh the browser (Ctrl+F5) so the new `app.css` loads.

### Upgrading to 0.5.0
- Migration `2026_12_003_business` only adds new tables (parties, products, invoices, payments, expenses, accounts, journals, stock). Existing data is untouched.
- Admin > Updates takes a backup automatically before applying it, because the backups table exists from 0.4.0.
- After updating, fill in **Business profile** (sidebar) with your GSTIN, address and PIN code. They print on invoices and are required for e-invoice JSON.

### Upgrading from 0.3.x to 0.4.0
- Migration `2026_12_002_platform_ops` adds email-verification, cron-log, reminder-log and backup tables and two `users` columns. Existing users are marked as verified, so nobody is locked out.
- On this first upgrade the `backups` table does not exist yet, so Admin > Updates cannot take its own backup. **Take a cPanel/phpMyAdmin backup before clicking "Back up and apply update".**
- After updating, add the cron job and set up email (sections above), then check Admin > System health.

## Building a release ZIP (developers)
`php cli/package.php` writes `dist/gst-calculator-pro-VERSION.zip` and a `.sha256` file. The script refuses to finish if any settings, session, log or backup file ends up in the ZIP.

## Resource notes for shared hosting (about 2 GB RAM)
- One PDO connection per request; lists are paginated on the server; CSV exports stream in chunks of 500 rows.
- Cron work is time-boxed (45 s per run) and protected by a lock file, so runs never overlap.
- Static assets are cached for 30 days and compressed by `mod_deflate`.
- Redis and Memcached are optional and not required.
