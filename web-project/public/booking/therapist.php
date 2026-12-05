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
        redirect('therapist');
    }
    
    if (isset($_POST['back'])) { $booking['step'] = 1; redirect('branch-service'); }
    
    $booking['therapist_id'] = filter_input(INPUT_POST, 'therapist_id', FILTER_VALIDATE_INT);
    if ($booking['therapist_id']) {
        $booking['step'] = 3;
        redirect('date-time');
    } else {
        set_flash('error', __('يرجى اختيار المعالج.', 'Please select a therapist.'));
        redirect('therapist');
    }
}

if ($booking['step'] < 2) { $step_urls = [1=>'branch-service', 2=>'therapist', 3=>'date-time', 4=>'patient-details', 5=>'payment']; redirect($step_urls[$booking['step']]); }

track_booking_funnel_step(2, $booking);

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<div id="booking-wizard-container" class="container" style="max-width: 800px; margin: 40px auto; padding: 20px;">
    <h2 style="color:var(--clr-primary); margin-bottom: 20px;"><?= __('حجز موعد', 'Book an Appointment') ?></h2>
    
    <div style="display: flex; justify-content: space-between; margin-bottom: 30px; border-bottom: 2px solid var(--clr-border); padding-bottom: 10px; font-size: 0.9rem;">
        <a href="branch-service" style="font-weight: normal; color: var(--clr-primary); flex: 1; text-align: center; text-decoration: none; cursor: pointer;">1. <?= __("الفرع والخدمة", "Branch & Service") ?></a>
        <span style="font-weight: bold; color: var(--clr-primary); flex: 1; text-align: center;">2. <?= __("المعالج", "Therapist") ?></span>
        <span style="font-weight: normal; color: var(--clr-border); flex: 1; text-align: center;">3. <?= __("الوقت", "Date & Time") ?></span>
        <span style="font-weight: normal; color: var(--clr-border); flex: 1; text-align: center;">4. <?= __("البيانات", "Patient Details") ?></span>
        <span style="font-weight: normal; color: var(--clr-border); flex: 1; text-align: center;">5. <?= __("تأكيد", "Confirm") ?></span>
    </div>

    <?php if ($flash = get_flash('error')): ?>
        <div style="color:var(--clr-danger); background:#fee2e2; padding:15px; border-radius:5px; margin-bottom:20px;">
            <?= implode('<br>', array_map('e', $flash)) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="therapist" class="booking-form">
        <?= csrf_field() ?>
        
        <h3 style="color:var(--clr-secondary);"><?= __('اختر المعالج', 'Select Therapist') ?></h3>
        <?php 
            if (!$booking['branch_id']) { redirect('branch-service'); }
            $stmt = $pdo->prepare("SELECT * FROM therapists WHERE branch_id = ? AND availability_status = 'available'");
            $stmt->execute([$booking['branch_id']]);
            $therapists = $stmt->fetchAll();
        ?>
        <?php if (empty($therapists)): ?>
            <p style="color:var(--clr-warning); padding:15px; background:#fef3c7; border-radius:8px;"><?= __('لا يوجد معالجين متاحين في هذا الفرع حاليا.', 'No therapists currently available in this branch.') ?></p>
        <?php else: ?>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom: 30px;">
            <?php foreach($therapists as $t): ?>
                <label style="border:1px solid var(--clr-border); padding:20px; border-radius:8px; cursor:pointer; display:flex; align-items:center; gap:15px; background:var(--clr-surface); transition:all 0.2s;">
                    <input type="radio" name="therapist_id" value="<?= $t['id'] ?>" <?= $booking['therapist_id']==$t['id']?'checked':'' ?> required style="accent-color:var(--clr-accent); transform:scale(1.2);">
                    <div>
                        <strong style="color:var(--clr-dark); display:block;"><?= e($isAr ? $t['name_ar'] : $t['name_en']) ?></strong>
                        <small style="color:var(--clr-secondary);"><?= e($isAr ? $t['specialty_ar'] : $t['specialty_en']) ?></small>
                    </div>
                </label>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div style="display:flex; justify-content:space-between">
            <button type="submit" name="back" value="1" formnovalidate style="background:#cbd5e1; color:var(--clr-dark); padding:12px 25px; border:none; cursor:pointer; border-radius:8px; font-weight:bold;"><?= __('رجوع', 'Back') ?></button>
            <button type="submit" style="background:var(--clr-primary); color:var(--clr-white); padding:12px 25px; border:none; cursor:pointer; border-radius:8px; font-weight:bold; transition:all 0.2s;"><?= __('التالي', 'Next') ?></button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>

