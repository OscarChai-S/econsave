USE econsave_db;

ALTER TABLE categories
    ADD COLUMN image VARCHAR(80) NULL AFTER icon,
    DROP COLUMN bubble_top,
    DROP COLUMN bubble_left;
