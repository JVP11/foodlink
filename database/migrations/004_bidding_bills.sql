-- Bidding + bills (safe to re-run conceptually; use setup script for column checks)
USE foodlink;

CREATE TABLE IF NOT EXISTS request_bids (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  bidder_user_id INT UNSIGNED NOT NULL,
  bidder_org_id INT UNSIGNED NOT NULL,
  bid_amount DECIMAL(10,2) NOT NULL,
  message VARCHAR(500) NULL,
  status ENUM('active','withdrawn','won','lost') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_bid_request_bidder (request_id, bidder_user_id),
  KEY idx_bids_request_status (request_id, status, bid_amount),
  CONSTRAINT fk_bid_request FOREIGN KEY (request_id) REFERENCES food_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_bid_user FOREIGN KEY (bidder_user_id) REFERENCES users(id),
  CONSTRAINT fk_bid_org FOREIGN KEY (bidder_org_id) REFERENCES organizations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bills (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bill_number VARCHAR(40) NOT NULL UNIQUE,
  request_id INT UNSIGNED NOT NULL,
  bid_id INT UNSIGNED NULL,
  payer_user_id INT UNSIGNED NOT NULL,
  payer_org_id INT UNSIGNED NOT NULL,
  payee_user_id INT UNSIGNED NOT NULL,
  payee_org_id INT UNSIGNED NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  tax_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  currency CHAR(3) NOT NULL DEFAULT 'INR',
  status ENUM('issued','paid','cancelled') NOT NULL DEFAULT 'issued',
  line_items_json MEDIUMTEXT NOT NULL,
  notes VARCHAR(500) NULL,
  issued_at DATETIME NOT NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY idx_bills_request (request_id),
  KEY idx_bills_payer (payer_user_id),
  CONSTRAINT fk_bill_request FOREIGN KEY (request_id) REFERENCES food_requests(id),
  CONSTRAINT fk_bill_bid FOREIGN KEY (bid_id) REFERENCES request_bids(id),
  CONSTRAINT fk_bill_payer FOREIGN KEY (payer_user_id) REFERENCES users(id),
  CONSTRAINT fk_bill_payee FOREIGN KEY (payee_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
