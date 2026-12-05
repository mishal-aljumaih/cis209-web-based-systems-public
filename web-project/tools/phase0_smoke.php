<?php
/**
 * CLI smoke test for the Phase 0 foundation (bootstrap, config, DB, language, CSRF, roles).
 * Usage: php tools/phase0_smoke.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

ob_start(); // keep CLI output from tripping session_start() "headers already sent"
$_SERVER['REQUEST_URI'] = '/public/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
require __DIR__ . '/../includes/bootstrap.php';
ob_end_clean();

$fail = 0;
function check(string $name, bool $ok): void
{
    global $fail;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$ok) { $fail++; }
}

// Config & secrets
check('secret() reads db_name', secret('db_name') !== null);
check('DB constants defined', defined('DB_HOST') && defined('DB_NAME'));

// Database
try {
    $tables = db()->query('SHOW TABLES')->rowCount();
    check("DB connects ({$tables} tables, expected >= 16)", $tables >= 16);
} catch (Throwable $e) {
    check('DB connects: ' . $e->getMessage(), false);
}

// Language
check('default language is ar', CURRENT_LANG === 'ar' && is_rtl() && lang_dir() === 'rtl');
check('t() returns Arabic', t('nav.home') === 'الرئيسية');
check('t() unknown key returns key', t('no.such.key') === 'no.such.key');
check('lang parity (ar/en same keys)', array_keys(lang_load('ar')) === array_keys(lang_load('en')));
check('lang_clean_url strips lang', (function () {
    $_GET = ['lang' => 'en', 'page' => '2'];
    $_SERVER['REQUEST_URI'] = '/public/store/index.php?lang=en&page=2';
    return lang_clean_url() === '/public/store/index.php?page=2';
})());
check('lang_clean_url blocks open redirect', (function () {
    $_GET = [];
    $_SERVER['REQUEST_URI'] = '//evil.com/x';
    return strpos(lang_clean_url(), '//') !== 0;
})());

// Escaping
check('e() escapes HTML', e('<script>"x"</script>') === '&lt;script&gt;&quot;x&quot;&lt;/script&gt;');

// CSRF
$tok = csrf_token();
check('csrf_verify accepts the session token', csrf_verify($tok));
check('csrf_verify rejects wrong token', !csrf_verify('abc'));
check('csrf_verify rejects empty/array', !csrf_verify('') && !csrf_verify(['x']));

// Auth & roles (simulated session)
$_SESSION = [];
check('guest: not logged in, no role', !is_logged_in() && current_user_id() === null && !has_role('admin'));
$_SESSION = ['user_id' => '7', 'username' => 'p', 'user_role' => 'patient'];
check('patient: id from session is int', current_user_id() === 7);
check('patient: not admin', !is_admin() && has_role(['patient', 'therapist']));
$_SESSION['user_role'] = 'admin';
check('admin: is_admin', is_admin() && has_role('admin'));

echo PHP_EOL, $fail === 0 ? 'ALL PASSED' : "{$fail} FAILED", PHP_EOL;
exit($fail === 0 ? 0 : 1);
