-- Run this ONLY if you already imported an earlier econsave.sql (no addresses table yet).
-- In phpMyAdmin: select econsave_db, open the Import tab, choose this file.
USE econsave_db;
CREATE TABLE IF NOT EXISTS addresses (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    label      VARCHAR(30)  NOT NULL,
    recipient  VARCHAR(60)  NOT NULL,
    phone      VARCHAR(15)  NOT NULL,
    line       VARCHAR(160) NOT NULL,
    city       VARCHAR(40)  NOT NULL,
    postcode   CHAR(5)      NOT NULL,
    is_default TINYINT(1)   NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
