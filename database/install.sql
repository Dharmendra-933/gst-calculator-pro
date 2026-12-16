-- GST Calculator Pro - full schema for MANUAL installation via phpMyAdmin.
-- The browser installer (/install) is recommended; it runs the same migrations.
-- Manual route: import this file, copy config/config.example.php to config/config.php,
-- fill it in, create the first admin with cli/create-admin.php, then create storage/installed.lock.
-- Generated from database/migrations/*.sql - do not edit by hand.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS schema_migrations (
  version VARCHAR(150) NOT NULL PRIMARY KEY,
  applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==== 2026_12_001_core ====
-- GST Calculator Pro - Migration 001: core platform tables
-- Compatible with MySQL 5.7+/8.x and MariaDB 10.3+. InnoDB, utf8mb4.
-- JSON payloads are stored in LONGTEXT for MariaDB/MySQL portability.

CREATE TABLE IF NOT EXISTS app_settings (
  setting_key VARCHAR(100) NOT NULL,
  setting_value TEXT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_super_admin TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  totp_secret VARCHAR(64) NULL,
  totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
  last_login_at DATETIME NULL,
  last_login_ip VARCHAR(45) NULL,
  password_changed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS companies (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(190) NOT NULL,
  legal_name VARCHAR(190) NULL,
  gstin CHAR(15) NULL,
  pan CHAR(10) NULL,
  state_code CHAR(2) NOT NULL,
  address_line1 VARCHAR(190) NULL,
  address_line2 VARCHAR(190) NULL,
  city VARCHAR(100) NULL,
  pincode CHAR(6) NULL,
  phone VARCHAR(20) NULL,
  email VARCHAR(190) NULL,
  fy_start_month TINYINT UNSIGNED NOT NULL DEFAULT 4,
  currency CHAR(3) NOT NULL DEFAULT 'INR',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_companies_gstin (gstin),
  CONSTRAINT fk_companies_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS branches (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  name VARCHAR(190) NOT NULL,
  code VARCHAR(20) NOT NULL,
  gstin CHAR(15) NULL,
  state_code CHAR(2) NOT NULL,
  address_line1 VARCHAR(190) NULL,
  address_line2 VARCHAR(190) NULL,
  city VARCHAR(100) NULL,
  pincode CHAR(6) NULL,
  phone VARCHAR(20) NULL,
  is_head_office TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_branches_company_code (company_id, code),
  CONSTRAINT fk_branches_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(60) NOT NULL,
  description VARCHAR(255) NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_company_slug (company_id, slug),
  CONSTRAINT fk_roles_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id INT UNSIGNED NOT NULL,
  permission VARCHAR(100) NOT NULL,
  PRIMARY KEY (role_id, permission),
  CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS company_users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_company_users (company_id, user_id),
  KEY idx_company_users_user (user_id),
  CONSTRAINT fk_cu_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT fk_cu_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_cu_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE RESTRICT,
  CONSTRAINT fk_cu_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_login_attempts_email (email, created_at),
  KEY idx_login_attempts_ip (ip_address, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_password_resets_token (token_hash),
  KEY idx_password_resets_user (user_id),
  CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(60) NULL,
  entity_id BIGINT UNSIGNED NULL,
  old_values LONGTEXT NULL,
  new_values LONGTEXT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_company_date (company_id, created_at),
  KEY idx_audit_entity (entity_type, entity_id),
  KEY idx_audit_user (user_id)
  -- No foreign keys on purpose: audit rows must survive deletion of users/companies.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gst_rates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  rate DECIMAL(6,3) NOT NULL,
  label VARCHAR(100) NOT NULL,
  is_legacy TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  notes VARCHAR(255) NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_gst_rates_rate (rate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rate structure after the GST rationalisation effective 22-Sep-2025 (notifications 09/2025-CTR to
-- 17/2025-CTR). 12% and 28% are kept as legacy for pre-reform documents and any items still
-- notified at those rates. Administrators must confirm item-wise rates against official notifications.
INSERT IGNORE INTO gst_rates (rate, label, is_legacy, notes, sort_order) VALUES
  (0.000, 'Nil / Exempt (0%)', 0, NULL, 10),
  (0.100, '0.1% (specified supplies to merchant exporters)', 0, NULL, 20),
  (0.250, '0.25% (rough precious and semi-precious stones)', 0, NULL, 30),
  (1.500, '1.5% (cut and polished diamonds)', 0, NULL, 35),
  (3.000, '3% (gold, silver, jewellery)', 0, NULL, 40),
  (5.000, '5% (merit rate)', 0, NULL, 50),
  (18.000, '18% (standard rate)', 0, NULL, 60),
  (40.000, '40% (specified luxury / demerit goods)', 0, NULL, 70),
  (12.000, '12% (legacy, pre 22-Sep-2025)', 1, 'Removed as a general slab from 22-Sep-2025', 80),
  (28.000, '28% (legacy, pre 22-Sep-2025)', 1, 'Removed as a general slab from 22-Sep-2025; may still apply to specified goods', 90);

CREATE TABLE IF NOT EXISTS calculation_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  calc_type VARCHAR(40) NOT NULL,
  title VARCHAR(190) NULL,
  input_json LONGTEXT NOT NULL,
  result_json LONGTEXT NOT NULL,
  taxable_value DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  tax_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_calc_history_company_date (company_id, created_at),
  KEY idx_calc_history_type (company_id, calc_type),
  CONSTRAINT fk_calc_history_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT fk_calc_history_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NULL,
  type VARCHAR(80) NOT NULL,
  payload LONGTEXT NULL,
  status ENUM('pending','running','done','failed') NOT NULL DEFAULT 'pending',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3,
  available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reserved_at DATETIME NULL,
  finished_at DATETIME NULL,
  last_error TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_jobs_pick (status, available_at),
  CONSTRAINT fk_jobs_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_updates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  from_version VARCHAR(20) NOT NULL,
  to_version VARCHAR(20) NOT NULL,
  status ENUM('started','completed','failed') NOT NULL,
  migrations_run TEXT NULL,
  backup_file VARCHAR(255) NULL,
  notes TEXT NULL,
  performed_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations (version) VALUES ('2026_12_001_core');

-- ==== 2026_12_002_platform_ops ====
-- GST Calculator Pro - Migration 002: email verification, notification preferences,
-- cron run log, reminder de-duplication and backup records. Additive only.

ALTER TABLE users
  ADD COLUMN email_verified_at DATETIME NULL AFTER email,
  ADD COLUMN notify_gst_reminders TINYINT(1) NOT NULL DEFAULT 1 AFTER totp_enabled;

-- Accounts that existed before email verification was introduced are treated as verified,
-- so nobody is locked out by this upgrade.
UPDATE users SET email_verified_at = created_at WHERE email_verified_at IS NULL;

CREATE TABLE IF NOT EXISTS email_verifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_email_verifications_token (token_hash),
  KEY idx_email_verifications_user (user_id),
  CONSTRAINT fk_email_verifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cron_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  started_at DATETIME NOT NULL,
  finished_at DATETIME NULL,
  status ENUM('running','ok','failed','skipped') NOT NULL DEFAULT 'running',
  duration_ms INT UNSIGNED NULL,
  tasks VARCHAR(255) NULL,
  summary TEXT NULL,
  error TEXT NULL,
  PRIMARY KEY (id),
  KEY idx_cron_runs_started (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reminder_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  reminder_key VARCHAR(150) NOT NULL,
  channel VARCHAR(20) NOT NULL DEFAULT 'email',
  status ENUM('sent','failed') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reminder_once (company_id, user_id, reminder_key, channel),
  CONSTRAINT fk_reminder_log_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT fk_reminder_log_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS backups (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  filename VARCHAR(190) NOT NULL,
  size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  sha256 CHAR(64) NULL,
  tables_count INT UNSIGNED NOT NULL DEFAULT 0,
  rows_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
  trigger_type ENUM('manual','scheduled','pre_update') NOT NULL,
  status ENUM('running','ok','failed') NOT NULL DEFAULT 'running',
  error TEXT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_backups_filename (filename),
  KEY idx_backups_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations (version) VALUES ('2026_12_002_platform_ops');

-- ==== 2026_12_003_business ====
-- 0.5.0: inventory & billing, double-entry accounting, GST returns data.
-- Additive only: new tables, nothing existing is changed or removed.
-- Every business table carries company_id; the application always filters by the session company.

CREATE TABLE IF NOT EXISTS parties (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  party_type ENUM('customer','supplier','both') NOT NULL DEFAULT 'customer',
  name VARCHAR(190) NOT NULL,
  gstin CHAR(15) NULL,
  state_code CHAR(2) NOT NULL,
  address VARCHAR(255) NULL,
  city VARCHAR(100) NULL,
  pincode CHAR(6) NULL,
  phone VARCHAR(20) NULL,
  email VARCHAR(190) NULL,
  opening_balance DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  opening_type ENUM('receivable','payable') NOT NULL DEFAULT 'receivable',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_parties_company (company_id, party_type, name),
  CONSTRAINT fk_parties_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  item_type ENUM('goods','service') NOT NULL DEFAULT 'goods',
  name VARCHAR(190) NOT NULL,
  sku VARCHAR(60) NULL,
  hsn VARCHAR(8) NULL,
  unit VARCHAR(10) NOT NULL DEFAULT 'NOS',
  sale_price DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  purchase_price DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  price_mode ENUM('exclusive','inclusive') NOT NULL DEFAULT 'exclusive',
  gst_rate DECIMAL(6,3) NOT NULL DEFAULT 18.000,
  cess_rate DECIMAL(6,3) NOT NULL DEFAULT 0.000,
  track_stock TINYINT(1) NOT NULL DEFAULT 1,
  opening_stock DECIMAL(18,3) NOT NULL DEFAULT 0.000,
  reorder_level DECIMAL(18,3) NOT NULL DEFAULT 0.000,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_sku (company_id, sku),
  KEY idx_products_company (company_id, name),
  CONSTRAINT fk_products_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Numbering series per company, document type and financial year (row-locked while numbering).
CREATE TABLE IF NOT EXISTS doc_sequences (
  company_id INT UNSIGNED NOT NULL,
  doc_type VARCHAR(20) NOT NULL,
  fy CHAR(7) NOT NULL,
  next_no INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (company_id, doc_type, fy),
  CONSTRAINT fk_docseq_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sales invoices and purchase bills. Drafts can be edited or deleted; finalized documents are
-- locked and can only be cancelled (which posts reversing entries, never deletes).
CREATE TABLE IF NOT EXISTS invoices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  kind ENUM('sale','purchase') NOT NULL,
  status ENUM('draft','final','cancelled') NOT NULL DEFAULT 'draft',
  doc_no VARCHAR(30) NULL,
  invoice_date DATE NOT NULL,
  due_date DATE NULL,
  party_id INT UNSIGNED NULL,
  party_name VARCHAR(190) NOT NULL,
  party_gstin CHAR(15) NULL,
  party_state CHAR(2) NOT NULL,
  party_address VARCHAR(255) NULL,
  place_of_supply CHAR(2) NOT NULL,
  supply_type ENUM('intra','inter') NOT NULL,
  is_ut TINYINT(1) NOT NULL DEFAULT 0,
  sez_or_export TINYINT(1) NOT NULL DEFAULT 0,
  itc_eligible TINYINT(1) NOT NULL DEFAULT 1,
  taxable_value DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  cgst DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  sgst DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  igst DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  cess DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  round_off DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  grand_total DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  notes VARCHAR(1000) NULL,
  created_by INT UNSIGNED NULL,
  finalized_at DATETIME NULL,
  cancelled_at DATETIME NULL,
  cancel_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_invoices_no (company_id, kind, doc_no),
  KEY idx_invoices_list (company_id, kind, invoice_date),
  KEY idx_invoices_party (company_id, party_id),
  CONSTRAINT fk_invoices_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT fk_invoices_party FOREIGN KEY (party_id) REFERENCES parties (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoice_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  invoice_id INT UNSIGNED NOT NULL,
  line_no SMALLINT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  description VARCHAR(200) NOT NULL,
  hsn VARCHAR(8) NULL,
  is_service TINYINT(1) NOT NULL DEFAULT 0,
  quantity DECIMAL(18,3) NOT NULL,
  unit VARCHAR(10) NOT NULL DEFAULT 'NOS',
  unit_price DECIMAL(18,2) NOT NULL,
  price_mode ENUM('exclusive','inclusive') NOT NULL DEFAULT 'exclusive',
  discount_pct DECIMAL(6,3) NOT NULL DEFAULT 0.000,
  discount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  gst_rate DECIMAL(6,3) NOT NULL,
  cess_rate DECIMAL(6,3) NOT NULL DEFAULT 0.000,
  taxable_value DECIMAL(18,2) NOT NULL,
  cgst DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  sgst DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  igst DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  cess DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(18,2) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_items_invoice (invoice_id, line_no),
  KEY idx_items_product (product_id),
  CONSTRAINT fk_items_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_movements (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  move_date DATE NOT NULL,
  qty_in DECIMAL(18,3) NOT NULL DEFAULT 0.000,
  qty_out DECIMAL(18,3) NOT NULL DEFAULT 0.000,
  source_type ENUM('opening','sale','purchase','adjustment','cancel') NOT NULL,
  source_id INT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_stock_product (company_id, product_id, move_date),
  CONSTRAINT fk_stock_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT fk_stock_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chart of accounts (per company). system_key marks accounts the app posts to automatically.
CREATE TABLE IF NOT EXISTS accounts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  code VARCHAR(10) NOT NULL,
  name VARCHAR(120) NOT NULL,
  account_type ENUM('asset','liability','equity','income','expense') NOT NULL,
  system_key VARCHAR(30) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_accounts_code (company_id, code),
  UNIQUE KEY uq_accounts_system (company_id, system_key),
  CONSTRAINT fk_accounts_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journal_entries (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  entry_date DATE NOT NULL,
  narration VARCHAR(255) NOT NULL,
  source_type ENUM('sale','purchase','receipt','payment','expense','journal','opening') NOT NULL,
  source_id INT UNSIGNED NULL,
  is_reversal TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_je_company_date (company_id, entry_date),
  KEY idx_je_source (company_id, source_type, source_id),
  CONSTRAINT fk_je_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journal_lines (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  entry_id INT UNSIGNED NOT NULL,
  account_id INT UNSIGNED NOT NULL,
  party_id INT UNSIGNED NULL,
  debit DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  credit DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id),
  KEY idx_jl_entry (entry_id),
  KEY idx_jl_account (account_id),
  KEY idx_jl_party (party_id),
  CONSTRAINT fk_jl_entry FOREIGN KEY (entry_id) REFERENCES journal_entries (id) ON DELETE CASCADE,
  CONSTRAINT fk_jl_account FOREIGN KEY (account_id) REFERENCES accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_jl_party FOREIGN KEY (party_id) REFERENCES parties (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Money received from customers (receipt) or paid to suppliers (payment).
CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  kind ENUM('receipt','payment') NOT NULL,
  status ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  doc_no VARCHAR(30) NOT NULL,
  pay_date DATE NOT NULL,
  party_id INT UNSIGNED NOT NULL,
  invoice_id INT UNSIGNED NULL,
  amount DECIMAL(18,2) NOT NULL,
  mode ENUM('cash','bank','upi','cheque','card') NOT NULL DEFAULT 'bank',
  reference VARCHAR(100) NULL,
  notes VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  cancelled_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payments_no (company_id, kind, doc_no),
  KEY idx_payments_list (company_id, kind, pay_date),
  KEY idx_payments_invoice (invoice_id),
  CONSTRAINT fk_payments_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_party FOREIGN KEY (party_id) REFERENCES parties (id) ON DELETE RESTRICT,
  CONSTRAINT fk_payments_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS expenses (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  status ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  expense_date DATE NOT NULL,
  account_id INT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  payee VARCHAR(190) NULL,
  supplier_gstin CHAR(15) NULL,
  bill_no VARCHAR(30) NULL,
  taxable_value DECIMAL(18,2) NOT NULL,
  gst_rate DECIMAL(6,3) NOT NULL DEFAULT 0.000,
  supply_type ENUM('intra','inter') NOT NULL DEFAULT 'intra',
  cgst DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  sgst DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  igst DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(18,2) NOT NULL,
  itc_eligible TINYINT(1) NOT NULL DEFAULT 0,
  paid_from ENUM('cash','bank') NOT NULL DEFAULT 'bank',
  created_by INT UNSIGNED NULL,
  cancelled_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_expenses_list (company_id, expense_date),
  CONSTRAINT fk_expenses_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT fk_expenses_account FOREIGN KEY (account_id) REFERENCES accounts (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations (version) VALUES ('2026_12_003_business');

