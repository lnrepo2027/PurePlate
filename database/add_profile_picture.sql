-- Adds the profile picture column used by profile.php
-- Run once in phpMyAdmin: select "pureplate" -> SQL tab -> paste -> Go
-- (if you get "Duplicate column name 'picture'", it is already there - nothing to do)

ALTER TABLE users
  ADD COLUMN picture VARCHAR(255) NULL COMMENT 'profile picture file name' AFTER is_blocked;
