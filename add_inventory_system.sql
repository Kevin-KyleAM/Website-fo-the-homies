-- BETTER SOLUTION: Add inventory tracking to cars table
-- This approach is more professional and allows managing stock without duplicating records

USE car_rental_db;

-- 1. Add inventory columns to cars table (if they don't exist)
ALTER TABLE cars ADD COLUMN quantity_total INT NOT NULL DEFAULT 1 AFTER availability;
ALTER TABLE cars ADD COLUMN quantity_available INT NOT NULL DEFAULT 1 AFTER quantity_total;

-- 2. Update existing cars to have 10 copies each
UPDATE cars SET quantity_total = 10, quantity_available = 10;

-- 3. Create an index for faster availability checks
CREATE INDEX idx_cars_quantity_available ON cars(quantity_available);

-- INSTRUCTIONS FOR CODE UPDATES:
-- After running this script, modify the PHP rental logic as follows:
--
-- In rent_process.php - Change the availability check from:
--   if (!($availability_value === '1' || $availability_value === 'available'))
-- To:
--   if ($car['quantity_available'] < 1)
--
-- In rental_details.php - Update the booking logic to:
--   UPDATE cars 
--   SET quantity_available = quantity_available - 1
--   WHERE id = $car_id AND quantity_available > 0
--   LIMIT 1
--
-- In rental_details.php - Update the fleet availability display to:
--   if ($car['quantity_available'] > 0) { show as available } 
--   else { show as unavailable }
--
-- Optional: Modify the fleet.php display to show "X copies available" instead of just available/unavailable
