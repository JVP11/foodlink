USE foodlink;

ALTER TABLE food_requests
  ADD COLUMN IF NOT EXISTS payment_method ENUM('cash_on_collection','upi','card') NULL AFTER notes,
  ADD COLUMN IF NOT EXISTS payment_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER payment_method,
  ADD COLUMN IF NOT EXISTS payment_status ENUM('not_required','pending','paid','failed') NOT NULL DEFAULT 'not_required' AFTER payment_amount;
