-- Run this ONLY if you already imported the previous econsave.sql (products table without the review step).
-- In phpMyAdmin: select econsave_db, open the Import tab, choose this file.
USE econsave_db;
ALTER TABLE products MODIFY status ENUM('live','draft','pending','rejected','archived') NOT NULL DEFAULT 'live';
ALTER TABLE products ADD COLUMN review_note VARCHAR(200) NULL AFTER status;
