# Changelog

## 0.5.1 - 2026-12-07
A premium visual refresh of the signed-in app, made at the user's request. No database changes; features, URLs, permissions, calculations and data are unchanged.
### Changed
- **Module bar** on Billing, Inventory & parties, Reports & accounts and GST returns pages. It shows a gradient icon, the section name and a one-line description next to segmented tabs, which scroll sideways on small screens.
- **Tax invoice / purchase bill view:**
  - A "paper" layout with a brand stripe, a letter-spaced document title and a boxed details strip.
  - Bordered party cards.
  - A totals panel whose grand total sits on a cobalt band and shows the ₹ sign instead of "Rs".
  - An "Amount in words" box and a signature line.
  - Printing keeps the colours.
- **Invoice and bill form:**
  - Numbered sections ("1 Customer & invoice details", "2 Items").
  - A dashed "+ Add line" button. The totals preview stays in view while you scroll, with the grand-total band.
  - A sticky action bar (Save as draft / Save & finalize / Cancel).
  - Labels and fields in the first row now line up.
- **Tables:** bordered rounded containers, a softer header, a row hover with a brand edge marker, bold document links, tabular figures.
- **Status pills** (Draft, Final, Cancelled, Active, Paid) now have a coloured dot and a tinted border.
- **Stat cards, filters and buttons:**
  - The first stat card has a deeper gradient with a dot texture.
  - Filters sit in a soft toolbar with small uppercase labels.
  - Primary buttons have a subtle gradient; secondary buttons get a brand-tinted hover.
- **Empty states:** an icon above the message.
- **Card headings:** a brand accent bar, used the same way on every card, dashboard included.
- **Sidebar, top bar and alerts:**
  - The sidebar has a deep cobalt gradient and a glowing active item.
  - The company chip is now a pill and the avatar has a ring.
  - Alerts have a stronger left edge.
- The multi-item calculator and journal form use the same "+ Add line" button. The multi-item calculator's price and GST selects are no longer squeezed.
### Fixed
- On the invoice view the tax-summary and receipts tables now scroll inside their box on narrow screens instead of widening the page.

## 0.5.0 - 2026-12-07
Inventory & billing, double-entry accounting and GST returns data are now live, so the "Coming soon" badges on the home page were removed. Existing pages, design, URLs, accounts and data are unchanged.
### Added
- **Customers and suppliers** (`/customers`, `/suppliers`):
  - GSTIN checksum-validated and matched to the state.
  - Opening balance posted once to the ledger.
  - Statement with running balance.
  - A party with transactions is hidden, not deleted.
- **Products and services** (`/products`): HSN/SAC, unit (UQC), sale/purchase price (incl./excl. GST), GST and cess rate (from the admin rate table), SKU, opening stock, re-order level.
- **Stock** (`/inventory`):
  - Stock ledger built from movements only.
  - Automatic in/out on finalized bills and invoices; adjustments with a reason.
  - Stock value at purchase price; re-order list.
- **Sales invoices and purchase bills** (`/sales`, `/purchases`):
  - Draft → finalize → cancel. Every figure is computed on the server by the GST engine.
  - Invoice numbers per financial year, at most 16 characters (`INV/2026-27/0001`).
  - Supplier bill numbers checked for duplicates.
  - Finalized documents are locked. Cancelling needs a reason and posts reversing ledger and stock entries; the document and its number are kept.
  - Printable tax invoice (print or save as PDF).
- **Receipts, payments and expenses** (`/receipts`, `/payments`, `/expenses`):
  - Against an invoice/bill, or on account. Over-payment is refused.
  - Cash vs bank posting. Expenses with optional GST and ITC.
  - Cancellation by reversal.
- **Double-entry accounting** (`/reports`, `/accounting/*`):
  - Default chart of accounts per company; automatic posting of every document.
  - Manual journals, which must balance, and their reversal.
  - Ledger, day book, trial balance, profit & loss, balance sheet and cash flow (direct method).
  - Month-by-month overview with receivables and payables.
- **GST returns data** (`/gst/*`):
  - GSTR-1 tables 4A (B2B), 5 (B2CL, above Rs 1,00,000), 7 (B2CS), 8 (0% lines), 12 (HSN, split B2B/B2C) and 13 (documents), with CSV export.
  - GSTR-3B summary (3.1, 3.2, 4) with an indicative ITC set-off following sections 49/49A/49B and rule 88A.
  - ITC register.
  - e-Invoice JSON (schema 1.1 field names) for B2B invoices, to upload to the IRP.
  - The IRN always comes from the IRP; this app never creates one.
- **Business profile** (`/company/profile`): legal name, GSTIN (must match the registered state), address, PIN and contact details printed on invoices.
- Sidebar sections Billing, Inventory & parties, Accounts & GST (shown by permission).
- Migration `2026_12_003_business` (new tables only).
- Unit tests for financial years, set-off order and helpers.
### Fixed
- State drop-downs on the sign-up, installer and multi-item calculator pages did not keep or pre-select state codes 10 and above. PHP turns those array keys into integers, so a strict comparison failed. The comparisons now cast to string.

## 0.4.0 - 2026-12-07
Phase 1 of the Complete Platform Upgrade: audit, fixes, security, email, cron and backups. No visual redesign; existing pages, URLs, accounts and data are unchanged.
### Added
- **Admin console** at `/admin` (super admin only):
  - System health: PHP version and extensions, writable folders, disk space, migrations, cron, SMTP, last backup, debug mode, HTTPS.
  - Settings, Email, Cron, Backups, Updates and Logs pages.
- **SMTP email** with bundled PHPMailer 6.9.3 (LGPL-2.1, in `lib/`; Composer not needed).
  - Settings are saved to `config/config.php` only. The password is write-only.
  - "Send test email" records the result. Email is shown as working only after a successful test with the current settings.
- **Email verification** for new sign-ups:
  - Single-use, hashed, 24-hour links; resend limited to 3 per hour.
  - Enforced only when switched on and SMTP is configured. Existing users are treated as verified.
- **Cron scheduler** behind the existing single 5-minute cron command:
  - job queue every run, maintenance hourly, database backup daily (after 02:00), GST reminders daily (after 09:00)
  - every run logged in `cron_runs`; overlapping runs are skipped and logged
- **Database backups:**
  - Streamed gzip SQL dumps in `storage/backups`, with create/download/delete in the admin.
  - Daily scheduled backups with retention. Pre-update backups.
  - Restore verified by importing into an empty database.
- **In-app updates:** Admin > Updates takes a backup, runs pending migrations and records the version. It stops if the backup fails.
- **GST due-date email reminders** for owners and accountants:
  - Opt-out on the account page.
  - Sent once per due date, with a per-run cap for host email limits.
- `/robots.txt` and `/sitemap.xml` (public pages only).
- `X-Robots-Tag: noindex, nofollow` on every signed-in response.
- Sign-up time trap: a signed form timestamp, at least 3 seconds and at most 3 hours old.
- Registration can be opened or closed from Admin > Settings.
- `cli/package.php` builds the upload-ready ZIP. It excludes settings, sessions, logs and backups and checks its own contents.
- Migration `2026_12_002_platform_ops` (additive only).
- 6 new unit tests (48 total).
### Fixed
- Reorder-point and EOQ tools crashed with very large numbers. Every number field now has a default limit of Rs 10,00,00,00,00,000 (1 lakh crore) and shows a clear message.
- The browser installer and `cli/create-admin.php` now mark the first administrator's email as verified, so they receive reminders.
### Security
- Root `.htaccess` now also blocks `lib/` and `dist/`.
- `lib/` has its own deny-all `.htaccess`.

## 0.3.1 - 2026-12-07
### Changed
- Rebranded to **AMJAM Solutions** (product: GST Calculator Pro): AMJAM "AS" logo and favicon, cobalt/sky colour palette matching amjamsolutions.com, brand name in every header, page title, email subject and footer.
- New `brand` config block (name, product, tagline, website, email, phone, WhatsApp, location) with the `brand()` helper; change it in `config/config.php` without touching code.
- App sidebar now runs the full page height.
### Added
- Dashboard: date chip, fourth stat (value incl. GST), "saved calculations per day" chart for the last 14 days (with hover/keyboard tooltip and a table view), upcoming GST due dates worked out for the company's state (GSTR-1, IFF, GSTR-3B monthly and QRMP 22nd/24th, PMT-06, CMP-08, GSTR-4, GSTR-9), GST rates at a glance, CSV export shortcut, free-tool shortcuts and an AMJAM Solutions help card (website, WhatsApp, phone, email).
- `App\Services\GstCalendar` with unit tests (42 tests total).

## 0.3.0 - 2026-12-07
### Added
- **Public sign-up** at `/register`: anyone can create an account with their own business (name, email, password, business name, state, optional GSTIN). It creates a normal user (never super admin), the company, a Head Office branch, the 4 default roles and an Owner membership in one transaction, then logs the user in. GSTIN is checksum-validated and must match the chosen state; PAN is taken from the GSTIN.
- Abuse protection for sign-up: CSRF, hidden honeypot field, 5 sign-ups per IP per hour, duplicate-email check, the same password policy as everywhere else, audit entry `auth.registered`.
- Setting `registration.enabled` (default `true`) to close public sign-up for invite-only installs; when `false`, `/register` returns 404 and every sign-up link disappears.
- New home page at `/` for visitors: hero with a live GST calculator, feature overview (live and coming-soon modules marked honestly), popular tools, how-it-works and sign-up call to action.
### Changed
- Complete visual redesign: indigo/violet design system, self-hosted Inter variable font (OFL-1.1, no external requests), sticky blurred header with mobile menu, multi-column footer, refreshed tool pages and document builder.
- Split-screen sign-in layout for log in, sign up, forgot password and reset password, with show-password toggle and a password-strength meter.
- Signed-in app: dark sidebar with icons and sections, top bar with company chip, user avatar and role, welcome banner, stat cards and quick actions on the dashboard; installer and error pages restyled.
- `site-calculator.js` now works on pages that include only some of its forms.

## 0.2.0 - 2026-12-07
### Added
- Free tools hub `/free-tools` with sidebar navigation (no login, nothing stored), 29 India-focused tools:
  - **Billing:** invoice, quotation and receipt generators; revenue forecaster.
  - **Finance & Payroll:** income tax (new vs old regime, FY 2024-25 to 2026-27, rebate, marginal relief, surcharge), salary CTC-to-in-hand, payslip generator, HRA exemption (8-city metro list from FY 2026-27), gratuity (labour codes, 1-year fixed-term rule, 50% wage rule), statutory bonus (Code on Wages), EPS pension, NPS, project cost estimator, P&L / balance sheet / cash flow templates.
  - **Inventory:** SKU generator, purchase order, reorder point, EOQ, break-even, inventory turnover, packing slip, barcode generator (JsBarcode, MIT, self-hosted), shipping label with barcode, wholesale price.
  - **Expense:** expense report generator, per diem calculator.
- Generic tool framework: field-driven forms with server validation (`App\Services\Tools`), generic document builder with print / save-as-PDF.
- APIs `POST /api/public/tools/{slug}` and `POST /api/public/doc/{slug}` (throttled).
- 11 new unit tests (40 total).

## 0.1.1 - 2026-12-07
### Added
- Public free GST calculator at `/` (visitors) and `/free-gst-calculator`: Amount / GST % / Tax (exclusive/inclusive), Actual + GST = Total, CGST/SGST and IGST split, reverse GST, GSTIN format checker, GST explainer content. No login required.
- Public API `/api/public/gst/*` (stateless, nothing stored) with a file-based limit of 120 requests per minute per IP (`PublicThrottle`).

## 0.1.0 - 2026-12-07 (Phase 1)
### Added
- Core PHP framework: router, middleware, request/response, views, validation, error handling, logging.
- Browser installer with requirement checks, DB test, admin/company setup, demo data and auto-lock.
- Authentication: login, logout, lockout, password reset (email/CLI), change password, session timeouts.
- Roles and permissions with per-company default roles; company isolation; company switching.
- GST engine (BCMath): exclusive/inclusive, CGST/SGST/UTGST/IGST, cess, discount, multi-item, round-off, amount in words, reverse GST, place of supply.
- GST calculator, advanced multi-item calculator, GSTIN validator, calculation history with CSV export.
- Audit log, cron runner, DB job queue, maintenance, migrations, CLI tools.
- Schema migration `2026_12_001_core`, `install.sql`, `demo_data.sql`.
- Documentation set.
