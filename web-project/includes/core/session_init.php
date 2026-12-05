<?php
/**
 * Secure session initialization (cookie flags, strict mode, idle timeout).
 * Loaded by includes/bootstrap.php; pages should not include this directly.
 */

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
if (is_https()) {
    ini_set('session.cookie_secure', '1');
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// User-Agent validation: protect against session hijacking
$currentUa = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? 'none');
if (!isset($_SESSION['ua_hash'])) {
    $_SESSION['ua_hash'] = $currentUa;
} elseif (!hash_equals($_SESSION['ua_hash'], $currentUa)) {
    session_unset();
    session_destroy();
    session_start();
    session_regenerate_id(true);
    $_SESSION['ua_hash'] = $currentUa;
}

// Idle timeout: wipe the session after SESSION_IDLE_TIMEOUT seconds of inactivity.
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT) {
    session_unset();
    session_destroy();
    session_start();
    session_regenerate_id(true);
}
$_SESSION['last_activity'] = time();

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/** Regenerate the session ID (call after any privilege change). */
function regenerate_session_id(): void
{
    session_regenerate_id(true);
}
