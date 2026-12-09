CREATE TABLE donations (
  id CHAR(36) NOT NULL PRIMARY KEY, reference VARCHAR(40) NOT NULL, user_id CHAR(36) NULL,
  donor_name VARCHAR(120) NULL, donor_email VARCHAR(190) NULL, is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
  amount DECIMAL(12,2) NOT NULL, currency CHAR(3) NOT NULL DEFAULT 'KES', payment_method VARCHAR(30) NOT NULL DEFAULT 'mpesa',
  status VARCHAR(15) NOT NULL DEFAULT 'pending', paid_at DATETIME NULL, metadata JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY donations_reference (reference), KEY donations_status_date (status, created_at),
  CONSTRAINT donations_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT donations_amount_chk CHECK (amount > 0),
  CONSTRAINT donations_status_chk CHECK (status IN ('pending','paid','failed','cancelled'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
-- //
CREATE TABLE donation_transactions (
  id CHAR(36) NOT NULL PRIMARY KEY, donation_id CHAR(36) NOT NULL, provider VARCHAR(20) NOT NULL DEFAULT 'mpesa',
  merchant_request_id VARCHAR(100) NULL, checkout_request_id VARCHAR(100) NULL, provider_receipt VARCHAR(60) NULL,
  phone_masked VARCHAR(20) NULL, result_code INT NULL, result_desc TEXT NULL,
  status VARCHAR(15) NOT NULL DEFAULT 'initiated', raw_payload JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY dtx_checkout (checkout_request_id), UNIQUE KEY dtx_receipt (provider_receipt),
  CONSTRAINT dtx_donation_fk FOREIGN KEY (donation_id) REFERENCES donations (id) ON DELETE CASCADE,
  CONSTRAINT dtx_status_chk CHECK (status IN ('initiated','success','failed','cancelled','timeout'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
