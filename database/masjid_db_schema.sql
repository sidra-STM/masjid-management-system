-- =====================================================
-- MASJID MANAGEMENT SYSTEM - DATABASE SCHEMA
-- Complete and Corrected Schema - March 1, 2026
-- =====================================================

-- Drop existing tables (use with caution in production!)
-- DROP TABLE IF EXISTS admins;
-- DROP TABLE IF EXISTS members;
-- DROP TABLE IF EXISTS donations;
-- DROP TABLE IF EXISTS expenses;
-- DROP TABLE IF EXISTS settings;
-- DROP TABLE IF EXISTS community_members;
-- DROP TABLE IF EXISTS community_payments;

-- =====================================================
-- 1. ADMINS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. SETTINGS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    masjid_name VARCHAR(255),
    address TEXT,
    contact VARCHAR(20),
    monthly_fee DECIMAL(10, 2) DEFAULT 0,
    phone VARCHAR(20),
    email VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings row
INSERT IGNORE INTO settings (id, masjid_name, address, contact, monthly_fee) 
VALUES (1, 'Masjid Management System', 'Your Address', '0300-1234567', 5000);

-- =====================================================
-- 3. MEMBERS TABLE (Admin + Members)
-- =====================================================
CREATE TABLE IF NOT EXISTS members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    contact_number VARCHAR(20),
    role ENUM('Admin', 'Imam', 'Committee Member', 'Volunteer') DEFAULT 'Volunteer',
    status ENUM('Active', 'Inactive', 'Suspended') DEFAULT 'Active',
    monthly_fee DECIMAL(10, 2) DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_role (role),
    INDEX idx_status (status),
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. DONATIONS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS donations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_name VARCHAR(100),
    donation_type ENUM('Zakat', 'Sadaqah', 'General', 'Fidya', 'Kaffara') DEFAULT 'General',
    amount DECIMAL(10, 2) NOT NULL CHECK (amount > 0),
    yearly_wood_consumption DECIMAL(10, 2),
    payment_method ENUM('Cash', 'Online', 'Cheque', 'Bank Transfer') DEFAULT 'Cash',
    donation_date DATE NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_donation_date (donation_date),
    INDEX idx_donation_type (donation_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. EXPENSES TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(100) NOT NULL,
    amount DECIMAL(10, 2) NOT NULL CHECK (amount > 0),
    description TEXT,
    expense_date DATE NOT NULL,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_expense_date (expense_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. COMMUNITY MEMBERS TABLE (Volunteers / Community)
-- =====================================================
CREATE TABLE IF NOT EXISTS community_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    contact VARCHAR(20),
    email VARCHAR(100),
    monthly_fee DECIMAL(10, 2) DEFAULT 0,
    yearly_wood_fee DECIMAL(10, 2) DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 7. COMMUNITY PAYMENTS TABLE (Monthly/Volunteer Dues)
-- =====================================================
CREATE TABLE IF NOT EXISTS community_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    month INT,
    year INT,
    amount DECIMAL(10, 2) NOT NULL CHECK (amount > 0),
    payment_type ENUM('monthly', 'donation', 'wood', 'special') DEFAULT 'monthly',
    status ENUM('Paid', 'Pending', 'Partial', 'Overdue') DEFAULT 'Paid',
    payment_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES community_members(id) ON DELETE CASCADE,
    INDEX idx_member_id (member_id),
    INDEX idx_payment_type (payment_type),
    INDEX idx_payment_date (payment_date),
    INDEX idx_year_month (year, month),
    UNIQUE KEY unique_monthly (member_id, month, year, payment_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 8. AUDIT LOG TABLE (Optional but recommended)
-- =====================================================
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT,
    action VARCHAR(100),
    table_name VARCHAR(50),
    record_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_id (admin_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- VIEWS (For easier reporting and querying)
-- =====================================================

-- View: Volunteer Summary
CREATE OR REPLACE VIEW volunteer_summary AS
SELECT 
    m.id,
    m.name,
    m.contact_number,
    m.status,
    COALESCE(COUNT(DISTINCT CONCAT(cp.year, '-', cp.month)), 0) as payments_count,
    COALESCE(SUM(cp.amount), 0) as total_paid,
    m.monthly_fee,
    (m.monthly_fee * 12) - COALESCE(SUM(cp.amount), 0) as yearly_due
FROM members m
LEFT JOIN community_members cm ON m.name = cm.name
LEFT JOIN community_payments cp ON cm.id = cp.member_id AND cp.payment_type = 'monthly'
WHERE m.role = 'Volunteer'
GROUP BY m.id, m.name, m.contact_number, m.status, m.monthly_fee;

-- View: Donation Summary
CREATE OR REPLACE VIEW donation_summary AS
SELECT 
    DATE_FORMAT(donation_date, '%Y-%m') as month,
    donation_type,
    COUNT(*) as count,
    SUM(amount) as total_amount,
    AVG(amount) as avg_amount
FROM donations
GROUP BY DATE_FORMAT(donation_date, '%Y-%m'), donation_type;

-- View: Expense Summary
CREATE OR REPLACE VIEW expense_summary AS
SELECT 
    DATE_FORMAT(expense_date, '%Y-%m') as month,
    category,
    COUNT(*) as count,
    SUM(amount) as total_amount
FROM expenses
GROUP BY DATE_FORMAT(expense_date, '%Y-%m'), category;

-- =====================================================
-- INDEXES FOR PERFORMANCE
-- =====================================================
ALTER TABLE community_payments ADD INDEX idx_created_date (DATE(created_at));
ALTER TABLE donations ADD INDEX idx_created_date (DATE(created_at));
ALTER TABLE expenses ADD INDEX idx_created_date (DATE(created_at));

-- =====================================================
-- END OF SCHEMA
-- =====================================================
