-- Run this ONLY if you already imported the old econsave.sql (users table without vendor/staff/admin).
USE econsave_db;
ALTER TABLE users MODIFY role ENUM('customer','vendor','staff','admin') NOT NULL DEFAULT 'customer';
ALTER TABLE users ADD COLUMN store_name VARCHAR(60) NULL AFTER role;
ALTER TABLE users ADD COLUMN business_reg_no VARCHAR(12) NULL AFTER store_name;
