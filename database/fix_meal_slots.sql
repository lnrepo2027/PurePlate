-- Fix: only ONE recipe per meal slot (US09)
-- Run once in phpMyAdmin: select "pureplate" -> Import -> this file -> Go

USE `pureplate`;

-- 1. Remove doubled slots, keep the newest recipe in each slot
DELETE older
FROM meal_plans AS older
JOIN meal_plans AS newer
  ON  older.user_id   = newer.user_id
  AND older.meal_date = newer.meal_date
  AND older.meal_type = newer.meal_type
  AND older.id < newer.id;

-- 2. Tell the database each slot is unique
--    (if you get "Duplicate key name", the fix is already done - nothing to worry about)
ALTER TABLE meal_plans
  ADD UNIQUE KEY uq_meal_slot (user_id, meal_date, meal_type);
