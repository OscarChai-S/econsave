USE econsave_db;

ALTER TABLE users
    ADD COLUMN username VARCHAR(32) CHARACTER SET ascii COLLATE ascii_general_ci NULL AFTER id,
    MODIFY COLUMN email VARCHAR(120) NULL,
    ADD COLUMN contact_email VARCHAR(120) NULL AFTER email,
    ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER password_hash,
    ADD COLUMN temporary_password_expires_at DATETIME NULL AFTER must_change_password;

UPDATE users SET username = CONCAT('user_', id);
ALTER TABLE users MODIFY COLUMN username VARCHAR(32) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
    ADD UNIQUE KEY users_username (username);
UPDATE users SET contact_email = email, email = NULL WHERE role <> 'customer';

ALTER TABLE password_reset_tokens ADD COLUMN purpose ENUM('customer','owner_admin') NOT NULL DEFAULT 'customer' AFTER user_id;
UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE used_at IS NULL;

CREATE TABLE vendor_applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    applicant_user_id INT UNSIGNED NOT NULL UNIQUE,
    store_name VARCHAR(60) NOT NULL,
    business_reg_no VARCHAR(12) NOT NULL UNIQUE,
    contact_name VARCHAR(60) NOT NULL,
    contact_phone VARCHAR(15) NOT NULL,
    contact_email VARCHAR(120) NULL,
    delivery_method ENUM('handoff','email') NOT NULL DEFAULT 'handoff',
    status ENUM('submitted','approved','rejected','withdrawn') NOT NULL DEFAULT 'submitted',
    vendor_user_id INT UNSIGNED NULL UNIQUE,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    review_note VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX application_queue (status, id),
    FOREIGN KEY (applicant_user_id) REFERENCES users(id),
    FOREIGN KEY (vendor_user_id) REFERENCES users(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE account_recovery_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    claimed_username VARCHAR(32) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
    target_user_id INT UNSIGNED NULL,
    requester_user_id INT UNSIGNED NULL,
    contact_email VARCHAR(120) NULL,
    contact_phone VARCHAR(15) NULL,
    message VARCHAR(2000) NOT NULL,
    requester_hash CHAR(64) NOT NULL,
    status ENUM('submitted','completed','rejected') NOT NULL DEFAULT 'submitted',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    review_note VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX recovery_request_queue (status, id),
    INDEX access_account_throttle (claimed_username, created_at),
    INDEX access_requester_throttle (requester_hash, created_at),
    FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (requester_user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE account_security_events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_user_id INT UNSIGNED NULL,
    target_user_id INT UNSIGNED NULL,
    application_id INT UNSIGNED NULL,
    recovery_request_id INT UNSIGNED NULL,
    event_type VARCHAR(40) NOT NULL,
    reason VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX account_events (target_user_id, id),
    FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (application_id) REFERENCES vendor_applications(id) ON DELETE SET NULL,
    FOREIGN KEY (recovery_request_id) REFERENCES account_recovery_requests(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
