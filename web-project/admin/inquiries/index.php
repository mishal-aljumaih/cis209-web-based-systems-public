<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation & Application Logic / Admin
 * Description: Inquiries management
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/permissions.php';
$currentModule = 'inquiries';
require_module_access('inquiries');
require_once dirname(__DIR__) . '/includes/header.php';

$pdo = Database::getConnection();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired or invalid CSRF token, please try again.');
    } else {
        require_action_access('inquiries', (string)$_POST['action']);
    }

    if (isset($errorMsg)) {
        // CSRF failed; skip mutation.
    } elseif ($_POST['action'] === 'update_status' && isset($_POST['inquiry_id'])) {
        $iId = (int)$_POST['inquiry_id'];
        $newStatus = $_POST['status'] ?? '';
        $validStatuses = ['new', 'in_progress', 'resolved', 'closed'];
        $adminNotes = trim($_POST['admin_notes'] ?? '');
        
        if (in_array($newStatus, $validStatuses, true)) {
            $updateStmt = $pdo->prepare("UPDATE contact_inquiries SET status = ?, admin_notes = ? WHERE id = ?");
            $updateStmt->execute([$newStatus, $adminNotes, $iId]);
            log_admin_action('inquiries', 'update_status', 'contact_inquiries', $iId, ['status' => $newStatus]);
            $successMsg = __('تم تحديث حالة الاستفسار بنجاح.', 'Inquiry status updated successfully.');
        } else {
            $errorMsg = __('حالة استفسار غير صالحة.', 'Invalid inquiry status.');
        }
    } elseif ($_POST['action'] === 'delete_inquiry' && isset($_POST['inquiry_id'])) {
        $iId = (int)$_POST['inquiry_id'];
        $stmt = $pdo->prepare("DELETE FROM contact_inquiries WHERE id = ?");
        $stmt->execute([$iId]);
        log_admin_action('inquiries', 'delete_inquiry', 'contact_inquiries', $iId);
        $successMsg = __('تم حذف الاستفسار بنجاح.', 'Inquiry deleted successfully.');
    }
}

// Fetch Inquiries
$stmt = $pdo->query("
    SELECT ci.*, b.name_en AS branch_name_en, b.name_ar AS branch_name_ar 
    FROM contact_inquiries ci 
    LEFT JOIN branches b ON ci.branch_id = b.id
    ORDER BY ci.created_at DESC
");
$inquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- GSAP and Lottie Scripts -->
<script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js"></script>
<script src="https://unpkg.com/@lottiefiles/dotlottie-wc@latest/dist/dotlottie-wc.js" type="module"></script>

<div class="dashboard-sections gsap-container">
    <?php require_once __DIR__ . '/_inquiries_details.php'; ?>

    <?php require_once __DIR__ . '/_inquiries_table.php'; ?>
</div>

<?php require_once __DIR__ . '/_inquiries_scripts.php'; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
