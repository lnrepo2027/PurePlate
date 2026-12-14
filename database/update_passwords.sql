-- We now hash passwords with hash("sha256") like in the course (Day 8).
-- Run once in phpMyAdmin: select "pureplate" -> Import -> this file -> Go

USE `pureplate`;

-- Admin login stays: admin@pureplate.com / PurePlate2026
UPDATE users
SET password_hash = SHA2('PurePlate2026', 256)
WHERE email = 'admin@pureplate.com';

-- Other accounts made before this change can't log in anymore.
-- Delete your old test accounts in phpMyAdmin (users table) and sign up again.
