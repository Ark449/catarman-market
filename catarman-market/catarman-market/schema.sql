CREATE DATABASE IF NOT EXISTS catarman_market CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE catarman_market;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_code CHAR(9) NOT NULL UNIQUE COMMENT 'YYYY-NNNN',
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  first_name VARCHAR(60) NOT NULL,
  middle_name VARCHAR(60) NULL,
  surname VARCHAR(60) NOT NULL,
  suffix VARCHAR(10) NULL,
  full_name VARCHAR(160) NOT NULL,
  address VARCHAR(255) NULL,
  contact_no VARCHAR(20) NULL,
  email VARCHAR(120) NULL UNIQUE,
  birth_date DATE NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  status ENUM('pending','approved','rejected','disabled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE vendors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  business_name VARCHAR(120) NULL,
  contact_no VARCHAR(30) NULL,
  address VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE stalls (
  id INT AUTO_INCREMENT PRIMARY KEY,
  stall_no VARCHAR(20) NOT NULL UNIQUE,
  section VARCHAR(60) NOT NULL,
  area_sqm DECIMAL(8,2) NOT NULL DEFAULT 0,
  monthly_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('vacant','occupied','maintenance') NOT NULL DEFAULT 'vacant'
) ENGINE=InnoDB;

CREATE TABLE leases (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vendor_id INT NOT NULL,
  stall_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NULL,
  monthly_rate DECIMAL(10,2) NOT NULL,
  status ENUM('active','ended') NOT NULL DEFAULT 'active',
  FOREIGN KEY (vendor_id) REFERENCES vendors(id),
  FOREIGN KEY (stall_id) REFERENCES stalls(id)
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lease_id INT NOT NULL,
  period DATE NOT NULL COMMENT 'first day of the month being paid',
  amount DECIMAL(10,2) NOT NULL,
  or_number VARCHAR(40) NULL,
  paid_on DATE NOT NULL,
  received_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lease_period (lease_id, period),
  FOREIGN KEY (lease_id) REFERENCES leases(id),
  FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO stalls (stall_no, section, area_sqm, monthly_rate) VALUES
('A-01','Wet Section (Fish & Meat)',6,1800),('A-02','Wet Section (Fish & Meat)',6,1800),
('B-01','Dry Goods',4,1200),('B-02','Dry Goods',4,1200),
('C-01','Fruits & Vegetables',5,1500),('C-02','Fruits & Vegetables',5,1500);
-- The first admin account (admin / admin123) is created automatically on first visit to login.php. Change the password after logging in.
