-- ============================================================
-- ONLINE COURT PROCEEDING FILING SYSTEM
-- Magistrate Court Lafia, Nasarawa State, Nigeria
-- Database Setup Script
-- ============================================================

CREATE DATABASE IF NOT EXISTS court_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE court_system;

-- ----------------------------
-- Table: users
-- ----------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin','judge','registrar','lawyer','public') NOT NULL DEFAULT 'public',
    bar_number VARCHAR(50) COMMENT 'For lawyers only',
    address TEXT,
    gender ENUM('male','female','other'),
    status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ----------------------------
-- Table: cases
-- ----------------------------
CREATE TABLE IF NOT EXISTS cases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_number VARCHAR(50) NOT NULL UNIQUE,
    case_title VARCHAR(255) NOT NULL,
    case_type ENUM('civil','criminal','family','commercial','land','other') NOT NULL,
    plaintiff_name VARCHAR(100) NOT NULL,
    plaintiff_address TEXT,
    plaintiff_phone VARCHAR(20),
    plaintiff_email VARCHAR(100),
    defendant_name VARCHAR(100) NOT NULL,
    defendant_address TEXT,
    defendant_phone VARCHAR(20),
    defendant_email VARCHAR(100),
    description TEXT,
    relief_sought TEXT,
    status ENUM('filed','pending','active','hearing','judgement','closed','dismissed','appealed') NOT NULL DEFAULT 'filed',
    priority ENUM('normal','urgent','high') NOT NULL DEFAULT 'normal',
    filed_by INT,
    assigned_judge INT,
    assigned_registrar INT,
    filing_fee DECIMAL(10,2) DEFAULT 0.00,
    fee_paid TINYINT(1) DEFAULT 0,
    court_verdict TEXT,
    verdict_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (filed_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_judge) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_registrar) REFERENCES users(id) ON DELETE SET NULL
);

-- ----------------------------
-- Table: case_documents
-- ----------------------------
CREATE TABLE IF NOT EXISTS case_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL,
    document_name VARCHAR(255) NOT NULL,
    document_type VARCHAR(100),
    original_name VARCHAR(255),
    file_path VARCHAR(255) NOT NULL,
    file_size INT,
    description TEXT,
    uploaded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ----------------------------
-- Table: hearings
-- ----------------------------
CREATE TABLE IF NOT EXISTS hearings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL,
    hearing_date DATE NOT NULL,
    hearing_time TIME NOT NULL,
    courtroom VARCHAR(100) DEFAULT 'Court Room 1',
    presiding_judge INT,
    hearing_type ENUM('Mention','Hearing','Motion','Judgment','Arraignment','Bail','Other') DEFAULT 'Mention',
    agenda TEXT,
    notes TEXT,
    outcome TEXT,
    next_hearing_date DATE,
    status ENUM('scheduled','adjourned','completed','cancelled') NOT NULL DEFAULT 'scheduled',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE,
    FOREIGN KEY (presiding_judge) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ----------------------------
-- Table: case_updates
-- ----------------------------
CREATE TABLE IF NOT EXISTS case_updates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL,
    update_type VARCHAR(100) DEFAULT 'General',
    update_text TEXT NOT NULL,
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ----------------------------
-- Table: payments
-- ----------------------------
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL,
    payer_name VARCHAR(100),
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method ENUM('cash','bank_transfer','online','cheque') DEFAULT 'cash',
    receipt_number VARCHAR(50) UNIQUE,
    bank_name VARCHAR(100),
    transaction_ref VARCHAR(100),
    description TEXT,
    status ENUM('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
    processed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ----------------------------
-- Table: notifications
-- ----------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info','success','warning','danger') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    link VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ----------------------------
-- Table: settings
-- ----------------------------
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ----------------------------
-- Default Settings
-- ----------------------------
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('court_name', 'Magistrate Court Lafia'),
('court_address', 'Court House, Commercial Avenue, Lafia, Nasarawa State, Nigeria'),
('court_phone', '+234-800-000-0000'),
('court_email', 'info@magistratelafia.gov.ng'),
('filing_fee_civil', '5000'),
('filing_fee_criminal', '3000'),
('filing_fee_family', '2000'),
('filing_fee_commercial', '10000'),
('filing_fee_land', '7500'),
('filing_fee_other', '2500'),
('maintenance_mode', '0'),
('case_number_prefix', 'MCL');

-- NOTE: Run install.php to create the initial admin user and seed demo data
-- Default credentials after running install.php:
-- Admin:      admin@magistratelafia.gov.ng     / Admin@123
-- Judge:      judge@magistratelafia.gov.ng     / Admin@123
-- Registrar:  registrar@magistratelafia.gov.ng / Admin@123
-- Lawyer:     lawyer@magistratelafia.gov.ng    / Admin@123
