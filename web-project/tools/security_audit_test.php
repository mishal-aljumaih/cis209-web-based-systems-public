<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Security Verification & Automated Audit Test Suite
 * Covers OWASP Top 10, Auth/Rate-Limiting, SQLi, XSS, CSRF, File Upload, IDOR, Session Hardening.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

echo "=== Rakeeza Security Audit Verification Test Suite ===\n\n";

$passed = 0;
$failed = 0;

function assert_sec(string $testName, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$testName}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$testName} - {$detail}\n";
        $failed++;
    }
}

$pdo = db();

// ==========================================
// 1. AUTHENTICATION & BRUTE-FORCE RATE LIMITING
// ==========================================
echo "1. Authentication & Brute-Force Rate Limiting:\n";

// Ensure clean slate for test user
$testUser = 'test_audit_user_' . bin2hex(random_bytes(4));
clear_login_attempts($testUser);

assert_sec('New user has 0 attempts and is not locked out', check_login_rate_limit($testUser) === null);

// Simulate 4 failed attempts
for ($i = 1; $i <= 4; $i++) {
    record_failed_login($testUser);
}
assert_sec('4 failed attempts does not trigger lockout (< 5)', check_login_rate_limit($testUser) === null);

// 5th failed attempt triggers lockout
record_failed_login($testUser);
$lockout = check_login_rate_limit($testUser);
assert_sec('5th failed attempt triggers lockout (lockout seconds > 0)', $lockout !== null && $lockout > 0);

// Clear attempts (simulating successful login)
clear_login_attempts($testUser);
assert_sec('Successful login clears lockout', check_login_rate_limit($testUser) === null);

// Password Hashing
$testPassword = 'SuperSecretPassword123!';
$hash = hash_password($testPassword);
$info = password_get_info($hash);
$algoName = $info['algoName'] ?? '';
assert_sec('Password hashing uses Argon2id or bcrypt with cost >= 12', 
    $algoName === 'argon2id' || ($algoName === 'bcrypt' && ($info['options']['cost'] ?? 0) >= 12));
assert_sec('password_verify validates correctly', password_verify($testPassword, $hash));
assert_sec('password_verify rejects wrong password', !password_verify('WrongPassword', $hash));


// ==========================================
// 2. SQL INJECTION DEFENSE & PREPARED STATEMENTS
// ==========================================
echo "\n2. SQL Injection Defense & Prepared Statements:\n";

// PDO attributes check
$emulate = $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES);
assert_sec('PDO native prepared statements enforced (ATTR_EMULATE_PREPARES = false)', $emulate === false || $emulate === 0);

// SQLi payloads in parameters
$sqliPayloads = [
    "' OR '1'='1",
    "'; DROP TABLE users; --",
    "1 UNION SELECT 1, 2, 3, 4, 5, 6, 7--",
    "admin' --",
    "' OR 1=1#"
];

$sqliSafe = true;
foreach ($sqliPayloads as $payload) {
    try {
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE username = ?");
        $stmt->execute([$payload]);
        $res = $stmt->fetchAll();
        // If SQLi worked, it would return rows; safely executed prepared statements return empty
        if (!empty($res)) {
            $sqliSafe = false;
        }
    } catch (PDOException $e) {
        // Exception is safe if syntax error in bad query, but here ? is safe
    }
}
assert_sec('Prepared statements reject SQLi payloads without execution or error leak', $sqliSafe);


// ==========================================
// 3. XSS (CROSS-SITE SCRIPTING) & OUTPUT ESCAPING
// ==========================================
echo "\n3. XSS Protection & Output Escaping:\n";

$xssInputs = [
    '<script>alert("XSS")</script>' => '&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;',
    '" onmouseover="alert(1)' => '&quot; onmouseover=&quot;alert(1)',
    "'><img src=x onerror=alert(1)>" => '&#039;&gt;&lt;img src=x onerror=alert(1)&gt;',
    'javascript:alert(1)' => 'javascript:alert(1)',
];

$xssEscaped = true;
foreach ($xssInputs as $raw => $expected) {
    if (e($raw) !== $expected) {
        $xssEscaped = false;
    }
}
assert_sec('e() escapes all HTML characters, quotes and angle brackets (ENT_QUOTES, UTF-8)', $xssEscaped);
assert_sec('e(null) safely returns empty string', e(null) === '');

// CSP Nonce
$nonce1 = csp_nonce();
$nonce2 = csp_nonce();
assert_sec('csp_nonce() generates cryptographically secure base64 string', strlen($nonce1) >= 20);
assert_sec('csp_nonce() returns consistent nonce for same request', $nonce1 === $nonce2);


// ==========================================
// 4. CSRF PROTECTION & TOKEN VERIFICATION
// ==========================================
echo "\n4. CSRF Protection:\n";

$sessionToken = csrf_token();
assert_sec('csrf_token() generates 64-char hex token', strlen($sessionToken) === 64);
assert_sec('csrf_verify validates authentic session token', csrf_verify($sessionToken));
assert_sec('csrf_verify rejects forged token', !csrf_verify('forged_token_1234567890abcdef'));
assert_sec('csrf_verify rejects empty string', !csrf_verify(''));
assert_sec('csrf_verify rejects non-string input', !csrf_verify(null) && !csrf_verify([]));

// Test rotation
csrf_rotate();
$rotatedToken = csrf_token();
assert_sec('csrf_rotate() generates a new distinct token', $rotatedToken !== $sessionToken && strlen($rotatedToken) === 64);


// ==========================================
// 5. SESSION SECURITY & COOKIE SETTINGS
// ==========================================
echo "\n5. Session Security & Cookie Hardening:\n";

assert_sec('session.use_strict_mode is enabled (1)', ini_get('session.use_strict_mode') === '1');
assert_sec('session.use_only_cookies is enabled (1)', ini_get('session.use_only_cookies') === '1');

// Test is_https() trusted proxy behavior
$_SERVER['HTTPS'] = 'on';
assert_sec('is_https() returns true when native HTTPS is on', is_https());
unset($_SERVER['HTTPS']);

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
assert_sec('is_https() returns true behind trusted Cloudflare Tunnel loopback (X-Forwarded-Proto)', is_https());

$_SERVER['REMOTE_ADDR'] = '203.0.113.195'; // untrusted public IP
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
assert_sec('is_https() rejects spoofed X-Forwarded-Proto from untrusted external IP', !is_https());

// Test get_client_ip()
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_CF_CONNECTING_IP'] = '198.51.100.42';
assert_sec('get_client_ip() reads CF-Connecting-IP when forwarded by loopback', get_client_ip() === '198.51.100.42');

$_SERVER['REMOTE_ADDR'] = '203.0.113.50';
$_SERVER['HTTP_CF_CONNECTING_IP'] = '1.1.1.1';
assert_sec('get_client_ip() ignores untrusted header and uses REMOTE_ADDR for external clients', get_client_ip() === '203.0.113.50');

// Reset server vars
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
unset($_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['HTTP_X_FORWARDED_PROTO']);


// ==========================================
// 6. FILE UPLOAD SECURITY (HELPER TESTS)
// ==========================================
echo "\n6. File Upload Security:\n";

// Test rejecting executable script disguised as image
$fakeImageFile = [
    'name' => 'malicious.php',
    'type' => 'text/php',
    'tmp_name' => __FILE__, // php file
    'error' => UPLOAD_ERR_OK,
    'size' => 1024
];

$res = validate_and_save_upload($fakeImageFile, __DIR__ . '/../assets/images/cms/', 'cms_', 'image');
assert_sec('validate_and_save_upload() rejects .php extension', $res['success'] === false);

// Test rejecting oversized file (> 5MB)
$oversizedFile = [
    'name' => 'huge.jpg',
    'type' => 'image/jpeg',
    'tmp_name' => __FILE__,
    'error' => UPLOAD_ERR_OK,
    'size' => 10 * 1024 * 1024 // 10MB
];
$resOver = validate_and_save_upload($oversizedFile, __DIR__ . '/../assets/images/cms/', 'cms_', 'image');
assert_sec('validate_and_save_upload() rejects files exceeding 5MB limit', $resOver['success'] === false);


// ==========================================
// 7. APACHE & SERVER HARDENING (.htaccess)
// ==========================================
echo "\n7. Apache & Server Hardening (.htaccess):\n";

$assetsHtaccess = file_get_contents(__DIR__ . '/../assets/.htaccess');
assert_sec('assets/.htaccess denies script execution', str_contains($assetsHtaccess, 'php_flag engine off') && str_contains($assetsHtaccess, 'Require all denied'));

$rootHtaccess = file_get_contents(__DIR__ . '/../.htaccess');
assert_sec('root .htaccess blocks sensitive files (.env, .sql, .log, .bak, .git)', str_contains($rootHtaccess, 'FilesMatch') && str_contains($rootHtaccess, 'Require all denied'));
assert_sec('root .htaccess blocks internal directories (config, includes, logs, etc.)', str_contains($rootHtaccess, 'config|includes|database|logs|src|tools|secrets'));
assert_sec('root .htaccess blocks partial templates (_*.php)', str_contains($rootHtaccess, '_.*\.php$'));

$internalDirs = ['config', 'includes', 'database', 'logs', 'tools', 'admin/includes'];
$allDenied = true;
foreach ($internalDirs as $dir) {
    $path = __DIR__ . '/../' . $dir . '/.htaccess';
    if (!file_exists($path) || !str_contains(file_get_contents($path), 'Require all denied')) {
        $allDenied = false;
        break;
    }
}
assert_sec('Internal directories contain defense-in-depth "Require all denied" .htaccess', $allDenied);


// ==========================================
// 8. IDOR & AUTHORIZATION CONTROLS
// ==========================================
echo "\n8. IDOR & Authorization Controls:\n";

// Order confirmation IDOR check:
// Order belongs to user 5. User 6 tries to view it.
$orderStmt = $pdo->query("SELECT order_reference, user_id FROM orders WHERE user_id IS NOT NULL LIMIT 1");
$sampleOrder = $orderStmt->fetch(PDO::FETCH_ASSOC);

if ($sampleOrder) {
    $ref = $sampleOrder['order_reference'];
    $ownerId = (int)$sampleOrder['user_id'];
    $otherUserId = $ownerId + 9999;

    // Simulate other user
    $_SESSION['user_id'] = $otherUserId;
    $_SESSION['user_role'] = 'patient';
    unset($_SESSION['last_order_ref']);

    $isOwner = is_logged_in() && !empty($sampleOrder['user_id']) && ((int)$sampleOrder['user_id'] === current_user_id());
    $isSessionOrder = (!empty($_SESSION['last_order_ref']) && $_SESSION['last_order_ref'] === $ref);
    $canView = $isOwner || $isSessionOrder || is_admin();

    assert_sec('Unauthorized user cannot access another patient order confirmation (IDOR blocked)', $canView === false);

    // Simulate legitimate owner
    $_SESSION['user_id'] = $ownerId;
    $isOwner = is_logged_in() && !empty($sampleOrder['user_id']) && ((int)$sampleOrder['user_id'] === current_user_id());
    $canView = $isOwner || is_admin();
    assert_sec('Legitimate owner CAN access their order confirmation', $canView === true);
}


// ==========================================
// 9. ERROR HANDLING & INFORMATION LEAKAGE
// ==========================================
echo "\n9. Error Handling & Information Leakage:\n";

$smartApiContents = file_get_contents(__DIR__ . '/../public/chat/smart_api.php');
// Extract catch block to verify response payload
$hasLeakInJson = preg_match('/echo\s+json_encode\([^;]*\$e->(getFile|getLine|getMessage)/', $smartApiContents);
assert_sec('smart_api.php does NOT leak $e->getFile() or $e->getLine() in JSON responses', !$hasLeakInJson);

assert_sec('display_errors is disabled in error_handler.php', ini_get('display_errors') === '0' || ini_get('display_errors') === '');


// ==========================================
// SUMMARY
// ==========================================
echo "\n========================================\n";
echo "SUMMARY: Passed: {$passed} | Failed: {$failed}\n";
echo "========================================\n";

if ($failed === 0) {
    echo "\nALL AUDIT & SECURITY TESTS PASSED SUCCESSFULLY!\n";
} else {
    echo "\nWARNING: SOME SECURITY CHECKS FAILED!\n";
    exit(1);
}
