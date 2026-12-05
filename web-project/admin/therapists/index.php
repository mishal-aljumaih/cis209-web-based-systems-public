<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation & Application Logic / Admin
 * Description: Doctor schedule and branch assignment manager supporting
 *              weekly availability status toggles.
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/permissions.php';
$currentModule = 'therapists';
require_module_access('therapists');
//$pageTitle = __('الأخصائيين', 'Therapists');
require_once dirname(__DIR__) . '/includes/header.php';

$pdo = Database::getConnection();

// Handle Form Submissions (Toggle Status or Branch)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired or invalid CSRF token, please try again.');
    } else {
        require_action_access('therapists', (string)$_POST['action']);
    }

    if (isset($errorMsg)) {
        // CSRF failed; skip mutation.
    } elseif ($_POST['action'] === 'toggle_status' && isset($_POST['therapist_id'])) {
        $tId = (int)$_POST['therapist_id'];
        // Fetch current status
        $stmt = $pdo->prepare("SELECT availability_status FROM therapists WHERE id = ?");
        $stmt->execute([$tId]);
        $current = $stmt->fetchColumn();
        
        $newStatus = ($current === 'available') ? 'on_leave' : 'available';
        
        $updateStmt = $pdo->prepare("UPDATE therapists SET availability_status = ? WHERE id = ?");
        $updateStmt->execute([$newStatus, $tId]);
        log_admin_action('therapists', 'toggle_status', 'therapists', $tId, ['availability_status' => $newStatus]);
        
        $successMsg = __('تم تحديث حالة الأخصائي بنجاح.', 'Therapist status updated successfully.');
    } elseif ($_POST['action'] === 'delete_therapist' && isset($_POST['therapist_id'])) {
        $tId = (int)$_POST['therapist_id'];
        $stmt = $pdo->prepare("DELETE FROM therapists WHERE id = ?");
        $stmt->execute([$tId]);
        log_admin_action('therapists', 'delete_therapist', 'therapists', $tId);
        $successMsg = __('تم حذف الأخصائي بنجاح.', 'Therapist deleted successfully.');
    } elseif ($_POST['action'] === 'add_therapist' || $_POST['action'] === 'edit_therapist') {
        $tId = isset($_POST['therapist_id']) ? (int)$_POST['therapist_id'] : 0;
        $nameAr = trim($_POST['name_ar'] ?? '');
        $nameEn = trim($_POST['name_en'] ?? '');
        $branchId = (int)($_POST['branch_id'] ?? 1);
        $specialtyAr = trim($_POST['specialty_ar'] ?? '');
        $specialtyEn = trim($_POST['specialty_en'] ?? '');
        $qual = trim($_POST['qualification'] ?? '');
        $exp = max(0, (int)($_POST['years_experience'] ?? 1));
        $nat = trim($_POST['nationality'] ?? '');
        $lang = trim($_POST['languages'] ?? 'Arabic, English') ?: 'Arabic, English';
        $bioAr = trim($_POST['bio_ar'] ?? '');
        $bioEn = trim($_POST['bio_en'] ?? '');

        $photo = 'default_therapist.png';
        $oldPhoto = null;
        if ($_POST['action'] === 'edit_therapist') {
            $oldStmt = $pdo->prepare("SELECT profile_photo FROM therapists WHERE id = ?");
            $oldStmt->execute([$tId]);
            $oldPhoto = $oldStmt->fetchColumn();
            if ($oldPhoto) {
                $photo = $oldPhoto;
            }
        }

        $uploadError = false;
        $newPhotoUploaded = false;
        $uploadDir = (defined('ASSETS_PATH') ? ASSETS_PATH : dirname(__DIR__, 2) . '/assets') . '/images/therapists/';
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = validate_and_save_upload($_FILES['profile_photo'], $uploadDir, 'therapist_', 'image');
            if ($uploadResult['success']) {
                $photo = $uploadResult['filename'];
                $newPhotoUploaded = true;
            } else {
                $uploadError = true;
                $errorMsg = __('فشل رفع صورة الأخصائي: صيغة غير مدعومة أو ملف غير صالح (JPG, PNG, WEBP, GIF فقط بحد أقصى 5 ميجابايت).', 'Therapist photo upload failed: unsupported format or invalid file (JPG, PNG, WEBP, GIF only up to 5MB).');
            }
        } elseif (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadError = true;
            $errorMsg = __('حدث خطأ أثناء رفع صورة الملف الشخصي.', 'An error occurred during photo upload.');
        }

        if (!$uploadError) {
            if ($_POST['action'] === 'add_therapist') {
                $stmt = $pdo->prepare("INSERT INTO therapists (branch_id, name_ar, name_en, specialty_ar, specialty_en, bio_ar, bio_en, qualification, years_experience, nationality, languages, profile_photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$branchId, $nameAr, $nameEn, $specialtyAr, $specialtyEn, $bioAr, $bioEn, $qual, $exp, $nat, $lang, $photo]);
                log_admin_action('therapists', 'add_therapist', 'therapists', (int)$pdo->lastInsertId(), ['name_en' => $nameEn]);
                $successMsg = __('تم إضافة الأخصائي بنجاح.', 'Therapist added successfully.');
            } else {
                $stmt = $pdo->prepare("UPDATE therapists SET branch_id=?, name_ar=?, name_en=?, specialty_ar=?, specialty_en=?, bio_ar=?, bio_en=?, qualification=?, years_experience=?, nationality=?, languages=?, profile_photo=? WHERE id=?");
                $stmt->execute([$branchId, $nameAr, $nameEn, $specialtyAr, $specialtyEn, $bioAr, $bioEn, $qual, $exp, $nat, $lang, $photo, $tId]);

                if ($newPhotoUploaded && $oldPhoto && strpos($oldPhoto, 'therapist_') === 0) {
                    $oldPath = $uploadDir . basename($oldPhoto);
                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }
                log_admin_action('therapists', 'edit_therapist', 'therapists', $tId, ['name_en' => $nameEn]);
                $successMsg = __('تم تحديث بيانات الأخصائي بنجاح.', 'Therapist updated successfully.');
            }
        }
    }
}

// Fetch Branches for the form
$branches = $pdo->query("SELECT id, name_ar, name_en FROM branches")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Therapists (optionally filtered by search term ?q=)
$searchQuery = trim($_GET['q'] ?? '');
$sql = "
    SELECT t.*, b.name_en AS branch_name_en, b.name_ar AS branch_name_ar 
    FROM therapists t 
    JOIN branches b ON t.branch_id = b.id";
$searchParams = [];
if ($searchQuery !== '') {
    $sql .= " WHERE t.name_ar LIKE ? OR t.name_en LIKE ? OR t.specialty_ar LIKE ? OR t.specialty_en LIKE ? OR t.qualification LIKE ? OR b.name_ar LIKE ? OR b.name_en LIKE ?";
    $like = '%' . $searchQuery . '%';
    $searchParams = [$like, $like, $like, $like, $like, $like, $like];
}
$sql .= " ORDER BY t.name_en ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($searchParams);
$therapists = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="dashboard-sections animate__animated animate__fadeInUp">
    <?php require_once __DIR__ . '/_therapists_form.php'; ?>

    <?php require_once __DIR__ . '/_therapists_table.php'; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
