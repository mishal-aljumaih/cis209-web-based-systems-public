<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation & Application Logic / Admin
 * Description: CMS manager for Daily Rehab Tip, Announcements, Offers, and News.
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/permissions.php';
$currentModule = 'cms';
require_module_access('cms');
//$pageTitle = __('المحتوى اليومي (CMS)', 'CMS Content');
require_once dirname(__DIR__) . '/includes/header.php';

$pdo = Database::getConnection();

// Handle Form Submissions (Add, Edit, Toggle Status, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired or invalid CSRF token, please try again.');
    } else {
        require_action_access('cms', (string)$_POST['action']);
    }

    if (isset($errorMsg)) {
        // CSRF failed; skip mutation.
    } elseif ($_POST['action'] === 'toggle_status' && isset($_POST['cms_id'])) {
        $cId = (int)$_POST['cms_id'];
        $stmt = $pdo->prepare("SELECT is_active FROM site_cms WHERE id = ?");
        $stmt->execute([$cId]);
        $current = $stmt->fetchColumn();
        
        $newStatus = ($current == 1) ? 0 : 1;
        
        $updateStmt = $pdo->prepare("UPDATE site_cms SET is_active = ? WHERE id = ?");
        $updateStmt->execute([$newStatus, $cId]);
        log_admin_action('cms', 'toggle_status', 'site_cms', $cId, ['is_active' => $newStatus]);
        
        $successMsg = __('تم تحديث الحالة بنجاح.', 'Status updated successfully.');
    } elseif ($_POST['action'] === 'delete_cms' && isset($_POST['cms_id'])) {
        $cId = (int)$_POST['cms_id'];
        $stmt = $pdo->prepare("DELETE FROM site_cms WHERE id = ?");
        $stmt->execute([$cId]);
        log_admin_action('cms', 'delete_cms', 'site_cms', $cId);
        $successMsg = __('تم حذف المحتوى بنجاح.', 'Content deleted successfully.');
    } elseif ($_POST['action'] === 'add_cms' || $_POST['action'] === 'edit_cms') {
        $contentType = $_POST['content_type'] ?? 'daily_rehab_tip';
        $titleAr = $_POST['title_ar'] ?? '';
        $titleEn = $_POST['title_en'] ?? '';
        $contentAr = $_POST['content_ar'] ?? '';
        $contentEn = $_POST['content_en'] ?? '';
        $badgeText = $_POST['badge_text'] ?? '';
        $validFrom = $_POST['valid_from'] ?? date('Y-m-d');
        $validUntil = $_POST['valid_until'] ?? date('Y-m-d');
        
        // Handle Image Upload securely
        $photo = '';
        $uploadError = false;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = (defined('ASSETS_PATH') ? ASSETS_PATH : dirname(__DIR__, 2) . '/assets') . '/images/cms/';
            $uploadResult = validate_and_save_upload($_FILES['image'], $uploadDir, 'cms_', 'image');
            if ($uploadResult['success']) {
                $photo = $uploadResult['filename'];
            } else {
                $uploadError = true;
                $errorMsg = __('فشل رفع الصورة: صيغة غير مدعومة أو ملف غير صالح (JPG, PNG, WEBP, GIF فقط بحد أقصى 5 ميجابايت).', 'Image upload failed: unsupported format or invalid file (JPG, PNG, WEBP, GIF only up to 5MB).');
            }
        } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadError = true;
            $errorMsg = __('حدث خطأ أثناء رفع الصورة.', 'An error occurred during file upload.');
        }

        if (!$uploadError) {
            if ($_POST['action'] === 'add_cms') {
                $stmt = $pdo->prepare("INSERT INTO site_cms (content_type, title_ar, title_en, content_ar, content_en, image_url, badge_text, valid_from, valid_until) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$contentType, $titleAr, $titleEn, $contentAr, $contentEn, $photo ?: null, $badgeText, $validFrom, $validUntil]);
                log_admin_action('cms', 'add_cms', 'site_cms', (int)$pdo->lastInsertId(), ['type' => $contentType]);
                $successMsg = __('تم إضافة المحتوى بنجاح.', 'Content added successfully.');
            } else {
                $cId = (int)$_POST['cms_id'];
                if ($photo) {
                    $stmt = $pdo->prepare("UPDATE site_cms SET content_type=?, title_ar=?, title_en=?, content_ar=?, content_en=?, image_url=?, badge_text=?, valid_from=?, valid_until=? WHERE id=?");
                    $stmt->execute([$contentType, $titleAr, $titleEn, $contentAr, $contentEn, $photo, $badgeText, $validFrom, $validUntil, $cId]);
                } else {
                    $stmt = $pdo->prepare("UPDATE site_cms SET content_type=?, title_ar=?, title_en=?, content_ar=?, content_en=?, badge_text=?, valid_from=?, valid_until=? WHERE id=?");
                    $stmt->execute([$contentType, $titleAr, $titleEn, $contentAr, $contentEn, $badgeText, $validFrom, $validUntil, $cId]);
                }
                log_admin_action('cms', 'edit_cms', 'site_cms', $cId, ['type' => $contentType]);
                $successMsg = __('تم تحديث المحتوى بنجاح.', 'Content updated successfully.');
            }
        }
    }
}

// Fetch CMS Items
$stmt = $pdo->query("SELECT * FROM site_cms ORDER BY created_at DESC");
$cmsItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Types Array for localization
$types = [
    'announcement' => __('إعلان', 'Announcement'),
    'promo_offer' => __('عرض ترويجي', 'Promo Offer'),
    'daily_rehab_tip' => __('نصيحة يومية', 'Daily Rehab Tip'),
    'news' => __('أخبار', 'News')
];
?>

<!-- Import dotLottie for empty states -->
<script src="https://unpkg.com/@lottiefiles/dotlottie-wc@latest/dist/dotlottie-wc.js" type="module"></script>
<!-- Import GSAP -->
<script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js"></script>

<div class="dashboard-sections" id="cms-dashboard">
    
    <?php require_once __DIR__ . '/_cms_form.php'; ?>

    <?php require_once __DIR__ . '/_cms_table.php'; ?>
</div>

<?php require_once __DIR__ . '/_cms_scripts.php'; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
