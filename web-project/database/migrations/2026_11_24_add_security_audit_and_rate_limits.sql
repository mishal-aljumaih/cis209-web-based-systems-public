-- ==============================================================================
-- Migration: 2026_11_24_add_security_audit_and_rate_limits.sql
-- Purpose: Add admin_audit_logs, rate_limits, and feedback_rate_limits tables
--          safely and idempotently without modifying existing data.
-- ==============================================================================

USE `rehab_clinic_db`;

CREATE TABLE IF NOT EXISTS `feedback_rate_limits` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `ip_address` VARCHAR(45) NOT NULL,
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_fb_ip_time` (`ip_address`, `submitted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rate_limits` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `bucket` VARCHAR(50) NOT NULL,
    `rate_key` VARCHAR(128) NOT NULL,
    `hit_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_rl_lookup` (`bucket`, `rate_key`, `hit_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `admin_audit_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `actor_user_id` INT UNSIGNED DEFAULT NULL,
    `actor_username` VARCHAR(50) NOT NULL DEFAULT '',
    `actor_role` VARCHAR(30) NOT NULL,
    `module_key` VARCHAR(50) NOT NULL,
    `action` VARCHAR(60) NOT NULL,
    `target_table` VARCHAR(60) NOT NULL,
    `target_id` INT UNSIGNED DEFAULT NULL,
    `details` VARCHAR(500) DEFAULT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_audit_created` (`created_at`),
    INDEX `idx_audit_actor` (`actor_user_id`, `created_at`),
    INDEX `idx_audit_module` (`module_key`, `action`),
    CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
