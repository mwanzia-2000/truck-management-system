-- Create database
CREATE DATABASE IF NOT EXISTS truck_management;
USE truck_management;

-- Table for trucks
CREATE TABLE IF NOT EXISTS trucks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    number_plate VARCHAR(20) NOT NULL UNIQUE,
    diesel_capacity DECIMAL(10,2) NOT NULL COMMENT 'Liters',
    current_diesel DECIMAL(10,2) DEFAULT 0,
    status ENUM('active', 'maintenance', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table for drivers
CREATE TABLE IF NOT EXISTS drivers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    license_number VARCHAR(50) NOT NULL UNIQUE,
    phone VARCHAR(20),
    address TEXT,
    hire_date DATE,
    salary DECIMAL(10,2) DEFAULT 0,
    status ENUM('active', 'on_leave', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table for cargo types
CREATE TABLE IF NOT EXISTS cargo_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table for trips
CREATE TABLE IF NOT EXISTS trips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    truck_id INT NOT NULL,
    driver_id INT NOT NULL,
    cargo_type_id INT NOT NULL,
    cargo_weight DECIMAL(10,2) NOT NULL COMMENT 'Tons',
    diesel_used DECIMAL(10,2) NOT NULL COMMENT 'Liters',
    trip_date DATE NOT NULL,
    amount_paid DECIMAL(10,2) NOT NULL COMMENT 'Amount paid to driver',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (truck_id) REFERENCES trucks(id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE,
    FOREIGN KEY (cargo_type_id) REFERENCES cargo_types(id) ON DELETE CASCADE
);

-- Insert sample data
INSERT INTO trucks (number_plate, diesel_capacity, current_diesel, status) VALUES
('ABC123', 200.00, 150.00, 'active'),
('XYZ789', 180.00, 180.00, 'active'),
('DEF456', 220.00, 100.00, 'maintenance');

INSERT INTO drivers (name, license_number, phone, address, hire_date, salary, status) VALUES
('John Doe', 'LIC12345', '+255123456789', '123 Main St, Dar es Salaam', '2023-01-15', 1500000.00, 'active'),
('Jane Smith', 'LIC67890', '+255987654321', '456 Oak Ave, Dar es Salaam', '2023-03-20', 1450000.00, 'active');

INSERT INTO cargo_types (name, description) VALUES
('Containers', 'Shipping containers of various sizes'),
('Bulk Grain', 'Loose grain products'),
('Construction Materials', 'Cement, steel, etc.');

INSERT INTO trips (truck_id, driver_id, cargo_type_id, cargo_weight, diesel_used, trip_date, amount_paid) VALUES
(1, 1, 1, 15.50, 45.00, '2023-10-01', 50000.00),
(2, 2, 2, 12.75, 38.50, '2023-10-01', 45000.00),
(1, 1, 3, 18.25, 52.00, '2023-10-02', 55000.00);