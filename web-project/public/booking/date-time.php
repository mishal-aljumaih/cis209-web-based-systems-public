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

// Lightweight AJAX endpoint to check booked time slots for the selected therapist and date
if (isset($_GET['ajax_booked_slots']) && !empty($_GET['date'])) {
    header('Content-Type: application/json; charset=utf-8');
    $checkDate = trim($_GET['date']);
    $stmt = $pdo->prepare("SELECT appointment_time FROM appointments WHERE therapist_id = ? AND appointment_date = ? AND status != 'cancelled'");
    $stmt->execute([(int)($booking['therapist_id'] ?? 0), $checkDate]);
    echo json_encode(['booked' => $stmt->fetchAll(PDO::FETCH_COLUMN)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash('error', __('رمز الأمان غير صالح. حاول مرة أخرى.', 'Invalid security token. Please try again.'));
        redirect('date-time');
    }
    
    if (isset($_POST['back'])) { $booking['step'] = 2; redirect('therapist'); }
    
    $booking['date'] = trim($_POST['date'] ?? '');
    $booking['time'] = trim($_POST['time'] ?? '');
    
    if ($booking['date'] && date('N', strtotime($booking['date'])) == 5) {
        set_flash('error', __('يوم الجمعة مغلق، يرجى اختيار يوم آخر.', 'Fridays are closed, please choose another day.'));
        redirect('date-time');
    }

    if ($booking['date'] && $booking['time']) {
        // Check double-booking for this therapist, date, and time
        $conflictStmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE therapist_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'cancelled'");
        $conflictStmt->execute([$booking['therapist_id'], $booking['date'], $booking['time']]);
        if ($conflictStmt->fetchColumn() > 0) {
            set_flash('error', __('عذراً، هذا الموعد محجوز مسبقاً. يرجى اختيار وقت آخر.', 'Sorry, this time slot is already booked. Please choose another time.'));
            redirect('date-time');
        }

        $booking['step'] = 4;
        redirect('patient-details');
    } else {
        set_flash('error', __('يرجى اختيار التاريخ والوقت.', 'Please select date and time.'));
        redirect('date-time');
    }
}

if ($booking['step'] < 3) { $step_urls = [1=>'branch-service', 2=>'therapist', 3=>'date-time', 4=>'patient-details', 5=>'payment']; redirect($step_urls[$booking['step']]); }

track_booking_funnel_step(3, $booking);

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<div id="booking-wizard-container" class="container" style="max-width: 800px; margin: 40px auto; padding: 20px;">
    <h2 style="color:var(--clr-primary); margin-bottom: 20px;"><?= __('حجز موعد', 'Book an Appointment') ?></h2>
    
    <div style="display: flex; justify-content: space-between; margin-bottom: 30px; border-bottom: 2px solid var(--clr-border); padding-bottom: 10px; font-size: 0.9rem;">
        <a href="branch-service" style="font-weight: normal; color: var(--clr-primary); flex: 1; text-align: center; text-decoration: none; cursor: pointer;">1. <?= __("الفرع والخدمة", "Branch & Service") ?></a>
        <a href="therapist" style="font-weight: normal; color: var(--clr-primary); flex: 1; text-align: center; text-decoration: none; cursor: pointer;">2. <?= __("المعالج", "Therapist") ?></a>
        <span style="font-weight: bold; color: var(--clr-primary); flex: 1; text-align: center;">3. <?= __("الوقت", "Date & Time") ?></span>
        <span style="font-weight: normal; color: var(--clr-border); flex: 1; text-align: center;">4. <?= __("البيانات", "Patient Details") ?></span>
        <span style="font-weight: normal; color: var(--clr-border); flex: 1; text-align: center;">5. <?= __("تأكيد", "Confirm") ?></span>
    </div>

    <?php if ($flash = get_flash('error')): ?>
        <div style="color:var(--clr-danger); background:#fee2e2; padding:15px; border-radius:5px; margin-bottom:20px;">
            <?= implode('<br>', array_map('e', $flash)) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="date-time" class="booking-form">
        <?= csrf_field() ?>
        
        <h3 style="color:var(--clr-secondary);"><?= __('اختر التاريخ والوقت', 'Select Date & Time') ?></h3>
        
        <div style="margin-bottom: 30px;">
            <?php
                $defaultDate = $booking['date'] ?: (date('N') == 5 ? date('Y-m-d', strtotime('+1 day')) : date('Y-m-d'));
                $bookedStmt = $pdo->prepare("SELECT appointment_time FROM appointments WHERE therapist_id = ? AND appointment_date = ? AND status != 'cancelled'");
                $bookedStmt->execute([(int)($booking['therapist_id'] ?? 0), $defaultDate]);
                $bookedTimes = $bookedStmt->fetchAll(PDO::FETCH_COLUMN);
            ?>
            <label style="color:var(--clr-dark); font-weight:bold; display:block; margin-bottom:8px;"><?= __('التاريخ', 'Date') ?></label>
            <input type="date" name="date" id="bookingDateInput" required value="<?= e($defaultDate) ?>" min="<?= date('Y-m-d') ?>" style="width:100%; padding:15px; margin-bottom: 24px; border-radius:10px; border:1px solid var(--clr-border); background:var(--clr-surface); outline:none;">
            
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <label style="color:var(--clr-dark); font-weight:bold; margin:0;"><?= __('اختر الوقت المتاح', 'Select Available Time Slot') ?></label>
                <span style="font-size:0.8rem; color:var(--clr-text-muted);">&#9679; <span style="color:var(--clr-success);"><?= __('متاح', 'Available') ?></span> &nbsp; &#9679; <span style="color:var(--clr-danger);"><?= __('محجوز', 'Booked') ?></span></span>
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(145px, 1fr)); gap:12px;">
                <?php 
                    $times = ['08:00:00'=>'08:00 AM', '09:00:00'=>'09:00 AM', '10:00:00'=>'10:00 AM', '11:00:00'=>'11:00 AM', '12:00:00'=>'12:00 PM', '13:00:00'=>'01:00 PM', '14:00:00'=>'02:00 PM', '15:00:00'=>'03:00 PM', '16:00:00'=>'04:00 PM', '17:00:00'=>'05:00 PM', '18:00:00'=>'06:00 PM', '19:00:00'=>'07:00 PM', '20:00:00'=>'08:00 PM'];
                    foreach($times as $val => $lbl):
                        $isSlotBooked = in_array($val, $bookedTimes, true);
                        $isSelected = !$isSlotBooked && ($booking['time'] === $val);
                ?>
                <label class="time-slot-card" style="border:2px solid <?= $isSelected ? 'var(--clr-primary)' : 'var(--clr-border)' ?>; background:<?= $isSelected ? 'rgba(13, 148, 136, 0.1)' : 'var(--clr-surface)' ?>; padding:12px 14px; border-radius:10px; cursor:<?= $isSlotBooked ? 'not-allowed' : 'pointer' ?>; opacity:<?= $isSlotBooked ? '0.45' : '1' ?>; display:flex; flex-direction:column; align-items:center; gap:4px; transition:all 0.2s;">
                    <input type="radio" name="time" value="<?= $val ?>" <?= $isSelected ? 'checked' : '' ?> <?= $isSlotBooked ? 'disabled' : '' ?> required style="accent-color:var(--clr-primary);">
                    <strong dir="ltr" style="color:var(--clr-dark); font-size:0.95rem;"><?= $lbl ?></strong>
                    <small class="slot-status" style="font-size:0.75rem; font-weight:600; color:<?= $isSlotBooked ? 'var(--clr-danger)' : 'var(--clr-success)' ?>;">
                        <?= $isSlotBooked ? __('محجوز', 'Booked') : __('متاح', 'Available') ?>
                    </small>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div style="display:flex; justify-content:space-between">
            <button type="submit" name="back" value="1" formnovalidate style="background:#cbd5e1; color:var(--clr-dark); padding:12px 25px; border:none; cursor:pointer; border-radius:8px; font-weight:bold;"><?= __('رجوع', 'Back') ?></button>
            <button type="submit" style="background:var(--clr-primary); color:var(--clr-white); padding:12px 25px; border:none; cursor:pointer; border-radius:8px; font-weight:bold; transition:all 0.2s;"><?= __('التالي', 'Next') ?></button>
        </div>
    </form>
</div>

<script nonce="<?= csp_nonce() ?>">
(function () {
    var dateInput = document.getElementById('bookingDateInput');
    if (dateInput) {
        dateInput.addEventListener('change', function () {
                if (new Date(this.value).getDay() === 5) {
                    alert('<?= __('يوم الجمعة مغلق، يرجى اختيار يوم آخر.', 'Fridays are closed, please choose another day.') ?>');
                    this.value = '';
                    return;
                }
                fetch('date-time?ajax_booked_slots=1&date=' + encodeURIComponent(this.value))
                    .then(r => r.json())
                    .then(data => {
                        const booked = data.booked || [];
                        document.querySelectorAll('.time-slot-card').forEach(card => {
                            const radio = card.querySelector('input[type=radio]');
                            const statusEl = card.querySelector('.slot-status');
                            const isBooked = booked.includes(radio.value);
                            radio.disabled = isBooked;
                            if (isBooked) {
                                radio.checked = false;
                                card.style.opacity = '0.45';
                                card.style.cursor = 'not-allowed';
                                card.style.borderColor = 'var(--clr-border)';
                                card.style.background = 'var(--clr-surface)';
                                statusEl.textContent = '<?= __('محجوز', 'Booked') ?>';
                                statusEl.style.color = 'var(--clr-danger)';
                            } else {
                                card.style.opacity = '1';
                                card.style.cursor = 'pointer';
                                statusEl.textContent = '<?= __('متاح', 'Available') ?>';
                                statusEl.style.color = 'var(--clr-success)';
                            }
                        });
                    });
            });
    }
    document.addEventListener('change', function (ev) {
        var el = ev.target;
        if (!(el.matches && el.matches('.time-slot-card input[type=radio]'))) return;
        (function () {
                        document.querySelectorAll('.time-slot-card').forEach(c => {
                            c.style.borderColor = 'var(--clr-border)';
                            c.style.background = 'var(--clr-surface)';
                        });
                        if (this.checked) {
                            this.closest('.time-slot-card').style.borderColor = 'var(--clr-primary)';
                            this.closest('.time-slot-card').style.background = 'rgba(13, 148, 136, 0.1)';
                        }
                    }).call(el);
    });
})();
</script>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>

