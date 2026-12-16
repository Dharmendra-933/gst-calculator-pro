# Database

- **Engine:** InnoDB, `utf8mb4_unicode_ci`. Compatible with MySQL 5.7+/8.x and MariaDB 10.3+.
- **Money:** `DECIMAL(18,2)`. Rates: `DECIMAL(6,3)`. All arithmetic in PHP uses BCMath strings, never floats.
- **JSON payloads:** stored in `LONGTEXT` for MySQL/MariaDB portability.
- **Timestamps:** `created_at`, plus `updated_at` (ON UPDATE) on mutable tables. Session time zone is +05:30.
- **Tenant isolation:** every business table has a `company_id` FK. Models always filter by the company in the session, never by a client-supplied id.
- **SQL mode** (set per connection): `STRICT_TRANS_TABLES, NO_ZERO_DATE, NO_ZERO_IN_DATE, ERROR_FOR_DIVISION_BY_ZERO`.

## Migrations
- Files: `database/migrations/YYYY_MM_NNN_name.sql`, applied in filename order and recorded in `schema_migrations`.
- Rules: additive only (CREATE TABLE IF NOT EXISTS, ADD COLUMN, INSERT IGNORE); never DROP or TRUNCATE business data; no DELIMITER/procedures.
- `database/install.sql` concatenates all migrations for manual phpMyAdmin installs. Regenerate it with `sh cli/build-install-sql.sh`.

## Tables

| Table | Purpose | Key constraints |
|---|---|---|
| `schema_migrations` | applied migrations | PK version |
| `app_settings` | global key/value: app_version, installed_at, cron_last_run, `task_last:<task>`, admin settings (registration, reminders, backups, mail cap), `mail_last_test` (no secrets) | PK setting_key |
| `users` | login accounts | UNIQUE email; `is_super_admin`; `status` active/disabled; `email_verified_at`; `notify_gst_reminders`; TOTP columns reserved |
| `companies` | tenants / businesses | GSTIN, PAN, state_code, FY start month |
| `branches` | branches per company (own GSTIN/state allowed) | UNIQUE (company_id, code); FK company CASCADE |
| `roles` | per-company roles | UNIQUE (company_id, slug) |
| `role_permissions` | permission keys per role | PK (role_id, permission) |
| `company_users` | membership: user + company + role + optional branch | UNIQUE (company_id, user_id); role RESTRICT |
| `login_attempts` | brute-force throttling | indexes (email, created_at), (ip, created_at) |
| `password_resets` | SHA-256 hashed single-use tokens | UNIQUE token_hash |
| `audit_logs` | append-only audit trail with old/new JSON | no FKs on purpose (survives deletions) |
| `gst_rates` | selectable GST rates (current + legacy) | UNIQUE rate |
| `calculation_history` | saved calculations (input + server result) | FK company CASCADE, user SET NULL; index (company_id, created_at) |
| `jobs` | DB job queue for cron | index (status, available_at) |
| `app_updates` | version/migration history | |
| `email_verifications` | SHA-256 hashed single-use verification tokens (24 h) | UNIQUE token_hash; FK user CASCADE |
| `cron_runs` | one row per cron run: tasks, status (running/ok/failed/skipped), duration, summary, error | purged after 30 days |
| `reminder_log` | GST reminders already sent, so each goes out once | UNIQUE (company_id, user_id, reminder_key, channel) |
| `backups` | backup files: name, size, SHA-256, table/row counts, trigger (manual/scheduled/pre_update), status | UNIQUE filename |

## Default roles (per company)
Owner (all permissions), Accountant, Billing Staff, Viewer. The permission keys are defined in `app/Services/Permissions.php` and already cover the modules planned for later phases. `cli/migrate.php` grants new permissions to Owner roles after updates.

## Planned tables (later phases)
Phases 2-8 will add: hsn_sac, products, services, customers, suppliers, quotations(+items), invoices(+items), credit_notes, debit_notes, purchases(+items), payments, expenses, income, warehouses, stock_movements, accounts (chart of accounts), journal_entries(+lines), gst_returns, einvoice_records, ewaybill_records, notifications, employees/payroll, blog posts, subscriptions, plans. Each will arrive as a new migration.
