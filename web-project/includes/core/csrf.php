<?php
/**
 * CSRF Protection
 * One token per session. Put csrf_field() in every <form method="post">, and call
 * csrf_require() at the top of every POST handler.
 */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input for forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** <meta> tag so fetch()/XHR code can read the token and send it as X-CSRF-Token. */
function csrf_meta(): string
{
    return '<meta name="csrf-token" content="' . e(csrf_token()) . '">';
}

/** Timing-safe comparison of a submitted token with the session token. */
function csrf_verify($token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/** Legacy alias used by existing pages. */
function verify_csrf_token($token): bool
{
    return csrf_verify($token);
}

/** Token sent with the request: form field first, then X-CSRF-Token header. */
function csrf_token_from_request(): string
{
    return (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
}

/**
 * Guard for POST handlers: stops with HTTP 403 when the token is missing or wrong.
 * Non-POST requests pass through untouched.
 */
function csrf_require(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    if (!csrf_verify(csrf_token_from_request())) {
        http_response_code(403);
        require BASE_PATH . '/public/errors/403.php';
        exit;
    }
}

/** Issue a fresh token (called on login/logout). */
function csrf_rotate(): void
{
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
