-- EGPBooks - Book Database Schema
-- Complete structure for the books table and related tables

-- Books table (main)
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    publisher_id INT,
    title VARCHAR(300) NOT NULL COMMENT 'Book title',
    slug VARCHAR(300) NOT NULL UNIQUE COMMENT 'URL-friendly identifier (auto-generated)',
    author VARCHAR(200) NOT NULL COMMENT 'Author name (auto-filled from publisher)',
    isbn VARCHAR(20) UNIQUE COMMENT 'International Standard Book Number',
    description TEXT COMMENT 'Book description / blurb',
    tags TEXT COMMENT 'Comma-separated tags (fiction, romance, etc.)',
    features TEXT COMMENT 'Comma-separated badges: bestseller,popular,new_release,editor_pick,coming_soon',
    price DECIMAL(10,2) NOT NULL COMMENT 'Selling price in Naira (0 for free)',
    discount_price DECIMAL(10,2) COMMENT 'Discounted price (optional)',
    cover_image VARCHAR(255) COMMENT 'Path to cover image file',
    file_format VARCHAR(50) COMMENT 'Type: pdf, audio, video',
    file_url VARCHAR(255) COMMENT 'Path to uploaded book file',
    access_type ENUM('read_online','download') DEFAULT 'download' COMMENT 'How users access the book',
    allow_affiliate TINYINT(1) DEFAULT 0 COMMENT 'Allow affiliates to promote this book',
    commission_type ENUM('fixed','percentage') DEFAULT 'percentage' COMMENT 'Affiliate commission calculation type',
    commission_value DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Commission amount or percentage',
    pages INT COMMENT 'Number of pages (PDF only)',
    language VARCHAR(50) DEFAULT 'English',
    publication_year YEAR,
    stock INT DEFAULT 0,
    avg_rating DECIMAL(3,2) DEFAULT 0.00 COMMENT 'Average user rating (1-5)',
    review_count INT DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1 COMMENT 'Soft delete flag',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (publisher_id) REFERENCES publishers(id) ON DELETE SET NULL,
    INDEX idx_title (title),
    INDEX idx_slug (slug),
    INDEX idx_featured (is_featured),
    INDEX idx_price (price),
    INDEX idx_access_type (access_type),
    FULLTEXT idx_search (title, author, description)
) ENGINE=InnoDB;

-- Categories reference table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    icon VARCHAR(50),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Book-Category relationship (many-to-many)
CREATE TABLE IF NOT EXISTS book_categories (
    book_id INT NOT NULL,
    category_id INT NOT NULL,
    PRIMARY KEY (book_id, category_id),
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Sample categories
INSERT INTO categories (name, slug, icon, description) VALUES
('Fiction', 'fiction', '📖', 'Fiction books'),
('Non-Fiction', 'non-fiction', '📚', 'Non-fiction books'),
('Romance', 'romance', '❤️', 'Romance novels'),
('Science Fiction', 'science-fiction', '🚀', 'Sci-fi and fantasy'),
('Mystery', 'mystery', '🔍', 'Mystery and thriller'),
('Biography', 'biography', '👤', 'Biographies and memoirs'),
('Self-Help', 'self-help', '💡', 'Self-improvement'),
('Children', 'children', '🧒', 'Children\'s books'),
('Education', 'education', '🎓', 'Academic and educational'),
('Religion', 'religion', '🕊️', 'Religious and spiritual')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Book file upload structure
-- Files are stored at: /EGPBooks/uploads/books/{publisher_id}/{slug}.{ext}
-- Covers are stored at: /EGPBooks/uploads/books/{publisher_id}/{slug}-cover.{ext}
-- Allowed formats:
--   PDF/Document: pdf, epub, mobi, docx, txt
--   Audio: mp3, wav, ogg, aac, flac
--   Video: mp4, mov, avi, mkv, webm
