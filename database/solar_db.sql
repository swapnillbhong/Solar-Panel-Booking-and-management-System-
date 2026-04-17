-- =============================================
-- Solar Panel Booking & Service Management System
-- Database Schema
-- =============================================
-- NOTE: Database must already exist (created via hosting control panel)
-- Import this file while the target database is selected in phpMyAdmin

-- =============================================
-- USERS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    role ENUM('customer','technician','admin') DEFAULT 'customer',
    status ENUM('active','inactive') DEFAULT 'active',
    profile_image VARCHAR(255) DEFAULT NULL,
    email_verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================================
-- TECHNICIAN PROFILES TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS technician_profiles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    specialization VARCHAR(150),
    experience_years INT DEFAULT 0,
    certifications TEXT,
    availability ENUM('available','busy','off') DEFAULT 'available',
    rating DECIMAL(3,2) DEFAULT 5.00,
    total_jobs INT DEFAULT 0,
    bio TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- PACKAGES TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS packages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    type ENUM('residential','commercial') NOT NULL,
    capacity_kw DECIMAL(10,2) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    monthly_generation_kwh DECIMAL(10,2),
    annual_savings DECIMAL(10,2),
    warranty_years INT DEFAULT 10,
    panel_count INT,
    description TEXT,
    features TEXT COMMENT 'JSON array of features',
    image VARCHAR(255),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- INSTALLATION REQUESTS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS installation_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    package_id INT,
    request_number VARCHAR(25) UNIQUE,
    property_type ENUM('residential','commercial','industrial') DEFAULT 'residential',
    installation_address TEXT NOT NULL,
    city VARCHAR(100),
    state VARCHAR(100),
    pincode VARCHAR(10),
    roof_area DECIMAL(10,2) COMMENT 'in sq ft',
    monthly_bill DECIMAL(10,2) COMMENT 'in currency',
    preferred_date DATE,
    special_notes TEXT,
    site_images TEXT COMMENT 'JSON array of image paths',
    estimated_cost DECIMAL(12,2),
    actual_cost DECIMAL(12,2),
    status ENUM('pending','reviewing','assigned','in_progress','completed','cancelled') DEFAULT 'pending',
    assigned_technician INT DEFAULT NULL,
    admin_notes TEXT,
    completion_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_technician) REFERENCES users(id) ON DELETE SET NULL
);

-- =============================================
-- SERVICE REQUESTS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS service_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    installation_id INT DEFAULT NULL,
    request_number VARCHAR(25) UNIQUE,
    service_type ENUM('cleaning','repair','battery_replacement','annual_maintenance','inspection','wiring','inverter_service','other') NOT NULL,
    preferred_date DATE,
    description TEXT,
    urgency ENUM('low','medium','high','emergency') DEFAULT 'medium',
    status ENUM('pending','assigned','in_progress','completed','cancelled') DEFAULT 'pending',
    assigned_technician INT DEFAULT NULL,
    technician_notes TEXT,
    cost DECIMAL(10,2),
    completion_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (installation_id) REFERENCES installation_requests(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_technician) REFERENCES users(id) ON DELETE SET NULL
);

-- =============================================
-- WARRANTY RECORDS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS warranty_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    installation_id INT NOT NULL,
    customer_id INT NOT NULL,
    warranty_type VARCHAR(100) DEFAULT 'Product Warranty',
    start_date DATE,
    end_date DATE,
    coverage_details TEXT,
    status ENUM('active','expired','claimed','void') DEFAULT 'active',
    claim_date DATE DEFAULT NULL,
    claim_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (installation_id) REFERENCES installation_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- POWER GENERATION RECORDS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS power_generation (
    id INT PRIMARY KEY AUTO_INCREMENT,
    installation_id INT NOT NULL,
    customer_id INT NOT NULL,
    record_date DATE NOT NULL,
    units_generated DECIMAL(10,2) DEFAULT 0,
    units_consumed DECIMAL(10,2) DEFAULT 0,
    units_exported DECIMAL(10,2) DEFAULT 0,
    savings_amount DECIMAL(10,2) DEFAULT 0,
    weather_condition ENUM('sunny','partly_cloudy','cloudy','rainy') DEFAULT 'sunny',
    notes VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (installation_id) REFERENCES installation_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- STATUS HISTORY TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS status_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    request_type ENUM('installation','service') NOT NULL,
    request_id INT NOT NULL,
    old_status VARCHAR(50),
    new_status VARCHAR(50) NOT NULL,
    changed_by INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- =============================================
-- NOTIFICATIONS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info','success','warning','danger','reminder') DEFAULT 'info',
    link VARCHAR(255),
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- SERVICE REMINDERS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS service_reminders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    installation_id INT NOT NULL,
    reminder_type VARCHAR(100),
    reminder_date DATE,
    message TEXT,
    is_sent TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (installation_id) REFERENCES installation_requests(id) ON DELETE CASCADE
);

-- =============================================
-- REVIEWS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    technician_id INT NOT NULL,
    service_request_id INT,
    installation_request_id INT,
    rating INT CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (technician_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- INDEXES FOR PERFORMANCE
-- =============================================
CREATE INDEX idx_installation_customer ON installation_requests(customer_id);
CREATE INDEX idx_installation_status ON installation_requests(status);
CREATE INDEX idx_service_customer ON service_requests(customer_id);
CREATE INDEX idx_service_status ON service_requests(status);
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);
CREATE INDEX idx_power_customer ON power_generation(customer_id, record_date);
