-- Run once on an existing database (created before Sign Up was added).
USE catarman_market;
ALTER TABLE users ADD COLUMN status ENUM('pending','approved','rejected','disabled') NOT NULL DEFAULT 'pending' AFTER role;
UPDATE users SET status='approved';
