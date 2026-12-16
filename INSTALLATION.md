# Installation

## Requirements
| Item | Minimum | Where to set it in cPanel |
|---|---|---|
| PHP | 8.1 (8.2/8.3 recommended) | Select PHP Version / MultiPHP Manager |
| Extensions (required) | pdo_mysql, bcmath, mbstring, json, openssl, session, fileinfo | Select PHP Version > Extensions |
| Extensions (recommended) | zip, gd (needed by later modules); curl, intl optional | same |
| Database | MySQL 5.7+ / 8.x or MariaDB 10.3+ with InnoDB | MySQL Databases |
| memory_limit | 128M+ | Select PHP Version > Options |
| HTTPS | Strongly recommended | SSL/TLS Status (AutoSSL, free) |

The installer checks all of these and shows what is missing.

## Option A - Browser installer (recommended)
1. **Upload:** cPanel > File Manager, upload `gst-calculator-pro.zip` to your home folder (for example `/home/USER/`), then **Extract**.
2. **Database:** cPanel > MySQL Database Wizard:
   - create a database (for example `USER_gst`);
   - create a user with a strong password;
   - tick **ALL PRIVILEGES**.
3. **Document root:** point the domain or subdomain at `/home/USER/gst-calculator-pro/public`. Other layouts: see CPANEL_DEPLOYMENT.md.
4. **Permissions:** `config/` and `storage/` (with its subfolders) must be writable by PHP. 755 works on most cPanel servers (PHP runs as your user).
5. **Run the installer** at `https://your-domain/install`:
   - Step 1: requirement checks.
   - Step 2: database host (usually `localhost`), port `3306`, database name, user and password. The connection is tested and the database must be empty.
   - Step 3: application URL, business profile (state is required; GSTIN and PAN are validated if entered), and the super administrator. **There is no default password.**
   - Optional: tick *Install demo data*. This adds two sample calculations labelled DEMO.
6. When finished, the installer writes `config/config.php` and `storage/installed.lock`, and locks itself. `/install` then returns 404.
7. **Cron job:** see below.

## Option B - Manual install (phpMyAdmin)
1. Import `database/install.sql` into the empty database with phpMyAdmin.
2. Copy `config/config.example.php` to `config/config.php` and fill in the `db` and `app` values. Generate `app.key` with `php -r "echo bin2hex(random_bytes(32));"`.
3. In cPanel Terminal: `php cli/create-admin.php "Your Name" you@example.com "Business Name" 27` (the last value is the 2-digit GST state code). It asks for the password, then creates the admin and the company and locks the installer.

## Cron job
cPanel > Cron Jobs > *Once Per Five Minutes*:
```
/usr/local/bin/php /home/USER/gst-calculator-pro/cron/cron.php >/dev/null 2>&1
```
The PHP path can differ between hosts. Run `which php` in Terminal, or use the path cPanel shows (e.g. `/opt/cpanel/ea-php83/root/usr/bin/php`). Admin > Cron shows the exact command for your server and every recent run. Cron is working only when a run with status "ok" appears there.

## SMTP (email)
Email uses an ordinary cPanel email account. No paid service is needed, and PHPMailer is already bundled in `lib/` (no Composer).
1. cPanel > Email Accounts: create, for example, `noreply@YOUR_DOMAIN`. Open **Connect Devices** to see the SMTP server and port.
2. Log in as super admin > **Admin > Email**: enter the server, port (465 SSL or 587 TLS), full email address and password, tick "Enable email" and save. The password is stored only in `config/config.php`.
3. Click **Send test email**. Email is working only once the test succeeds and the message arrives.

Shared hosts limit outgoing mail (often 100-500 per hour). Set "Maximum emails per cron run" in Admin > Settings below your plan's limit. Full steps: [CPANEL_DEPLOYMENT.md](CPANEL_DEPLOYMENT.md#email--smtp-required-for-verification-password-resets-and-reminders).

## Forgotten password without email
```
php cli/reset-password.php user@example.com
```
This prints a one-time random password and clears the login lockout for that email.

## Troubleshooting
| Symptom | Fix |
|---|---|
| 500 error on every page | Check `storage/logs/app-YYYY-MM-DD.log` and cPanel > Errors. Usually the PHP version is too old or an extension is missing. |
| 404 on every page except `/` | `mod_rewrite` is off or `.htaccess` was not uploaded. Enable "Show hidden files" in File Manager and re-upload `public/.htaccess`. |
| "Your session expired or the form token is invalid" | The page sat open past the 30-minute idle timeout, or cookies are blocked. Reload and try again. |
| Installer says folder not writable | Set `config/` and `storage/` to 755 (or 775), owned by your cPanel user. |
| Styles missing in a subdirectory install | The root `.htaccess` must be present (see CPANEL_DEPLOYMENT.md, Option 3). |
| Locked out after failed logins | Wait 15 minutes, or run `php cli/reset-password.php email`. |
| Cron "never" ran | Check the PHP binary path in the cron command. Run it once in Terminal to see any errors. |
