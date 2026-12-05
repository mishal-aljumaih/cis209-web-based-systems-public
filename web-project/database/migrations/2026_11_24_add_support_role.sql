-- ==============================================================================
-- Migration: 2026_11_24_add_support_role.sql
-- Purpose: Safely add 'support' to users.role ENUM while preserving all existing
--          patient, admin, receptionist, and therapist records.
-- Notes:
--   1. MySQL/MariaDB DDL (ALTER TABLE) causes an implicit commit and is NOT
--      transactionally reversible via ROLLBACK. Take a backup before running.
--   2. Safe & repeatable: re-running MODIFY COLUMN with the same ENUM definition
--      is idempotent when no rows hold removed enum values.
--   3. Rollback consideration: reverting requires ensuring no users have
--      role = 'support' (reassign or deactivate first) before removing 'support'
--      from the ENUM list.
-- ==============================================================================

USE `rehab_clinic_db`;

ALTER TABLE `users`
    MODIFY COLUMN `role` ENUM('patient', 'admin', 'receptionist', 'therapist', 'support')
    NOT NULL DEFAULT 'patient';
