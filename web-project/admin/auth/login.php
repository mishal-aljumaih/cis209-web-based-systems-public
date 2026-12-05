<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Description: Admin Login Page.
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/permissions.php';

// Redirect to staff dashboard if already logged in with a staff role
if (is_staff()) {
    header('Location: ' . ADMIN_URL);
    exit;
}

$pageTitle = __('تسجيل دخول الإدارة', 'Admin Login') . ' — ' . (defined('SITE_NAME_AR') ? SITE_NAME_AR : __('ركيزة للعلاج الطبيعي', 'Rakeeza Physio & Rehab'));
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.');
    } else {
        $loginInput = trim($_POST['username_or_email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($loginInput) || empty($password)) {
            $errorMsg = __('يرجى إدخال اسم المستخدم/البريد الإلكتروني وكلمة المرور.', 'Please enter your username/email and password.');
        } else {
            // Check brute-force login rate limiting
            $lockoutRemaining = check_login_rate_limit($loginInput);
            if ($lockoutRemaining !== null) {
                record_endpoint_rate_limit('admin_login_throttled');
                $minutes = ceil($lockoutRemaining / 60);
                $errorMsg = sprintf(__('تم تجاوز الحد المسموح لمحاولات تسجيل الدخول. يرجى الانتظار %d دقيقة قبل المحاولة مجدداً.', 'Too many failed login attempts. Please wait %d minutes before trying again.'), $minutes);
            } else {
                try {
                    $pdo = Database::getConnection();
                    
                    // Fetch user by username or email
                    // FIX: use two different parameter names because PDO::ATTR_EMULATE_PREPARES is false
                    $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE username = :input1 OR email = :input2 LIMIT 1");
                    $stmt->execute(['input1' => $loginInput, 'input2' => $loginInput]);
                    $user = $stmt->fetch();

                    if ($user && password_verify($password, $user['password_hash'])) {
                        if (in_array($user['role'], STAFF_ROLES, true)) {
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
                            log_admin_action('auth', 'staff_login', 'users', (int)$user['id'], ['role' => $user['role']]);
                            
                            header('Location: ' . ADMIN_URL);
                            exit;
                        } else {
                            record_failed_login($loginInput);
                            record_endpoint_rate_limit('admin_login_failed');
                            log_admin_action('auth', 'failed_login', 'login_attempts', null, ['portal' => 'admin', 'input' => $loginInput]);
                            $errorMsg = __('بيانات الدخول غير صحيحة.', 'Incorrect login credentials.');
                        }
                    } else {
                        record_failed_login($loginInput);
                        record_endpoint_rate_limit('admin_login_failed');
                        log_admin_action('auth', 'failed_login', 'login_attempts', null, ['portal' => 'admin', 'input' => $loginInput]);
                        $errorMsg = __('بيانات الدخول غير صحيحة.', 'Incorrect login credentials.');
                    }
                } catch (PDOException $e) {
                    error_log("Admin Login error: " . $e->getMessage());
                    $errorMsg = __('حدث خطأ في النظام. يرجى المحاولة لاحقاً.', 'A system error occurred. Please try again later.');
                }
            }
        }
    }
}

require_once dirname(__DIR__, 2) . '/includes/layout/header.php';
?>

<div class="section section--alt" style="min-height: 80vh; display: flex; align-items: center;">
    <div class="container" style="max-width: 500px; margin: 0 auto;">
        <div class="card reveal fade-in-up" style="background: var(--clr-white); border-radius: var(--radius-lg); padding: var(--space-2xl); box-shadow: var(--shadow-md);">
            
            <div class="text-center" style="margin-bottom: var(--space-xl);">
                <div style="width: 56px; height: 56px; background: linear-gradient(135deg, var(--clr-primary), var(--clr-secondary)); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; color: var(--clr-white); margin: 0 auto var(--space-md);">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <h1 style="font-size: var(--fs-2xl); color: var(--clr-primary); margin-bottom: var(--space-xs);"><?= __('بوابة الإدارة والطاقم', 'Staff & Admin Portal') ?></h1>
                <p style="color: var(--clr-text-light); font-size: var(--fs-sm);"><?= __('سجّل الدخول بحساب الإدارة أو الأخصائي أو الدعم أو الاستقبال', 'Sign in with your Admin, Therapist, Support, or Reception account') ?></p>
            </div>

            <?php if (!empty($errorMsg)): ?>
                <div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); color: var(--clr-danger); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg); font-size: var(--fs-sm);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-left: 8px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <?= e($errorMsg) ?>
                </div>
            <?php endif; ?>

            <form action="login" method="POST" novalidate>
                <?= csrf_field() ?>
                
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
                    <label for="password" style="display: block; font-size: var(--fs-sm); font-weight: var(--fw-medium); margin-bottom: var(--space-xs);"><?= __('كلمة المرور', 'Password') ?></label>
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
            
            <div class="text-center" style="margin-top: var(--space-lg); font-size: var(--fs-sm);">
                <a href="<?= PUBLIC_URL ?>" style="color: var(--clr-primary); font-weight: var(--fw-semibold); text-decoration: none;">
                    &larr; <?= __('العودة إلى الموقع الرئيسي', 'Back to Main Site') ?>
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/layout/footer.php'; ?>
