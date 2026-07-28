-- Create the database if it doesn't exist
CREATE DATABASE IF NOT EXISTS warehouse_system;
USE warehouse_system;

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    full_name VARCHAR(100),
    email VARCHAR(120) NULL,
    phone VARCHAR(30) NULL,
    authenticator_secret VARCHAR(64) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    status ENUM('active', 'inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ensure recovery-related columns exist on existing databases (version-compatible)
SET @db_name = DATABASE();

SET @has_email = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'email'
);
SET @sql_email = IF(@has_email = 0, 'ALTER TABLE users ADD COLUMN email VARCHAR(120) NULL', 'SELECT 1');
PREPARE stmt_email FROM @sql_email;
EXECUTE stmt_email;
DEALLOCATE PREPARE stmt_email;

SET @has_phone = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'phone'
);
SET @sql_phone = IF(@has_phone = 0, 'ALTER TABLE users ADD COLUMN phone VARCHAR(30) NULL', 'SELECT 1');
PREPARE stmt_phone FROM @sql_phone;
EXECUTE stmt_phone;
DEALLOCATE PREPARE stmt_phone;

SET @has_auth_secret = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'authenticator_secret'
);
SET @sql_auth_secret = IF(@has_auth_secret = 0, 'ALTER TABLE users ADD COLUMN authenticator_secret VARCHAR(64) NULL', 'SELECT 1');
PREPARE stmt_auth_secret FROM @sql_auth_secret;
EXECUTE stmt_auth_secret;
DEALLOCATE PREPARE stmt_auth_secret;

-- Create products table (no status, no description)
CREATE TABLE IF NOT EXISTS products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL UNIQUE,
    category VARCHAR(100),
    quantity INT DEFAULT 0,
    location VARCHAR(255),
    status ENUM('active','rejected') NOT NULL DEFAULT 'active',
    picture VARCHAR(255) DEFAULT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @has_product_status = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'products'
      AND COLUMN_NAME = 'status'
);
SET @sql_product_status = IF(@has_product_status = 0, 'ALTER TABLE products ADD COLUMN status ENUM(''active'',''rejected'') NOT NULL DEFAULT ''active''', 'SELECT 1');
PREPARE stmt_product_status FROM @sql_product_status;
EXECUTE stmt_product_status;
DEALLOCATE PREPARE stmt_product_status;

-- Default admin user
INSERT INTO users (username, password, role, full_name, status) 
VALUES ('admin', 'admin123', 'admin', 'Administrator', 'active')
ON DUPLICATE KEY UPDATE password = 'admin123';
