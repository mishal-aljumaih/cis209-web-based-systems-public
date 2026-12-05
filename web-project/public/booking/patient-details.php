<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';

$pdo = Database::getConnection();

if (!is_logged_in()) {
    set_flash('error', __('يرجى تسجيل الدخول أو إنشاء حساب لبدء حجز موعدك.', 'Please log in or create an account to start booking your appointment.'));
    redirect('../auth/login?redirect=booking/branch-service');
}

if (!isset($_SESSION['booking'])) { redirect('branch-service'); }
$booking = &$_SESSION['booking'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash('error', __('رمز الأمان غير صالح. حاول مرة أخرى.', 'Invalid security token. Please try again.'));
        redirect('patient-details');
    }
    
    if (isset($_POST['back'])) { $booking['step'] = 3; redirect('date-time'); }
    
    if (!is_logged_in()) {
        set_flash('error', __('يجب تسجيل الدخول للمتابعة.', 'You must log in to continue.'));
        redirect('../auth/login?redirect=booking/patient-details');
    } else {
        $booking['patient_notes'] = trim($_POST['patient_notes'] ?? '');
        $booking['step'] = 5;
        redirect('payment');
    }
}

// Enforce login at step 4
if (!is_logged_in()) {
    $booking['step'] = 4;
}

if ($booking['step'] < 4) { $step_urls = [1=>'branch-service', 2=>'therapist', 3=>'date-time', 4=>'patient-details', 5=>'payment']; redirect($step_urls[$booking['step']]); }

track_booking_funnel_step(4, $booking);

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<div id="booking-wizard-container" class="container" style="max-width: 800px; margin: 40px auto; padding: 20px;">
    <h2 style="color:var(--clr-primary); margin-bottom: 20px;"><?= __('حجز موعد', 'Book an Appointment') ?></h2>
    
    <div style="display: flex; justify-content: space-between; margin-bottom: 30px; border-bottom: 2px solid var(--clr-border); padding-bottom: 10px; font-size: 0.9rem;">
        <a href="branch-service" style="font-weight: normal; color: var(--clr-primary); flex: 1; text-align: center; text-decoration: none; cursor: pointer;">1. <?= __("الفرع والخدمة", "Branch & Service") ?></a>
        <a href="therapist" style="font-weight: normal; color: var(--clr-primary); flex: 1; text-align: center; text-decoration: none; cursor: pointer;">2. <?= __("المعالج", "Therapist") ?></a>
        <a href="date-time" style="font-weight: normal; color: var(--clr-primary); flex: 1; text-align: center; text-decoration: none; cursor: pointer;">3. <?= __("الوقت", "Date & Time") ?></a>
        <span style="font-weight: bold; color: var(--clr-primary); flex: 1; text-align: center;">4. <?= __("البيانات", "Patient Details") ?></span>
        <span style="font-weight: normal; color: var(--clr-border); flex: 1; text-align: center;">5. <?= __("تأكيد", "Confirm") ?></span>
    </div>

    <?php if ($flash = get_flash('error')): ?>
        <div style="color:var(--clr-danger); background:#fee2e2; padding:15px; border-radius:5px; margin-bottom:20px;">
            <?= implode('<br>', array_map('e', $flash)) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="patient-details" class="booking-form">
        <?= csrf_field() ?>
        
        <h3 style="color:var(--clr-secondary);"><?= __('بيانات المريض', 'Patient Details') ?></h3>
        
        <?php if (!is_logged_in()): ?>
            <div style="background:#e0f2fe; border-left:4px solid var(--clr-accent); padding:20px; border-radius:8px; margin-bottom:30px;">
                <p style="color:var(--clr-dark); font-size:1.1rem; margin-top:0;"><?= __('يجب تسجيل الدخول لإكمال الحجز.', 'You must be logged in to complete your booking.') ?></p>
                <a href="../auth/login?redirect=booking/patient-details" style="background:var(--clr-primary); color:white; padding:10px 20px; text-decoration:none; border-radius:8px; display:inline-block; font-weight:bold;"><?= __('تسجيل الدخول / إنشاء حساب', 'Log In / Register') ?></a>
            </div>
            <div style="display:flex; justify-content:flex-start">
                <button type="submit" name="back" value="1" formnovalidate style="background:#cbd5e1; color:var(--clr-dark); padding:12px 25px; border:none; cursor:pointer; border-radius:8px; font-weight:bold;"><?= __('رجوع', 'Back') ?></button>
            </div>
        <?php else: ?>
            <?php 
                $user_id = current_user()['id'];
                $stmt = $pdo->prepare("SELECT * FROM users u LEFT JOIN patient_profiles p ON u.id = p.user_id WHERE u.id = ?");
                $stmt->execute([$user_id]);
                $patient = $stmt->fetch();
            ?>
            <div style="background:var(--clr-surface); padding:25px; border:1px solid var(--clr-border); border-radius:12px; margin-bottom:30px;">
                <p style="margin-bottom:10px;"><strong><?= __('الاسم:', 'Name:') ?></strong> <span style="color:var(--clr-primary)"><?= e($isAr ? ($patient['full_name_ar'] ?? $patient['username']) : ($patient['full_name_en'] ?? $patient['username'])) ?></span></p>
                <p style="margin-bottom:10px;"><strong><?= __('البريد الإلكتروني:', 'Email:') ?></strong> <?= e($patient['email']) ?></p>
                <p style="margin-bottom:10px;"><strong><?= __('رقم الجوال:', 'Phone:') ?></strong> <span dir="ltr"><?= e($patient['phone']) ?></span></p>
                <p style="margin-top:20px; margin-bottom:15px;"><small style="color:var(--clr-secondary)"><?= __('إذا أردت تعديل البيانات، يرجى زيارة الملف الشخصي بعد إتمام الحجز.', 'To update these details, please visit your Profile later.') ?></small></p>
                <div style="border-top:1px solid var(--clr-border); padding-top:15px;">
                    <label style="display:block; font-weight:bold; color:var(--clr-dark); margin-bottom:8px;"><?= __('ملاحظات للأخصائي أو وصف الأعراض (اختياري)', 'Notes or Symptoms for Therapist (Optional)') ?></label>
                    <textarea name="patient_notes" rows="3" placeholder="<?= __('مثال: ألم في أسفل الظهر منذ أسبوعين، أو إصابة رياضية سابقة...', 'e.g., Lower back pain for 2 weeks, or previous sports injury...') ?>" style="width:100%; padding:12px; border:1px solid var(--clr-border); border-radius:8px; background:var(--clr-white); outline:none; resize:vertical;"><?= e($booking['patient_notes'] ?? '') ?></textarea>
                </div>
            </div>
            
            <div style="display:flex; justify-content:space-between">
                <button type="submit" name="back" value="1" formnovalidate style="background:#cbd5e1; color:var(--clr-dark); padding:12px 25px; border:none; cursor:pointer; border-radius:8px; font-weight:bold;"><?= __('رجوع', 'Back') ?></button>
                <button type="submit" style="background:var(--clr-primary); color:var(--clr-white); padding:12px 25px; border:none; cursor:pointer; border-radius:8px; font-weight:bold; transition:all 0.2s;"><?= __('متابعة للدفع', 'Continue to Payment') ?></button>
            </div>
        <?php endif; ?>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>

