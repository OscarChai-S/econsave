USE econsave_db;

ALTER TABLE vendor_applications MODIFY COLUMN applicant_user_id INT UNSIGNED NULL;

CREATE TABLE IF NOT EXISTS vendor_application_limits (
    requester_hash CHAR(64) PRIMARY KEY,
    submissions SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
