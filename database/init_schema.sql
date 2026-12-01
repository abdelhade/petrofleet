-- Fleet Fuel Management Database Schema
CREATE DATABASE IF NOT EXISTS `fleet_fuel_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `fleet_fuel_db`;

-- 1. Companies
CREATE TABLE IF NOT EXISTS `companies` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `tax_number` VARCHAR(50) NULL,
    `billing_type` ENUM('prepaid', 'postpaid') NOT NULL DEFAULT 'prepaid',
    `balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `credit_limit` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Stations
CREATE TABLE IF NOT EXISTS `stations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `code` VARCHAR(50) UNIQUE NOT NULL,
    `latitude` DECIMAL(10,8) NOT NULL,
    `longitude` DECIMAL(11,8) NOT NULL,
    `geofence_radius_meters` INT NOT NULL DEFAULT 200,
    `city` VARCHAR(100) DEFAULT 'القاهرة',
    `address` VARCHAR(255) NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Users (Hierarchical RBAC: super_admin, company_admin, attendant)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `role` ENUM('super_admin', 'company_admin', 'attendant') NOT NULL,
    `company_id` INT NULL,
    `station_id` INT NULL,
    `username` VARCHAR(100) UNIQUE NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(50) NULL,
    `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_users_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_users_station` FOREIGN KEY (`station_id`) REFERENCES `stations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 4. Fuel Types
CREATE TABLE IF NOT EXISTS `fuel_types` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) UNIQUE NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `price_per_liter` DECIMAL(8,2) NOT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. Fuel Price History
CREATE TABLE IF NOT EXISTS `fuel_price_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `fuel_type_id` INT NOT NULL,
    `price_per_liter` DECIMAL(8,2) NOT NULL,
    `effective_from` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `changed_by_user_id` INT NULL,
    CONSTRAINT `fk_fph_fuel_type` FOREIGN KEY (`fuel_type_id`) REFERENCES `fuel_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Vehicles
CREATE TABLE IF NOT EXISTS `vehicles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT NOT NULL,
    `plate_number` VARCHAR(50) NOT NULL,
    `model` VARCHAR(100) NOT NULL,
    `fuel_type_id` INT NOT NULL,
    `max_liters_per_tx` DECIMAL(8,2) NOT NULL DEFAULT 80.00,
    `daily_limit_liters` DECIMAL(8,2) NOT NULL DEFAULT 150.00,
    `monthly_limit_liters` DECIMAL(8,2) NOT NULL DEFAULT 2000.00,
    `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_vehicles_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_vehicles_fuel_type` FOREIGN KEY (`fuel_type_id`) REFERENCES `fuel_types` (`id`),
    UNIQUE KEY `uq_company_plate` (`company_id`, `plate_number`)
) ENGINE=InnoDB;

-- 7. NFC Tags
CREATE TABLE IF NOT EXISTS `nfc_tags` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tag_uid` VARCHAR(100) UNIQUE NOT NULL,
    `encrypted_payload` TEXT NULL,
    `vehicle_id` INT UNIQUE NULL,
    `tag_type` VARCHAR(50) DEFAULT 'NTAG424_DNA',
    `status` ENUM('active', 'revoked') NOT NULL DEFAULT 'active',
    `last_scanned_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_nfc_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 8. Drivers
CREATE TABLE IF NOT EXISTS `drivers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `national_id` VARCHAR(50) NULL,
    `phone` VARCHAR(50) NULL,
    `pin_hash` VARCHAR(255) NOT NULL,
    `failed_attempts` INT NOT NULL DEFAULT 0,
    `locked_until` TIMESTAMP NULL,
    `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_drivers_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Driver-Vehicle Whitelist
CREATE TABLE IF NOT EXISTS `driver_vehicle_whitelist` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `driver_id` INT NOT NULL,
    `vehicle_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_dvw_driver` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_dvw_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE,
    UNIQUE KEY `uq_driver_vehicle` (`driver_id`, `vehicle_id`)
) ENGINE=InnoDB;

-- 10. Fuel Transactions
CREATE TABLE IF NOT EXISTS `fuel_transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `transaction_code` VARCHAR(50) UNIQUE NOT NULL,
    `idempotency_key` VARCHAR(100) UNIQUE NOT NULL,
    `company_id` INT NOT NULL,
    `station_id` INT NOT NULL,
    `attendant_id` INT NOT NULL,
    `vehicle_id` INT NOT NULL,
    `driver_id` INT NOT NULL,
    `fuel_type_id` INT NOT NULL,
    `liters` DECIMAL(8,2) NOT NULL,
    `unit_price` DECIMAL(8,2) NOT NULL,
    `total_amount` DECIMAL(12,2) NOT NULL,
    `gps_lat` DECIMAL(10,8) NULL,
    `gps_lng` DECIMAL(11,8) NULL,
    `distance_to_station_meters` DECIMAL(8,2) NULL,
    `is_flagged` BOOLEAN NOT NULL DEFAULT FALSE,
    `flag_reason` VARCHAR(255) NULL,
    `device_id` VARCHAR(100) NULL,
    `status` ENUM('completed', 'reversed', 'rejected') NOT NULL DEFAULT 'completed',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_tx_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
    CONSTRAINT `fk_tx_station` FOREIGN KEY (`station_id`) REFERENCES `stations` (`id`),
    CONSTRAINT `fk_tx_attendant` FOREIGN KEY (`attendant_id`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_tx_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`),
    CONSTRAINT `fk_tx_driver` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`),
    CONSTRAINT `fk_tx_fuel` FOREIGN KEY (`fuel_type_id`) REFERENCES `fuel_types` (`id`)
) ENGINE=InnoDB;

-- 11. Ledger Entries (Financial Balance Tracking)
CREATE TABLE IF NOT EXISTS `ledger_entries` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `company_id` INT NOT NULL,
    `reference_tx_id` INT NULL,
    `entry_type` ENUM('credit', 'debit') NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `balance_after` DECIMAL(12,2) NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `created_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ledger_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 12. Audit Logs
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(50) NOT NULL,
    `entity_id` INT NULL,
    `details` TEXT NULL,
    `ip_address` VARCHAR(50) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
