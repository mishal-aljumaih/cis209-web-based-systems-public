<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/services/booking_service.php';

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
        redirect('payment');
    }
    
    if (isset($_POST['back'])) { $booking['step'] = 4; redirect('patient-details'); }
    
    $payment_method = trim($_POST['payment_method'] ?? '');
    if (is_valid_booking_payment_method($payment_method)) {
        $bookingThrottle = check_endpoint_rate_limit('booking_confirm', 10, 900);
        if ($bookingThrottle !== null) {
            record_endpoint_rate_limit('booking_confirm_throttled');
            $mins = (int) ceil($bookingThrottle / 60);
            set_flash('error', sprintf(__('تم إرسال عدة طلبات حجز مؤخراً. يرجى الانتظار %d دقيقة قبل المحاولة مجدداً.', 'Too many booking attempts recently. Please wait %d minutes before trying again.'), $mins));
            redirect('payment');
        }

        try {
            $result = confirm_appointment_booking($pdo, (int)current_user()['id'], $booking, $payment_method);
            $booking['payment_method'] = $payment_method;

            $funnelToken = (string)($booking['funnel_token'] ?? '');
            track_booking_funnel_completed($funnelToken, $result['booking_reference'], $result['appointment_id']);
            record_endpoint_rate_limit('booking_confirm');

            unset($_SESSION['booking']);
            redirect('booking_confirmation?ref=' . urlencode($result['booking_reference']));
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'BOOKING_SLOT_CONFLICT') {
                $booking['step'] = 3;
                set_flash('error', __('عذراً، هذا الموعد تم حجزه للتو. يرجى اختيار وقت آخر.', 'Sorry, this time slot was just booked. Please choose another time.'));
                redirect('date-time');
            }
            set_flash('error', __('حدث خطأ أثناء معالجة الطلب، يرجى المحاولة مرة أخرى.', 'An error occurred processing your request, please try again.'));
            redirect('payment');
        } catch (Throwable $e) {
            error_log('Booking confirmation error: ' . $e->getMessage());
            set_flash('error', __('حدث خطأ أثناء معالجة الطلب، يرجى المحاولة مرة أخرى.', 'An error occurred processing your request, please try again.'));
            redirect('payment');
        }
    } else {
        set_flash('error', __('طريقة دفع غير صالحة.', 'Invalid payment method.'));
        redirect('payment');
    }
}

if ($booking['step'] < 5) { $step_urls = [1=>'branch-service', 2=>'therapist', 3=>'date-time', 4=>'patient-details', 5=>'payment']; redirect($step_urls[$booking['step']]); }

track_booking_funnel_step(5, $booking);

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<div id="booking-wizard-container" class="container" style="max-width: 800px; margin: 40px auto; padding: 20px;">
    <h2 style="color:var(--clr-primary); margin-bottom: 20px;"><?= __('حجز موعد', 'Book an Appointment') ?></h2>
    
    <div style="display: flex; justify-content: space-between; margin-bottom: 30px; border-bottom: 2px solid var(--clr-border); padding-bottom: 10px; font-size: 0.9rem;">
        <a href="branch-service" style="font-weight: normal; color: var(--clr-primary); flex: 1; text-align: center; text-decoration: none; cursor: pointer;">1. <?= __("الفرع والخدمة", "Branch & Service") ?></a>
        <a href="therapist" style="font-weight: normal; color: var(--clr-primary); flex: 1; text-align: center; text-decoration: none; cursor: pointer;">2. <?= __("المعالج", "Therapist") ?></a>
        <a href="date-time" style="font-weight: normal; color: var(--clr-primary); flex: 1; text-align: center; text-decoration: none; cursor: pointer;">3. <?= __("الوقت", "Date & Time") ?></a>
        <a href="patient-details" style="font-weight: normal; color: var(--clr-primary); flex: 1; text-align: center; text-decoration: none; cursor: pointer;">4. <?= __("البيانات", "Patient Details") ?></a>
        <span style="font-weight: bold; color: var(--clr-primary); flex: 1; text-align: center;">5. <?= __("تأكيد", "Confirm") ?></span>
    </div>

    <?php if ($flash = get_flash('error')): ?>
        <div style="color:var(--clr-danger); background:#fee2e2; padding:15px; border-radius:5px; margin-bottom:20px;">
            <?= implode('<br>', array_map('e', $flash)) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="payment" class="booking-form">
        <?= csrf_field() ?>
        
        <h3 style="color:var(--clr-secondary);"><?= __('مراجعة الحجز والدفع', 'Review & Payment') ?></h3>
        
        <?php 
            if (!$booking['branch_id'] || !$booking['service_id'] || !$booking['therapist_id']) { redirect('branch-service'); }
            $stmt = $pdo->prepare("SELECT name_ar, name_en FROM branches WHERE id = ?"); $stmt->execute([$booking['branch_id']]); $b_name = $stmt->fetch();
            $stmt = $pdo->prepare("SELECT title_ar, title_en, price_sar FROM services WHERE id = ?"); $stmt->execute([$booking['service_id']]); $s_name = $stmt->fetch();
            $stmt = $pdo->prepare("SELECT name_ar, name_en FROM therapists WHERE id = ?"); $stmt->execute([$booking['therapist_id']]); $t_name = $stmt->fetch();
        ?>
        <div style="background:var(--clr-primary); color:white; padding:25px; border-radius:12px; margin-bottom:30px; box-shadow:0 4px 6px rgba(0,0,0,0.1)">
            <h4 style="margin-top:0; border-bottom:1px solid rgba(255,255,255,0.2); padding-bottom:10px; margin-bottom:15px;"><?= __('ملخص الموعد', 'Appointment Summary') ?></h4>
            <p style="margin-bottom:8px;"><strong><?= __('الفرع:', 'Branch:') ?></strong> <?= e($isAr ? $b_name['name_ar'] : $b_name['name_en']) ?></p>
            <p style="margin-bottom:8px;"><strong><?= __('الخدمة:', 'Service:') ?></strong> <?= e($isAr ? $s_name['title_ar'] : $s_name['title_en']) ?> (<?= format_price($s_name['price_sar']) ?>)</p>
            <p style="margin-bottom:8px;"><strong><?= __('المعالج:', 'Therapist:') ?></strong> <?= e($isAr ? $t_name['name_ar'] : $t_name['name_en']) ?></p>
            <p style="margin-bottom:<?= !empty($booking['patient_notes']) ? '8px' : '0' ?>;"><strong><?= __('الموعد:', 'Date & Time:') ?></strong> <span dir="ltr"><?= e($booking['date']) ?> @ <?= e($booking['time']) ?></span></p>
            <?php if (!empty($booking['patient_notes'])): ?>
                <p style="margin-bottom:0; font-size:0.9rem; opacity:0.95;"><strong><?= __('ملاحظات المريض:', 'Patient Notes:') ?></strong> <?= e($booking['patient_notes']) ?></p>
            <?php endif; ?>
        </div>
        
        <h4 style="color:var(--clr-secondary);"><?= __('طريقة الدفع', 'Payment Method') ?></h4>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:30px;">
            <label style="border:1px solid var(--clr-border); padding:20px; border-radius:8px; cursor:pointer; display:flex; align-items:center; gap:10px; background:var(--clr-surface);">
                <input type="radio" name="payment_method" value="mada_online" checked style="accent-color:var(--clr-accent); transform:scale(1.2);"> <?= __('مدى / أونلاين', 'Mada / Online') ?>
            </label>
            <label style="border:1px solid var(--clr-border); padding:20px; border-radius:8px; cursor:pointer; display:flex; align-items:center; gap:10px; background:var(--clr-surface);">
                <input type="radio" name="payment_method" value="apple_pay" style="accent-color:var(--clr-accent); transform:scale(1.2);"> <?= __('أبل باي', 'Apple Pay') ?>
            </label>
            <label style="border:1px solid var(--clr-border); padding:20px; border-radius:8px; cursor:pointer; display:flex; align-items:center; gap:10px; background:var(--clr-surface);">
                <input type="radio" name="payment_method" value="insurance" style="accent-color:var(--clr-accent); transform:scale(1.2);"> <?= __('تأمين طبي', 'Medical Insurance') ?>
            </label>
            <label style="border:1px solid var(--clr-border); padding:20px; border-radius:8px; cursor:pointer; display:flex; align-items:center; gap:10px; background:var(--clr-surface);">
                <input type="radio" name="payment_method" value="cash_on_arrival" style="accent-color:var(--clr-accent); transform:scale(1.2);"> <?= __('الدفع عند الحضور', 'Pay on Arrival') ?>
            </label>
        </div>
        
        <div style="display:flex; justify-content:space-between">
            <button type="submit" name="back" value="1" formnovalidate style="background:#cbd5e1; color:var(--clr-dark); padding:15px 30px; border:none; cursor:pointer; border-radius:8px; font-weight:bold;"><?= __('رجوع', 'Back') ?></button>
            <button type="submit" style="background:var(--clr-accent); color:white; padding:15px 30px; border:none; cursor:pointer; border-radius:8px; font-weight:bold; font-size:1.1rem; transition:all 0.2s; box-shadow:0 4px 6px rgba(5, 191, 219, 0.3);"><?= __('تأكيد الحجز النهائي', 'Confirm Final Booking') ?></button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>

