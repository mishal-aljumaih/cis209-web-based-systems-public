-- ==============================================================================
-- Project: Rakeeza Physio & Rehab Web System
-- Course: IAU CCSIT - CIS 209: Web-Based Systems (Term 1, 2026-2027)
-- Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
-- Description: Complete 16-Table Normalized (3NF) Relational Database Schema
-- DBMS: MySQL 8.0 / MariaDB (XAMPP Environment)
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS `rehab_clinic_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `rehab_clinic_db`;

-- Drop existing tables in reverse dependency order
DROP TABLE IF EXISTS `site_cms`;
DROP TABLE IF EXISTS `contact_inquiries`;
DROP TABLE IF EXISTS `exercise_equipment`;
DROP TABLE IF EXISTS `exercises`;
DROP TABLE IF EXISTS `exercise_categories`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `product_categories`;
DROP TABLE IF EXISTS `appointments`;
DROP TABLE IF EXISTS `services`;
DROP TABLE IF EXISTS `therapists`;
DROP TABLE IF EXISTS `branches`;
DROP TABLE IF EXISTS `patient_profiles`;
DROP TABLE IF EXISTS `users`;

-- 1. Users Table (Core Identity & Roles)
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('patient', 'admin', 'receptionist', 'therapist') NOT NULL DEFAULT 'patient',
    `phone` VARCHAR(20) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Patient Profiles Table (1:1 with users)
CREATE TABLE `patient_profiles` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `full_name_ar` VARCHAR(120) NOT NULL,
    `full_name_en` VARCHAR(120) NOT NULL,
    `national_id` VARCHAR(20) DEFAULT NULL,
    `dob` DATE DEFAULT NULL,
    `gender` ENUM('male', 'female') NOT NULL,
    `blood_type` VARCHAR(5) DEFAULT NULL,
    `emergency_contact_name` VARCHAR(100) DEFAULT NULL,
    `emergency_contact_phone` VARCHAR(20) DEFAULT NULL,
    `chronic_conditions` TEXT DEFAULT NULL,
    `injury_notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Branches Table (Saihat Main Clinic, Dammam, Al-Khobar)
CREATE TABLE `branches` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(20) NOT NULL UNIQUE,
    `name_ar` VARCHAR(100) NOT NULL,
    `name_en` VARCHAR(100) NOT NULL,
    `city` VARCHAR(50) NOT NULL,
    `address_ar` VARCHAR(255) NOT NULL,
    `address_en` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `latitude` DECIMAL(10, 8) NOT NULL,
    `longitude` DECIMAL(11, 8) NOT NULL,
    `is_main_branch` BOOLEAN NOT NULL DEFAULT FALSE,
    `operating_hours` VARCHAR(150) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Therapists Table
CREATE TABLE `therapists` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `branch_id` INT UNSIGNED NOT NULL,
    `name_ar` VARCHAR(120) NOT NULL,
    `name_en` VARCHAR(120) NOT NULL,
    `specialty_ar` VARCHAR(120) NOT NULL,
    `specialty_en` VARCHAR(120) NOT NULL,
    `bio_ar` TEXT DEFAULT NULL,
    `bio_en` TEXT DEFAULT NULL,
    `qualification` VARCHAR(150) NOT NULL,
    `years_experience` INT UNSIGNED NOT NULL DEFAULT 1,
    `nationality` VARCHAR(50) NOT NULL,
    `languages` VARCHAR(100) NOT NULL DEFAULT 'Arabic, English',
    `profile_photo` VARCHAR(255) NOT NULL DEFAULT 'default_doctor.jpg',
    `availability_status` ENUM('available', 'on_leave', 'busy') NOT NULL DEFAULT 'available',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_therapist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_therapist_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. Services Table (Physical Therapy, Hydrotherapy, Dry Needling, etc.)
CREATE TABLE `services` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(30) NOT NULL UNIQUE,
    `title_ar` VARCHAR(120) NOT NULL,
    `title_en` VARCHAR(120) NOT NULL,
    `description_ar` TEXT NOT NULL,
    `description_en` TEXT NOT NULL,
    `session_duration_minutes` INT UNSIGNED NOT NULL DEFAULT 45,
    `price_sar` DECIMAL(10, 2) NOT NULL,
    `category` VARCHAR(50) NOT NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 6. Appointments Table (Central Booking Engine)
CREATE TABLE `appointments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `booking_reference` VARCHAR(20) NOT NULL UNIQUE,
    `patient_id` INT UNSIGNED NOT NULL,
    `therapist_id` INT UNSIGNED NOT NULL,
    `branch_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NOT NULL,
    `appointment_date` DATE NOT NULL,
    `appointment_time` TIME NOT NULL,
    `status` ENUM('pending', 'confirmed', 'checked_in', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `payment_method` ENUM('cash_on_arrival', 'mada_online', 'apple_pay', 'insurance') NOT NULL DEFAULT 'cash_on_arrival',
    `payment_status` ENUM('unpaid', 'paid', 'refunded') NOT NULL DEFAULT 'unpaid',
    `barcode_token` VARCHAR(64) NOT NULL UNIQUE,
    `patient_notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_appt_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_appt_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_appt_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_appt_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 7. Product Categories Table
CREATE TABLE `product_categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `slug` VARCHAR(50) NOT NULL UNIQUE,
    `name_ar` VARCHAR(100) NOT NULL,
    `name_en` VARCHAR(100) NOT NULL,
    `description_ar` TEXT DEFAULT NULL,
    `description_en` TEXT DEFAULT NULL,
    `icon` VARCHAR(50) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 8. Products Table (E-Commerce Store)
CREATE TABLE `products` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT UNSIGNED NOT NULL,
    `sku` VARCHAR(50) NOT NULL UNIQUE,
    `name_ar` VARCHAR(150) NOT NULL,
    `name_en` VARCHAR(150) NOT NULL,
    `description_ar` TEXT NOT NULL,
    `description_en` TEXT NOT NULL,
    `price_sar` DECIMAL(10, 2) NOT NULL,
    `stock_quantity` INT NOT NULL DEFAULT 0,
    `primary_image` VARCHAR(255) NOT NULL,
    `pickup_hours_estimate` VARCHAR(50) DEFAULT 'Ready in 2 hours',
    `is_featured` BOOLEAN NOT NULL DEFAULT FALSE,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 9. Product Images Table (1:N Gallery for Amazon-style Lens Zoom)
CREATE TABLE `product_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `display_order` INT UNSIGNED NOT NULL DEFAULT 1,
    `is_primary` BOOLEAN NOT NULL DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_image_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Orders Table (Checkout)
CREATE TABLE `orders` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_reference` VARCHAR(20) NOT NULL UNIQUE,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `customer_name` VARCHAR(120) NOT NULL,
    `customer_email` VARCHAR(100) NOT NULL,
    `customer_phone` VARCHAR(20) NOT NULL,
    `delivery_type` ENUM('clinic_pickup', 'home_delivery') NOT NULL DEFAULT 'clinic_pickup',
    `pickup_branch_id` INT UNSIGNED DEFAULT NULL,
    `delivery_address` TEXT DEFAULT NULL,
    `payment_method` ENUM('mada', 'apple_pay', 'cash_on_pickup') NOT NULL DEFAULT 'mada',
    `payment_status` ENUM('pending', 'paid', 'failed') NOT NULL DEFAULT 'pending',
    `subtotal_sar` DECIMAL(10, 2) NOT NULL,
    `tax_sar` DECIMAL(10, 2) NOT NULL,
    `shipping_fee_sar` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `total_sar` DECIMAL(10, 2) NOT NULL,
    `order_status` ENUM('processing', 'ready_for_pickup', 'out_for_delivery', 'completed', 'cancelled') NOT NULL DEFAULT 'processing',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_order_branch` FOREIGN KEY (`pickup_branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 11. Order Items Table
CREATE TABLE `order_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `quantity` INT UNSIGNED NOT NULL,
    `unit_price_sar` DECIMAL(10, 2) NOT NULL,
    `subtotal_sar` DECIMAL(10, 2) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 12. Exercise Categories Table (Body Region)
CREATE TABLE `exercise_categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `slug` VARCHAR(50) NOT NULL UNIQUE,
    `name_ar` VARCHAR(100) NOT NULL,
    `name_en` VARCHAR(100) NOT NULL,
    `body_region` ENUM('neck_shoulder', 'lower_back', 'knee_leg', 'general_mobility', 'post_surgery') NOT NULL,
    `description` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 13. Exercises Table (Home Rehabilitation Hub)
CREATE TABLE `exercises` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT UNSIGNED NOT NULL,
    `title_ar` VARCHAR(150) NOT NULL,
    `title_en` VARCHAR(150) NOT NULL,
    `muscle_target_ar` VARCHAR(100) NOT NULL,
    `muscle_target_en` VARCHAR(100) NOT NULL,
    `difficulty_level` ENUM('beginner', 'intermediate', 'advanced') NOT NULL DEFAULT 'beginner',
    `video_type` ENUM('embed', 'mp4') NOT NULL DEFAULT 'embed',
    `video_url` VARCHAR(255) NOT NULL,
    `thumbnail_image` VARCHAR(255) NOT NULL,
    `instructions_ar` TEXT NOT NULL,
    `instructions_en` TEXT NOT NULL,
    `default_sets` INT UNSIGNED NOT NULL DEFAULT 3,
    `default_reps` INT UNSIGNED NOT NULL DEFAULT 10,
    `precautions_ar` TEXT DEFAULT NULL,
    `precautions_en` TEXT DEFAULT NULL,
    `is_published` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_exercise_category` FOREIGN KEY (`category_id`) REFERENCES `exercise_categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 14. Exercise Equipment Bridge Table (Many-to-Many Cross-sell)
CREATE TABLE `exercise_equipment` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `exercise_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `relevance_note` VARCHAR(150) DEFAULT NULL,
    UNIQUE KEY `uq_exercise_product` (`exercise_id`, `product_id`),
    CONSTRAINT `fk_ee_exercise` FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ee_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 15. Contact Inquiries Table (Footer & Contact Form)
CREATE TABLE `contact_inquiries` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `sender_name` VARCHAR(100) NOT NULL,
    `sender_email` VARCHAR(100) NOT NULL,
    `sender_phone` VARCHAR(20) NOT NULL,
    `branch_id` INT UNSIGNED DEFAULT NULL,
    `subject` VARCHAR(200) NOT NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('new', 'in_progress', 'resolved', 'archived') NOT NULL DEFAULT 'new',
    `admin_notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_inquiry_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 16. Site CMS Table (Announcements, Offers, Rehab Tips)
CREATE TABLE `site_cms` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `content_type` ENUM('announcement', 'promo_offer', 'daily_rehab_tip', 'news') NOT NULL,
    `title_ar` VARCHAR(200) NOT NULL,
    `title_en` VARCHAR(200) NOT NULL,
    `content_ar` TEXT NOT NULL,
    `content_en` TEXT NOT NULL,
    `image_url` VARCHAR(255) DEFAULT NULL,
    `badge_text` VARCHAR(50) DEFAULT NULL,
    `valid_from` DATE NOT NULL,
    `valid_until` DATE NOT NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
