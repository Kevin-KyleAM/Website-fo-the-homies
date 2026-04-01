-- Quick Solution: Duplicate each car 9 times to create 10 copies per model
-- This requires NO code changes - just run this SQL once

USE car_rental_db;

-- Insert 9 additional copies of each existing car (making 10 total per model)
INSERT INTO cars (brand, model, year, price_per_day, sale_price, availability)
SELECT brand, model, year, price_per_day, sale_price, availability FROM cars
UNION ALL
SELECT brand, model, year, price_per_day, sale_price, availability FROM cars
UNION ALL
SELECT brand, model, year, price_per_day, sale_price, availability FROM cars
UNION ALL
SELECT brand, model, year, price_per_day, sale_price, availability FROM cars
UNION ALL
SELECT brand, model, year, price_per_day, sale_price, availability FROM cars
UNION ALL
SELECT brand, model, year, price_per_day, sale_price, availability FROM cars
UNION ALL
SELECT brand, model, year, price_per_day, sale_price, availability FROM cars
UNION ALL
SELECT brand, model, year, price_per_day, sale_price, availability FROM cars
UNION ALL
SELECT brand, model, year, price_per_day, sale_price, availability FROM cars;

-- Verify: Check total cars per model
SELECT CONCAT(brand, ' ', model) AS car_model, COUNT(*) AS total_copies
FROM cars
GROUP BY brand, model
ORDER BY car_model;
