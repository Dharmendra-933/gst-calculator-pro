# Project Status

_Last updated: 2026-12-07 · Version 0.5.1 · Phase 1 complete; core of Phases 2-4 (billing, accounting, GST data) live; Phase 5 (150+ tools) next_

## Source of requirements
Work follows the "AMJAM Solutions – GST Calculator Pro: Complete Platform Upgrade" specification (9 phases), building on v0.3.1. The original "master prompt" mentioned in earlier specifications was never supplied. Rules followed in every phase:
- Existing branding, visual design, URLs, user accounts and business data are preserved.
- A feature is listed as done only after it has been implemented **and** tested. Tests are listed below.
- No fake data, no placeholder buttons, no invented statutory rates, no fake government acknowledgements.

## Update 0.5.1 (2026-12-07): premium design refresh
The user explicitly asked for a "world class premium design" for the app and the new modules. This is a visual-only release: no migrations and no change to features, URLs, permissions or data.
- **Files changed:**
  - `public/assets/css/app.css`: a "Premium layer" appended. Earlier rules are kept.
  - `app/Views/partials/biz_tabs.php`: the module bar.
  - `app/Views/invoices/show.php` and `form.php`: class hooks, the ₹ sign, and table-scroll wrappers.
  - `app/Views/calculator/advanced.php` and `accounting/journal_form.php`: the add-line button style.
- **Checked:**
  - Screenshots at 1440 px and 496 px (the smallest width headless Edge renders) of the dashboard, sales list, invoice view, new invoice, products, customer statement, reports overview, P&L, journal form, GSTR-3B and the multi-item calculator.
  - 36 signed-in pages: none showed a PHP warning or an inline style. All return 200 except `/sales/3/edit`, a finalized invoice, which correctly returns 404. `/account` also returned 404 because it is not a page in the app.
  - Unit tests: 52 tests, 449 assertions, 0 failures.
- **Release ZIP:** `dist/gst-calculator-pro-0.5.1.zip`.

## Update 0.5.0 (2026-12-07): billing, accounting and GST returns data
At the user's request, the three "Coming soon" modules (Phases 2-4 core) were built:
- Customers, suppliers and products; stock.
- Sales invoices and purchase bills (draft → final → cancel by reversal); receipts, payments and expenses.
- Double-entry ledger with trial balance, P&L, balance sheet and cash flow.
- GSTR-1 / GSTR-3B data, ITC register and e-invoice JSON.

Details are in CHANGELOG 0.5.0.

**Verification status: tested (2026-12-07).** Checks:
- PHP lint is clean.
- Unit tests: 52 tests, 449 assertions, 0 failures.
- Migration applied after a database dump. `install.sql` imports into an empty database (30 tables).
- All 30 new pages return 200.

End-to-end HTTP test on a test company, 60+ checks, all passing:
- Purchase bill: inter-state IGST, ITC, stock in, duplicate bill number refused.
- Invoices:
  - B2B intra-state invoice (goods + service).
  - Draft → edit → finalize. Drafts have no number, ledger or stock effect.
  - Finalized documents cannot be edited or deleted.
  - Large B2C inter-state invoice; walk-in sale with a GST-inclusive price.
- Receipts and payments:
  - Partial receipt. Over-receipt refused, and a receipt against another party's invoice refused.
  - Supplier payment.
- Expense with ITC.
- Manual journals: an unbalanced journal is refused, a balanced one is posted.
- Cancellation: refused while a receipt exists and without a reason. Otherwise it posts reversing ledger and stock entries and keeps the number.
- Books:
  - Every journal entry balances; trial balance and balance sheet balanced.
  - Party balances are correct.
- GST figures:
  - GSTR-1 B2B/B2CL/B2CS/HSN/documents with CSV.
  - GSTR-3B set-off (IGST 18,000 - ITC 2,160 = 15,840 payable).
  - e-Invoice JSON for B2B; refused for an unregistered buyer.
- Tenant isolation: another company's user gets 404 on every document, party and product URL, cannot cancel or receive against them, and does not see them in lists. Guests are redirected.

Release ZIP: `dist/gst-calculator-pro-0.5.0.zip`.

Not checked: the look of the new pages in a browser screenshot. They reuse the existing styles and components.

Known limits of 0.5.0:
- No credit/debit notes, reverse charge, exports table, TDS/TCS, e-way bill or period lock yet.
- P&L does not deduct closing stock; the page says so and shows the stock value.

## Phase plan

| Phase | Scope | Status |
|---|---|---|
| 1 | Audit and fixes, security hardening, SMTP email, cron jobs, backups, admin console, email verification, robots/sitemap | **Done (v0.4.0)** |
| 2 | Inventory, products, customers, suppliers, billing, sales, purchases | Next |
| 3 | Payments, expenses, double-entry accounting, reports | Pending |
| 4 | GST management, ITC, return data preparation (GSTR-1/3B), reconciliation | Pending |
| 5 | 150+ distinct public tools (validation, reset, copy, print/export, formulas, examples, FAQs, related tools, disclaimers, Hindi/English, mobile support, tests) | Pending (29 tools exist today) |
| 6 | HR, payroll, documents | Pending |
| 7 | Super admin platform management, SEO, blog | Pending (admin console foundations done in Phase 1) |
| 8 | Offline/PWA, notifications, in-app restore | Pending (backups and email reminders done in Phase 1) |
| 9 | Security, calculation, database and performance testing | Pending |

## Completed features

### Before this upgrade (v0.1.0 to v0.3.1)
Core framework and installer; Argon2id login with lockout, CSRF and timeouts; multi-company RBAC with tenant isolation; GST engine (exclusive/inclusive, CGST/SGST/UTGST/IGST, cess, multi-item, reverse GST, place of supply); GSTIN validator; calculation history with CSV export; cron runner and job queue; 29 free public tools; public sign-up; AMJAM Solutions branding; dashboard with chart and GST due-date calendar.

### New in Phase 1 (v0.4.0)

| Feature | Details | Tested |
|---|---|---|
| Audit | Crawled 41 guest and 45 signed-in pages: no broken links. Ran every free tool with empty, normal and extreme inputs. | Crawler + tool script |
| Bug fix: huge numbers | Reorder-point and EOQ crashed on 13+ digit inputs. Every number field now has a default limit of Rs 10,00,00,00,00,000 (1 lakh crore), with a friendly message. | Unit test + HTTP |
| SMTP email | Bundled PHPMailer 6.9.3 (LGPL-2.1) in `lib/`. Admin > Email stores settings in `config/config.php` only. The password field is write-only and never shown back. "Send test email" records success or failure. The status reads **"ok" only after a successful test** with the current settings. | Page, saving and "not configured" status tested. **Real sending not tested: no SMTP server in the dev environment.** |
| Email verification | Verification link (single use, 24 h, stored hashed) for new sign-ups. Enforced only when the admin setting is on **and** SMTP is configured, so nobody gets locked out on hosts without email. Existing users and the installing admin count as verified. Resend is limited to 3 per hour. | Flow with SMTP off tested. Sending needs SMTP. |
| Cron | One command every 5 minutes runs: job queue (every run), maintenance (hourly), database backup (daily after 02:00), GST reminders (daily after 09:00). Every run is logged in `cron_runs`. A lock prevents overlapping runs. Admin > Cron shows the exact command and recent runs. | Run from the CLI, logged, schedule unit-tested. **Not verified on your hosting:** add the cron job, then check Admin > Cron. |
| Backups | Gzip SQL dump, streamed (low memory), written to `storage/backups` (not web-accessible). Admin > Backups: create, download, delete. Daily scheduled backups with retention (default 7). Manual and pre-update backups are kept until you delete them. | Created, downloaded, deleted; **restored into an empty database: all data tables identical (checksums)** |
| Safe updates | Admin > Updates: takes a backup first, runs pending migrations, records the version. Stops if the backup fails. | 0.3.1 → 0.4.0 run through the web page |
| GST reminders | Email to owners and accountants (opted in, verified email) before standard GST due dates. Per-state QRMP dates. Each reminder is sent once. Emails per run are capped. Users can turn reminders off on their account page. | Schedule, opt-out toggle and dedupe logic tested. Sending needs SMTP. |
| Admin console | `/admin` (super admin only): system health (PHP, extensions, folders, disk, migrations, cron, SMTP, backups, debug, HTTPS), settings (registration on/off, verification, reminders, backups, mail cap), email, cron, backups, updates, logs. | All pages 200 for super admin, 403 for other users, guest redirected; settings save and validation |
| Sign-up hardening | Signed time-trap (the form must be at least 3 s and at most 3 h old) in addition to the honeypot and the 5-per-hour IP limit. Registration can be switched off from the admin page. | Instant, forged and honeypot posts rejected with no account created; real sign-up accepted; off → `/register` 404 |
| SEO and privacy | `/robots.txt` (blocks private areas, links the sitemap), `/sitemap.xml` (31 public pages only), `X-Robots-Tag: noindex, nofollow` on every signed-in response | HTTP checks |

## Modified files (Phase 1)
- **New:**
  - `app/Services/{Settings,Mailer,EmailVerification,Backup,CronRunner,GstReminders,SystemHealth}.php`
  - `app/Middleware/EnsureEmailVerified.php`
  - `app/Controllers/{AdminController,AccountController,SeoController}.php`
  - `app/Views/admin/*` (8 views)
  - `app/Views/auth/verify_notice.php`
  - `lib/PHPMailer/*`
  - `database/migrations/2026_12_002_platform_ops.sql`
  - `tests/Unit/PlatformOpsTest.php`
  - `cli/package.sh`
- **Changed:**
  - `app/bootstrap.php`, `app/routes.php`
  - `app/Core/{Auth,Config,Response}.php`
  - `app/Middleware/Authenticate.php`
  - `app/Controllers/{RegisterController,FreeToolsController,DashboardController}.php`
  - `app/Services/{Installer,Maintenance}.php`, `app/Services/Tools/Input.php`
  - `app/Views/auth/{register,change_password}.php`, `app/Views/partials/nav.php`, `app/Views/dashboard/index.php`
  - `public/assets/css/app.css` (styles for the new admin pages only)
  - `cron/cron.php`, `cli/create-admin.php`
  - `database/install.sql` (regenerated)
  - `VERSION`
  - docs

## Migrations
| Migration | Changes | Data impact |
|---|---|---|
| `2026_12_001_core` | Original schema | none |
| `2026_12_002_platform_ops` | `users.email_verified_at`, `users.notify_gst_reminders`; new tables `email_verifications`, `cron_runs`, `reminder_log`, `backups` | Adds only. Existing users are marked verified (`email_verified_at = created_at`). Nothing is deleted or changed otherwise. |

## Test results (2026-12-07)
- Unit tests: **48 tests, 424 assertions, 0 failures** (`php tests/run.php`).
- PHP lint: all files under `app/`, `cron/`, `cli/` pass.
- HTTP:
  - Admin pages, access control (403/redirect) and CSRF (419).
  - Backup create, download, delete; unknown id gives 404.
  - Settings save and the registration switch.
  - Notifications toggle.
  - Sign-up traps.
  - robots.txt, sitemap.xml, the noindex header.
  - Web update with pre-update backup.
- Backup restore: imported into an empty MariaDB database. 16 of 16 data tables have identical checksums; only the live log tables differ, as expected.
- `database/install.sql` imports into an empty database (19 tables).
- Earlier tenant-isolation tests (with a dedicated test account) still apply:
  - another company's record: view 404, API delete 404, form delete 404
  - company switch 403
  - no CSRF 419
  - guest API 401

## Known issues and limitations
- **SMTP and cron are not configured on your hosting yet.** The code is tested locally, but neither will be reported as working until:
  - Admin > Email shows a successful test email, and
  - Admin > Cron shows a recent run.
- Real email delivery was not tested (no SMTP server here). Verification emails, reset emails and GST reminders all depend on it.
- GST due dates are the standard statutory dates. Government extensions are not tracked automatically, and every reminder says so.
- In-app **restore** is not provided on purpose. Restoring replaces the whole database, so do it with phpMyAdmin > Import (steps in CPANEL_DEPLOYMENT.md). A guided restore is planned for Phase 8.
- Accounts that signed up while SMTP was off are unverified. If you later turn on SMTP with verification enforced, they are asked to verify once (with a resend button).
- GST rates: item-wise rates must be confirmed by the administrator against official notifications. Cess is a free input.
- PHPUnit itself was not run. The suite runs through the bundled `tests/run.php` shim and is PHPUnit-compatible.

## Hosting limitations (shared cPanel, about 2 GB RAM)
- Background work runs only through the 5-minute cron, so emails and backups wait for the next run.
- Hosts limit emails per hour. Keep "Emails per cron run" below your host's limit (default 40).
- Backups use disk quota. Retention defaults to 7 daily backups. Also download copies regularly.
- PHP `max_execution_time` limits the size of a backup taken from the browser. For very large databases, use the cron backup or cPanel Backup.

## Next tasks (Phase 2)
1. Products and services master (HSN/SAC, unit, rates, opening stock), with warehouses and stock movements.
2. Customers and suppliers (GSTIN-validated, state, addresses, opening balances).
3. Sales: quotations → GST invoices → credit notes; numbering series per branch; finalized invoices locked (changes only through credit/debit notes).
4. Purchases: bills, debit notes, stock-in.
5. PDF invoices (Dompdf), print, and the existing UPI QR / WhatsApp share links.
6. Tests: invoice totals, stock ledger, locking, and tenant isolation for every new table.

## Test environment used
PHP 8.3 (Windows) built-in server + MariaDB 10.11.10. Production target: Linux cPanel with Apache, PHP 8.1 to 8.4, MySQL 5.7+ / MariaDB 10.3+.

## Free tools: rule sources and caveats (verified 2026-12-07)
- Income tax FY 2025-26 and 2026-27:
  - new regime slabs at 4, 8, 12, 16, 20 and 24 lakh
  - s.87A rebate of Rs 60,000 up to Rs 12 lakh
  - standard deduction Rs 75,000
  - Budget 2026 made no change
- HRA: 50% for 8 cities (Delhi, Mumbai, Kolkata, Chennai, Bengaluru, Hyderabad, Pune, Ahmedabad) from FY 2026-27 under the Income-tax Rules, 2026; 4 metros for FY 2025-26.
- EPF wage ceiling: Rs 25,000 from 17-Sep-2026. Sources conflict on whether the EPS pension cap also changed, so the user chooses the cap.
- Gratuity and bonus follow the labour codes in force from 21-Nov-2025. Sources differ on some details (exact wage base), so the tool shows its assumptions.
- NPS: 80:20 exit for non-government subscribers when the corpus is above Rs 12 lakh. Small-corpus thresholds vary between sources, and the tool flags this.
- Professional tax differs by state, so it is a user input.
