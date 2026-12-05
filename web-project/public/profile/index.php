<?php
$currentTab = "profile";
require_once __DIR__ . "/_layout_top.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.');
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?");
            $stmt->execute([trim($_POST['phone']), $uid]);

            $check = $pdo->prepare("SELECT id FROM patient_profiles WHERE user_id = ?");
            $check->execute([$uid]);

            if ($check->fetch()) {
                $stmt = $pdo->prepare("UPDATE patient_profiles SET full_name_ar = ?, full_name_en = ?, national_id = ?, dob = ?, gender = ?, blood_type = ?, emergency_contact_name = ?, emergency_contact_phone = ?, chronic_conditions = ?, injury_notes = ? WHERE user_id = ?");
            } else {
                $stmt = $pdo->prepare("INSERT INTO patient_profiles (full_name_ar, full_name_en, national_id, dob, gender, blood_type, emergency_contact_name, emergency_contact_phone, chronic_conditions, injury_notes, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            }
            $stmt->execute([
                trim($_POST['full_name_ar']), trim($_POST['full_name_en']), trim($_POST['national_id']),
                $_POST['dob'] ?: null, $_POST['gender'], trim($_POST['blood_type']),
                trim($_POST['emergency_contact_name']), trim($_POST['emergency_contact_phone']),
                trim($_POST['chronic_conditions']), trim($_POST['injury_notes']), $uid
            ]);
            $successMsg = __('تم تحديث الملف الشخصي بنجاح!', 'Profile updated successfully!');
        } catch (PDOException $e) {
            $errorMsg = __('حدث خطأ أثناء التحديث، يرجى المحاولة لاحقاً.', 'An error occurred during update, please try again later.');
        }
        
        // Refresh user data for display
        $stmt = $pdo->prepare("SELECT u.*, p.* FROM users u LEFT JOIN patient_profiles p ON u.id = p.user_id WHERE u.id = ?");
        $stmt->execute([$uid]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

    <div class="tab-panel active" id="tab-profile" role="tabpanel">
        <form method="POST">
            <?= csrf_field() ?? '' ?>
            <input type="hidden" name="action" value="update_profile">

            <!-- Personal Information -->
            <div class="info-card gsap-card">
                <h3>
                    <svg width="20" height="20" fill="none" stroke="var(--clr-primary)" viewBox="0 0 24 24" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <?= __('المعلومات الشخصية', 'Personal Information') ?>
                </h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label><?= __('الاسم بالعربية', 'Name (Arabic)') ?></label>
                        <input type="text" name="full_name_ar" value="<?= e($user['full_name_ar'] ?? '') ?>" placeholder="<?= __('مثال: مشعل الجميعة', 'e.g. مشعل الجميعة') ?>">
                    </div>
                    <div class="form-group">
                        <label><?= __('الاسم بالإنجليزية', 'Name (English)') ?></label>
                        <input type="text" name="full_name_en" value="<?= e($user['full_name_en'] ?? '') ?>" placeholder="e.g. Mishal Al-jumaih">
                    </div>
                    <div class="form-group">
                        <label><?= __('رقم الهوية / الإقامة', 'National ID / Iqama') ?></label>
                        <input type="text" name="national_id" value="<?= e($user['national_id'] ?? '') ?>" pattern="^[12][0-9]{9}$" maxlength="10" dir="ltr">
                    </div>
                    <div class="form-group">
                        <label><?= __('رقم الجوال', 'Mobile Phone') ?></label>
                        <input type="tel" name="phone" value="<?= e($user['phone'] ?? '') ?>" pattern="^(05)[0-9]{8}$" maxlength="10" dir="ltr">
                    </div>
                    <div class="form-group">
                        <label><?= __('تاريخ الميلاد', 'Date of Birth') ?></label>
                        <input type="date" name="dob" value="<?= e($user['dob'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label><?= __('الجنس', 'Gender') ?></label>
                        <select name="gender">
                            <option value="male" <?= ($user['gender'] ?? '') === 'male' ? 'selected' : '' ?>><?= __('ذكر', 'Male') ?></option>
                            <option value="female" <?= ($user['gender'] ?? '') === 'female' ? 'selected' : '' ?>><?= __('أنثى', 'Female') ?></option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><?= __('فصيلة الدم', 'Blood Type') ?></label>
                        <select name="blood_type">
                            <option value=""><?= __('غير محدد', 'Not set') ?></option>
                            <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt): ?>
                                <option value="<?= $bt ?>" <?= ($user['blood_type'] ?? '') === $bt ? 'selected' : '' ?>><?= $bt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Emergency & Medical -->
            <div class="info-card gsap-card">
                <h3>
                    <svg width="20" height="20" fill="none" stroke="var(--clr-danger)" viewBox="0 0 24 24" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <?= __('معلومات الطوارئ والملف الطبي', 'Emergency & Medical Info') ?>
                </h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label><?= __('اسم جهة الاتصال للطوارئ', 'Emergency Contact Name') ?></label>
                        <input type="text" name="emergency_contact_name" value="<?= e($user['emergency_contact_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label><?= __('رقم هاتف الطوارئ', 'Emergency Phone') ?></label>
                        <input type="tel" name="emergency_contact_phone" value="<?= e($user['emergency_contact_phone'] ?? '') ?>" dir="ltr">
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label><?= __('الأمراض المزمنة', 'Chronic Conditions') ?></label>
                        <textarea name="chronic_conditions" rows="2"><?= e($user['chronic_conditions'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label><?= __('ملاحظات الإصابة', 'Injury Notes') ?></label>
                        <textarea name="injury_notes" rows="2"><?= e($user['injury_notes'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="padding: 12px 40px; font-size: 1rem;">
                <?= __('حفظ التغييرات', 'Save Changes') ?>
            </button>
        </form>
    </div>

    
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
