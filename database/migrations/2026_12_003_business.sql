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
