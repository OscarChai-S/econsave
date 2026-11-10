-- Existing databases only: users must be missing suspend_reason.
-- In phpMyAdmin: select econsave_db, open the Import tab, choose this file.
USE econsave_db;
ALTER TABLE users ADD COLUMN suspend_reason VARCHAR(200) NULL AFTER status;
