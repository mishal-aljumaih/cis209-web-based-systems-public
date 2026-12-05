<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Description: Login Page handling user authentication.
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';

$redirectTo = trim($_GET['redirect'] ?? $_POST['redirect'] ?? '');
$isSafeRedirect = $redirectTo !== '' && preg_match('#^[a-zA-Z0-9_/\-\.\?=&]+$#', $redirectTo) && strpos($redirectTo, '..') === false;
$cleanRedirectPath = '';
if ($isSafeRedirect) {
    $cleanRedirectPath = ltrim($redirectTo, '/');
    if (strpos($cleanRedirectPath, 'public/') === 0) {
        $cleanRedirectPath = substr($cleanRedirectPath, 7);
    }
}

// Redirect to profile (or requested page) if already logged in
if (is_logged_in()) {
    if ($isSafeRedirect) {
        header('Location: ' . PUBLIC_URL . $cleanRedirectPath);
    } elseif (is_staff()) {
        header('Location: ' . ADMIN_URL);
    } else {
        header('Location: ' . PUBLIC_URL . 'profile/');
    }
    exit;
}

$pageTitle = 'تسجيل الدخول — ' . SITE_NAME_AR;
$errorMsg = '';
$successMsg = '';

if ($flashErr = get_flash('error')) {
    $errorMsg = implode(' ', $flashErr);
}
if ($flashSucc = get_flash('success')) {
    $successMsg = implode(' ', $flashSucc);
}

// Check for redirect message (e.g., from registration)
if (isset($_GET['registered']) && $_GET['registered'] === 'true') {
    $successMsg = 'تم إنشاء الحساب بنجاح. يمكنك الآن تسجيل الدخول.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $errorMsg = 'انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.';
    } else {
        $loginInput = trim($_POST['username_or_email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($loginInput) || empty($password)) {
            $errorMsg = 'يرجى إدخال اسم المستخدم/البريد الإلكتروني وكلمة المرور.';
        } else {
            // Check brute-force login rate limiting
            $lockoutRemaining = check_login_rate_limit($loginInput);
            if ($lockoutRemaining !== null) {
                record_endpoint_rate_limit('public_login_throttled');
                $minutes = ceil($lockoutRemaining / 60);
                $errorMsg = sprintf('تم تجاوز الحد المسموح لمحاولات تسجيل الدخول. يرجى الانتظار %d دقيقة قبل المحاولة مجدداً.', $minutes);
            } else {
                try {
                    $pdo = Database::getConnection();
                    
                    // Fetch user by username or email
                    $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE username = :input1 OR email = :input2 LIMIT 1");
                    $stmt->execute(['input1' => $loginInput, 'input2' => $loginInput]);
                    $user = $stmt->fetch();

                    if ($user && password_verify($password, $user['password_hash'])) {
                        // Clear login attempts on success
                        clear_login_attempts($loginInput);

                        // Check if password rehash is required (upgrade to Argon2id if available)
                        $targetAlgo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
                        if (password_needs_rehash($user['password_hash'], $targetAlgo)) {
                            $newHash = hash_password($password);
                            $upd = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                            $upd->execute([$newHash, $user['id']]);
                        }

                        // Login successful
                        login_user($user); // regenerates session id + CSRF token
                        record_endpoint_rate_limit('public_login_ok');

                        // Redirect based on requested return path or role
                        if ($isSafeRedirect) {
                            header('Location: ' . PUBLIC_URL . $cleanRedirectPath);
                        } elseif (in_array($user['role'], ['admin', 'therapist', 'support', 'receptionist'], true)) {
                            header('Location: ' . ADMIN_URL);
                        } else {
                            header('Location: ' . PUBLIC_URL . 'profile/');
                        }
                        exit;
                    } else {
                        record_failed_login($loginInput);
                        record_endpoint_rate_limit('public_login_failed');
                        $errorMsg = 'بيانات الدخول غير صحيحة.';
                    }
                } catch (PDOException $e) {
                    error_log("Login error: " . $e->getMessage());
                    $errorMsg = 'حدث خطأ في النظام. يرجى المحاولة لاحقاً.';
                }
            }
        }
    }
}

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<div class="section section--alt" style="min-height: 80vh; display: flex; align-items: center;">
    <div class="container" style="max-width: 500px; margin: 0 auto;">
        <div class="card reveal fade-in-up" style="background: var(--clr-white); border-radius: var(--radius-lg); padding: var(--space-2xl); box-shadow: var(--shadow-md);">
            
            <div class="text-center" style="margin-bottom: var(--space-xl);">
                <div style="width: 56px; height: 56px; background: linear-gradient(135deg, var(--clr-primary), var(--clr-secondary)); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; color: var(--clr-white); margin: 0 auto var(--space-md);">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </div>
                <h1 style="font-size: var(--fs-2xl); color: var(--clr-primary); margin-bottom: var(--space-xs);"><?= __('تسجيل الدخول', 'Login') ?></h1>
                <p style="color: var(--clr-text-light); font-size: var(--fs-sm);"><?= __('مرحباً بك مجدداً في مركز ركيزة', 'Welcome back to Rakeeza Center') ?></p>
            </div>

            <?php if (!empty($errorMsg)): ?>
                <div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); color: var(--clr-danger); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg); font-size: var(--fs-sm);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-left: 8px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <?= e($errorMsg) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($successMsg)): ?>
                <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); color: var(--clr-success); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg); font-size: var(--fs-sm);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-left: 8px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <?= e($successMsg) ?>
                </div>
            <?php endif; ?>

            <form action="login" method="POST" novalidate>
                <?= csrf_field() ?>
                <?php if ($isSafeRedirect): ?>
                    <input type="hidden" name="redirect" value="<?= e($redirectTo) ?>">
                <?php endif; ?>
                
                <div style="margin-bottom: var(--space-md);">
                    <label for="username_or_email" style="display: block; font-size: var(--fs-sm); font-weight: var(--fw-medium); margin-bottom: var(--space-xs);"><?= __('اسم المستخدم أو البريد الإلكتروني', 'Username or Email') ?></label>
                    <div style="position: relative;">
                        <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: var(--clr-text-light);">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        </span>
                        <input type="text" id="username_or_email" name="username_or_email" class="form-control" required dir="ltr"
                               style="width: 100%; padding: var(--space-sm) var(--space-sm) var(--space-sm) 40px; border: 1px solid var(--clr-border); border-radius: var(--radius-md); min-height: 48px; text-align: left;"
                               value="<?= isset($_POST['username_or_email']) ? e($_POST['username_or_email']) : '' ?>">
                    </div>
                </div>

                <div style="margin-bottom: var(--space-lg);">
                    <label for="password" style="display: flex; justify-content: space-between; font-size: var(--fs-sm); font-weight: var(--fw-medium); margin-bottom: var(--space-xs);">
                        <span><?= __('كلمة المرور', 'Password') ?></span>
                        <a href="#" style="color: var(--clr-accent); font-size: var(--fs-xs);"><?= __('نسيت كلمة المرور؟', 'Forgot Password?') ?></a>
                    </label>
                    <div style="position: relative;">
                        <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: var(--clr-text-light);">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input type="password" id="password" name="password" class="form-control" required dir="ltr"
                               style="width: 100%; padding: var(--space-sm) var(--space-sm) var(--space-sm) 40px; border: 1px solid var(--clr-border); border-radius: var(--radius-md); min-height: 48px; text-align: left;">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; font-size: var(--fs-md);">
                    <?= __('تسجيل الدخول', 'Login') ?>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 8px;"><line x1="15" y1="12" x2="3" y2="12"/><polyline points="10 7 15 12 10 17"/><line x1="21" y1="3" x2="21" y2="21"/></svg>
                </button>
            </form>

            <div class="text-center" style="margin-top: var(--space-lg); font-size: var(--fs-sm); color: var(--clr-text-light);">
                <?= __('ليس لديك حساب؟', "Don't have an account?") ?> <a href="register<?= $isSafeRedirect ? '?redirect=' . urlencode($redirectTo) : '' ?>" style="color: var(--clr-primary); font-weight: var(--fw-semibold);"><?= __('إنشاء حساب جديد', 'Create a new account') ?></a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>

