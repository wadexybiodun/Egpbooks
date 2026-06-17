-- ============================================
-- Admin User Setup for EGPBooks
-- ============================================
-- Run this AFTER importing the main schema.sql
-- Email: admin@egpbooks.com
-- Password: admin123
-- ============================================

-- Add default_landing column if missing
SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'egpbooks' AND TABLE_NAME = 'users' AND COLUMN_NAME = 'default_landing');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE users ADD COLUMN default_landing VARCHAR(50) DEFAULT \'\' AFTER role', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Insert admin user (skips if already exists)
INSERT INTO users (full_name, email, password, phone, role, email_verified, is_active, default_landing)
SELECT 'Administrator', 'admin@egpbooks.com', '$2y$10$BQ8/tZGLdy/gaQsVlXU7tum7Pgme5XEA0Cc3bqsVqNb6WDFPYu.SK', '+201000000000', 'admin', 1, 1, 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@egpbooks.com');
