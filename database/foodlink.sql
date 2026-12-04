-- FoodLink MySQL schema
-- Charset: utf8mb4 | Engine: InnoDB

SET NAMES utf8mb4;
SET time_zone = '+05:30';

CREATE DATABASE IF NOT EXISTS foodlink CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foodlink;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS directory_businesses;
DROP TABLE IF EXISTS directory_localities;
DROP TABLE IF EXISTS data_entries;
DROP TABLE IF EXISTS data_change_requests;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS expense_records;
DROP TABLE IF EXISTS payment_records;
DROP TABLE IF EXISTS service_fees;
DROP TABLE IF EXISTS sponsorship_records;
DROP TABLE IF EXISTS sponsorship_enquiries;
DROP TABLE IF EXISTS business_subscriptions;
DROP TABLE IF EXISTS subscription_plans;
DROP TABLE IF EXISTS business_enquiries;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS safety_reports;
DROP TABLE IF EXISTS food_safety_records;
DROP TABLE IF EXISTS collection_records;
DROP TABLE IF EXISTS request_status_history;
DROP TABLE IF EXISTS food_requests;
DROP TABLE IF EXISTS food_listings;
DROP TABLE IF EXISTS organization_verifications;
DROP TABLE IF EXISTS organizations;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS site_settings;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(30) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','provider','receiver') NOT NULL,
  status ENUM('active','suspended','deleted') NOT NULL DEFAULT 'active',
  email_verified TINYINT(1) NOT NULL DEFAULT 0,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX idx_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE organizations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  name VARCHAR(160) NOT NULL,
  org_type VARCHAR(40) NOT NULL,
  contact_person VARCHAR(120) NOT NULL,
  business_email VARCHAR(190) NOT NULL,
  contact_phone VARCHAR(30) NULL,
  address_line VARCHAR(255) NULL,
  town VARCHAR(100) NOT NULL,
  district VARCHAR(100) NOT NULL,
  state VARCHAR(100) NOT NULL,
  registration_details VARCHAR(255) NULL,
  verification_status ENUM('pending','verified','rejected','suspended') NOT NULL DEFAULT 'pending',
  admin_notes TEXT NULL,
  submitted_at DATETIME NULL,
  reviewed_at DATETIME NULL,
  reviewed_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_org_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_org_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id),
  INDEX idx_org_verification (verification_status),
  INDEX idx_org_town (town)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE organization_verifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organization_id INT UNSIGNED NOT NULL,
  status ENUM('pending','verified','rejected','suspended') NOT NULL DEFAULT 'pending',
  submitted_at DATETIME NOT NULL,
  reviewed_at DATETIME NULL,
  reviewer_id INT UNSIGNED NULL,
  notes TEXT NULL,
  document_path VARCHAR(255) NULL,
  CONSTRAINT fk_ver_org FOREIGN KEY (organization_id) REFERENCES organizations(id),
  CONSTRAINT fk_ver_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id),
  INDEX idx_ver_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE food_listings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organization_id INT UNSIGNED NOT NULL,
  provider_user_id INT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  meal_category ENUM('lunch','dinner') NOT NULL,
  food_type VARCHAR(80) NOT NULL,
  available_portions INT NOT NULL,
  reserved_portions INT NOT NULL DEFAULT 0,
  preparation_at DATETIME NOT NULL,
  pickup_start_at DATETIME NOT NULL,
  collection_deadline DATETIME NOT NULL,
  pickup_location VARCHAR(255) NOT NULL,
  town VARCHAR(100) NOT NULL,
  district VARCHAR(100) NOT NULL,
  state VARCHAR(100) NOT NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  storage_details TEXT NOT NULL,
  allergens VARCHAR(255) NULL,
  photo_path VARCHAR(255) NULL,
  status ENUM('draft','pending_review','available','fully_reserved','withdrawn','expired','suspended','completed') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_listing_org FOREIGN KEY (organization_id) REFERENCES organizations(id),
  CONSTRAINT fk_listing_provider FOREIGN KEY (provider_user_id) REFERENCES users(id),
  INDEX idx_listing_status_deadline (status, collection_deadline),
  INDEX idx_listing_town_meal (town, meal_category),
  INDEX idx_listing_provider (provider_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE food_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  listing_id INT UNSIGNED NOT NULL,
  receiver_user_id INT UNSIGNED NOT NULL,
  receiver_org_id INT UNSIGNED NOT NULL,
  portions_requested INT NOT NULL,
  status ENUM('requested','accepted','rejected','cancelled','collected','expired') NOT NULL DEFAULT 'requested',
  notes TEXT NULL,
  status_note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_req_listing FOREIGN KEY (listing_id) REFERENCES food_listings(id),
  CONSTRAINT fk_req_receiver FOREIGN KEY (receiver_user_id) REFERENCES users(id),
  CONSTRAINT fk_req_org FOREIGN KEY (receiver_org_id) REFERENCES organizations(id),
  INDEX idx_req_status (status),
  INDEX idx_req_receiver (receiver_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE request_status_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  from_status VARCHAR(30) NULL,
  to_status VARCHAR(30) NOT NULL,
  changed_by INT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_hist_req FOREIGN KEY (request_id) REFERENCES food_requests(id),
  CONSTRAINT fk_hist_user FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE collection_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL UNIQUE,
  listing_id INT UNSIGNED NOT NULL,
  provider_user_id INT UNSIGNED NOT NULL,
  receiver_user_id INT UNSIGNED NOT NULL,
  portions INT NOT NULL,
  method ENUM('receiver_pickup','provider_arranged','volunteer','contracted_transport') NOT NULL DEFAULT 'receiver_pickup',
  status ENUM('confirmed','disputed','corrected') NOT NULL DEFAULT 'confirmed',
  confirmed_at DATETIME NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_col_req FOREIGN KEY (request_id) REFERENCES food_requests(id),
  CONSTRAINT fk_col_listing FOREIGN KEY (listing_id) REFERENCES food_listings(id),
  INDEX idx_col_confirmed (status, confirmed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE food_safety_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  listing_id INT UNSIGNED NOT NULL,
  preparation_at DATETIME NOT NULL,
  storage_details TEXT NOT NULL,
  allergens VARCHAR(255) NULL,
  handling_notes TEXT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_safety_listing FOREIGN KEY (listing_id) REFERENCES food_listings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE safety_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  listing_id INT UNSIGNED NULL,
  request_id INT UNSIGNED NULL,
  reported_by INT UNSIGNED NOT NULL,
  report_type VARCHAR(60) NOT NULL,
  description TEXT NOT NULL,
  status ENUM('open','under_review','resolved','dismissed') NOT NULL DEFAULT 'open',
  resolution_notes TEXT NULL,
  resolved_by INT UNSIGNED NULL,
  resolved_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_srep_listing FOREIGN KEY (listing_id) REFERENCES food_listings(id),
  CONSTRAINT fk_srep_req FOREIGN KEY (request_id) REFERENCES food_requests(id),
  CONSTRAINT fk_srep_user FOREIGN KEY (reported_by) REFERENCES users(id),
  INDEX idx_srep_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type VARCHAR(60) NOT NULL,
  title VARCHAR(160) NOT NULL,
  body TEXT NULL,
  link VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_notif_user_read (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subscription_plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL,
  price_monthly DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  features_json TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE business_subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organization_id INT UNSIGNED NOT NULL,
  plan_id INT UNSIGNED NOT NULL,
  status ENUM('enquiry','active','cancelled','expired') NOT NULL DEFAULT 'enquiry',
  started_at DATETIME NULL,
  ends_at DATETIME NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_bsub_org FOREIGN KEY (organization_id) REFERENCES organizations(id),
  CONSTRAINT fk_bsub_plan FOREIGN KEY (plan_id) REFERENCES subscription_plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sponsorship_enquiries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organization_name VARCHAR(160) NOT NULL,
  contact_person VARCHAR(120) NOT NULL,
  business_email VARCHAR(190) NOT NULL,
  proposed_amount_range VARCHAR(80) NULL,
  preferred_area VARCHAR(120) NULL,
  programme_interests TEXT NULL,
  message TEXT NULL,
  consent TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('enquiry','under_review','proposed','approved','contracted','completed','cancelled') NOT NULL DEFAULT 'enquiry',
  created_at DATETIME NOT NULL,
  INDEX idx_spon_enq_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sponsorship_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  enquiry_id INT UNSIGNED NULL,
  organization_name VARCHAR(160) NOT NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  status ENUM('proposed','approved','contracted','completed','cancelled') NOT NULL DEFAULT 'proposed',
  payment_status ENUM('unpaid','partial','paid','refunded') NOT NULL DEFAULT 'unpaid',
  paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  paid_at DATETIME NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_srec_enq FOREIGN KEY (enquiry_id) REFERENCES sponsorship_enquiries(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE service_fees (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  collection_id INT UNSIGNED NULL,
  payer_type ENUM('provider','sponsor','institution','other') NOT NULL,
  payer_name VARCHAR(160) NOT NULL,
  fee_amount DECIMAL(10,2) NOT NULL,
  payment_status ENUM('pending','paid','failed','refunded','cancelled') NOT NULL DEFAULT 'pending',
  paid_at DATETIME NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_fee_col FOREIGN KEY (collection_id) REFERENCES collection_records(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  source_type ENUM('subscription','sponsorship','service_fee','other') NOT NULL,
  source_id INT UNSIGNED NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'INR',
  status ENUM('pending','paid','failed','refunded','cancelled') NOT NULL DEFAULT 'pending',
  paid_at DATETIME NULL,
  reference_code VARCHAR(80) NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_pay_status (status, paid_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE expense_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category VARCHAR(80) NOT NULL,
  description VARCHAR(255) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  expense_date DATE NOT NULL,
  is_estimated TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_exp_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE business_enquiries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  enquiry_type ENUM('provider','receiver','enterprise','general','pricing') NOT NULL,
  organization_name VARCHAR(160) NULL,
  contact_person VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NULL,
  message TEXT NOT NULL,
  status ENUM('new','in_progress','closed') NOT NULL DEFAULT 'new',
  created_at DATETIME NOT NULL,
  INDEX idx_benq_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(160) NOT NULL,
  message TEXT NOT NULL,
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE site_settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(80) NOT NULL UNIQUE,
  setting_value TEXT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(60) NULL,
  entity_id INT UNSIGNED NULL,
  meta_json TEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_audit_action (action, created_at),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE data_change_requests (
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

CREATE TABLE data_entries (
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


CREATE TABLE directory_localities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE directory_businesses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(180) NOT NULL,
  address VARCHAR(255) NOT NULL,
  category ENUM('hotel','caterer','supermarket') NOT NULL,
  locality VARCHAR(120) NOT NULL DEFAULT 'Kothamangalam',
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX idx_dir_biz_category (category, is_active),
  INDEX idx_dir_biz_locality (locality),
  INDEX idx_dir_biz_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45) NULL,
  attempted_at DATETIME NOT NULL,
  INDEX idx_login_email_time (email, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed subscription plans (configuration, not fake customers)
INSERT INTO subscription_plans (code, name, price_monthly, features_json, is_active, created_at) VALUES
('starter', 'Starter', 0.00, '["Provider profile","Basic listings","Reservation management","Basic donation history"]', 1, NOW()),
('professional', 'Professional', 999.00, '["Advanced reporting","Multiple staff accounts","Food-waste records","Monthly exportable reports","Operational analytics"]', 1, NOW()),
('enterprise', 'Enterprise', 2999.00, '["Multiple locations","Centralized management","Consolidated reports","Staff roles","Advanced analytics"]', 1, NOW());

INSERT INTO site_settings (setting_key, setting_value, updated_at) VALUES
('service_town', 'Kothamangalam', NOW()),
('service_district', 'Ernakulam', NOW()),
('service_state', 'Kerala', NOW()),
('moderation_enabled', '1', NOW()),
('max_portions_per_request', '100', NOW());

-- Demonstration listing placeholder note:
-- No fabricated impact statistics, partnerships, or paid customers are inserted.
-- Create the first administrator via /setup/create-admin.php then delete/protect that script.
