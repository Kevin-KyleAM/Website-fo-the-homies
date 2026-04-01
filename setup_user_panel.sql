-- Optional DB add-ons for User Panel stats
-- Adds:
--  - users.credits (loyalty points)
--  - rentals table (tracks rentals per user)

USE car_rental_db;

-- Add credits column (safe: checks existence via INFORMATION_SCHEMA)
SET @has_credits :=
  (SELECT COUNT(*)
   FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME = 'users'
     AND COLUMN_NAME = 'credits');

SET @sql_credits := IF(@has_credits = 0,
  'ALTER TABLE users ADD COLUMN credits INT NOT NULL DEFAULT 0',
  'SELECT \"users.credits already exists\"');

PREPARE stmt FROM @sql_credits;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Create rentals table if missing
CREATE TABLE IF NOT EXISTS rentals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  car_id INT NOT NULL,
  payment_method VARCHAR(50) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rentals_user_id (user_id),
  KEY idx_rentals_car_id (car_id),
  CONSTRAINT fk_rentals_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_rentals_car_id FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

