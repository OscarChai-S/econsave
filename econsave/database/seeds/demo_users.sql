-- Demo accounts for testing each role. Password for all four: Econsave123
-- Import this AFTER setup/econsave.sql. Delete these accounts before you submit or publish the project.
USE econsave_db;
INSERT IGNORE INTO users (username, full_name, email, contact_email, phone, password_hash, role, store_name, business_reg_no, status) VALUES
('demo_customer', 'Aisyah Rahman', 'customer@econsave.test', NULL, '0123456789', '$2y$12$ql1de5pjwzx30Ww1MCkHAuN2GVZDbukxERv4V0FUy28vAl9oxMPGC', 'customer', NULL, NULL, 'active'),
('demo_vendor', 'Green Valley Farms', NULL, 'vendor@econsave.test', '0123456780', '$2y$12$ql1de5pjwzx30Ww1MCkHAuN2GVZDbukxERv4V0FUy28vAl9oxMPGC', 'vendor', 'Green Valley Farms', '202401012345', 'active'),
('demo_staff', 'Daniel Lim', NULL, 'staff@econsave.test', '0123456781', '$2y$12$ql1de5pjwzx30Ww1MCkHAuN2GVZDbukxERv4V0FUy28vAl9oxMPGC', 'staff', NULL, NULL, 'active'),
('demo_admin', 'Priya Nair', NULL, 'admin@econsave.test', '0123456782', '$2y$12$ql1de5pjwzx30Ww1MCkHAuN2GVZDbukxERv4V0FUy28vAl9oxMPGC', 'admin', NULL, NULL, 'active');

-- Give the demo vendor a few products to start with
-- Classroom fixture only: this preverification does not demonstrate real mailbox ownership.
UPDATE users SET email_verified_at = UTC_TIMESTAMP() WHERE username = 'demo_customer' AND role = 'customer' AND email = 'customer@econsave.test';

-- Give the demo vendor a few products to start with
UPDATE products SET vendor_id = (SELECT id FROM users WHERE username = 'demo_vendor' AND role = 'vendor')
WHERE name IN ('Local bananas', 'Cameron tomatoes', 'Green spinach', 'Grade A eggs', 'Plain yoghurt', 'Kaya buns');
