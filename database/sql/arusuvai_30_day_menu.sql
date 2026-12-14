-- Arusuvai Star Restaurant: 30 Days Monthly Mess Menu (from the A5 menu flyer)
-- 25 breakfast, 20 lunch and 20 dinner varieties, spread over Monday to Sunday.
-- Each day/meal gets 3-4 dish choices; the first one (is_default = 1) is served unless the customer changes it.
-- Old dishes are hidden (active = 0), not deleted, so past meal-change records keep their dish.
-- Take a backup of `dishes` and `menu_items` first. Run once in phpMyAdmin (SQL tab) on database arusuvai_db.

START TRANSACTION;

-- 1) Hide the old dishes and clear the old weekly menu
UPDATE dishes SET active = 0, updated_at = NOW();
DELETE FROM menu_items;

-- 2) Add the flyer dishes
INSERT INTO dishes (name, image, region, food_type, active, created_at, updated_at) VALUES
  ('Dosa + Sambar + Chutney', 'd-dosa.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Masala Dosa + Sambar', 'd-dosa.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Upma + Kadala Curry', 'd-sambar.jpg', 'KL', 'veg', 1, NOW(), NOW()),
  ('Pongal + Vada + Sambar', 'd-sambar.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Poori + Bhaji', 'd-curry.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Chola Poori + Channa Masala', 'd-curry.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Idli + Sambar + Mint Chutney', 'd-chutney.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Podi Idli + Sambar + Chutney', 'd-chutney.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Uthappam + Sambar + Chutney', 'd-dosa.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Idli + Sambar + White Chutney', 'd-chutney.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Chapathi + Veg Kurma', 'd-curry.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Ragi Koozh', 's-dal.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Kambu Koozh', 's-dal.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Parotta + Green Peas Curry', 'd-curry.jpg', 'KL', 'veg', 1, NOW(), NOW()),
  ('Wheat Dosa + Tomato Chutney', 'd-dosa.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Chapathi + Thakkali Thokku', 'd-curry.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Veg Sandwich', 'd-salad.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Chicken Sandwich', 'd-salad.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Egg Sandwich', 'd-salad.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Puttu + Kadala Curry', 'd-chutney.jpg', 'KL', 'veg', 1, NOW(), NOW()),
  ('Puttu + Cherupayar Curry', 'd-chutney.jpg', 'KL', 'veg', 1, NOW(), NOW()),
  ('Idiyappam + Chicken Stew', 'd-chutney.jpg', 'KL', 'nonveg', 1, NOW(), NOW()),
  ('Appam + Egg Roast', 'd-chutney.jpg', 'KL', 'nonveg', 1, NOW(), NOW()),
  ('Appam + Veg Stew', 'd-chutney.jpg', 'KL', 'veg', 1, NOW(), NOW()),
  ('Kappa + Chammanthi', 's-avial.jpg', 'KL', 'veg', 1, NOW(), NOW()),
  ('Basic Veg Meals', 's-rice.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Basic Non-Veg Meals', 's-rice.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Tomato Rice + Sambar + Potato Fry', 'd-rice.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Curd Rice + Veg Side Dish', 's-rice.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Tamarind Rice + Veg Side Dish', 'd-rice.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Veg Biryani + Raita + Pickle', 'd-rice.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Egg Biryani + Raita + Papadam', 'd-rice.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Chicken Biryani + Raita + Sweet + Gravy', 'd-rice.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Thalapakatti Chicken Biryani', 'd-rice.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Fish Biryani + Raita + Pickle', 'd-rice.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Motta Veg Meals', 's-rice.jpg', 'KL', 'veg', 1, NOW(), NOW()),
  ('Motta Non-Veg Meals', 's-rice.jpg', 'KL', 'nonveg', 1, NOW(), NOW()),
  ('Thalassery Chicken Biryani', 'd-rice.jpg', 'KL', 'nonveg', 1, NOW(), NOW()),
  ('Ghee Rice + Chicken Curry', 'd-rice.jpg', 'KL', 'nonveg', 1, NOW(), NOW()),
  ('Kappa + Meen Curry', 's-avial.jpg', 'KL', 'nonveg', 1, NOW(), NOW()),
  ('Kerala Chicken Biryani', 'd-rice.jpg', 'KL', 'nonveg', 1, NOW(), NOW()),
  ('Chatti Choru', 's-rice.jpg', 'KL', 'veg', 1, NOW(), NOW()),
  ('Lemon Rice + Pickle + Papadam', 'd-rice.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Vegetable Fried Rice + Gobi Manchurian', 'd-rice.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Chicken Fried Rice + Gravy', 'd-rice.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Idli + Meen Kulambu', 'd-chutney.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Onion Dosa + Sambar + Chutney', 'd-dosa.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Curry Dosa + Chicken Curry', 'd-dosa.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Chapathi (Veg)', 'd-curry.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Chapathi (Non-Veg)', 'd-curry.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Chapathi + Egg Curry', 'd-curry.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Parotta (Veg)', 'd-curry.jpg', 'KL', 'veg', 1, NOW(), NOW()),
  ('Parotta (Non-Veg)', 'd-curry.jpg', 'KL', 'nonveg', 1, NOW(), NOW()),
  ('Idiyappam + Green Peas Curry', 'd-chutney.jpg', 'KL', 'veg', 1, NOW(), NOW()),
  ('Kothu Parotta + Chicken Curry', 'd-curry.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Puttu + Payar + Papadam', 'd-chutney.jpg', 'KL', 'veg', 1, NOW(), NOW()),
  ('Basic Meals', 's-rice.jpg', 'TN', 'veg', 1, NOW(), NOW()),
  ('Chicken Biryani', 'd-rice.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Beef Biryani', 'd-rice.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Appam + Chicken Stew', 'd-chutney.jpg', 'KL', 'nonveg', 1, NOW(), NOW()),
  ('Dosa + Egg Curry', 'd-dosa.jpg', 'TN', 'nonveg', 1, NOW(), NOW()),
  ('Wheat Parotta + Veg Kurma', 'd-curry.jpg', 'KL', 'veg', 1, NOW(), NOW());

-- 3) Put them on the weekly menu (day: 1 = Monday ... 7 = Sunday)
INSERT INTO menu_items (day, slot, dish_id, is_default, sort, created_at, updated_at)
SELECT m.day, m.slot, d.id, m.is_default, m.sort, NOW(), NOW()
FROM (
  SELECT 1 AS day, 'breakfast' AS slot, 'Dosa + Sambar + Chutney' AS name, 1 AS is_default, 0 AS sort
  UNION ALL
  SELECT 2, 'breakfast', 'Masala Dosa + Sambar', 1, 0
  UNION ALL
  SELECT 3, 'breakfast', 'Upma + Kadala Curry', 1, 0
  UNION ALL
  SELECT 4, 'breakfast', 'Pongal + Vada + Sambar', 1, 0
  UNION ALL
  SELECT 5, 'breakfast', 'Poori + Bhaji', 1, 0
  UNION ALL
  SELECT 6, 'breakfast', 'Chola Poori + Channa Masala', 1, 0
  UNION ALL
  SELECT 7, 'breakfast', 'Idli + Sambar + Mint Chutney', 1, 0
  UNION ALL
  SELECT 1, 'breakfast', 'Podi Idli + Sambar + Chutney', 0, 1
  UNION ALL
  SELECT 2, 'breakfast', 'Uthappam + Sambar + Chutney', 0, 1
  UNION ALL
  SELECT 3, 'breakfast', 'Idli + Sambar + White Chutney', 0, 1
  UNION ALL
  SELECT 4, 'breakfast', 'Chapathi + Veg Kurma', 0, 1
  UNION ALL
  SELECT 5, 'breakfast', 'Ragi Koozh', 0, 1
  UNION ALL
  SELECT 6, 'breakfast', 'Kambu Koozh', 0, 1
  UNION ALL
  SELECT 7, 'breakfast', 'Parotta + Green Peas Curry', 0, 1
  UNION ALL
  SELECT 1, 'breakfast', 'Wheat Dosa + Tomato Chutney', 0, 2
  UNION ALL
  SELECT 2, 'breakfast', 'Chapathi + Thakkali Thokku', 0, 2
  UNION ALL
  SELECT 3, 'breakfast', 'Veg Sandwich', 0, 2
  UNION ALL
  SELECT 4, 'breakfast', 'Chicken Sandwich', 0, 2
  UNION ALL
  SELECT 5, 'breakfast', 'Egg Sandwich', 0, 2
  UNION ALL
  SELECT 6, 'breakfast', 'Puttu + Kadala Curry', 0, 2
  UNION ALL
  SELECT 7, 'breakfast', 'Puttu + Cherupayar Curry', 0, 2
  UNION ALL
  SELECT 1, 'breakfast', 'Idiyappam + Chicken Stew', 0, 3
  UNION ALL
  SELECT 2, 'breakfast', 'Appam + Egg Roast', 0, 3
  UNION ALL
  SELECT 3, 'breakfast', 'Appam + Veg Stew', 0, 3
  UNION ALL
  SELECT 4, 'breakfast', 'Kappa + Chammanthi', 0, 3
  UNION ALL
  SELECT 1, 'lunch', 'Basic Veg Meals', 1, 0
  UNION ALL
  SELECT 2, 'lunch', 'Basic Non-Veg Meals', 1, 0
  UNION ALL
  SELECT 3, 'lunch', 'Tomato Rice + Sambar + Potato Fry', 1, 0
  UNION ALL
  SELECT 4, 'lunch', 'Curd Rice + Veg Side Dish', 1, 0
  UNION ALL
  SELECT 5, 'lunch', 'Tamarind Rice + Veg Side Dish', 1, 0
  UNION ALL
  SELECT 6, 'lunch', 'Veg Biryani + Raita + Pickle', 1, 0
  UNION ALL
  SELECT 7, 'lunch', 'Egg Biryani + Raita + Papadam', 1, 0
  UNION ALL
  SELECT 1, 'lunch', 'Chicken Biryani + Raita + Sweet + Gravy', 0, 1
  UNION ALL
  SELECT 2, 'lunch', 'Thalapakatti Chicken Biryani', 0, 1
  UNION ALL
  SELECT 3, 'lunch', 'Fish Biryani + Raita + Pickle', 0, 1
  UNION ALL
  SELECT 4, 'lunch', 'Motta Veg Meals', 0, 1
  UNION ALL
  SELECT 5, 'lunch', 'Motta Non-Veg Meals', 0, 1
  UNION ALL
  SELECT 6, 'lunch', 'Thalassery Chicken Biryani', 0, 1
  UNION ALL
  SELECT 7, 'lunch', 'Ghee Rice + Chicken Curry', 0, 1
  UNION ALL
  SELECT 1, 'lunch', 'Kappa + Meen Curry', 0, 2
  UNION ALL
  SELECT 2, 'lunch', 'Kerala Chicken Biryani', 0, 2
  UNION ALL
  SELECT 3, 'lunch', 'Chatti Choru', 0, 2
  UNION ALL
  SELECT 4, 'lunch', 'Lemon Rice + Pickle + Papadam', 0, 2
  UNION ALL
  SELECT 5, 'lunch', 'Vegetable Fried Rice + Gobi Manchurian', 0, 2
  UNION ALL
  SELECT 6, 'lunch', 'Chicken Fried Rice + Gravy', 0, 2
  UNION ALL
  SELECT 1, 'dinner', 'Idli + Meen Kulambu', 1, 0
  UNION ALL
  SELECT 2, 'dinner', 'Idli + Sambar + Mint Chutney', 1, 0
  UNION ALL
  SELECT 3, 'dinner', 'Onion Dosa + Sambar + Chutney', 1, 0
  UNION ALL
  SELECT 4, 'dinner', 'Curry Dosa + Chicken Curry', 1, 0
  UNION ALL
  SELECT 5, 'dinner', 'Chapathi (Veg)', 1, 0
  UNION ALL
  SELECT 6, 'dinner', 'Chapathi (Non-Veg)', 1, 0
  UNION ALL
  SELECT 7, 'dinner', 'Chapathi + Veg Kurma', 1, 0
  UNION ALL
  SELECT 1, 'dinner', 'Chapathi + Egg Curry', 0, 1
  UNION ALL
  SELECT 2, 'dinner', 'Parotta (Veg)', 0, 1
  UNION ALL
  SELECT 3, 'dinner', 'Parotta (Non-Veg)', 0, 1
  UNION ALL
  SELECT 4, 'dinner', 'Idiyappam + Green Peas Curry', 0, 1
  UNION ALL
  SELECT 5, 'dinner', 'Kothu Parotta + Chicken Curry', 0, 1
  UNION ALL
  SELECT 6, 'dinner', 'Puttu + Payar + Papadam', 0, 1
  UNION ALL
  SELECT 7, 'dinner', 'Basic Meals', 0, 1
  UNION ALL
  SELECT 1, 'dinner', 'Chicken Biryani', 0, 2
  UNION ALL
  SELECT 2, 'dinner', 'Ghee Rice + Chicken Curry', 0, 2
  UNION ALL
  SELECT 3, 'dinner', 'Beef Biryani', 0, 2
  UNION ALL
  SELECT 4, 'dinner', 'Appam + Chicken Stew', 0, 2
  UNION ALL
  SELECT 5, 'dinner', 'Dosa + Egg Curry', 0, 2
  UNION ALL
  SELECT 6, 'dinner', 'Wheat Parotta + Veg Kurma', 0, 2
) AS m
JOIN (SELECT name, MAX(id) AS id FROM dishes WHERE active = 1 GROUP BY name) AS d ON d.name = m.name
ORDER BY m.day, m.slot, m.sort;

COMMIT;

-- Check: should return 62 dishes (3 dishes appear in two meals)  and 65 menu rows
SELECT (SELECT COUNT(*) FROM dishes WHERE active = 1) AS active_dishes, (SELECT COUNT(*) FROM menu_items) AS menu_rows;
