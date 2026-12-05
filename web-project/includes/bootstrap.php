<?php
/**
 * Shared bootstrap — every page (public and admin) loads this first.
 * Order matters: config -> errors -> headers -> helpers -> csrf -> session -> language -> auth -> db.
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/core/error_handler.php';
require_once __DIR__ . '/core/security_headers.php';
require_once __DIR__ . '/core/helpers.php';
require_once __DIR__ . '/core/csrf.php';
require_once __DIR__ . '/core/session_init.php';
require_once __DIR__ . '/core/lang.php';
require_once __DIR__ . '/core/auth.php';
require_once __DIR__ . '/core/activity_tracker.php';
require_once __DIR__ . '/../config/database.php';
