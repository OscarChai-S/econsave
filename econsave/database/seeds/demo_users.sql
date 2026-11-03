-- Demo accounts for testing each role. Password for all four: Econsave123
-- Import this AFTER setup/econsave.sql. Delete these accounts before you submit or publish the project.
USE econsave_db;
INSERT IGNORE INTO users (full_name, email, phone, password_hash, role, store_name, business_reg_no, status) VALUES
('Aisyah Rahman',      'customer@econsave.test', '0123456789', '$2y$12$ql1de5pjwzx30Ww1MCkHAuN2GVZDbukxERv4V0FUy28vAl9oxMPGC', 'customer', NULL, NULL, 'active'),
('Green Valley Farms', 'vendor@econsave.test',   '0123456780', '$2y$12$ql1de5pjwzx30Ww1MCkHAuN2GVZDbukxERv4V0FUy28vAl9oxMPGC', 'vendor', 'Green Valley Farms', '202401012345', 'active'),
('Daniel Lim',         'staff@econsave.test',    '0123456781', '$2y$12$ql1de5pjwzx30Ww1MCkHAuN2GVZDbukxERv4V0FUy28vAl9oxMPGC', 'staff', NULL, NULL, 'active'),
('Priya Nair',         'admin@econsave.test',    '0123456782', '$2y$12$ql1de5pjwzx30Ww1MCkHAuN2GVZDbukxERv4V0FUy28vAl9oxMPGC', 'admin', NULL, NULL, 'active');

-- Give the demo vendor a few products to start with
UPDATE products SET vendor_id = (SELECT id FROM users WHERE email = 'vendor@econsave.test')
WHERE name IN ('Local bananas', 'Cameron tomatoes', 'Green spinach', 'Grade A eggs', 'Plain yoghurt', 'Kaya buns');
