-- Car & Motorcycle Wash Management System Database Schema
-- Compatible with MySQL 5.7+

-- Create database
CREATE DATABASE IF NOT EXISTS carwash_db;
USE carwash_db;

-- Admins table
CREATE TABLE admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('admin', 'manager') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Service packages table
CREATE TABLE service_packages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    vehicle_type ENUM('car', 'motorcycle') NOT NULL,
    duration_minutes INT DEFAULT 30,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Vehicles table
CREATE TABLE vehicles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    plate_number VARCHAR(20) UNIQUE NOT NULL,
    owner_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    contact_number VARCHAR(20),
    vehicle_type ENUM('car', 'motorcycle') NOT NULL,
    service_package_id INT,
    price DECIMAL(10,2) NOT NULL,
    notes TEXT,
    status ENUM('initialized', 'in_progress', 'on_hold', 'completed', 'dispatched') DEFAULT 'initialized',
    qr_code VARCHAR(255),
    employee_assigned VARCHAR(100),
    estimated_completion DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (service_package_id) REFERENCES service_packages(id)
);

-- Appointments table
CREATE TABLE appointments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    vehicle_type ENUM('car', 'motorcycle') NOT NULL,
    plate_number VARCHAR(20) NOT NULL,
    service_package_id INT,
    preferred_date DATE NOT NULL,
    preferred_time TIME NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
    notes TEXT,
    approved_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (service_package_id) REFERENCES service_packages(id),
    FOREIGN KEY (approved_by) REFERENCES admins(id)
);

-- Loyalty members table
CREATE TABLE loyalty_members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    phone VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE,
    name VARCHAR(100) NOT NULL,
    total_points INT DEFAULT 0,
    rank ENUM('bronze', 'silver', 'gold') DEFAULT 'bronze',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Loyalty points history
CREATE TABLE loyalty_points (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    points INT NOT NULL,
    type ENUM('earned', 'redeemed') NOT NULL,
    description VARCHAR(255),
    vehicle_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES loyalty_members(id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)
);

-- Notifications table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'success', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- SMS logs table
CREATE TABLE sms_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    phone VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('sent', 'failed') DEFAULT 'sent',
    vehicle_id INT,
    appointment_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id)
);

-- Activity logs table
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id)
);

-- Insert sample data
INSERT INTO admins (username, password, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@carwash.com', 'admin'); -- password: password

INSERT INTO service_packages (name, description, price, vehicle_type, duration_minutes) VALUES
('Basic Wash', 'Exterior wash and dry', 150.00, 'car', 30),
('Premium Wash', 'Interior and exterior detailing', 350.00, 'car', 60),
('Deluxe Wash', 'Full service with wax', 500.00, 'car', 90),
('Basic Motorcycle Wash', 'Exterior wash', 100.00, 'motorcycle', 20),
('Premium Motorcycle Wash', 'Full detailing', 250.00, 'motorcycle', 45);

INSERT INTO loyalty_members (phone, email, name, total_points, rank) VALUES
('+1234567890', 'john@example.com', 'John Doe', 150, 'silver'),
('+0987654321', 'jane@example.com', 'Jane Smith', 300, 'gold');

-- Create indexes for better performance
CREATE INDEX idx_vehicles_status ON vehicles(status);
CREATE INDEX idx_vehicles_plate ON vehicles(plate_number);
CREATE INDEX idx_appointments_date ON appointments(preferred_date);
CREATE INDEX idx_appointments_status ON appointments(status);
CREATE INDEX idx_loyalty_phone ON loyalty_members(phone);
CREATE INDEX idx_activity_admin ON activity_logs(admin_id);
