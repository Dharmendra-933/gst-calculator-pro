# Free Stack

Everything runs on an ordinary cPanel shared hosting account. There are no paid services, licences or APIs.

| Need | Solution | Cost / licence | Status |
|---|---|---|---|
| Web server | Apache + `.htaccess` (hosting) | included | in use |
| Language | PHP 8.1+ (core, no framework) | PHP License | in use |
| Database | MySQL / MariaDB via PDO | GPL (hosting) | in use |
| Decimal maths | PHP BCMath extension | PHP License | in use |
| Frontend | HTML5, CSS3, vanilla JS, Fetch API | - | in use |
| Scheduled jobs | cPanel Cron Jobs + DB job queue | included | in use |
| Email | cPanel email account over SMTP via PHPMailer | LGPL-2.1 | bundled in `lib/` (6.9.3) |
| PDF invoices | Dompdf | LGPL-2.1 | Phase 3 |
| Excel import/export | PhpSpreadsheet | MIT | planned |
| Charts | Chart.js (self-hosted file) | MIT | planned |
| UPI QR codes | QRCode.js (local generation, `upi://pay` URI) | MIT | Phase 3 |
| Barcodes | JsBarcode 3.11.6 (self-hosted in `public/assets/js/vendor`) | MIT | in use (free tools) |
| WhatsApp sharing | `https://wa.me/?text=` share links (no API) | free | Phase 3 |
| Offline drafts / PWA | IndexedDB + Service Worker (browser built-ins) | - | Phase 8 |
| Tests | PHPUnit (dev only) + bundled runner `tests/run.php` | BSD-3 | in use |
| Caching | file cache; Redis / Memcached optional | included | optional |
| SSL | cPanel AutoSSL | free | recommended |
| Backups | in-app gzip SQL backups (manual, daily via cron, pre-update); cPanel Backup / phpMyAdmin for restore | included | done (0.4.0) |

## Government systems: manual alternatives, nothing faked
- **GST returns:** the app will prepare GSTR-1 / GSTR-3B data and JSON (Phase 6). You upload it yourself on https://www.gst.gov.in or through the free offline tool.
- **E-invoice:** the app will prepare IRP-schema JSON for upload at https://einvoice1.gst.gov.in. The IRN, Ack No. and signed QR returned by the portal are entered back manually.
- **E-way bill:** the app will prepare JSON for https://ewaybillgst.gov.in. You enter the issued EWB number yourself.
- **GSTIN verification:** offline checksum check, plus a link to the official taxpayer search.
- **Payments:** UPI QR and manual verification by an authorised user. The app never marks a payment as confirmed on its own.

Direct API integration with the GSP/IRP/EWB systems needs registration and credentials. Optional adapter interfaces will be provided, but they are disabled by default.
