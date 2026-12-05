<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Application Logic / Admin
 * Description: Admin logout. POST + CSRF token only; GET returns to the admin login page.
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/permissions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(ADMIN_URL . 'auth/login');
}

csrf_require();
if (is_staff()) {
    log_admin_action('auth', 'staff_logout', 'users', current_user_id(), ['role' => current_role()]);
}
logout_user();
redirect(ADMIN_URL . 'auth/login');