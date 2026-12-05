<?php
/**
 * Authentication & role helpers.
 * The user id ALWAYS comes from $_SESSION (set by login_user), never from request data.
 */

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/** Logged-in user id, or null for guests. */
function current_user_id(): ?int
{
    return is_logged_in() ? (int) $_SESSION['user_id'] : null;
}

function current_role(): ?string
{
    return is_logged_in() ? ($_SESSION['user_role'] ?? 'patient') : null;
}

/**
 * True if the user has one of the given roles.
 *
 * @param string|string[] $roles
 */
function has_role($roles): bool
{
    return is_logged_in() && in_array(current_role(), (array) $roles, true);
}

function is_admin(): bool
{
    return has_role('admin');
}

/** True when the logged-in user belongs to one of the 4 staff portal roles. */
function is_staff(): bool
{
    return has_role(['admin', 'therapist', 'support', 'receptionist']);
}

/** Basic info about the logged-in user, or null for guests. */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'       => current_user_id(),
        'role'     => current_role(),
        'username' => $_SESSION['username'] ?? 'User',
    ];
}

function get_username(): string
{
    return $_SESSION['username'] ?? '';
}

/**
 * Secure password hashing using Argon2id (or bcrypt cost 12 fallback).
 */
function hash_password(string $password): string
{
    if (defined('PASSWORD_ARGON2ID')) {
        return password_hash($password, PASSWORD_ARGON2ID);
    }
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Ensure login_attempts exists and includes cleared_at so lockout clearing
 * preserves recent failed-attempt history for admin security auditing.
 */
function ensure_login_attempts_table(PDO $pdo): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login_attempts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            username VARCHAR(100) NOT NULL,
            attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            cleared_at TIMESTAMP NULL DEFAULT NULL,
            INDEX idx_ip_time (ip_address, attempted_at),
            INDEX idx_user_time (username, attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $col = $pdo->query("SHOW COLUMNS FROM login_attempts LIKE 'cleared_at'")->fetch();
    if (!$col) {
        $pdo->exec("ALTER TABLE login_attempts ADD COLUMN cleared_at TIMESTAMP NULL DEFAULT NULL AFTER attempted_at");
    }

    $ensured = true;
}

/**
 * Check brute-force login rate limiting.
 * Returns remaining lockout seconds if throttled, or null if login attempt is permitted.
 */
function check_login_rate_limit(string $username, int $maxAttempts = 5, int $lockoutSeconds = 900): ?int
{
    try {
        $pdo = db();
        $ip = get_client_ip();

        ensure_login_attempts_table($pdo);

        $stmt = $pdo->prepare("
            SELECT COUNT(*) AS attempts,
                   TIMESTAMPDIFF(SECOND, MIN(attempted_at), NOW()) AS window_elapsed,
                   TIMESTAMPDIFF(SECOND, MAX(attempted_at), NOW()) AS last_elapsed
            FROM login_attempts
            WHERE (ip_address = ? OR username = ?)
              AND cleared_at IS NULL
              AND attempted_at >= (NOW() - INTERVAL ? SECOND)
        ");
        $stmt->execute([$ip, $username, $lockoutSeconds]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $attempts = (int)($row['attempts'] ?? 0);
        if ($attempts >= $maxAttempts) {
            $lastElapsed = (int)($row['last_elapsed'] ?? 0);
            $remaining = max(1, $lockoutSeconds - $lastElapsed);
            return $remaining;
        }
    } catch (Throwable $e) {
        error_log('Rate limit check error: ' . $e->getMessage());
    }
    return null;
}

/**
 * Record a failed login attempt for brute-force tracking.
 */
function record_failed_login(string $username): void
{
    try {
        $pdo = db();
        ensure_login_attempts_table($pdo);
        $ip = get_client_ip();
        $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, username, attempted_at) VALUES (?, ?, NOW())");
        $stmt->execute([$ip, $username]);
    } catch (Throwable $e) {
        error_log('Record failed login error: ' . $e->getMessage());
    }
}

/**
 * Clear active brute-force lockout after a successful login while retaining audit history for 7 days.
 */
function clear_login_attempts(string $username): void
{
    try {
        $pdo = db();
        ensure_login_attempts_table($pdo);
        $ip = get_client_ip();
        $stmt = $pdo->prepare("
            UPDATE login_attempts
            SET cleared_at = NOW()
            WHERE cleared_at IS NULL AND (ip_address = ? OR username = ?)
        ");
        $stmt->execute([$ip, $username]);

        // Prune rows older than 7 days
        $pdo->exec("DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 7 DAY)");
    } catch (Throwable $e) {
        error_log('Clear login attempts error: ' . $e->getMessage());
    }
}

/**
 * Start an authenticated session after a successful password check.
 * Regenerates the session ID and CSRF token (prevents session fixation).
 *
 * @param array $user Row with id, username, role
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['username']  = $user['username'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['ua_hash']   = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? 'none');
    csrf_rotate();

    if (function_exists('track_user_activity')) {
        track_user_activity('sign_in', (int) $user['id'], (string) $user['role']);
    }
}

/** End the session completely and start a clean guest session. */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    session_regenerate_id(true);
    $_SESSION['cart'] = [];
}

/** Redirect guests to the public login page (remembers where they wanted to go). */
function require_login(): void
{
    if (!is_logged_in()) {
        $back = lang_clean_url();
        $url  = PUBLIC_URL . 'auth/login';
        if (preg_match('#^[a-zA-Z0-9_/\-\.\?=&]+$#', $back) && strpos($back, '..') === false) {
            $prefix = rtrim(PUBLIC_URL, '/');
            if (strpos($back, $prefix) === 0) {
                $url .= '?redirect=' . rawurlencode(ltrim(substr($back, strlen($prefix)), '/'));
            }
        }
        redirect($url);
    }
}

/**
 * Allow only the given roles. Guests go to login; logged-in users with the
 * wrong role get a 403 page.
 *
 * @param string|string[] $roles
 */
function require_role($roles): void
{
    require_login();
    if (!has_role($roles)) {
        http_response_code(403);
        require BASE_PATH . '/public/errors/403.php';
        exit;
    }
}

/** Admin area guard: anyone who is not a Main Admin is sent to the admin login page (or 403 if logged-in non-admin). */
function require_admin(): void
{
    if (!is_logged_in()) {
        redirect(ADMIN_URL . 'auth/login');
    }
    if (!is_admin()) {
        http_response_code(403);
        require BASE_PATH . '/public/errors/403.php';
        exit;
    }
}

/**
 * Staff portal guard: allows admin, therapist, support, receptionist.
 * Guests go to /admin/auth/login (or 401 JSON for APIs).
 * Logged-in patients get HTTP 403 (never permitted in /admin).
 */
function require_staff(bool $isApi = false): void
{
    if (!is_logged_in()) {
        if ($isApi) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'code' => 'auth_required', 'error' => 'Authentication required.']);
            exit;
        }
        redirect(ADMIN_URL . 'auth/login');
    }

    if (!is_staff()) {
        http_response_code(403);
        if ($isApi) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'code' => 'forbidden', 'error' => 'Forbidden.']);
            exit;
        }
        require BASE_PATH . '/public/errors/403.php';
        exit;
    }
}
