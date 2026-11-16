CREATE DATABASE IF NOT EXISTS php_course
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE php_course;

-- Счета на оплату
CREATE TABLE IF NOT EXISTS invoices (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number     VARCHAR(20)  NOT NULL UNIQUE,
  student    VARCHAR(120) NOT NULL,
  amount     DECIMAL(10,2) NOT NULL,
  status     VARCHAR(20)  NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
             ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_invoices_amount CHECK (amount > 0),
  CONSTRAINT chk_invoices_status CHECK (status IN ('pending','paid','cancelled'))
) ENGINE=InnoDB;

-- История платежей (запись создаётся при оплате счёта)
CREATE TABLE IF NOT EXISTS payments (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id BIGINT UNSIGNED NOT NULL,
  amount     DECIMAL(10,2) NOT NULL,
  method     VARCHAR(20) NOT NULL,
  paid_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_invoice FOREIGN KEY (invoice_id)
    REFERENCES invoices(id) ON DELETE RESTRICT,
  CONSTRAINT chk_payments_amount CHECK (amount > 0),
  CONSTRAINT chk_payments_method CHECK (method IN ('cash','card','transfer'))
) ENGINE=InnoDB;
