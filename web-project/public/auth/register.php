<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Description: Patient Registration Page with server-side & real-time field validation.
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/services/auth_validation.php';

$redirectTo = trim($_GET['redirect'] ?? $_POST['redirect'] ?? '');
$isSafeRedirect = $redirectTo !== '' && preg_match('#^[a-zA-Z0-9_/\-\.\?=&]+$#', $redirectTo) && strpos($redirectTo, '..') === false;

// Redirect if already logged in
if (is_logged_in()) {
    header('Location: ' . PUBLIC_URL . ($isSafeRedirect ? ltrim($redirectTo, '/') : 'profile/'));
    exit;
}

$pageTitle = __('إنشاء حساب جديد', 'Create New Account') . ' — ' . SITE_NAME_AR;
$errorMsg = '';
$fieldErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.');
    } else {
        $regThrottle = check_endpoint_rate_limit('public_register', 5, 900);
        if ($regThrottle !== null) {
            record_endpoint_rate_limit('public_register_throttled');
            $errorMsg = sprintf(__('تم إرسال عدة محاولات تسجيل مؤخراً. يرجى الانتظار %d دقيقة.', 'Too many registration attempts recently. Please wait %d minutes.'), (int) ceil($regThrottle / 60));
        } else {
            $validation  = validate_registration_fields($_POST);
            $fieldErrors = $validation['errors'];
            $normalizedPhone = $validation['normalized_phone'];

            $username   = trim((string)($_POST['username'] ?? ''));
            $email      = trim((string)($_POST['email'] ?? ''));
            $password   = (string)($_POST['password'] ?? '');
            $fullNameAr = trim((string)($_POST['full_name_ar'] ?? ''));
            $fullNameEn = trim((string)($_POST['full_name_en'] ?? ''));
            $gender     = (string)($_POST['gender'] ?? '');

            if (!empty($fieldErrors)) {
                $errorMsg = __('يرجى تصحيح الحقول المحددة أدناه.', 'Please fix the highlighted fields below.');
            } else {
                try {
                    $pdo = Database::getConnection();
                    $dups = check_duplicate_registration($pdo, $username, $email);

                    if ($dups['username']) {
                        $fieldErrors['username'] = __('اسم المستخدم مسجل مسبقاً.', 'This username is already taken.');
                    }
                    if ($dups['email']) {
                        $fieldErrors['email'] = __('هذا البريد الإلكتروني (أو اسم مستعار مرتبط به) مسجل مسبقاً.', 'This email address (or an alias of it) is already registered.');
                    }

                    if (!empty($fieldErrors)) {
                        $errorMsg = __('يرجى تصحيح الحقول المحددة أدناه.', 'Please fix the highlighted fields below.');
                    } else {
                        $pdo->beginTransaction();

                        $hashedPassword = hash_password($password);
                        $stmtUser = $pdo->prepare("INSERT INTO users (username, email, password_hash, role, phone) VALUES (:username, :email, :pass, 'patient', :phone)");
                        $stmtUser->execute([
                            'username' => $username,
                            'email'    => $email,
                            'pass'     => $hashedPassword,
                            'phone'    => $normalizedPhone,
                        ]);
                        $userId = $pdo->lastInsertId();

                        $stmtProfile = $pdo->prepare("INSERT INTO patient_profiles (user_id, full_name_ar, full_name_en, gender) VALUES (:user_id, :name_ar, :name_en, :gender)");
                        $stmtProfile->execute([
                            'user_id' => $userId,
                            'name_ar' => $fullNameAr,
                            'name_en' => $fullNameEn,
                            'gender'  => $gender,
                        ]);

                        $pdo->commit();
                        record_endpoint_rate_limit('public_register');

                        header('Location: login?registered=true' . ($isSafeRedirect ? '&redirect=' . urlencode($redirectTo) : ''));
                        exit;
                    }
                } catch (PDOException $e) {
                    if (isset($pdo) && $pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log("Registration error: " . $e->getMessage());
                    $errorMsg = __('حدث خطأ أثناء إنشاء الحساب. يرجى المحاولة لاحقاً.', 'An error occurred while creating your account. Please try again later.');
                }
            }
        }
    }
}

require_once __DIR__ . '/../../includes/layout/header.php';

$fieldClass = static function (string $name) use ($fieldErrors): string {
    return 'form-control' . (isset($fieldErrors[$name]) ? ' is-invalid' : '');
};
?>

<style nonce="<?= csp_nonce() ?>">
.reg-field-wrap .form-control.is-invalid {
    border-color: var(--clr-danger, #ef4444) !important;
    box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.12);
}
.reg-field-wrap .form-control.is-valid {
    border-color: var(--clr-success, #10b981) !important;
}
.field-error {
    color: var(--clr-danger, #ef4444);
    font-size: 0.8rem;
    margin-top: 6px;
    min-height: 1.1em;
    display: block;
}
.field-hint {
    color: var(--clr-text-muted);
    font-size: 0.78rem;
    margin-top: 4px;
    display: block;
}
</style>

<div class="section section--alt" style="padding-block: var(--space-3xl);">
    <div class="container" style="max-width: 800px; margin: 0 auto;">
        <div class="card reveal fade-in-up" style="background: var(--clr-white); border-radius: var(--radius-lg); padding: var(--space-2xl); box-shadow: var(--shadow-md);">

            <div class="text-center" style="margin-bottom: var(--space-xl);">
                <h1 style="font-size: var(--fs-2xl); color: var(--clr-primary); margin-bottom: var(--space-xs);"><?= __('إنشاء حساب جديد', 'Create New Account') ?></h1>
                <p style="color: var(--clr-text-light); font-size: var(--fs-sm);"><?= __('انضم إلى مركز ركيزة للوصول إلى خدمات التأهيل والمواعيد', 'Join Rakeeza Center to access rehab services and appointments') ?></p>
            </div>

            <?php if (!empty($errorMsg)): ?>
                <div class="alert alert-danger" role="alert" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); color: var(--clr-danger); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg); font-size: var(--fs-sm);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-inline-end: 8px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <?= e($errorMsg) ?>
                </div>
            <?php endif; ?>

            <form id="registerForm" action="register" method="POST" novalidate>
                <?= csrf_field() ?>
                <?php if ($isSafeRedirect): ?>
                    <input type="hidden" name="redirect" value="<?= e($redirectTo) ?>">
                <?php endif; ?>

                <!-- Personal Information -->
                <h3 style="font-size: var(--fs-lg); color: var(--clr-dark); margin-bottom: var(--space-md); border-bottom: 1px solid var(--clr-border); padding-bottom: var(--space-xs);"><?= __('المعلومات الشخصية', 'Personal Information') ?></h3>

                <div class="grid-2" style="gap: var(--space-md); margin-bottom: var(--space-md);">
                    <div class="reg-field-wrap">
                        <label for="full_name_ar" style="display: block; font-size: var(--fs-sm); font-weight: var(--fw-medium); margin-bottom: var(--space-xs);"><?= __('الاسم الكامل (بالعربية) *', 'Full Name (Arabic) *') ?></label>
                        <input type="text" id="full_name_ar" name="full_name_ar" class="<?= $fieldClass('full_name_ar') ?>" dir="rtl" required
                               aria-describedby="err_full_name_ar"
                               style="width: 100%; padding: var(--space-sm); border: 1px solid var(--clr-border); border-radius: var(--radius-md); min-height: 48px;"
                               value="<?= isset($_POST['full_name_ar']) ? e($_POST['full_name_ar']) : '' ?>">
                        <span class="field-error" id="err_full_name_ar" role="alert"><?= e($fieldErrors['full_name_ar'] ?? '') ?></span>
                    </div>
                    <div class="reg-field-wrap">
                        <label for="full_name_en" style="display: block; font-size: var(--fs-sm); font-weight: var(--fw-medium); margin-bottom: var(--space-xs);"><?= __('الاسم الكامل (بالإنجليزية)', 'Full Name (English)') ?></label>
                        <input type="text" id="full_name_en" name="full_name_en" class="<?= $fieldClass('full_name_en') ?>" dir="ltr"
                               aria-describedby="err_full_name_en"
                               style="width: 100%; padding: var(--space-sm); border: 1px solid var(--clr-border); border-radius: var(--radius-md); min-height: 48px; text-align: left;"
                               value="<?= isset($_POST['full_name_en']) ? e($_POST['full_name_en']) : '' ?>">
                        <span class="field-error" id="err_full_name_en" role="alert"><?= e($fieldErrors['full_name_en'] ?? '') ?></span>
                    </div>
                </div>

                <div class="grid-2" style="gap: var(--space-md); margin-bottom: var(--space-xl);">
                    <div class="reg-field-wrap">
                        <label for="gender" style="display: block; font-size: var(--fs-sm); font-weight: var(--fw-medium); margin-bottom: var(--space-xs);"><?= __('الجنس *', 'Gender *') ?></label>
                        <select id="gender" name="gender" class="<?= $fieldClass('gender') ?>" required aria-describedby="err_gender"
                                style="width: 100%; padding: var(--space-sm); border: 1px solid var(--clr-border); border-radius: var(--radius-md); min-height: 48px; cursor: pointer;">
                            <option value=""><?= __('اختر...', 'Select...') ?></option>
                            <option value="male" <?= (isset($_POST['gender']) && $_POST['gender'] === 'male') ? 'selected' : '' ?>><?= __('ذكر', 'Male') ?></option>
                            <option value="female" <?= (isset($_POST['gender']) && $_POST['gender'] === 'female') ? 'selected' : '' ?>><?= __('أنثى', 'Female') ?></option>
                        </select>
                        <span class="field-error" id="err_gender" role="alert"><?= e($fieldErrors['gender'] ?? '') ?></span>
                    </div>
                    <div class="reg-field-wrap">
                        <label for="phone" style="display: block; font-size: var(--fs-sm); font-weight: var(--fw-medium); margin-bottom: var(--space-xs);"><?= __('رقم الجوال *', 'Phone Number *') ?></label>
                        <input type="tel" id="phone" name="phone" class="<?= $fieldClass('phone') ?>" dir="ltr" required placeholder="05XXXXXXXX"
                               aria-describedby="err_phone"
                               style="width: 100%; padding: var(--space-sm); border: 1px solid var(--clr-border); border-radius: var(--radius-md); min-height: 48px; text-align: left;"
                               value="<?= isset($_POST['phone']) ? e($_POST['phone']) : '' ?>">
                        <span class="field-error" id="err_phone" role="alert"><?= e($fieldErrors['phone'] ?? '') ?></span>
                    </div>
                </div>

                <!-- Account Information -->
                <h3 style="font-size: var(--fs-lg); color: var(--clr-dark); margin-bottom: var(--space-md); border-bottom: 1px solid var(--clr-border); padding-bottom: var(--space-xs);"><?= __('معلومات الحساب', 'Account Information') ?></h3>

                <div class="grid-2" style="gap: var(--space-md); margin-bottom: var(--space-md);">
                    <div class="reg-field-wrap">
                        <label for="username" style="display: block; font-size: var(--fs-sm); font-weight: var(--fw-medium); margin-bottom: var(--space-xs);"><?= __('اسم المستخدم *', 'Username *') ?></label>
                        <input type="text" id="username" name="username" class="<?= $fieldClass('username') ?>" dir="ltr" required
                               aria-describedby="err_username"
                               style="width: 100%; padding: var(--space-sm); border: 1px solid var(--clr-border); border-radius: var(--radius-md); min-height: 48px; text-align: left;"
                               value="<?= isset($_POST['username']) ? e($_POST['username']) : '' ?>">
                        <span class="field-error" id="err_username" role="alert"><?= e($fieldErrors['username'] ?? '') ?></span>
                    </div>
                    <div class="reg-field-wrap">
                        <label for="email" style="display: block; font-size: var(--fs-sm); font-weight: var(--fw-medium); margin-bottom: var(--space-xs);"><?= __('البريد الإلكتروني *', 'Email Address *') ?></label>
                        <input type="email" id="email" name="email" class="<?= $fieldClass('email') ?>" dir="ltr" required
                               aria-describedby="err_email"
                               style="width: 100%; padding: var(--space-sm); border: 1px solid var(--clr-border); border-radius: var(--radius-md); min-height: 48px; text-align: left;"
                               value="<?= isset($_POST['email']) ? e($_POST['email']) : '' ?>">
                        <span class="field-error" id="err_email" role="alert"><?= e($fieldErrors['email'] ?? '') ?></span>
                    </div>
                </div>

                <div class="grid-2" style="gap: var(--space-md); margin-bottom: var(--space-xl);">
                    <div class="reg-field-wrap">
                        <label for="password" style="display: block; font-size: var(--fs-sm); font-weight: var(--fw-medium); margin-bottom: var(--space-xs);"><?= __('كلمة المرور *', 'Password *') ?></label>
                        <input type="password" id="password" name="password" class="<?= $fieldClass('password') ?>" dir="ltr" required
                               aria-describedby="hint_password err_password"
                               style="width: 100%; padding: var(--space-sm); border: 1px solid var(--clr-border); border-radius: var(--radius-md); min-height: 48px; text-align: left;">
                        <span class="field-hint" id="hint_password"><?= __('8 أحرف على الأقل مع حرف ورقم ورمز خاص (مثل !@#$)', 'At least 8 characters with a letter, number & special symbol') ?></span>
                        <span class="field-error" id="err_password" role="alert"><?= e($fieldErrors['password'] ?? '') ?></span>
                    </div>
                    <div class="reg-field-wrap">
                        <label for="confirm_password" style="display: block; font-size: var(--fs-sm); font-weight: var(--fw-medium); margin-bottom: var(--space-xs);"><?= __('تأكيد كلمة المرور *', 'Confirm Password *') ?></label>
                        <input type="password" id="confirm_password" name="confirm_password" class="<?= $fieldClass('confirm_password') ?>" dir="ltr" required
                               aria-describedby="err_confirm_password"
                               style="width: 100%; padding: var(--space-sm); border: 1px solid var(--clr-border); border-radius: var(--radius-md); min-height: 48px; text-align: left;">
                        <span class="field-error" id="err_confirm_password" role="alert"><?= e($fieldErrors['confirm_password'] ?? '') ?></span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; font-size: var(--fs-md); margin-top: var(--space-md);">
                    <?= __('إنشاء الحساب', 'Create Account') ?>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-inline-start: 8px;"><path d="M16 21v-2a4 4 0 0 0-4-4H5c-1.1 0-2 .9-2 2v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                </button>
            </form>

            <div class="text-center" style="margin-top: var(--space-lg); font-size: var(--fs-sm); color: var(--clr-text-light);">
                <?= __('لديك حساب بالفعل؟', 'Already have an account?') ?> <a href="login<?= $isSafeRedirect ? '?redirect=' . urlencode($redirectTo) : '' ?>" style="color: var(--clr-primary); font-weight: var(--fw-semibold);"><?= __('تسجيل الدخول', 'Login') ?></a>
            </div>
        </div>
    </div>
</div>

<script nonce="<?= csp_nonce() ?>">
(function () {
    const form = document.getElementById('registerForm');
    if (!form) return;

    const isAr = document.documentElement.lang === 'ar';
    const msg = (ar, en) => isAr ? ar : en;

    const validators = {
        full_name_ar(val) {
            const v = val.trim();
            if (!v) return msg('الاسم الكامل بالعربية مطلوب.', 'Full name in Arabic is required.');
            if (!/^[\u0600-\u06FF\s]{2,100}$/.test(v)) {
                return msg('يجب أن يحتوي الاسم العربي على أحرف عربية ومسافات فقط.', 'Arabic name must contain Arabic letters and spaces only.');
            }
            return '';
        },
        full_name_en(val) {
            const v = val.trim();
            if (v && !/^[A-Za-z\s]{2,100}$/.test(v)) {
                return msg('يجب أن يحتوي الاسم الإنجليزي على أحرف إنجليزية ومسافات فقط.', 'English name must contain English letters and spaces only.');
            }
            return '';
        },
        gender(val) {
            if (val !== 'male' && val !== 'female') {
                return msg('يرجى اختيار الجنس.', 'Please select a valid gender.');
            }
            return '';
        },
        phone(val) {
            const clean = val.replace(/[\s\-()]+/g, '').trim();
            if (!clean) return msg('رقم الجوال مطلوب.', 'Phone number is required.');
            if (!/^(?:\+?966|0)?5[0-9]{8}$/.test(clean)) {
                return msg('يرجى إدخال رقم جوال سعودي صحيح (مثال: 05XXXXXXXX).', 'Please enter a valid Saudi mobile number (e.g. 05XXXXXXXX).');
            }
            return '';
        },
        username(val) {
            const v = val.trim();
            if (!v) return msg('اسم المستخدم مطلوب.', 'Username is required.');
            if (!/^[A-Za-z0-9_.-]{3,30}$/.test(v)) {
                return msg('اسم المستخدم يجب أن يكون 3-30 حرفاً (أحرف إنجليزية، أرقام، _ . -).', 'Username must be 3-30 characters (letters, numbers, _, ., - only).');
            }
            return '';
        },
        email(val) {
            const v = val.trim();
            if (!v) return msg('البريد الإلكتروني مطلوب.', 'Email address is required.');
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) {
                return msg('صيغة البريد الإلكتروني غير صحيحة.', 'Invalid email address format.');
            }
            return '';
        },
        password(val) {
            if (!val) return msg('كلمة المرور مطلوبة.', 'Password is required.');
            if (val.length < 8 || !/[A-Za-z]/.test(val) || !/[0-9]/.test(val) || !/[^A-Za-z0-9\s]/.test(val)) {
                return msg('8 أحرف على الأقل مع حرف ورقم ورمز خاص.', 'At least 8 characters with a letter, number, and special character.');
            }
            return '';
        },
        confirm_password(val) {
            const pw = form.elements['password'].value;
            if (!val) return msg('يرجى تأكيد كلمة المرور.', 'Please confirm your password.');
            if (val !== pw) return msg('كلمتا المرور غير متطابقتين.', 'Passwords do not match.');
            return '';
        }
    };

    function validateField(name) {
        const el = form.elements[name];
        const errEl = document.getElementById('err_' + name);
        if (!el || !validators[name]) return true;
        const err = validators[name](el.value);
        if (errEl) errEl.textContent = err;
        el.classList.toggle('is-invalid', err !== '');
        el.classList.toggle('is-valid', err === '' && el.value.trim() !== '');
        return err === '';
    }

    Object.keys(validators).forEach((name) => {
        const el = form.elements[name];
        if (!el) return;
        const evt = el.tagName === 'SELECT' ? 'change' : 'blur';
        el.addEventListener(evt, () => {
            el.dataset.touched = '1';
            validateField(name);
            if (name === 'password' && form.elements['confirm_password'].value !== '') {
                validateField('confirm_password');
            }
        });
        el.addEventListener('input', () => {
            if (el.dataset.touched === '1' || el.classList.contains('is-invalid')) {
                validateField(name);
            }
            if (name === 'password' && form.elements['confirm_password'].value !== '') {
                validateField('confirm_password');
            }
        });
    });

    form.addEventListener('submit', (e) => {
        let firstInvalid = null;
        Object.keys(validators).forEach((name) => {
            const el = form.elements[name];
            if (el) el.dataset.touched = '1';
            if (!validateField(name) && !firstInvalid) {
                firstInvalid = el;
            }
        });
        if (firstInvalid) {
            e.preventDefault();
            firstInvalid.focus();
        }
    });
})();
</script>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>
