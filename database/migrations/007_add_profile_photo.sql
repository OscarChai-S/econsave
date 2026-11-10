USE econsave_db;

ALTER TABLE users ADD COLUMN profile_photo VARCHAR(80) NULL AFTER phone;
