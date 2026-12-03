# 1. Database Architecture & Relationships

## Overview
This section comprehensively covers the database architecture for the Rakeeza Physio & Rehab Web System, fulfilling all requirements for Milestone 2. 

The database `rehab_clinic_db` is designed in 3rd Normal Form (3NF) and consists of 16 relational tables handling users, products, orders, appointments, and exercises.

---

## Rubric Specific Points

### 1. Table Product: Important Fields
The `products` table handles the core e-commerce data. 
- **Important Fields**: `sku`, `name_ar`, `name_en`, `price_sar`, `stock_quantity`, `primary_image`
- **Primary Key**: `id` (INT UNSIGNED AUTO_INCREMENT)
- **Foreign Key**: `category_id` (References `product_categories(id)`)

### 2. Table Admin (Users): Important Fields
The admin data is centrally stored in the `users` table, distinguished by the `role` column.
- **Important Fields**: `username`, `email`, `password_hash`, `role` (ENUM containing 'admin')
- **Primary Key**: `id` (INT UNSIGNED AUTO_INCREMENT)

### 3. Primary Keys
Every table in the database uses an `id` field configured as `INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`. This ensures consistent and indexed primary relationships across all 16 tables.

### 4. Image as File Name
Images are stored efficiently by saving their filenames as strings rather than saving binary BLOB data in the database. 
- `products.primary_image`: Stores the product image (e.g., `product_123.jpg`).
- `product_images.image_path`: Stores additional gallery images.
- `therapists.profile_photo`: Stores the doctor's image (e.g., `default_doctor.jpg`).

---

## Complete Entity-Relationship (ER) Diagram

Below is the full schema relationship diagram showing all 16 tables and how they connect.

```mermaid
erDiagram
    %% Core Users
    users ||--o| patient_profiles : "has (1:1)"
    users ||--o{ therapists : "can be (1:1)"
    users ||--o{ appointments : "books (1:N)"
    users ||--o{ orders : "places (1:N)"

    %% Clinic Management
    branches ||--o{ therapists : "employs (1:N)"
    branches ||--o{ appointments : "hosts (1:N)"
    branches ||--o{ orders : "pickup location (1:N)"
    branches ||--o{ contact_inquiries : "receives (1:N)"

    therapists ||--o{ appointments : "conducts (1:N)"
    services ||--o{ appointments : "provided in (1:N)"

    %% E-Commerce
    product_categories ||--o{ products : "categorizes (1:N)"
    products ||--o{ product_images : "has gallery (1:N)"
    products ||--o{ order_items : "included in (1:N)"
    orders ||--o{ order_items : "contains (1:N)"

    %% Exercises & Cross-Selling
    exercise_categories ||--o{ exercises : "groups (1:N)"
    exercises ||--o{ exercise_equipment : "requires (1:N)"
    products ||--o{ exercise_equipment : "used for (1:N)"

    %% CMS
    site_cms {
        INT id PK
        VARCHAR content_type
    }

    users {
        INT id PK
        VARCHAR username
        VARCHAR email
        ENUM role "patient, admin, receptionist, therapist"
    }

    products {
        INT id PK
        INT category_id FK
        VARCHAR name_en
        DECIMAL price_sar
        INT stock_quantity
        VARCHAR primary_image "Stored as file name"
    }
    
    orders {
        INT id PK
        INT user_id FK
        DECIMAL total_sar
    }
```

---

## Complete SQL Schema Definition

Below is the complete database code that creates the tables, sets the Primary Keys (PK) and Foreign Keys (FK), and establishes the relationships.

```sql
CREATE DATABASE IF NOT EXISTS `rehab_clinic_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `rehab_clinic_db`;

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
    `gender` ENUM('male', 'female') NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Branches Table
CREATE TABLE `branches` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(20) NOT NULL UNIQUE,
    `name_en` VARCHAR(100) NOT NULL,
    `city` VARCHAR(50) NOT NULL,
    `latitude` DECIMAL(10, 8) NOT NULL,
    `longitude` DECIMAL(11, 8) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Therapists Table
CREATE TABLE `therapists` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `branch_id` INT UNSIGNED NOT NULL,
    `name_en` VARCHAR(120) NOT NULL,
    `profile_photo` VARCHAR(255) NOT NULL DEFAULT 'default_doctor.jpg',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_therapist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_therapist_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. Services Table
CREATE TABLE `services` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title_en` VARCHAR(120) NOT NULL,
    `price_sar` DECIMAL(10, 2) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 6. Appointments Table
CREATE TABLE `appointments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `therapist_id` INT UNSIGNED NOT NULL,
    `branch_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NOT NULL,
    `appointment_date` DATE NOT NULL,
    `status` ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    CONSTRAINT `fk_appt_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_appt_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_appt_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_appt_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 7. Product Categories Table
CREATE TABLE `product_categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `slug` VARCHAR(50) NOT NULL UNIQUE,
    `name_en` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 8. Products Table
CREATE TABLE `products` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT UNSIGNED NOT NULL,
    `sku` VARCHAR(50) NOT NULL UNIQUE,
    `name_en` VARCHAR(150) NOT NULL,
    `description_en` TEXT NOT NULL,
    `price_sar` DECIMAL(10, 2) NOT NULL,
    `stock_quantity` INT NOT NULL DEFAULT 0,
    `primary_image` VARCHAR(255) NOT NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 9. Product Images Table
CREATE TABLE `product_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    CONSTRAINT `fk_image_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Orders Table
CREATE TABLE `orders` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `pickup_branch_id` INT UNSIGNED DEFAULT NULL,
    `total_sar` DECIMAL(10, 2) NOT NULL,
    `order_status` ENUM('processing', 'completed', 'cancelled') NOT NULL DEFAULT 'processing',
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
    CONSTRAINT `fk_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 12. Exercise Categories
CREATE TABLE `exercise_categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name_en` VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- 13. Exercises Table
CREATE TABLE `exercises` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT UNSIGNED NOT NULL,
    `title_en` VARCHAR(150) NOT NULL,
    `video_url` VARCHAR(255) NOT NULL,
    CONSTRAINT `fk_exercise_category` FOREIGN KEY (`category_id`) REFERENCES `exercise_categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 14. Exercise Equipment (Bridge Table for Cross-selling)
CREATE TABLE `exercise_equipment` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `exercise_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    CONSTRAINT `fk_ee_exercise` FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ee_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 15. Contact Inquiries Table
CREATE TABLE `contact_inquiries` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `sender_name` VARCHAR(100) NOT NULL,
    `sender_email` VARCHAR(100) NOT NULL,
    `branch_id` INT UNSIGNED DEFAULT NULL,
    `message` TEXT NOT NULL,
    CONSTRAINT `fk_inquiry_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 16. Site CMS
CREATE TABLE `site_cms` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `content_type` ENUM('announcement', 'promo_offer', 'news') NOT NULL,
    `title_en` VARCHAR(200) NOT NULL,
    `content_en` TEXT NOT NULL
) ENGINE=InnoDB;
```
