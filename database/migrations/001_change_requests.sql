-- Change-request workflow + data entry log (safe to re-run)
USE foodlink;

CREATE TABLE IF NOT EXISTS data_change_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_type ENUM('listing_create','listing_update','listing_withdraw','profile_update') NOT NULL,
  entity_type VARCHAR(60) NOT NULL,
  entity_id INT UNSIGNED NULL,
  submitted_by INT UNSIGNED NOT NULL,
  organization_id INT UNSIGNED NULL,
  payload_json MEDIUMTEXT NOT NULL,
  previous_json MEDIUMTEXT NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  user_message VARCHAR(500) NULL,
  admin_notes TEXT NULL,
  reviewed_by INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX idx_dcr_status (status, created_at),
  INDEX idx_dcr_submitter (submitted_by, status),
  INDEX idx_dcr_entity (entity_type, entity_id),
  CONSTRAINT fk_dcr_user FOREIGN KEY (submitted_by) REFERENCES users(id),
  CONSTRAINT fk_dcr_org FOREIGN KEY (organization_id) REFERENCES organizations(id),
  CONSTRAINT fk_dcr_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS data_entries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entry_type VARCHAR(60) NOT NULL,
  entity_type VARCHAR(60) NULL,
  entity_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  change_request_id INT UNSIGNED NULL,
  summary VARCHAR(255) NOT NULL,
  details_json MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_de_created (created_at),
  INDEX idx_de_type (entry_type, created_at),
  INDEX idx_de_entity (entity_type, entity_id),
  CONSTRAINT fk_de_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_de_request FOREIGN KEY (change_request_id) REFERENCES data_change_requests(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE site_settings SET setting_value = '1', updated_at = NOW() WHERE setting_key = 'moderation_enabled';
INSERT IGNORE INTO site_settings (setting_key, setting_value, updated_at)
VALUES ('moderation_enabled', '1', NOW());
