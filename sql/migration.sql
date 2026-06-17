-- Migration 1: Add publisher social_links and banner columns
ALTER TABLE publishers ADD COLUMN IF NOT EXISTS social_links TEXT AFTER website;
ALTER TABLE publishers ADD COLUMN IF NOT EXISTS banner VARCHAR(255) AFTER logo;

-- Migration 2: Add default_landing to users
ALTER TABLE users ADD COLUMN IF NOT EXISTS default_landing VARCHAR(50) DEFAULT '' AFTER role;

-- Migration 4: Add book publishing fields
ALTER TABLE books ADD COLUMN IF NOT EXISTS tags TEXT AFTER description;
ALTER TABLE books ADD COLUMN IF NOT EXISTS access_type ENUM('read_online','download') DEFAULT 'download' AFTER file_url;
ALTER TABLE books ADD COLUMN IF NOT EXISTS allow_affiliate TINYINT(1) DEFAULT 0 AFTER access_type;
ALTER TABLE books ADD COLUMN IF NOT EXISTS commission_type ENUM('fixed','percentage') DEFAULT 'percentage' AFTER allow_affiliate;
ALTER TABLE books ADD COLUMN IF NOT EXISTS commission_value DECIMAL(10,2) DEFAULT 0.00 AFTER commission_type;

-- Migration 5: Add book features
ALTER TABLE books ADD COLUMN IF NOT EXISTS features TEXT AFTER tags;

-- Migration 6: Create readers table
CREATE TABLE IF NOT EXISTS readers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    preferred_categories TEXT,
    reading_goals INT DEFAULT 0,
    books_read INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Migration 7: Publisher payouts table (missing from schema)
CREATE TABLE IF NOT EXISTS publisher_payouts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    publisher_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending','approved','paid','cancelled') DEFAULT 'pending',
    bank_details TEXT,
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (publisher_id) REFERENCES publishers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Migration 8: Add bank_details to affiliates
ALTER TABLE affiliates ADD COLUMN IF NOT EXISTS bank_details TEXT AFTER withdrawable_balance;

-- Migration 9: Admin activity log
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    admin_name VARCHAR(100) DEFAULT '',
    action VARCHAR(255) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_id (admin_id),
    INDEX idx_created_at (created_at),
    INDEX idx_action (action)
) ENGINE=InnoDB;
