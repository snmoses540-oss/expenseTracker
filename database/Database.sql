-- ======================================================
-- DATABASE: expense_tracker
-- ======================================================
-- Run this entire script once to set up the complete database
-- ======================================================

-- Drop database if exists (optional - remove if you want to keep existing data)
-- DROP DATABASE IF EXISTS expense_tracker;

CREATE DATABASE IF NOT EXISTS expense_tracker;
USE expense_tracker;

-- ======================================================
-- SECTION 1: CORE TABLES (No dependencies)
-- ======================================================

-- ROLES TABLE
CREATE TABLE IF NOT EXISTS roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name ENUM('SME','ADMIN','REGULATOR','SYSTEM') NOT NULL UNIQUE
);

-- Insert default roles
INSERT IGNORE INTO roles (role_name) VALUES
('SME'),
('ADMIN'),
('REGULATOR'),
('SYSTEM');

-- SUBSCRIPTION TIERS
CREATE TABLE IF NOT EXISTS subscription_tiers (
    tier_id INT AUTO_INCREMENT PRIMARY KEY,
    tier_name ENUM('TRIAL','FREE','PRO','BASIC','ENTERPRISE') NOT NULL UNIQUE,
    price DECIMAL(10,2) DEFAULT 0.00,
    report_download BOOLEAN DEFAULT FALSE,
    advanced_reports BOOLEAN DEFAULT FALSE,
    compliance_module BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default subscription tiers
INSERT IGNORE INTO subscription_tiers (tier_name, price, report_download, advanced_reports, compliance_module) VALUES
('TRIAL', 0.00, TRUE, TRUE, TRUE),
('FREE', 0.00, FALSE, FALSE, FALSE),
('PRO', 2500.00, TRUE, TRUE, TRUE),
('BASIC', 29.00, FALSE, FALSE, FALSE),
('ENTERPRISE', 79.00, TRUE, TRUE, TRUE);

-- USERS TABLE
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    tier_id INT NOT NULL,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARBINARY(255) NOT NULL,
    profile_image VARCHAR(255) DEFAULT 'images/default-avatar.png',
    failed_attempts INT DEFAULT 0,
    account_locked BOOLEAN DEFAULT FALSE,
    trial_start DATE,
    trial_end DATE,
    subscription_status ENUM('ACTIVE','EXPIRED','CANCELLED') DEFAULT 'ACTIVE',
    approved BOOLEAN DEFAULT TRUE,
    reset_token VARCHAR(255),
    token_expiry DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE CASCADE,
    FOREIGN KEY (tier_id) REFERENCES subscription_tiers(tier_id) ON DELETE CASCADE
);

-- ======================================================
-- SECTION 2: AUTHENTICATION TABLES
-- ======================================================

-- AUTH SESSIONS
CREATE TABLE IF NOT EXISTS auth_sessions (
    session_id VARCHAR(255) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
);

-- LOGIN ATTEMPTS
CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150),
    ip_address VARCHAR(45),
    attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    success BOOLEAN,
    INDEX idx_email (email),
    INDEX idx_ip_address (ip_address)
);

-- ======================================================
-- SECTION 3: EXPENSE & TRANSACTION TABLES
-- ======================================================

-- CATEGORIES
CREATE TABLE IF NOT EXISTS categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_name (name)
);

-- Insert default categories
INSERT IGNORE INTO categories (name, description, created_by) VALUES
-- Housing & Utilities
('Rent/Mortgage', 'Monthly rent or mortgage payments', NULL),
('Electricity', 'Electricity bills and charges', NULL),
('Water', 'Water bills and charges', NULL),
('Internet', 'Internet service provider bills', NULL),
('Phone Bill', 'Mobile phone or landline bills', NULL),
('Gas/Heating', 'Gas, propane, or heating fuel', NULL),
('Home Maintenance', 'Repairs, maintenance, and home improvements', NULL),

-- Food & Dining
('Groceries', 'Food and household items from supermarkets', NULL),
('Restaurants', 'Dining out at restaurants', NULL),
('Fast Food', 'Fast food and takeout meals', NULL),
('Coffee Shops', 'Coffee, tea, and cafe purchases', NULL),
('Meal Delivery', 'Food delivery services like UberEats, DoorDash', NULL),

-- Transportation
('Fuel', 'Gasoline or diesel for vehicles', NULL),
('Public Transport', 'Buses, trains, and other public transit', NULL),
('Taxi/Ride Share', 'Taxis, Uber, Lyft, and similar services', NULL),
('Car Maintenance', 'Oil changes, repairs, and vehicle maintenance', NULL),
('Car Insurance', 'Vehicle insurance premiums', NULL),
('Car Payment', 'Auto loan payments', NULL),
('Parking', 'Parking fees and permits', NULL),
('Toll Fees', 'Highway and bridge tolls', NULL),

-- Shopping
('Clothing', 'Clothes and apparel purchases', NULL),
('Shoes', 'Footwear purchases', NULL),
('Electronics', 'Gadgets, computers, phones, and electronics', NULL),
('Accessories', 'Jewelry, watches, and fashion accessories', NULL),
('Gifts', 'Gifts for others', NULL),

-- Entertainment
('Movies', 'Movie tickets and cinema purchases', NULL),
('Streaming Services', 'Netflix, Spotify, Disney+ subscriptions', NULL),
('Concerts/Events', 'Concerts, shows, and event tickets', NULL),
('Gaming', 'Video games, consoles, and gaming accessories', NULL),
('Books', 'Books, audiobooks, and magazines', NULL),
('Hobbies', 'Hobby-related purchases and supplies', NULL),
('Sports', 'Sports equipment and activities', NULL),

-- Healthcare
('Doctor Visit', 'Doctor appointments and consultations', NULL),
('Dentist', 'Dental care and treatments', NULL),
('Pharmacy', 'Prescription medications and over-the-counter drugs', NULL),
('Health Insurance', 'Health insurance premiums', NULL),
('Gym/Fitness', 'Gym memberships and fitness classes', NULL),
('Therapy', 'Mental health therapy and counseling', NULL),
('Vision Care', 'Eye exams, glasses, and contacts', NULL),

-- Education
('Tuition', 'School and university tuition fees', NULL),
('School Supplies', 'Books, stationery, and school materials', NULL),
('Textbooks', 'Required textbooks and academic materials', NULL),
('Online Courses', 'Coursera, Udemy, and online learning platforms', NULL),
('Student Loans', 'Student loan payments', NULL),

-- Personal Care
('Haircut', 'Haircuts and styling services', NULL),
('Salon/Spa', 'Salon, spa, and beauty treatments', NULL),
('Cosmetics', 'Makeup and beauty products', NULL),
('Laundry', 'Laundry services and dry cleaning', NULL),
('Cleaning Supplies', 'Household cleaning products', NULL),

-- Pets
('Pet Food', 'Food and treats for pets', NULL),
('Veterinary', 'Vet visits and pet medical care', NULL),
('Pet Supplies', 'Toys, bedding, and pet accessories', NULL),
('Pet Insurance', 'Pet health insurance', NULL),

-- Business & Work
('Office Supplies', 'Stationery and office equipment', NULL),
('Software Subscriptions', 'Business software and tools', NULL),
('Business Travel', 'Work-related travel expenses', NULL),
('Client Meetings', 'Client entertainment and meetings', NULL),
('Marketing', 'Marketing and advertising expenses', NULL),
('Professional Services', 'Legal, accounting, consulting services', NULL),

-- Financial
('Loan Payment', 'Personal loan repayments', NULL),
('Credit Card Payment', 'Credit card bill payments', NULL),
('Bank Fees', 'Bank charges and service fees', NULL),
('Investment', 'Stocks, bonds, and investments', NULL),
('Savings', 'Transfers to savings accounts', NULL),
('Taxes', 'Tax payments', NULL),

-- Travel
('Flights', 'Airfare and flight bookings', NULL),
('Hotels', 'Hotel and accommodation stays', NULL),
('Vacation', 'Vacation packages and trips', NULL),
('Travel Insurance', 'Travel protection insurance', NULL),
('Luggage', 'Bags and travel accessories', NULL),

-- Insurance
('Life Insurance', 'Life insurance premiums', NULL),
('Home Insurance', 'Homeowners or renters insurance', NULL),
('Disability Insurance', 'Disability insurance premiums', NULL),

-- Family & Kids
('Childcare', 'Daycare, babysitting, and nanny services', NULL),
('School Fees', 'School fees and educational expenses', NULL),
('Children Activities', 'Kids sports, lessons, and activities', NULL),
('Toys', 'Toys and games for children', NULL),

-- Subscriptions
('News Subscriptions', 'Newspaper and magazine subscriptions', NULL),
('Cloud Storage', 'iCloud, Google Drive, Dropbox', NULL),
('Software Licenses', 'Microsoft 365, Adobe Creative Cloud', NULL),

-- Miscellaneous
('Charity', 'Donations and charitable contributions', NULL),
('Gifts Received', 'Money or gifts received', NULL),
('Refunds', 'Refunds and reimbursements', NULL),
('Other', 'Uncategorized or miscellaneous expenses', NULL),
('Emergency Fund', 'Emergency savings contributions', NULL),
('Miscellaneous', 'Other unclassified expenses', NULL);

-- EXPENSES
CREATE TABLE IF NOT EXISTS expenses (
    expense_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    description TEXT,
    expense_date DATE NOT NULL,
    source ENUM('MANUAL','BANK_SYNC','MPESA_SYNC') DEFAULT 'MANUAL',
    receipt VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, expense_date),
    INDEX idx_category (category_id)
);

-- TRANSACTIONS
CREATE TABLE IF NOT EXISTS transactions (
    transaction_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reference_code VARCHAR(150),
    amount DECIMAL(12,2) NOT NULL,
    transaction_date DATETIME NOT NULL,
    source ENUM('BANK','MPESA') NOT NULL,
    synced BOOLEAN DEFAULT FALSE,
    category VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_reference (reference_code),
    INDEX idx_transaction_date (transaction_date),
    INDEX idx_user_id (user_id)
);

-- ======================================================
-- SECTION 4: USER SETTINGS & PREFERENCES
-- ======================================================

-- USER BUDGETS
CREATE TABLE IF NOT EXISTS user_budgets (
    budget_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    monthly_income DECIMAL(12,2) DEFAULT 0,
    monthly_budget DECIMAL(12,2) DEFAULT 0,
    alert_threshold INT DEFAULT 80,
    budget_period DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX (user_id, budget_period)
);

-- USER SETTINGS
CREATE TABLE IF NOT EXISTS user_settings (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    language VARCHAR(10) DEFAULT 'en',
    currency VARCHAR(10) DEFAULT 'KES',
    date_format VARCHAR(20) DEFAULT 'Y-m-d',
    timezone VARCHAR(50) DEFAULT 'Africa/Nairobi',
    notification_email TINYINT DEFAULT 1,
    notification_sms TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX (user_id)
);

-- USER PAYMENT METHODS
CREATE TABLE IF NOT EXISTS user_payment_methods (
    method_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    method_type ENUM('MPESA', 'VISA', 'MASTERCARD', 'BANK') NOT NULL,
    account_number VARCHAR(50),
    account_name VARCHAR(100),
    is_default TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX (user_id, is_default)
);

-- ======================================================
-- SECTION 5: M-PESA INTEGRATION
-- ======================================================

-- M-PESA TOKENS
CREATE TABLE IF NOT EXISTS mpesa_tokens (
    token_id INT AUTO_INCREMENT PRIMARY KEY,
    access_token TEXT NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (expires_at)
);

-- M-PESA TRANSACTIONS
CREATE TABLE IF NOT EXISTS mpesa_transactions (
    mpesa_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    transaction_id VARCHAR(50) UNIQUE NOT NULL,
    transaction_type VARCHAR(50),
    transaction_time DATETIME,
    amount DECIMAL(12,2),
    business_shortcode VARCHAR(20),
    bill_ref_number VARCHAR(50),
    invoice_number VARCHAR(50),
    phone_number VARCHAR(15),
    first_name VARCHAR(50),
    middle_name VARCHAR(50),
    last_name VARCHAR(50),
    account_balance DECIMAL(12,2),
    raw_response JSON,
    synced_to_expenses TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX (user_id, transaction_time),
    INDEX (transaction_id),
    INDEX (synced_to_expenses)
);

-- USER M-PESA SETTINGS
CREATE TABLE IF NOT EXISTS user_mpesa_settings (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    phone_number VARCHAR(15),
    auto_sync TINYINT DEFAULT 1,
    sync_frequency ENUM('hourly', 'daily', 'manual') DEFAULT 'daily',
    last_sync DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX (user_id)
);

-- ======================================================
-- SECTION 6: AI & INSIGHTS
-- ======================================================

-- AI INSIGHTS
CREATE TABLE IF NOT EXISTS ai_insights (
    insight_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    insight_type VARCHAR(50),
    title VARCHAR(255),
    description TEXT,
    action_required TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX (user_id, created_at)
);

-- ======================================================
-- SECTION 7: COMMUNICATION TABLES
-- ======================================================

-- NOTIFICATIONS
CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    read_status BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX (user_id, read_status)
);

-- ADMIN MESSAGES
CREATE TABLE IF NOT EXISTS admin_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    admin_reply TEXT,
    replied_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX (user_id, status),
    INDEX (created_at)
);

-- SUPPORT TICKETS
CREATE TABLE IF NOT EXISTS support_tickets (
    ticket_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    admin_response TEXT,
    responded_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX (user_id, status),
    INDEX (created_at)
);

-- COMPLAINTS
CREATE TABLE IF NOT EXISTS complaints (
    complaint_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    description TEXT NOT NULL,
    status ENUM('PENDING','RESOLVED','REJECTED') DEFAULT 'PENDING',
    resolution TEXT,
    reviewed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX (user_id, status)
);

-- ======================================================
-- SECTION 8: COMPLIANCE & REGULATORY
-- ======================================================

-- COMPLIANCE RULES
CREATE TABLE IF NOT EXISTS compliance_rules (
    rule_id INT AUTO_INCREMENT PRIMARY KEY,
    regulator_id INT NOT NULL,
    rule_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (regulator_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX (regulator_id)
);

-- REGULATORS
CREATE TABLE IF NOT EXISTS regulators (
    regulator_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    department VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_email (email)
);

-- ======================================================
-- SECTION 9: REPORTS & LOGS
-- ======================================================

-- REPORTS
CREATE TABLE IF NOT EXISTS reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    report_type ENUM('PERSONAL','SYSTEM','REGULATORY') NOT NULL,
    file_path VARCHAR(255),
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX (user_id)
);

-- AUDIT LOGS
CREATE TABLE IF NOT EXISTS audit_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action_type VARCHAR(150) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX (user_id, created_at)
);

-- ACTIVITY LOGS
CREATE TABLE IF NOT EXISTS activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
);

-- API SYNC LOGS
CREATE TABLE IF NOT EXISTS api_sync_logs (
    sync_id INT AUTO_INCREMENT PRIMARY KEY,
    source ENUM('BANK','MPESA') NOT NULL,
    status ENUM('SUCCESS','FAILED') NOT NULL,
    message TEXT,
    synced_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (source, status)
);

-- ======================================================
-- SECTION 10: FRAUD & REFUNDS
-- ======================================================

-- FRAUD ALERTS
CREATE TABLE IF NOT EXISTS fraud_alerts (
    alert_id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    reason TEXT,
    risk_score INT,
    alert_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(transaction_id) ON DELETE CASCADE,
    INDEX (transaction_id)
);

-- REFUNDS
CREATE TABLE IF NOT EXISTS refunds (
    refund_id INT AUTO_INCREMENT PRIMARY KEY,
    initiated_by INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    verified BOOLEAN DEFAULT FALSE,
    processed_at TIMESTAMP NULL,
    FOREIGN KEY (initiated_by) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX (user_id)
);

-- ======================================================
-- SECTION 11: ADMINS
-- ======================================================

-- ADMINS TABLE
CREATE TABLE IF NOT EXISTS admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (username, email)
);

-- ======================================================
-- SECTION 12: VIEWS FOR BETTER PERFORMANCE
-- ======================================================

-- Category spending statistics view
CREATE OR REPLACE VIEW category_spending_stats AS
SELECT 
    c.category_id,
    c.name,
    COUNT(e.expense_id) AS transaction_count,
    COALESCE(SUM(e.amount), 0) AS total_spent,
    COALESCE(AVG(e.amount), 0) AS average_amount
FROM categories c
LEFT JOIN expenses e ON c.category_id = e.category_id
GROUP BY c.category_id, c.name
ORDER BY total_spent DESC;

-- Monthly category breakdown view
CREATE OR REPLACE VIEW monthly_category_breakdown AS
SELECT 
    YEAR(e.expense_date) AS year,
    MONTH(e.expense_date) AS month,
    c.category_id,
    c.name AS category_name,
    COALESCE(SUM(e.amount), 0) AS total_amount,
    COUNT(e.expense_id) AS transaction_count
FROM categories c
LEFT JOIN expenses e ON c.category_id = e.category_id
GROUP BY YEAR(e.expense_date), MONTH(e.expense_date), c.category_id, c.name
ORDER BY year DESC, month DESC, total_amount DESC;

-- ======================================================
-- SECTION 13: TRIGGERS
-- ======================================================

DELIMITER //

-- Trigger to prevent duplicate category names
CREATE TRIGGER IF NOT EXISTS before_insert_category
BEFORE INSERT ON categories
FOR EACH ROW
BEGIN
    DECLARE category_exists INT;
    
    SELECT COUNT(*) INTO category_exists
    FROM categories
    WHERE LOWER(name) = LOWER(NEW.name) AND (NEW.created_by IS NULL OR created_by IS NULL OR created_by = NEW.created_by);
    
    IF category_exists > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Category name already exists';
    END IF;
END//

DELIMITER ;

-- ======================================================
-- SECTION 14: INSERT DEFAULT ADMIN AND REGULATOR (UPDATED PASSWORDS - Safe Version)
-- ======================================================

-- Insert Admin user (password: Admin123!)
INSERT IGNORE INTO users (role_id, tier_id, username, email, password_hash, subscription_status, approved)
SELECT r.role_id, t.tier_id, 'admin', 'admin@expensetracker.co.ke', 
       '$2a$12$TpHqPWz29Gv2QdL9Z.TitOsNJyQCRx3x8LorGVYLj10p339eqRxra', 
       'ACTIVE', TRUE
FROM roles r, subscription_tiers t
WHERE r.role_name = 'ADMIN' AND t.tier_name = 'PRO'
ON DUPLICATE KEY UPDATE 
    password_hash = VALUES(password_hash),
    subscription_status = VALUES(subscription_status);

-- Insert Admin into admins table
INSERT INTO admins (username, password, email)
VALUES ('admin', '$2a$12$TpHqPWz29Gv2QdL9Z.TitOsNJyQCRx3x8LorGVYLj10p339eqRxra', 'admin@expensetracker.co.ke')
ON DUPLICATE KEY UPDATE 
    password = VALUES(password);

-- Insert Regulator user (password: Regulator123!)
INSERT IGNORE INTO users (role_id, tier_id, username, email, password_hash, subscription_status, approved)
SELECT r.role_id, t.tier_id, 'regulator', 'regulator@expensetracker.co.ke', 
       '$2a$12$SMV4nrsmlq/Py7OOyYuDguYO9NFmDttA4tbCgYrHkGbVBtycS76B.', 
       'ACTIVE', TRUE
FROM roles r, subscription_tiers t
WHERE r.role_name = 'REGULATOR' AND t.tier_name = 'PRO'
ON DUPLICATE KEY UPDATE 
    password_hash = VALUES(password_hash),
    subscription_status = VALUES(subscription_status);

-- Insert Regulator into regulators table
INSERT INTO regulators (user_id, username, email, department)
SELECT user_id, 'regulator', 'regulator@expensetracker.co.ke', 'Financial Compliance'
FROM users 
WHERE email = 'regulator@expensetracker.co.ke'
ON DUPLICATE KEY UPDATE 
    username = VALUES(username),
    email = VALUES(email),
    department = VALUES(department);

-- ======================================================
-- SECTION 15: ADDITIONAL INDEXES FOR PERFORMANCE
-- ======================================================

CREATE INDEX IF NOT EXISTS idx_categories_name ON categories(name);
CREATE INDEX IF NOT EXISTS idx_categories_created_by ON categories(created_by);
CREATE INDEX IF NOT EXISTS idx_expenses_user_date ON expenses(user_id, expense_date);
CREATE INDEX IF NOT EXISTS idx_transactions_user_date ON transactions(user_id, transaction_date);
CREATE INDEX IF NOT EXISTS idx_notifications_user_read ON notifications(user_id, read_status);

-- ======================================================
-- SECTION 16: VERIFICATION QUERIES FOR VERIFICATION
-- ======================================================

SELECT '=== DATABASE SETUP COMPLETE ===' AS '';
SELECT 'Tables created:' AS '';
SHOW TABLES;

SELECT 'Admin User:' AS '';
SELECT u.user_id, u.username, u.email, r.role_name, u.subscription_status 
FROM users u
JOIN roles r ON u.role_id = r.role_id
WHERE u.email = 'admin@expensetracker.co.ke';

SELECT 'Regulator User:' AS '';
SELECT u.user_id, u.username, u.email, r.role_name, u.subscription_status, reg.department
FROM users u
JOIN roles r ON u.role_id = r.role_id
LEFT JOIN regulators reg ON u.user_id = reg.user_id
WHERE u.email = 'regulator@expensetracker.co.ke';

SELECT 'Category count:' AS '';
SELECT COUNT(*) as total_categories FROM categories;

SELECT '=== DATABASE IS READY TO USE ===' AS '';






