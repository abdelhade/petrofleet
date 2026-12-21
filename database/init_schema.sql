-- ============================================================
-- PetroFleet — Fleet Fuel Management Database Schema
-- Engine: MySQL 8+ / MariaDB 10.6+  |  Charset: utf8mb4
-- ============================================================
CREATE DATABASE IF NOT EXISTS `fleet_fuel_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `fleet_fuel_db`;

-- ------------------------------------------------------------
-- 1. Companies
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `companies` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `name`         VARCHAR(150) NOT NULL,
    `tax_number`   VARCHAR(50)  NULL,
    `billing_type` ENUM('prepaid','postpaid') NOT NULL DEFAULT 'prepaid',
    `balance`      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `credit_limit` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `status`       ENUM('active','suspended') NOT NULL DEFAULT 'active',
    `deleted_at`   TIMESTAMP NULL,
    `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. Stations
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stations` (
    `id`                      INT AUTO_INCREMENT PRIMARY KEY,
    `name`                    VARCHAR(150) NOT NULL,
    `code`                    VARCHAR(50)  UNIQUE NOT NULL,
    `latitude`                DECIMAL(10,8) NOT NULL,
    `longitude`               DECIMAL(11,8) NOT NULL,
    `geofence_radius_meters`  INT NOT NULL DEFAULT 200,
    `city`                    VARCHAR(100) DEFAULT 'القاهرة',
    `address`                 VARCHAR(255) NULL,
    `status`                  ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`              TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. Users
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id`                  INT AUTO_INCREMENT PRIMARY KEY,
    `role`                VARCHAR(30)  NOT NULL DEFAULT 'attendant',
    `company_id`          INT NULL,
    `station_id`          INT NULL,
    `username`            VARCHAR(100) UNIQUE NOT NULL,
    `password_hash`       VARCHAR(255) NOT NULL,
    `full_name`           VARCHAR(150) NOT NULL,
    `phone`               VARCHAR(50)  NULL,
    `status`              VARCHAR(20)  NOT NULL DEFAULT 'active',
    `mfa_enabled`         TINYINT(1)   NOT NULL DEFAULT 0,
    `mfa_secret`          TEXT NULL,
    `password_changed_at` TIMESTAMP NULL,
    `deleted_at`          TIMESTAMP NULL,
    `created_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_users_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_users_station` FOREIGN KEY (`station_id`) REFERENCES `stations`(`id`)  ON DELETE SET NULL,
    INDEX `users_company_status_idx` (`company_id`, `status`),
    INDEX `users_station_role_idx`   (`station_id`, `role`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. Fuel Types
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fuel_types` (
    `id`              INT AUTO_INCREMENT PRIMARY KEY,
    `code`            VARCHAR(50)  UNIQUE NOT NULL,
    `name`            VARCHAR(100) NOT NULL,
    `price_per_liter` DECIMAL(8,2) NOT NULL,
    `updated_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. Fuel Price History
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fuel_price_history` (
    `id`                  INT AUTO_INCREMENT PRIMARY KEY,
    `fuel_type_id`        INT NOT NULL,
    `price_per_liter`     DECIMAL(8,2) NOT NULL,
    `effective_from`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `changed_by_user_id`  INT NULL,
    CONSTRAINT `fk_fph_fuel_type` FOREIGN KEY (`fuel_type_id`) REFERENCES `fuel_types`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. Vehicles
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehicles` (
    `id`                    INT AUTO_INCREMENT PRIMARY KEY,
    `company_id`            INT NOT NULL,
    `plate_number`          VARCHAR(50)  NOT NULL,
    `model`                 VARCHAR(100) NOT NULL,
    `fuel_type_id`          INT NOT NULL,
    `max_liters_per_tx`     DECIMAL(8,2) NOT NULL DEFAULT 80.00,
    `daily_limit_liters`    DECIMAL(8,2) NOT NULL DEFAULT 150.00,
    `monthly_limit_liters`  DECIMAL(8,2) NOT NULL DEFAULT 2000.00,
    `status`                ENUM('active','suspended') NOT NULL DEFAULT 'active',
    `created_at`            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`            TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_vehicles_company`   FOREIGN KEY (`company_id`)   REFERENCES `companies`(`id`)   ON DELETE CASCADE,
    CONSTRAINT `fk_vehicles_fuel_type` FOREIGN KEY (`fuel_type_id`) REFERENCES `fuel_types`(`id`),
    UNIQUE  KEY `uq_company_plate`          (`company_id`, `plate_number`),
    INDEX       `vehicles_company_status_idx` (`company_id`, `status`),
    INDEX       `vehicles_fuel_type_idx`      (`fuel_type_id`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. NFC Tags
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `nfc_tags` (
    `id`               INT AUTO_INCREMENT PRIMARY KEY,
    `tag_uid`          VARCHAR(100) UNIQUE NOT NULL,
    `encrypted_payload` TEXT NULL,
    `vehicle_id`       INT UNIQUE NULL,
    `tag_type`         VARCHAR(50)  DEFAULT 'NTAG424_DNA',
    `last_counter`     BIGINT UNSIGNED NULL COMMENT 'آخر عداد NFC مقبول — يمنع Replay Attacks',
    `status`           ENUM('active','revoked') NOT NULL DEFAULT 'active',
    `last_scanned_at`  TIMESTAMP NULL,
    `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_nfc_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles`(`id`) ON DELETE SET NULL,
    INDEX `nfc_tags_vehicle_id_idx` (`vehicle_id`),
    INDEX `nfc_tags_status_idx`     (`status`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8. Drivers
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `drivers` (
    `id`              INT AUTO_INCREMENT PRIMARY KEY,
    `company_id`      INT NOT NULL,
    `name`            VARCHAR(150) NOT NULL,
    `national_id`     VARCHAR(50)  NULL,
    `phone`           VARCHAR(50)  NULL,
    `pin_hash`        VARCHAR(255) NOT NULL,
    `failed_attempts` INT NOT NULL DEFAULT 0,
    `locked_until`    TIMESTAMP NULL,
    `status`          ENUM('active','suspended') NOT NULL DEFAULT 'active',
    `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_drivers_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
    INDEX `drivers_company_status_idx` (`company_id`, `status`),
    INDEX `drivers_locked_until_idx`   (`locked_until`),
    INDEX `drivers_national_id_idx`    (`national_id`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9. Driver-Vehicle Whitelist
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `driver_vehicle_whitelist` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `driver_id`  INT NOT NULL,
    `vehicle_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_dvw_driver`  FOREIGN KEY (`driver_id`)  REFERENCES `drivers`(`id`)  ON DELETE CASCADE,
    CONSTRAINT `fk_dvw_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uq_driver_vehicle` (`driver_id`, `vehicle_id`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 10. POS Devices
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pos_devices` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `station_id`   INT NOT NULL,
    `device_code`  VARCHAR(100) UNIQUE NOT NULL,
    `name`         VARCHAR(150) NOT NULL,
    `device_type`  VARCHAR(50)  NOT NULL DEFAULT 'POS',
    `status`       VARCHAR(20)  NOT NULL DEFAULT 'active',
    `last_seen_at` TIMESTAMP NULL,
    `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pos_station` FOREIGN KEY (`station_id`) REFERENCES `stations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 11. Worker Shifts
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `worker_shifts` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `worker_id`    INT NOT NULL,
    `station_id`   INT NOT NULL,
    `device_id`    INT NULL,
    `started_at`   TIMESTAMP NOT NULL,
    `ended_at`     TIMESTAMP NULL,
    `opening_cash` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `closing_cash` DECIMAL(12,2) NULL,
    `status`       VARCHAR(20) NOT NULL DEFAULT 'active',
    `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_shift_worker`  FOREIGN KEY (`worker_id`)  REFERENCES `users`(`id`)       ON DELETE CASCADE,
    CONSTRAINT `fk_shift_station` FOREIGN KEY (`station_id`) REFERENCES `stations`(`id`)    ON DELETE CASCADE,
    CONSTRAINT `fk_shift_device`  FOREIGN KEY (`device_id`)  REFERENCES `pos_devices`(`id`) ON DELETE SET NULL,
    INDEX `shifts_worker_status_station_idx` (`worker_id`, `status`, `station_id`),
    INDEX `shifts_station_status_idx`        (`station_id`, `status`),
    INDEX `shifts_started_at_idx`            (`started_at`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 12. Fuel Transactions
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fuel_transactions` (
    `id`                         INT AUTO_INCREMENT PRIMARY KEY,
    `transaction_code`           VARCHAR(50)  UNIQUE NOT NULL,
    `idempotency_key`            VARCHAR(100) UNIQUE NOT NULL,
    `company_id`                 INT NOT NULL,
    `station_id`                 INT NOT NULL,
    `attendant_id`               INT NOT NULL,
    `vehicle_id`                 INT NOT NULL,
    `driver_id`                  INT NOT NULL,
    `fuel_type_id`               INT NOT NULL,
    `liters`                     DECIMAL(8,2)  NOT NULL,
    `unit_price`                 DECIMAL(8,2)  NOT NULL,
    `total_amount`               DECIMAL(12,2) NOT NULL,
    `currency`                   VARCHAR(3)    NOT NULL DEFAULT 'EGP',
    `gps_lat`                    DECIMAL(10,8) NULL,
    `gps_lng`                    DECIMAL(11,8) NULL,
    `distance_to_station_meters` DECIMAL(8,2)  NULL,
    `is_flagged`                 TINYINT(1)    NOT NULL DEFAULT 0,
    `flag_reason`                VARCHAR(255)  NULL,
    `device_id`                  VARCHAR(100)  NULL,
    `verification_method`        VARCHAR(20)   NOT NULL DEFAULT 'nfc',
    `status`                     ENUM('completed','reversed','rejected') NOT NULL DEFAULT 'completed',
    `completed_at`               TIMESTAMP NULL,
    `reversed_by`                INT NULL,
    `reversed_at`                TIMESTAMP NULL,
    `reversal_reason`            VARCHAR(255) NULL,
    `reversal_of_transaction_id` INT NULL,
    `created_at`                 TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_tx_company`    FOREIGN KEY (`company_id`)    REFERENCES `companies`(`id`),
    CONSTRAINT `fk_tx_station`    FOREIGN KEY (`station_id`)    REFERENCES `stations`(`id`),
    CONSTRAINT `fk_tx_attendant`  FOREIGN KEY (`attendant_id`)  REFERENCES `users`(`id`),
    CONSTRAINT `fk_tx_vehicle`    FOREIGN KEY (`vehicle_id`)    REFERENCES `vehicles`(`id`),
    CONSTRAINT `fk_tx_driver`     FOREIGN KEY (`driver_id`)     REFERENCES `drivers`(`id`),
    CONSTRAINT `fk_tx_fuel`       FOREIGN KEY (`fuel_type_id`)  REFERENCES `fuel_types`(`id`),
    CONSTRAINT `fk_tx_reversed_by` FOREIGN KEY (`reversed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    -- Existing indexes (phase 4)
    INDEX `fuel_tx_company_created_idx`   (`company_id`,   `created_at`),
    INDEX `fuel_tx_station_created_idx`   (`station_id`,   `created_at`),
    INDEX `fuel_tx_vehicle_created_idx`   (`vehicle_id`,   `created_at`),
    INDEX `fuel_tx_flag_created_idx`      (`is_flagged`,   `created_at`),
    -- New indexes
    INDEX `fuel_tx_status_idx`            (`status`),
    INDEX `fuel_tx_attendant_created_idx` (`attendant_id`, `created_at`),
    INDEX `fuel_tx_driver_idx`            (`driver_id`),
    INDEX `fuel_tx_reversed_by_idx`       (`reversed_by`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 13. Ledger Entries
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ledger_entries` (
    `id`               INT AUTO_INCREMENT PRIMARY KEY,
    `company_id`       INT NOT NULL,
    `reference_tx_id`  INT NULL,
    `idempotency_key`  VARCHAR(100) UNIQUE NULL,
    `entry_type`       ENUM('credit','debit') NOT NULL,
    `source`           VARCHAR(50) NOT NULL DEFAULT 'system',
    `amount`           DECIMAL(12,2) NOT NULL,
    `currency`         VARCHAR(3)    NOT NULL DEFAULT 'EGP',
    `balance_after`    DECIMAL(12,2) NOT NULL,
    `description`      VARCHAR(255)  NOT NULL,
    `created_by`       INT NULL,
    `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ledger_company` FOREIGN KEY (`company_id`)      REFERENCES `companies`(`id`)         ON DELETE CASCADE,
    CONSTRAINT `fk_ledger_ref_tx`  FOREIGN KEY (`reference_tx_id`) REFERENCES `fuel_transactions`(`id`) ON DELETE SET NULL,
    -- Existing indexes
    INDEX `ledger_company_created_idx`    (`company_id`, `created_at`),
    -- New indexes
    INDEX `ledger_ref_tx_idx`             (`reference_tx_id`),
    INDEX `ledger_company_entry_type_idx` (`company_id`, `entry_type`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 14. Audit Logs
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`     INT NULL,
    `action`      VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(50)  NOT NULL,
    `entity_id`   INT NULL,
    `details`     TEXT NULL,
    `ip_address`  VARCHAR(50) NULL,
    `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `audit_entity_idx`     (`entity_type`, `entity_id`),
    INDEX `audit_user_idx`       (`user_id`),
    INDEX `audit_created_at_idx` (`created_at`),
    INDEX `audit_action_idx`     (`action`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 15. Vehicle Policies
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehicle_policies` (
    `id`                INT AUTO_INCREMENT PRIMARY KEY,
    `vehicle_id`        INT UNIQUE NOT NULL,
    `allowed_stations`  JSON NULL,
    `allowed_days`      JSON NULL,
    `allowed_time_from` TIME NULL,
    `allowed_time_to`   TIME NULL,
    `status`            VARCHAR(20) NOT NULL DEFAULT 'active',
    `created_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP NULL,
    CONSTRAINT `fk_policy_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 16. NFC Tag History
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `nfc_tag_history` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `nfc_tag_id`   INT NULL,
    `tag_uid`      VARCHAR(100) NOT NULL,
    `vehicle_id`   INT NULL,
    `action`       VARCHAR(50)  NOT NULL,
    `performed_by` INT NULL,
    `reason`       TEXT NULL,
    `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_nfch_tag`     FOREIGN KEY (`nfc_tag_id`)   REFERENCES `nfc_tags`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_nfch_vehicle` FOREIGN KEY (`vehicle_id`)   REFERENCES `vehicles`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_nfch_user`    FOREIGN KEY (`performed_by`) REFERENCES `users`(`id`)    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 17. POS Rejections
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pos_rejections` (
    `id`                  INT AUTO_INCREMENT PRIMARY KEY,
    `worker_id`           INT NULL,
    `station_id`          INT NULL,
    `shift_id`            INT NULL,
    `verification_method` VARCHAR(20) NULL,
    `reason_code`         VARCHAR(80) NOT NULL,
    `reason_message`      TEXT NOT NULL,
    `tag_uid`             VARCHAR(100) NULL,
    `vehicle_id`          INT NULL,
    `driver_id`           INT NULL,
    `created_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rej_worker`  FOREIGN KEY (`worker_id`)  REFERENCES `users`(`id`)         ON DELETE SET NULL,
    CONSTRAINT `fk_rej_station` FOREIGN KEY (`station_id`) REFERENCES `stations`(`id`)      ON DELETE SET NULL,
    CONSTRAINT `fk_rej_shift`   FOREIGN KEY (`shift_id`)   REFERENCES `worker_shifts`(`id`) ON DELETE SET NULL,
    INDEX `rejections_worker_created_idx`  (`worker_id`,  `created_at`),
    INDEX `rejections_reason_code_idx`     (`reason_code`),
    INDEX `rejections_station_created_idx` (`station_id`, `created_at`)
) ENGINE=InnoDB;
