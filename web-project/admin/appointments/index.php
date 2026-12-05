<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Tier: Presentation & Application Logic / Admin
 * Description: Central appointments management dashboard supporting fast check-in
 *              via Barcode/QR token search, date/branch filtering, and status toggle actions.
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/permissions.php';
$currentModule = 'appointments';
require_module_access('appointments');
require_once dirname(__DIR__) . '/includes/header.php';

$pdo = Database::getConnection();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired or invalid CSRF token, please try again.');
    } else {
        $postAction = (string)$_POST['action'];
        if (isset($_POST['payment_status'])) {
            require_action_access('appointments', 'update_payment_status');
        }
        require_action_access('appointments', $postAction);
    }

    if (isset($errorMsg)) {
        // CSRF failed; skip mutation.
    } elseif ($_POST['action'] === 'update_status' && isset($_POST['appointment_id'])) {
        $aId = (int)$_POST['appointment_id'];
        $newStatus = $_POST['status'] ?? '';
        $validStatuses = ['pending', 'confirmed', 'checked_in', 'completed', 'cancelled'];
        
        if (in_array($newStatus, $validStatuses, true)) {
            $updateStmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
            $updateStmt->execute([$newStatus, $aId]);
            log_admin_action('appointments', 'update_status', 'appointments', $aId, ['status' => $newStatus]);
            $successMsg = __('تم تحديث حالة الموعد بنجاح.', 'Appointment status updated successfully.');
        } else {
            $errorMsg = __('حالة موعد غير صالحة.', 'Invalid appointment status.');
        }
    } elseif ($_POST['action'] === 'save_doctor_notes' && isset($_POST['appointment_id'])) {
        $aId = (int)$_POST['appointment_id'];
        $notes = trim($_POST['doctor_notes'] ?? '');
        
        $updateStmt = $pdo->prepare("UPDATE appointments SET doctor_notes = ? WHERE id = ?");
        $updateStmt->execute([$notes, $aId]);
        log_admin_action('appointments', 'save_doctor_notes', 'appointments', $aId, ['notes_len' => mb_strlen($notes, 'UTF-8')]);
        
        $successMsg = __('تم حفظ ملاحظات وتوصيات الطبيب بنجاح.', 'Doctor notes and recommendations saved successfully.');
    } elseif ($_POST['action'] === 'barcode_checkin' && isset($_POST['barcode_token'])) {
        $barcode = trim($_POST['barcode_token']);
        
        $checkStmt = $pdo->prepare("SELECT id FROM appointments WHERE barcode_token = ? OR booking_reference = ? LIMIT 1");
        $checkStmt->execute([$barcode, $barcode]);
        $appt = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($appt) {
            $updateStmt = $pdo->prepare("UPDATE appointments SET status = 'checked_in' WHERE id = ?");
            $updateStmt->execute([$appt['id']]);
            log_admin_action('appointments', 'barcode_checkin', 'appointments', (int)$appt['id'], ['status' => 'checked_in']);
            $successMsg = __('تم تسجيل حضور المريض بنجاح.', 'Patient checked-in successfully.');
        } else {
            $errorMsg = __('لم يتم العثور على الموعد باستخدام هذا الباركود.', 'Appointment not found with this barcode.');
        }
    }
}

// Fetch Appointments
$stmt = $pdo->query("
    SELECT a.*, 
           u.username AS patient_name, u.phone AS patient_phone,
           t.name_en AS therapist_name_en, t.name_ar AS therapist_name_ar,
           s.title_en AS service_title_en, s.title_ar AS service_title_ar,
           b.name_en AS branch_name_en, b.name_ar AS branch_name_ar
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    JOIN therapists t ON a.therapist_id = t.id
    JOIN services s ON a.service_id = s.id
    JOIN branches b ON a.branch_id = b.id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- GSAP and Lottie Scripts -->
<script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js"></script>
<script src="https://unpkg.com/@lottiefiles/dotlottie-wc@latest/dist/dotlottie-wc.js" type="module"></script>

<div class="dashboard-sections gsap-container">
<?php require_once __DIR__ . '/_appointments_checkin.php'; ?>

<?php require_once __DIR__ . '/_appointments_table.php'; ?>
</div>

<?php require_once __DIR__ . '/_appointments_scripts.php'; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
