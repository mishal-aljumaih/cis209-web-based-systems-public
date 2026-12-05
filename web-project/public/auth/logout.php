<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Application Logic / Session Termination
 * Description: Logs the user out. POST + CSRF token only, so a link or <img> on another site
 *              cannot sign the user out. A plain GET just returns to the home page.
 */

require_once __DIR__ . '/../../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(PUBLIC_URL);
}

csrf_require();
if (is_logged_in()) {
    detect_booking_dropoff_if_left('/auth/logout', 'Signed out before completing appointment');
    track_user_activity('sign_out', current_user_id(), current_role(), '/auth/logout');
}
logout_user();

set_flash('success', t('auth.logged_out'));
redirect(PUBLIC_URL . 'auth/login');