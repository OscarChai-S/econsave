-- Complete Econsave setup, including migrations 001 through 012. Import into a new, empty database.
-- Save and import this file as UTF-8 to preserve category and product emoji.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS econsave_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE econsave_db;

CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(32) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
    full_name       VARCHAR(60)  NOT NULL,
    email           VARCHAR(120) NULL UNIQUE,
    email_verified_at DATETIME NULL,
    contact_email   VARCHAR(120) NULL,
    phone           VARCHAR(15)  NOT NULL,
    profile_photo   VARCHAR(80)  NULL,
    password_hash   VARCHAR(255) NOT NULL,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    temporary_password_expires_at DATETIME NULL,
    role            ENUM('customer','vendor','staff','admin') NOT NULL DEFAULT 'customer',
    store_name      VARCHAR(60)  NULL,
    business_reg_no VARCHAR(12)  NULL,
    status          ENUM('active','pending','suspended') NOT NULL DEFAULT 'active',
    suspend_reason  VARCHAR(200) NULL,                   -- shown to the person when they are suspended or rejected
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE addresses (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    label      VARCHAR(30)  NOT NULL,                    -- e.g. Home, Office
    recipient  VARCHAR(60)  NOT NULL,
    phone      VARCHAR(15)  NOT NULL,
    line       VARCHAR(160) NOT NULL,
    city       VARCHAR(40)  NOT NULL,
    postcode   CHAR(5)      NOT NULL,
    is_default TINYINT(1)   NOT NULL DEFAULT 0,          -- 1 = the delivery address used at checkout (one per person)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug        VARCHAR(60)  NOT NULL UNIQUE,
    name        VARCHAR(60)  NOT NULL,
    icon        VARCHAR(16)  NOT NULL DEFAULT '🛒',
    blurb       VARCHAR(160) NOT NULL DEFAULT '',
    bubble_top  TINYINT UNSIGNED NOT NULL DEFAULT 50,   -- position of the bubble on the home image (%)
    bubble_left TINYINT UNSIGNED NOT NULL DEFAULT 50
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendor_id   INT UNSIGNED NULL,                       -- NULL = sold by Econsave itself
    category_id INT UNSIGNED NOT NULL,
    name        VARCHAR(80)  NOT NULL,
    description TEXT         NOT NULL,
    brand       VARCHAR(80)  NOT NULL DEFAULT '',
    origin      VARCHAR(100) NOT NULL DEFAULT '',
    ingredients TEXT         NULL,
    storage     TEXT         NULL,
    price       DECIMAL(8,2) NOT NULL,
    unit        VARCHAR(20)  NOT NULL DEFAULT 'each',
    stock       INT UNSIGNED NOT NULL DEFAULT 0,
    icon        VARCHAR(16)  NOT NULL DEFAULT '🛒',
    image       VARCHAR(80)  NULL,
    status      ENUM('live','draft','pending','rejected','archived') NOT NULL DEFAULT 'live',  -- pending = waiting for staff to check
    review_note VARCHAR(200) NULL,                       -- why staff did not approve it
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id)   REFERENCES users(id)      ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    filename VARCHAR(80) NOT NULL,
    position TINYINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY product_filename (product_id, filename),
    INDEX product_position (product_id, position, id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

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

CREATE TABLE cart_items (
    user_id    INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    qty        TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE favorite_items (
    user_id    INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    order_no       VARCHAR(16)  NOT NULL UNIQUE,
    status         ENUM('pending','packing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
    subtotal       DECIMAL(9,2) NOT NULL,
    delivery_fee   DECIMAL(6,2) NOT NULL,
    total          DECIMAL(9,2) NOT NULL,
    ship_name      VARCHAR(60)  NOT NULL,
    ship_phone     VARCHAR(15)  NOT NULL,
    ship_address   VARCHAR(160) NOT NULL,
    ship_city      VARCHAR(40)  NOT NULL,
    ship_postcode  VARCHAR(5)   NOT NULL,
    delivery_slot  VARCHAR(40)  NOT NULL,
    payment_method VARCHAR(10)  NOT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id   INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    vendor_id  INT UNSIGNED NULL,                        -- copied from the product when ordered
    name       VARCHAR(80)  NOT NULL,                    -- name and price are copied, so old orders never change
    price      DECIMAL(8,2) NOT NULL,
    qty        INT UNSIGNED NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE support_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    email VARCHAR(120) NOT NULL,
    topic VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    requester_hash CHAR(64) NOT NULL,
    resolved_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX support_queue (resolved_at, id),
    INDEX support_throttle (requester_hash, created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_reset_tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    purpose ENUM('customer','owner_admin') NOT NULL DEFAULT 'customer',
    email_hash CHAR(64) NOT NULL,
    requester_hash CHAR(64) NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX recovery_account (user_id),
    INDEX recovery_throttle (email_hash, created_at),
    INDEX recovery_requester (requester_hash, created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vendor_application_limits (
    requester_hash CHAR(64) PRIMARY KEY,
    submissions SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vendor_applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    applicant_user_id INT UNSIGNED NULL UNIQUE,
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

-- Starting categories (bubble positions match the first home page layout)
INSERT INTO categories (id, slug, name, icon, blurb, bubble_top, bubble_left) VALUES
(1, 'fresh-produce', 'Fresh produce',  '🥬', 'Vegetables and fruit, picked fresh.',       22, 18),
(2, 'meat-seafood',  'Meat & seafood', '🐟', 'Poultry, meat and the day''s catch.',       18, 50),
(3, 'dairy-eggs',    'Dairy & eggs',   '🥛', 'Milk, yoghurt and eggs for the fridge.',    30, 80),
(4, 'bakery',        'Bakery',         '🍞', 'Breads and pastries baked daily.',          62, 26),
(5, 'drinks',        'Drinks',         '🧃', 'Juices, water and everyday drinks.',        68, 56),
(6, 'household',     'Household',      '🧺', 'Cleaning and eco-friendly home basics.',    58, 83);

-- Starting products (sold by Econsave itself)
INSERT INTO products (category_id, name, description, price, unit, stock, icon) VALUES
(1, 'Local bananas',         'Sweet local bananas, ripened naturally and sold by the kilo.', 3.50,  'per kg',     48, '🍌'),
(1, 'Cameron tomatoes',      'Juicy tomatoes grown in the Cameron Highlands.',               5.90,  'per 500 g',  26, '🍅'),
(1, 'Green spinach',         'Fresh spinach, washed and bunched. Best eaten within 3 days.',  2.80,  'per bunch',  22, '🥬'),
(2, 'Kampung chicken',       'Free-range kampung chicken, cleaned and ready to cook.',       14.90, 'per kg',     14, '🍗'),
(2, 'Fresh prawns',          'Medium prawns, caught this morning. Keep chilled.',            24.00, 'per 500 g',   4, '🦐'),
(2, 'Mackerel',              'Whole ikan kembung, great for frying or asam pedas.',          11.50, 'per kg',     31, '🐟'),
(3, 'Fresh milk 1 L',        'Full-cream fresh milk from local farms.',                       7.20,  'each',       60, '🥛'),
(3, 'Grade A eggs',          'Ten Grade A eggs per tray.',                                    4.80,  'per 10 pcs',  9, '🥚'),
(3, 'Plain yoghurt',         'Creamy plain yoghurt with live cultures.',                      3.20,  'per cup',    27, '🍶'),
(4, 'Wholemeal bread',       'Soft wholemeal loaf, baked this morning.',                      4.50,  'per loaf',   12, '🍞'),
(4, 'Butter croissant',      'Flaky all-butter croissant.',                                   2.90,  'each',       35, '🥐'),
(4, 'Kaya buns',             'Four fluffy buns filled with pandan kaya.',                     5.50,  'per 4 pcs',   3, '🧁'),
(5, 'Orange juice 1 L',      'Cold-pressed orange juice with no added sugar.',                6.90,  'each',       40, '🧃'),
(5, 'Mineral water 1.5 L',   'Natural mineral water.',                                        1.60,  'each',      120, '💧'),
(5, 'Soy milk',              'Unsweetened soy milk.',                                         4.30,  'each',       18, '🥤'),
(6, 'Dish soap',             'Plant-based dish soap in a recyclable bottle.',                 3.90,  'each',       26, '🧼'),
(6, 'Reusable shopping bag', 'Strong cotton bag. Say no to plastic.',                         2.00,  'each',       75, '🛍️'),
(6, 'Eco laundry liquid',    'Biodegradable laundry liquid, 2 litre refill.',                14.50, 'per 2 L',     8, '🧴');
