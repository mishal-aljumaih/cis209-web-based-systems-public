<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Tier: Configuration Layer
 * Description: Global application constants, clinic branch metadata, file upload paths,
 *              financial settings (VAT 15%), and security definitions.
 */

require_once __DIR__ . '/env.php';

// Set application timezone to Saudi Arabia (Riyadh / Eastern Province)
date_default_timezone_set('Asia/Riyadh');

// ==========================================
// Clinic Identity & Contact Information
// ==========================================
define('SITE_NAME_AR', 'مركز ركـيزة للتأهيل الطبي والعلاج الطبيعي');
define('SITE_NAME_EN', 'Rakeeza Physio & Rehab Center');
define('CLINIC_HOTLINE', '920000000');
define('CLINIC_EMAIL', 'care@rakeeza.me');

// ==========================================
// Branch Identifiers & Coordinates (Google Maps)
// ==========================================
// Saihat Main Center:  Lat 26.4880, Long 50.0430
// Dammam Branch:       Lat 26.4207, Long 50.0888
// Al-Khobar Branch:    Lat 26.2818, Long 50.2083

// ==========================================
// System Paths & Upload Directories
// ==========================================
define('BASE_PATH', dirname(__DIR__));
define('ASSETS_PATH', BASE_PATH . '/assets');
define('UPLOAD_PATH_PRODUCTS', ASSETS_PATH . '/images/products/');
define('UPLOAD_PATH_THERAPISTS', ASSETS_PATH . '/images/therapists/');
define('UPLOAD_PATH_EXERCISES', ASSETS_PATH . '/images/exercises/');
define('UPLOAD_PATH_BRANCHES', ASSETS_PATH . '/images/branches/');

// ==========================================
// Asset URL Base (Auto-detected from VirtualHost Root or Subdirectory)
// ==========================================
$_scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$_baseUrl = '';
if (preg_match('#^(.*?)/(public|admin)(/|$)#', $_scriptName, $_matches)) {
    $_baseUrl = $_matches[1];
}
if (!defined('BASE_URL'))   define('BASE_URL', $_baseUrl);
if (!defined('ASSETS_URL')) define('ASSETS_URL', BASE_URL . '/assets');
if (!defined('PUBLIC_URL')) define('PUBLIC_URL', BASE_URL . '/public/');
if (!defined('ADMIN_URL'))  define('ADMIN_URL', BASE_URL . '/admin/');
if (!defined('ASSET_VERSION')) define('ASSET_VERSION', '2.0.1');

// ==========================================
// Financial & Cart Constants
// ==========================================
define('CURRENCY_CODE', 'SAR');
define('CURRENCY_SYMBOL_AR', 'ر.س');
define('VAT_RATE', 0.15);
define('DELIVERY_FEE', 25.00);

// ==========================================
// Booking Reference Settings
// ==========================================
define('BOOKING_REF_PREFIX', 'RKZ');
define('BOOKING_REF_YEAR', date('Y'));

// ==========================================
// Pagination Defaults
// ==========================================
define('PRODUCTS_PER_PAGE', 12);
define('EXERCISES_PER_PAGE', 9);
define('DOCTORS_PER_PAGE', 6);

// ==========================================
// Application, Language & Session Settings
// ==========================================
define('APP_ENV', secret('app_env', 'production'));          // 'development' | 'production'
define('DEFAULT_LANG', 'ar');
define('SUPPORTED_LANGS', ['ar', 'en']);
define('LANG_PATH', BASE_PATH . '/includes/lang');
define('SESSION_IDLE_TIMEOUT', 1800);                          // seconds (30 min)
define('THEME_STORAGE_KEY', 'rakeeza_theme');                  // localStorage key shared by public + admin
define('USER_ROLES', ['patient', 'admin', 'receptionist', 'therapist', 'support']);
define('DEMO_THERAPIST_USERNAME', 'rakeeza_therapist');
