# GST Calculator Pro by AMJAM Solutions

A GST calculator, billing and accounting web application for Indian businesses, built for **standard cPanel shared hosting**.

- **Stack:** PHP 8.1+ (core PHP, no framework), MySQL 5.7+ / MariaDB 10.3+, vanilla JavaScript, Apache `.htaccess`.
- **No** Node.js, build tools, Docker, paid APIs, or extra hosting. Upload, run the browser installer, log in.
- **Money:** all amounts use BCMath decimal arithmetic and `DECIMAL` columns. The server computes or re-verifies every figure.

> **Status: v0.5.1.** Admin console, email, cron and backups (0.4.0), plus billing, inventory, double-entry accounting and GST returns data (0.5.0), with a premium design refresh of the signed-in app (0.5.1). See [PROJECT_STATUS.md](PROJECT_STATUS.md) for exactly what works today and what comes next.

## What works now
- **Billing & inventory:** customers, suppliers, products with stock, GST sales invoices and purchase bills (draft, finalize, cancel by reversal), receipts, payments, expenses, printable tax invoice.
- **Accounting:** automatic double-entry posting, journals, ledger, trial balance, profit & loss, balance sheet, cash flow.
- **GST returns data:** GSTR-1 tables with CSV, GSTR-3B summary with ITC set-off, ITC register, e-invoice JSON preparation.
- **Admin console** at `/admin` (super admin): system health, settings, SMTP email with test send, cron status, database backups (create/download/delete, daily scheduled), one-click updates with an automatic pre-update backup, and logs.
- **Email** (once you enter your cPanel email account in Admin > Email): sign-up verification, password reset links and GST due-date reminders.
- **Sign up free** at `/register`: anyone can create an account with their own business and start using the GST tools straight away (can be switched off in config).
- **New design**: home page with a live GST calculator, split-screen sign-in pages, and a dark-sidebar app with icons, on a self-hosted Inter font.
- **Free public tools** at `/free-tools`: 29 India-focused calculators and document generators (GST, income tax, salary, HRA, gratuity, bonus, EPS, NPS, invoice, quotation, receipt, PO, payslip, P&L, balance sheet, cash flow, inventory and expense tools). No login needed.

### Phase 1 core
- Browser installer (requirements check, DB test, admin + business profile, optional demo data, auto-lock)
- Secure login: Argon2id/bcrypt hashes, session hardening, CSRF protection, brute-force lockout, password reset (email or CLI)
- Multi-company data model with company isolation, roles and permissions (4 default roles per company)
- GST calculator: exclusive/inclusive prices, CGST+SGST / UTGST / IGST, cess (% and per-unit), discount, quantity
- Reverse GST (taxable value from tax amount)
- Advanced multi-item calculator: place-of-supply detection, rate-wise summary, round-off, amount in words
- GSTIN validator (format, state code, checksum; offline)
- Calculation history: save, search, view, delete, CSV export (stored results are recomputed on the server)
- Audit log, cron runner with overlap lock, database job queue, migration system, CLI tools

## Quick start (cPanel)
1. Upload the ZIP with File Manager and extract it, e.g. to `/home/USER/gst-calculator-pro/`.
2. Create a MySQL database and user (MySQL Database Wizard) and grant ALL PRIVILEGES.
3. Point your (sub)domain's document root to `.../gst-calculator-pro/public`, or see subdirectory options in [CPANEL_DEPLOYMENT.md](CPANEL_DEPLOYMENT.md).
4. Open `https://your-domain/install` and follow the three steps.
5. Add the cron job shown on the last installer page (also in Admin > Cron), then set up email in Admin > Email and send a test.

**Updating an existing site?** Follow "Updating safely" in [CPANEL_DEPLOYMENT.md](CPANEL_DEPLOYMENT.md). Your data, settings and accounts are kept.

Full guide: [INSTALLATION.md](INSTALLATION.md) · Deployment: [CPANEL_DEPLOYMENT.md](CPANEL_DEPLOYMENT.md)

## Folder layout
```
app/            PHP application (Core framework, Controllers, Models, Services, Middleware, Views)
config/         config.php (written by the installer; private) and config.example.php
database/       migrations/*.sql, install.sql (manual install), demo_data.sql
public/         the ONLY web-accessible folder: index.php, .htaccess, assets/
storage/        logs, sessions, cache, backups, uploads, tmp (private, writable)
cron/           cron.php (one 5-minute cron: queue, maintenance, backups, GST reminders)
cli/            migrate.php, reset-password.php, create-admin.php, package.php, build-install-sql.sh
lib/            bundled free libraries (PHPMailer 6.9.3, LGPL-2.1); private
tests/          unit tests (php tests/run.php, or vendor/bin/phpunit)
```

## Development
```
php -S 127.0.0.1:8000 -t public cli/dev-router.php  # local development server only
php tests/run.php                                  # run unit tests without Composer
sh cli/build-install-sql.sh                        # regenerate database/install.sql after adding a migration
php cli/package.php                                # build dist/gst-calculator-pro-<version>.zip for upload
```

## Documentation
[INSTALLATION](INSTALLATION.md) · [CPANEL_DEPLOYMENT](CPANEL_DEPLOYMENT.md) · [DATABASE](DATABASE.md) · [API_DOCUMENTATION](API_DOCUMENTATION.md) · [SECURITY](SECURITY.md) · [FREE_STACK](FREE_STACK.md) · [PROJECT_STATUS](PROJECT_STATUS.md) · [CHANGELOG](CHANGELOG.md)

## Disclaimer
Calculations assist with GST compliance but do not replace professional advice. GST rates change through official notifications. Administrators must confirm item-wise rates (HSN/SAC) against current CBIC notifications. This software never generates IRNs, e-way bill numbers or government acknowledgements. Those come only from the official portals.
