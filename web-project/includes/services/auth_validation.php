<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Business Logic / Services
 * Description: Server-side registration validation & provider-aware email normalization.
 */

if (defined('AUTH_VALIDATION_LOADED')) {
    return;
}
define('AUTH_VALIDATION_LOADED', true);

/**
 * Normalize an email address for duplicate-account detection using provider-specific rules.
 * - Gmail / Googlemail: strips dots and +aliases in local part, maps googlemail.com -> gmail.com.
 * - Outlook / Hotmail / Live / MSN: strips +aliases in local part, preserves dots.
 * - Other providers: lowercases only (preserves dots and +aliases).
 */
function normalize_email_for_uniqueness(string $email): string
{
    $email = strtolower(trim($email));
    $atPos = strrpos($email, '@');
    if ($atPos === false) {
        return $email;
    }

    $local  = substr($email, 0, $atPos);
    $domain = substr($email, $atPos + 1);

    if ($domain === 'googlemail.com') {
        $domain = 'gmail.com';
    }

    if ($domain === 'gmail.com') {
        $plusPos = strpos($local, '+');
        if ($plusPos !== false) {
            $local = substr($local, 0, $plusPos);
        }
        $local = str_replace('.', '', $local);
    } elseif (in_array($domain, ['outlook.com', 'hotmail.com', 'live.com', 'msn.com'], true)) {
        $plusPos = strpos($local, '+');
        if ($plusPos !== false) {
            $local = substr($local, 0, $plusPos);
        }
    }

    return $local . '@' . $domain;
}

/**
 * Normalize a Saudi mobile number (05XXXXXXXX, +9665XXXXXXXX, 9665XXXXXXXX) to 05XXXXXXXX.
 * Returns null if the phone number does not match Saudi mobile format.
 */
function normalize_saudi_phone(string $phone): ?string
{
    $clean = preg_replace('/[\s\-()]+/', '', trim($phone));
    if (preg_match('/^(?:\+?966|0)?(5[0-9]{8})$/', $clean, $m)) {
        return '0' . $m[1];
    }
    return null;
}

/**
 * Validate all registration fields on the server side.
 *
 * @return array{errors: array<string, string>, normalized_phone: ?string}
 */
function validate_registration_fields(array $input): array
{
    $errors = [];

    $fullNameAr      = trim((string)($input['full_name_ar'] ?? ''));
    $fullNameEn      = trim((string)($input['full_name_en'] ?? ''));
    $gender          = (string)($input['gender'] ?? '');
    $phone           = trim((string)($input['phone'] ?? ''));
    $username        = trim((string)($input['username'] ?? ''));
    $email           = trim((string)($input['email'] ?? ''));
    $password        = (string)($input['password'] ?? '');
    $confirmPassword = (string)($input['confirm_password'] ?? '');

    if ($fullNameAr === '') {
        $errors['full_name_ar'] = __('الاسم الكامل بالعربية مطلوب.', 'Full name in Arabic is required.');
    } elseif (!preg_match('/^[\p{Arabic}\s]{2,100}$/u', $fullNameAr)) {
        $errors['full_name_ar'] = __('يجب أن يحتوي الاسم العربي على أحرف عربية ومسافات فقط (حرفين على الأقل).', 'Arabic name must contain Arabic letters and spaces only (min 2 chars).');
    }

    if ($fullNameEn !== '' && !preg_match('/^[A-Za-z\s]{2,100}$/', $fullNameEn)) {
        $errors['full_name_en'] = __('يجب أن يحتوي الاسم الإنجليزي على أحرف إنجليزية ومسافات فقط.', 'English name must contain English letters and spaces only.');
    }

    if (!in_array($gender, ['male', 'female'], true)) {
        $errors['gender'] = __('يرجى اختيار الجنس.', 'Please select a valid gender.');
    }

    $normalizedPhone = normalize_saudi_phone($phone);
    if ($phone === '') {
        $errors['phone'] = __('رقم الجوال مطلوب.', 'Phone number is required.');
    } elseif ($normalizedPhone === null) {
        $errors['phone'] = __('يرجى إدخال رقم جوال سعودي صحيح (مثال: 05XXXXXXXX أو +9665XXXXXXXX).', 'Please enter a valid Saudi mobile number (e.g. 05XXXXXXXX or +9665XXXXXXXX).');
    }

    if ($username === '') {
        $errors['username'] = __('اسم المستخدم مطلوب.', 'Username is required.');
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $username)) {
        $errors['username'] = __('اسم المستخدم يجب أن يكون 3-30 حرفاً (أحرف إنجليزية، أرقام، _ . - فقط).', 'Username must be 3-30 characters (letters, numbers, _, ., - only).');
    }

    if ($email === '') {
        $errors['email'] = __('البريد الإلكتروني مطلوب.', 'Email address is required.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = __('صيغة البريد الإلكتروني غير صحيحة.', 'Invalid email address format.');
    }

    if ($password === '') {
        $errors['password'] = __('كلمة المرور مطلوبة.', 'Password is required.');
    } elseif (
        strlen($password) < 8
        || !preg_match('/[A-Za-z]/', $password)
        || !preg_match('/[0-9]/', $password)
        || !preg_match('/[^A-Za-z0-9\s]/', $password)
    ) {
        $errors['password'] = __('يجب أن تتكون كلمة المرور من 8 أحرف على الأقل وتحتوي على حرف ورقم ورمز خاص.', 'Password must be at least 8 characters and include a letter, a number, and a special character.');
    }

    if ($confirmPassword === '') {
        $errors['confirm_password'] = __('يرجى تأكيد كلمة المرور.', 'Please confirm your password.');
    } elseif ($password !== $confirmPassword) {
        $errors['confirm_password'] = __('كلمتا المرور غير متطابقتين.', 'Passwords do not match.');
    }

    return [
        'errors'           => $errors,
        'normalized_phone' => $normalizedPhone,
    ];
}

/**
 * Check if username or normalized email already exists in users table.
 *
 * @return array{username: bool, email: bool}
 */
function check_duplicate_registration(PDO $pdo, string $username, string $email): array
{
    $usernameExists = false;
    $emailExists    = false;

    $stmtUser = $pdo->prepare("SELECT id FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1");
    $stmtUser->execute([$username]);
    if ($stmtUser->fetchColumn() !== false) {
        $usernameExists = true;
    }

    $normalizedTarget = normalize_email_for_uniqueness($email);
    $atPos = strrpos($normalizedTarget, '@');
    $targetDomain = $atPos !== false ? substr($normalizedTarget, $atPos + 1) : '';

    if ($targetDomain === 'gmail.com') {
        $stmtEmail = $pdo->query("SELECT email FROM users WHERE LOWER(SUBSTRING_INDEX(email, '@', -1)) IN ('gmail.com', 'googlemail.com')");
        $candidates = $stmtEmail->fetchAll(PDO::FETCH_COLUMN);
    } elseif (in_array($targetDomain, ['outlook.com', 'hotmail.com', 'live.com', 'msn.com'], true)) {
        $stmtEmail = $pdo->prepare("SELECT email FROM users WHERE LOWER(SUBSTRING_INDEX(email, '@', -1)) = ?");
        $stmtEmail->execute([$targetDomain]);
        $candidates = $stmtEmail->fetchAll(PDO::FETCH_COLUMN);
    } else {
        $stmtEmail = $pdo->prepare("SELECT email FROM users WHERE LOWER(email) = ? LIMIT 1");
        $stmtEmail->execute([$normalizedTarget]);
        $candidates = $stmtEmail->fetchAll(PDO::FETCH_COLUMN);
    }

    foreach ($candidates as $existingEmail) {
        if (normalize_email_for_uniqueness((string)$existingEmail) === $normalizedTarget) {
            $emailExists = true;
            break;
        }
    }

    return [
        'username' => $usernameExists,
        'email'    => $emailExists,
    ];
}
