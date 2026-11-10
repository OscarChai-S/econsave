USE econsave_db;

ALTER TABLE users ADD email_verified_at DATETIME NULL AFTER email;

-- Existing classroom customers retain access. New registrations start unverified.
UPDATE users SET email_verified_at = UTC_TIMESTAMP() WHERE role = 'customer';

CREATE TABLE email_verification_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    email_hash CHAR(64) NOT NULL,
    requester_hash CHAR(64) NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX verification_user (user_id, created_at),
    INDEX verification_requester (requester_hash, created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
    identity_hash CHAR(64) PRIMARY KEY,
    failures INT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at DATETIME NOT NULL,
    blocked_until DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE product_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    filename VARCHAR(80) NOT NULL,
    position TINYINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY product_filename (product_id, filename),
    INDEX product_position (product_id, position, id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO product_images (product_id, filename, position)
SELECT id, image, 0 FROM products WHERE image IS NOT NULL AND image <> '';

CREATE TABLE customer_reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    body VARCHAR(2000) NOT NULL,
    status ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
    moderation_note VARCHAR(200) NULL,
    moderated_by INT UNSIGNED NULL,
    moderated_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY customer_product_review (user_id, product_id),
    INDEX product_review_status (product_id, status, id),
    CONSTRAINT customer_rating_bounds CHECK (rating BETWEEN 1 AND 5),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (moderated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
