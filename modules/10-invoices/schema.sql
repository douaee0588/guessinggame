-- =====================================================================
-- Module 10 — Factures et devis
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Numérotation continue par entreprise et par année (obligation légale).
CREATE TABLE IF NOT EXISTS invoice_sequences (
  business_id      INT UNSIGNED NOT NULL,
  doc_type         ENUM('invoice','quote','credit_note') NOT NULL,
  year             SMALLINT UNSIGNED NOT NULL,
  last_number      INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (business_id, doc_type, year),
  CONSTRAINT fk_invoice_sequences_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoices (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  customer_user_id INT UNSIGNED NULL,
  reservation_id   INT UNSIGNED NULL,
  doc_type         ENUM('invoice','quote','credit_note') NOT NULL DEFAULT 'invoice',
  number           VARCHAR(40) NOT NULL COMMENT 'Ex. FAC-2026-00042',
  related_invoice_id INT UNSIGNED NULL COMMENT 'Facture d''origine d''un avoir',
  customer_name    VARCHAR(190) NOT NULL,
  customer_email   VARCHAR(190) NULL,
  customer_tax_id  VARCHAR(60) NULL COMMENT 'ICE / numéro de TVA du client',
  billing_address  VARCHAR(500) NULL,
  issue_date       DATE NOT NULL,
  due_date         DATE NULL,
  valid_until      DATE NULL COMMENT 'Pour les devis',
  subtotal         DECIMAL(12,2) NOT NULL,
  discount_total   DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax_total        DECIMAL(12,2) NOT NULL DEFAULT 0,
  total            DECIMAL(12,2) NOT NULL,
  currency         CHAR(3) NOT NULL,
  status           ENUM('draft','issued','paid','partially_paid','overdue','cancelled','accepted','declined') NOT NULL DEFAULT 'draft',
  pdf_storage_key  VARCHAR(190) NULL,
  notes            TEXT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_invoices_public (public_id),
  UNIQUE KEY uq_invoices_number (business_id, doc_type, number),
  KEY idx_invoices_customer (customer_user_id),
  KEY idx_invoices_status (business_id, status, issue_date),
  CONSTRAINT fk_invoices_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_invoices_customer FOREIGN KEY (customer_user_id) REFERENCES users(id),
  CONSTRAINT fk_invoices_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id),
  CONSTRAINT fk_invoices_related FOREIGN KEY (related_invoice_id) REFERENCES invoices(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoice_lines (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id       INT UNSIGNED NOT NULL,
  description      VARCHAR(255) NOT NULL,
  quantity         DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit_price       DECIMAL(10,2) NOT NULL,
  tax_rate         DECIMAL(5,2) NOT NULL DEFAULT 20.00 COMMENT 'TVA en %',
  line_total       DECIMAL(12,2) NOT NULL,
  sort_order       SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  KEY idx_invoice_lines_invoice (invoice_id),
  CONSTRAINT fk_invoice_lines_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Informations de facturation de l'entreprise
ALTER TABLE businesses
  ADD COLUMN IF NOT EXISTS tax_id VARCHAR(60) NULL COMMENT 'ICE / IF / numéro de TVA',
  ADD COLUMN IF NOT EXISTS default_tax_rate DECIMAL(5,2) NOT NULL DEFAULT 20.00,
  ADD COLUMN IF NOT EXISTS invoice_footer VARCHAR(500) NULL;
