<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';

$pdo = Database::getConnection();

if (!is_logged_in()) {
    set_flash('error', __('يرجى تسجيل الدخول أو إنشاء حساب لبدء حجز موعدك.', 'Please log in or create an account to start booking your appointment.'));
    redirect('../auth/login?redirect=booking/branch-service');
}

if (!isset($_SESSION['booking'])) {
    $_SESSION['booking'] = [
        'step' => 1, 'branch_id' => null, 'service_id' => null,
        'therapist_id' => null, 'date' => null, 'time' => null, 'payment_method' => null
    ];
}
$booking = &$_SESSION['booking'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash('error', __('رمز الأمان غير صالح. حاول مرة أخرى.', 'Invalid security token. Please try again.'));
        redirect('branch-service');
    }
    
    $booking['branch_id'] = filter_input(INPUT_POST, 'branch_id', FILTER_VALIDATE_INT);
    $booking['service_id'] = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
    if ($booking['branch_id'] && $booking['service_id']) {
        $booking['step'] = 2;
        redirect('therapist');
    } else {
        set_flash('error', __('يرجى اختيار الفرع والخدمة.', 'Please select a branch and service.'));
        redirect('branch-service');
    }
}

// Enforce step sequence
if ($booking['step'] < 1) { $step_urls = [1=>'branch-service', 2=>'therapist', 3=>'date-time', 4=>'patient-details', 5=>'payment']; redirect($step_urls[$booking['step']]); }

track_booking_funnel_step(1, $booking);

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<div id="booking-wizard-container" class="container" style="max-width: 800px; margin: 40px auto; padding: 20px;">
    <h2 style="color:var(--clr-primary); margin-bottom: 20px;"><?= __('حجز موعد', 'Book an Appointment') ?></h2>
    
    <div style="display: flex; justify-content: space-between; margin-bottom: 30px; border-bottom: 2px solid var(--clr-border); padding-bottom: 10px; font-size: 0.9rem;">
        <span style="font-weight: bold; color: var(--clr-primary); flex: 1; text-align: center;">1. <?= __("الفرع والخدمة", "Branch & Service") ?></span>
        <span style="font-weight: normal; color: var(--clr-border); flex: 1; text-align: center;">2. <?= __("المعالج", "Therapist") ?></span>
        <span style="font-weight: normal; color: var(--clr-border); flex: 1; text-align: center;">3. <?= __("الوقت", "Date & Time") ?></span>
        <span style="font-weight: normal; color: var(--clr-border); flex: 1; text-align: center;">4. <?= __("البيانات", "Patient Details") ?></span>
        <span style="font-weight: normal; color: var(--clr-border); flex: 1; text-align: center;">5. <?= __("تأكيد", "Confirm") ?></span>
    </div>

    <?php if ($flash = get_flash('error')): ?>
        <div style="color:var(--clr-danger); background:#fee2e2; padding:15px; border-radius:5px; margin-bottom:20px;">
            <?= implode('<br>', array_map('e', $flash)) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="branch-service" class="booking-form">
        <?= csrf_field() ?>
        
        <h3 style="color:var(--clr-secondary);"><?= __('اختر الفرع', 'Select Branch') ?></h3>
        <?php $branches = $pdo->query("SELECT * FROM branches")->fetchAll(); ?>
        <select name="branch_id" required style="width:100%; padding:15px; margin-bottom: 20px; border-radius:8px; border:1px solid var(--clr-border); background:var(--clr-surface); outline:none;">
            <option value=""><?= __('--- اختر الفرع ---', '--- Select Branch ---') ?></option>
            <?php foreach($branches as $b): ?>
                <option value="<?= $b['id'] ?>" <?= $booking['branch_id']==$b['id']?'selected':'' ?>><?= e($isAr ? $b['name_ar'] : $b['name_en']) ?></option>
            <?php endforeach; ?>
        </select>

        <h3 style="color:var(--clr-secondary);"><?= __('اختر الخدمة', 'Select Service') ?></h3>
        <?php $services = $pdo->query("SELECT * FROM services WHERE is_active=1")->fetchAll(); ?>
        <select name="service_id" required style="width:100%; padding:15px; margin-bottom: 30px; border-radius:8px; border:1px solid var(--clr-border); background:var(--clr-surface); outline:none;">
            <option value=""><?= __('--- اختر الخدمة ---', '--- Select Service ---') ?></option>
            <?php foreach($services as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $booking['service_id']==$s['id']?'selected':'' ?>><?= e($isAr ? $s['title_ar'] : $s['title_en']) ?> (<?= format_price($s['price_sar']) ?>)</option>
            <?php endforeach; ?>
        </select>
        
        <button type="submit" style="background:var(--clr-primary); color:var(--clr-white); padding:15px 20px; border:none; cursor:pointer; width:100%; border-radius:8px; font-weight:bold; transition:all 0.2s;"><?= __('التالي', 'Next') ?></button>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>

