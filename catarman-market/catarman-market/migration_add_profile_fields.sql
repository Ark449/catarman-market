-- Run once on a database created before profile fields were added.
USE catarman_market;
ALTER TABLE users
  ADD COLUMN user_code CHAR(9) NULL AFTER id,
  ADD COLUMN first_name VARCHAR(60) NOT NULL DEFAULT '' AFTER password_hash,
  ADD COLUMN middle_name VARCHAR(60) NULL AFTER first_name,
  ADD COLUMN surname VARCHAR(60) NOT NULL DEFAULT '' AFTER middle_name,
  ADD COLUMN suffix VARCHAR(10) NULL AFTER surname,
  ADD COLUMN address VARCHAR(255) NULL AFTER full_name,
  ADD COLUMN contact_no VARCHAR(20) NULL AFTER address,
  ADD COLUMN email VARCHAR(120) NULL UNIQUE AFTER contact_no,
  ADD COLUMN birth_date DATE NULL AFTER email;
UPDATE users SET first_name = full_name WHERE first_name = '';
SET @n := 0;
UPDATE users SET user_code = CONCAT(YEAR(created_at), '-', LPAD((@n := @n + 1), 4, '0')) ORDER BY id;
ALTER TABLE users MODIFY user_code CHAR(9) NOT NULL, ADD UNIQUE KEY uq_user_code (user_code);
