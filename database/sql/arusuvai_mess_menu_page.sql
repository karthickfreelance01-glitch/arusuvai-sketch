-- Arusuvai Star Restaurant: public "30 Days Monthly Mess Menu" page (/mess-menu)
-- Creates the mess_menu_items table and adds every line of the A5 menu flyer
-- (25 breakfast, 20 lunch, 20 dinner) in the same order and numbering as the flyer.
-- Run in phpMyAdmin (SQL tab) on database arusuvai_db.
-- (Or simply run: php artisan migrate  - it does the same thing. Do one or the other.)

CREATE TABLE IF NOT EXISTS mess_menu_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slot VARCHAR(20) NOT NULL COMMENT 'breakfast / lunch / dinner',
  name VARCHAR(150) NOT NULL,
  food_type VARCHAR(10) NOT NULL DEFAULT 'veg' COMMENT 'veg / nonveg',
  region VARCHAR(10) NOT NULL DEFAULT 'TN' COMMENT 'TN = Tamil Nadu, KL = Kerala',
  sort SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'number on the menu card',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  INDEX mess_menu_items_slot_sort_index (slot, sort)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Start clean so running this again does not duplicate the menu
DELETE FROM mess_menu_items;

INSERT INTO mess_menu_items (slot, name, food_type, region, sort, active, created_at, updated_at) VALUES
  ('breakfast', 'Dosa + Sambar + Chutney', 'veg', 'TN', 1, 1, NOW(), NOW()),
  ('breakfast', 'Masala Dosa + Sambar', 'veg', 'TN', 2, 1, NOW(), NOW()),
  ('breakfast', 'Upma + Kadala Curry', 'veg', 'KL', 3, 1, NOW(), NOW()),
  ('breakfast', 'Pongal + Vada + Sambar', 'veg', 'TN', 4, 1, NOW(), NOW()),
  ('breakfast', 'Poori + Bhaji', 'veg', 'TN', 5, 1, NOW(), NOW()),
  ('breakfast', 'Chola Poori + Channa Masala', 'veg', 'TN', 6, 1, NOW(), NOW()),
  ('breakfast', 'Idli + Sambar + Mint Chutney', 'veg', 'TN', 7, 1, NOW(), NOW()),
  ('breakfast', 'Podi Idli + Sambar + Chutney', 'veg', 'TN', 8, 1, NOW(), NOW()),
  ('breakfast', 'Uthappam + Sambar + Chutney', 'veg', 'TN', 9, 1, NOW(), NOW()),
  ('breakfast', 'Idli + Sambar + White Chutney', 'veg', 'TN', 10, 1, NOW(), NOW()),
  ('breakfast', 'Chapathi + Veg Kurma', 'veg', 'TN', 11, 1, NOW(), NOW()),
  ('breakfast', 'Ragi Koozh', 'veg', 'TN', 12, 1, NOW(), NOW()),
  ('breakfast', 'Kambu Koozh', 'veg', 'TN', 13, 1, NOW(), NOW()),
  ('breakfast', 'Parotta + Green Peas Curry', 'veg', 'KL', 14, 1, NOW(), NOW()),
  ('breakfast', 'Wheat Dosa + Tomato Chutney', 'veg', 'TN', 15, 1, NOW(), NOW()),
  ('breakfast', 'Chapathi + Thakkali Thokku', 'veg', 'TN', 16, 1, NOW(), NOW()),
  ('breakfast', 'Veg Sandwich', 'veg', 'TN', 17, 1, NOW(), NOW()),
  ('breakfast', 'Chicken Sandwich', 'nonveg', 'TN', 18, 1, NOW(), NOW()),
  ('breakfast', 'Egg Sandwich', 'nonveg', 'TN', 19, 1, NOW(), NOW()),
  ('breakfast', 'Puttu + Kadala Curry', 'veg', 'KL', 20, 1, NOW(), NOW()),
  ('breakfast', 'Puttu + Cherupayar Curry', 'veg', 'KL', 21, 1, NOW(), NOW()),
  ('breakfast', 'Idiyappam + Chicken Stew', 'nonveg', 'KL', 22, 1, NOW(), NOW()),
  ('breakfast', 'Appam + Egg Roast', 'nonveg', 'KL', 23, 1, NOW(), NOW()),
  ('breakfast', 'Appam + Veg Stew', 'veg', 'KL', 24, 1, NOW(), NOW()),
  ('breakfast', 'Kappa + Chammanthi', 'veg', 'KL', 25, 1, NOW(), NOW()),
  ('lunch', 'Basic Veg Meals', 'veg', 'TN', 1, 1, NOW(), NOW()),
  ('lunch', 'Basic Non-Veg Meals', 'nonveg', 'TN', 2, 1, NOW(), NOW()),
  ('lunch', 'Tomato Rice + Sambar + Potato Fry', 'veg', 'TN', 3, 1, NOW(), NOW()),
  ('lunch', 'Curd Rice + Veg Side Dish', 'veg', 'TN', 4, 1, NOW(), NOW()),
  ('lunch', 'Tamarind Rice + Veg Side Dish', 'veg', 'TN', 5, 1, NOW(), NOW()),
  ('lunch', 'Veg Biryani + Raita + Pickle', 'veg', 'TN', 6, 1, NOW(), NOW()),
  ('lunch', 'Egg Biryani + Raita + Papadam', 'nonveg', 'TN', 7, 1, NOW(), NOW()),
  ('lunch', 'Chicken Biryani + Raita + Sweet + Gravy', 'nonveg', 'TN', 8, 1, NOW(), NOW()),
  ('lunch', 'Thalapakatti Chicken Biryani', 'nonveg', 'TN', 9, 1, NOW(), NOW()),
  ('lunch', 'Fish Biryani + Raita + Pickle', 'nonveg', 'TN', 10, 1, NOW(), NOW()),
  ('lunch', 'Motta Veg Meals', 'veg', 'KL', 11, 1, NOW(), NOW()),
  ('lunch', 'Motta Non-Veg Meals', 'nonveg', 'KL', 12, 1, NOW(), NOW()),
  ('lunch', 'Thalassery Chicken Biryani', 'nonveg', 'KL', 13, 1, NOW(), NOW()),
  ('lunch', 'Ghee Rice + Chicken Curry', 'nonveg', 'KL', 14, 1, NOW(), NOW()),
  ('lunch', 'Kappa + Meen Curry', 'nonveg', 'KL', 15, 1, NOW(), NOW()),
  ('lunch', 'Kerala Chicken Biryani', 'nonveg', 'KL', 16, 1, NOW(), NOW()),
  ('lunch', 'Chatti Choru', 'veg', 'KL', 17, 1, NOW(), NOW()),
  ('lunch', 'Lemon Rice + Pickle + Papadam', 'veg', 'TN', 18, 1, NOW(), NOW()),
  ('lunch', 'Vegetable Fried Rice + Gobi Manchurian', 'veg', 'TN', 19, 1, NOW(), NOW()),
  ('lunch', 'Chicken Fried Rice + Gravy', 'nonveg', 'TN', 20, 1, NOW(), NOW()),
  ('dinner', 'Idli + Meen Kulambu', 'nonveg', 'TN', 1, 1, NOW(), NOW()),
  ('dinner', 'Idli + Sambar + Mint Chutney', 'veg', 'TN', 2, 1, NOW(), NOW()),
  ('dinner', 'Onion Dosa + Sambar + Chutney', 'veg', 'TN', 3, 1, NOW(), NOW()),
  ('dinner', 'Curry Dosa + Chicken Curry', 'nonveg', 'TN', 4, 1, NOW(), NOW()),
  ('dinner', 'Chapathi (Veg)', 'veg', 'TN', 5, 1, NOW(), NOW()),
  ('dinner', 'Chapathi (Non-Veg)', 'nonveg', 'TN', 6, 1, NOW(), NOW()),
  ('dinner', 'Chapathi + Veg Kurma', 'veg', 'TN', 7, 1, NOW(), NOW()),
  ('dinner', 'Chapathi + Egg Curry', 'nonveg', 'TN', 8, 1, NOW(), NOW()),
  ('dinner', 'Parotta (Veg)', 'veg', 'KL', 9, 1, NOW(), NOW()),
  ('dinner', 'Parotta (Non-Veg)', 'nonveg', 'KL', 10, 1, NOW(), NOW()),
  ('dinner', 'Idiyappam + Green Peas Curry', 'veg', 'KL', 11, 1, NOW(), NOW()),
  ('dinner', 'Kothu Parotta + Chicken Curry', 'nonveg', 'TN', 12, 1, NOW(), NOW()),
  ('dinner', 'Puttu + Payar + Papadam', 'veg', 'KL', 13, 1, NOW(), NOW()),
  ('dinner', 'Basic Meals', 'veg', 'TN', 14, 1, NOW(), NOW()),
  ('dinner', 'Chicken Biryani', 'nonveg', 'TN', 15, 1, NOW(), NOW()),
  ('dinner', 'Ghee Rice + Chicken Curry', 'nonveg', 'KL', 16, 1, NOW(), NOW()),
  ('dinner', 'Beef Biryani', 'nonveg', 'TN', 17, 1, NOW(), NOW()),
  ('dinner', 'Appam + Chicken Stew', 'nonveg', 'KL', 18, 1, NOW(), NOW()),
  ('dinner', 'Dosa + Egg Curry', 'nonveg', 'TN', 19, 1, NOW(), NOW()),
  ('dinner', 'Wheat Parotta + Veg Kurma', 'veg', 'KL', 20, 1, NOW(), NOW());

-- Tell Laravel this table is already created, so `php artisan migrate` skips it
INSERT INTO migrations (migration, batch)
SELECT x.migration, x.batch FROM (
  SELECT '2026_12_14_000002_create_mess_menu_items_table' AS migration,
         (SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations) AS batch
) AS x
WHERE NOT EXISTS (SELECT 1 FROM migrations m WHERE m.migration = x.migration);

-- Check: breakfast 25, dinner 20, lunch 20
SELECT slot, COUNT(*) AS items FROM mess_menu_items GROUP BY slot;
