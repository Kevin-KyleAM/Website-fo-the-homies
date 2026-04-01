-- Database schema for FarNorth Rentals (conforms to the current PHP code)
-- Creates: car_rental_db, users, cars

CREATE DATABASE IF NOT EXISTS car_rental_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE car_rental_db;

-- Users table (signup.php + login.php)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password VARCHAR(255) NOT NULL,
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- Cars table (homepage.php, fleet.php, services.php, admin.php, rent_process.php, paymentmethod.php)
CREATE TABLE IF NOT EXISTS cars (
  id INT AUTO_INCREMENT PRIMARY KEY,
  brand VARCHAR(100) NOT NULL,
  model VARCHAR(100) NOT NULL,
  year INT NULL,
  price_per_day DECIMAL(10,2) NOT NULL,
  sale_price DECIMAL(10,2) NULL,
  availability TINYINT(1) NOT NULL DEFAULT 1,
  KEY idx_cars_availability (availability),
  KEY idx_cars_brand_model (brand, model)
) ENGINE=InnoDB;

-- Optional seed cars (safe to re-run; inserts only if cars is empty)
INSERT INTO cars (brand, model, year, price_per_day, sale_price, availability)
SELECT * FROM (
  SELECT 'Tesla' AS brand, 'Model 3' AS model, 2023 AS year, 8500.00 AS price_per_day, NULL AS sale_price, 1 AS availability
  UNION ALL SELECT 'Toyota', 'Vios', 2022, 2500.00, NULL, 1
  UNION ALL SELECT 'Mitsubishi', 'Montero', 2020, 5000.00, NULL, 1
  UNION ALL SELECT 'Honda', 'Civic', 2023, 3800.00, NULL, 1
  UNION ALL SELECT 'Nissan', 'Navara', 2020, 4200.00, NULL, 1
  UNION ALL SELECT 'Ford', 'Ranger', 2019, 5200.00, NULL, 1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM cars LIMIT 1);
