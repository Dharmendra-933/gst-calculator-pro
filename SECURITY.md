# Security

## Implemented
| Control | Implementation |
|---|---|
| Password hashing | `password_hash` with Argon2id (bcrypt fallback); transparent rehash on login; policy of 10+ chars and 3 character classes |
| Sessions | HttpOnly, SameSite=Lax, Secure on HTTPS, strict mode, cookies only, files in `storage/sessions` (not the shared /tmp), ID regenerated at login and password change, 30-minute idle and 12-hour absolute timeout |
| CSRF | Per-session 256-bit token; required on every POST/PUT/DELETE (form field `_csrf` or header `X-CSRF-Token`); compared with `hash_equals` |
| SQL injection | PDO prepared statements only, `EMULATE_PREPARES=false`; identifiers in insert/update helpers are whitelisted by regex |
| XSS | All output passes through `e()` (htmlspecialchars, ENT_QUOTES); JS writes with `textContent`; strict CSP (`script-src 'self'`, no inline scripts) |
| Brute force | 5 failed logins per email or 20 per IP in 15 minutes trigger a lockout; constant-time-ish verify for unknown emails; reset requests throttled |
| Password reset | 256-bit random token, stored as SHA-256, single use, 60-minute expiry, older tokens invalidated, no account enumeration |
| Authorization | Permission middleware on every route; per-company roles; super admin flag |
| Tenant isolation | Company id comes from the session (set only after a membership check); every model query filters by it; other companies' records return 404 |
| Open redirect | Post-login redirect limited to internal paths |
| Headers | CSP, X-Frame-Options SAMEORIGIN, nosniff, Referrer-Policy, Permissions-Policy, HSTS on HTTPS |
| HTTPS | `force_https` (set by the installer when run over HTTPS) gives a 301 redirect |
| File access | Only `public/` is web-served; deny-all `.htaccess` in every private folder; `public/.htaccess` lets only `index.php` execute |
| Config secrets | `config/config.php` outside the web root, written with 0640, git-ignored; never logged; DB errors shown without passwords |
| Installer | Locked by `storage/installed.lock`; routes are not registered after install (404); refuses non-empty databases; no default passwords |
| Errors | Generic messages in production; details only in `storage/logs`; secrets scrubbed from logs and audit data |
| CSV export | Formula-injection characters (`= + - @`) prefixed with `'` |
| Public sign-up | CSRF, honeypot field, 5 sign-ups per IP per hour, same password policy, duplicate-email check inside the transaction (plus a unique index), new accounts are never super admin and only see their own company; can be disabled with `registration.enabled` |
| Super admin console | `/admin` routes require login + `is_super_admin` + CSRF; other users get 403. New sign-ups are never super admins. The console shows health and settings only, not companies' financial records |
| Secrets in the admin | The SMTP password is written only to `config/config.php` (atomic write, 0640) and is never sent back to the browser (write-only field with a "remove" option). System health never shows secrets |
| Email verification | 256-bit tokens stored as SHA-256, single use, 24-hour expiry; resend limited to 3 per hour; enforced only when SMTP works, so nobody is locked out |
| Sign-up bots | Honeypot field, plus an HMAC-signed form timestamp (at least 3 s, at most 3 h old) keyed by the app key, plus 5 sign-ups per IP per hour |
| Backups | Written to `storage/backups` (deny-all, outside `public/`), files 0640; downloads only for super admins, by database id, with the file name checked against a strict pattern (no path traversal) |
| Search engines | `X-Robots-Tag: noindex, nofollow` on every signed-in response; `robots.txt` disallows `/admin`, `/dashboard`, account, history and API paths; the sitemap lists public pages only |
| Bundled libraries | `lib/` (PHPMailer) blocked by its own deny-all `.htaccess` and by the root `.htaccess` |
| Release ZIP | `cli/package.php` excludes `config/config.php`, the install lock, sessions, logs and backups, and aborts if any of them is found in the ZIP |
| Audit | Sign-up, login, logout, lockouts, password changes/resets, company switch and deletions are logged with IP and user agent |

## Planned
- Optional TOTP two-factor authentication (DB columns already exist).
- File upload validation with MIME sniffing, size limits and random names stored outside the web root (Phase 2/3, when uploads are introduced).
- Audit-log viewer, session list and force-logout (Phase 7, super admin).
- Full security testing pass (Phase 9).

## Operator checklist
- Keep `app.debug` set to `false` in production.
- Use HTTPS (free AutoSSL) and leave `force_https` on.
- Check that `/config/config.php` returns 403 (subdirectory installs).
- Keep PHP updated through Select PHP Version.
- Add the cron job so daily backups run, and download a copy off the server regularly.
- Keep `storage/backups/` out of any public folder (it is, by default).
- Check Admin > System health after every update.
- Use a strong, unique database password. Grant the DB user rights on this database only.

## Reporting
Report vulnerabilities privately to the system administrator. Do not open public issues for security bugs.
