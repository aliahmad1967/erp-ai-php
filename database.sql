-- ============================================
-- ERP-AI-PHP Database Schema
-- Database: erp-ai-php_db
-- Dialect: MySQL
-- ============================================

-- Create Database
CREATE DATABASE IF NOT EXISTS `erp-ai-php_db`;
USE `erp-ai-php_db`;

-- ============================================
-- Table: users
-- Description: Stores user authentication and role information
-- ============================================
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `role` ENUM('admin', 'manager', 'staff') NOT NULL DEFAULT 'staff',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert dummy data for users
-- Passwords are hashed using MD5 for simplicity (use password_hash() in production)
INSERT INTO `users` (`username`, `password`, `full_name`, `email`, `role`) VALUES
('admin', '21232f297a57a5a743894a0e4a801fc3', 'System Administrator', 'admin@erp-ai-php.com', 'admin'),
('manager1', '21232f297a57a5a743894a0e4a801fc3', 'John Manager', 'john.manager@erp-ai-php.com', 'manager'),
('manager2', '21232f297a57a5a743894a0e4a801fc3', 'Sarah Manager', 'sarah.manager@erp-ai-php.com', 'manager'),
('staff1', '21232f297a57a5a743894a0e4a801fc3', 'Mike Staff', 'mike.staff@erp-ai-php.com', 'staff'),
('staff2', '21232f297a57a5a743894a0e4a801fc3', 'Emily Staff', 'emily.staff@erp-ai-php.com', 'staff');

-- ============================================
-- Table: categories
-- Description: Stores product categories
-- ============================================
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert dummy data for categories
INSERT INTO `categories` (`name`, `description`, `status`) VALUES
('Electronics', 'Electronic devices and gadgets including computers, laptops, monitors, and other tech products', 'active'),
('Accessories', 'Computer accessories such as mice, keyboards, cables, hubs, and peripherals', 'active'),
('Office Supplies', 'General office supplies including paper, pens, folders, and stationery', 'active'),
('Furniture', 'Office furniture including desks, chairs, cabinets, and storage solutions', 'active'),
('Software', 'Software licenses, applications, and digital products', 'active');

-- ============================================
-- Table: products
-- Description: Stores inventory/product information
-- ============================================
CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sku` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(200) NOT NULL,
    `description` TEXT,
    `category_id` INT,
    `quantity` INT NOT NULL DEFAULT 0,
    `unit_price` DECIMAL(10, 2) NOT NULL,
    `reorder_level` INT NOT NULL DEFAULT 10,
    `supplier` VARCHAR(100),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert dummy data for products
INSERT INTO `products` (`sku`, `name`, `description`, `category_id`, `quantity`, `unit_price`, `reorder_level`, `supplier`) VALUES
('SKU-001', 'Laptop Dell XPS 15', 'High-performance laptop with 16GB RAM, 512GB SSD', 1, 25, 1299.99, 5, 'Dell Inc.'),
('SKU-002', 'Wireless Mouse Logitech', 'Ergonomic wireless mouse with USB receiver', 2, 150, 29.99, 20, 'Logitech'),
('SKU-003', 'Monitor Samsung 27"', '27-inch Full HD IPS monitor', 1, 45, 249.99, 10, 'Samsung'),
('SKU-004', 'Keyboard Mechanical RGB', 'RGB backlit mechanical keyboard', 2, 80, 89.99, 15, 'Keychron'),
('SKU-005', 'USB-C Hub 7-in-1', 'Multi-port USB-C hub with HDMI, USB 3.0, SD card', 2, 60, 49.99, 15, 'Anker');

-- ============================================
-- Table: sales
-- Description: Stores sales and invoice information
-- ============================================
CREATE TABLE IF NOT EXISTS `sales` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
    `customer_name` VARCHAR(200) NOT NULL,
    `customer_email` VARCHAR(100),
    `total_amount` DECIMAL(10, 2) NOT NULL,
    `payment_method` ENUM('cash', 'credit_card', 'bank_transfer', 'check') NOT NULL DEFAULT 'cash',
    `payment_status` ENUM('pending', 'paid', 'partial', 'cancelled') NOT NULL DEFAULT 'pending',
    `sale_date` DATE NOT NULL,
    `notes` TEXT,
    `created_by` INT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert dummy data for sales
INSERT INTO `sales` (`invoice_number`, `customer_name`, `customer_email`, `total_amount`, `payment_method`, `payment_status`, `sale_date`, `notes`, `created_by`) VALUES
('INV-2024-001', 'Acme Corporation', 'billing@acme.com', 2599.98, 'credit_card', 'paid', '2024-01-15', 'Bulk order for new office setup', 1),
('INV-2024-002', 'Tech Solutions Ltd', 'finance@techsolutions.com', 1299.99, 'bank_transfer', 'paid', '2024-01-18', 'Single laptop purchase', 2),
('INV-2024-003', 'Global Enterprises', 'accounts@global.com', 599.97, 'credit_card', 'paid', '2024-01-20', '3 monitors for conference room', 2),
('INV-2024-004', 'StartUp Hub', 'admin@startuphub.com', 179.98, 'cash', 'paid', '2024-01-22', '2 keyboards and 2 mice', 3),
('INV-2024-005', 'Digital Agency', 'finance@digitalagency.com', 249.99, 'credit_card', 'pending', '2024-01-25', 'Monitor purchase - awaiting payment', 3);

-- ============================================
-- Table: sale_items
-- Description: Stores individual items in each sale
-- ============================================
CREATE TABLE IF NOT EXISTS `sale_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sale_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `quantity` INT NOT NULL,
    `unit_price` DECIMAL(10, 2) NOT NULL,
    `subtotal` DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (`sale_id`) REFERENCES `sales`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert dummy data for sale_items
INSERT INTO `sale_items` (`sale_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 2, 1299.99, 2599.98),
(2, 1, 1, 1299.99, 1299.99),
(3, 3, 3, 199.99, 599.97),
(4, 4, 2, 89.99, 179.98),
(5, 3, 1, 249.99, 249.99);

-- ============================================
-- Table: employees
-- Description: Stores employee/HR information
-- ============================================
CREATE TABLE IF NOT EXISTS `employees` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `employee_code` VARCHAR(20) NOT NULL UNIQUE,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(20),
    `department` VARCHAR(100) NOT NULL,
    `position` VARCHAR(100) NOT NULL,
    `salary` DECIMAL(10, 2) NOT NULL,
    `hire_date` DATE NOT NULL,
    `status` ENUM('active', 'inactive', 'on_leave', 'terminated') NOT NULL DEFAULT 'active',
    `address` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert dummy data for employees
INSERT INTO `employees` (`employee_code`, `first_name`, `last_name`, `email`, `phone`, `department`, `position`, `salary`, `hire_date`, `status`, `address`) VALUES
('EMP-001', 'Robert', 'Johnson', 'robert.johnson@erp-ai-php.com', '+1-555-0101', 'Management', 'CEO', 150000.00, '2020-01-15', 'active', '123 Executive Blvd, New York, NY 10001'),
('EMP-002', 'Jennifer', 'Williams', 'jennifer.williams@erp-ai-php.com', '+1-555-0102', 'Sales', 'Sales Manager', 85000.00, '2020-03-20', 'active', '456 Sales Ave, New York, NY 10002'),
('EMP-003', 'Michael', 'Brown', 'michael.brown@erp-ai-php.com', '+1-555-0103', 'IT', 'IT Specialist', 65000.00, '2021-06-10', 'active', '789 Tech Street, New York, NY 10003'),
('EMP-004', 'Amanda', 'Davis', 'amanda.davis@erp-ai-php.com', '+1-555-0104', 'HR', 'HR Manager', 75000.00, '2020-08-05', 'active', '321 HR Lane, New York, NY 10004'),
('EMP-005', 'Christopher', 'Miller', 'christopher.miller@erp-ai-php.com', '+1-555-0105', 'Warehouse', 'Warehouse Supervisor', 55000.00, '2022-02-14', 'active', '654 Warehouse Rd, New York, NY 10005');

-- ============================================
-- Display summary of created data
-- ============================================
SELECT 'Database setup completed successfully!' AS Status;
SELECT COUNT(*) AS UserCount FROM users;
SELECT COUNT(*) AS ProductCount FROM products;
SELECT COUNT(*) AS SaleCount FROM sales;
SELECT COUNT(*) AS EmployeeCount FROM employees;
