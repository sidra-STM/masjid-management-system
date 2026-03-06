-- =====================================================
-- Wood Contributions Table Migration
-- Date: March 7, 2026
-- Description: Create table to track yearly wood contributions
--              Separate from general donations
-- =====================================================

CREATE TABLE IF NOT EXISTS wood_contributions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    volunteer_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL CHECK (amount > 0),
    year INT NOT NULL,
    payment_date DATE NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (volunteer_id) REFERENCES community_members(id) ON DELETE CASCADE,
    INDEX idx_volunteer_id (volunteer_id),
    INDEX idx_year (year),
    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Verification Query (Run after migration to verify)
-- =====================================================
-- SHOW COLUMNS FROM wood_contributions;
-- SELECT * FROM wood_contributions LIMIT 5;
