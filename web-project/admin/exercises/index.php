<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation & Application Logic / Admin
 * Description: Manage Home Exercises
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/permissions.php';
$currentModule = 'exercises';
require_module_access('exercises');
require_once dirname(__DIR__) . '/includes/header.php';

$pdo = Database::getConnection();

// Ensure multi-video table exists
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `exercise_videos` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `exercise_id` INT UNSIGNED NOT NULL,
        `video_type` ENUM('embed', 'mp4') NOT NULL DEFAULT 'embed',
        `video_url` VARCHAR(255) NOT NULL,
        `title_ar` VARCHAR(150) DEFAULT NULL,
        `title_en` VARCHAR(150) DEFAULT NULL,
        `display_order` INT UNSIGNED NOT NULL DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT `fk_video_exercise` FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB
");

function normalize_exercise_video_url(string $url): string {
    $url = trim($url);
    if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/)([A-Za-z0-9_-]{6,})#i', $url, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }
    return $url;
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired or invalid CSRF token, please try again.');
    } else {
        require_action_access('exercises', (string)$_POST['action']);
    }

    if (isset($errorMsg)) {
        // CSRF failed; skip mutation.
    } elseif ($_POST['action'] === 'toggle_status' && isset($_POST['exercise_id'])) {
        $eId = (int)$_POST['exercise_id'];
        // Fetch current status
        $stmt = $pdo->prepare("SELECT is_published FROM exercises WHERE id = ?");
        $stmt->execute([$eId]);
        $current = $stmt->fetchColumn();
        
        $newStatus = ($current == 1) ? 0 : 1;
        
        $updateStmt = $pdo->prepare("UPDATE exercises SET is_published = ? WHERE id = ?");
        $updateStmt->execute([$newStatus, $eId]);
        log_admin_action('exercises', 'toggle_status', 'exercises', $eId, ['is_published' => $newStatus]);
        
        $successMsg = __('تم تحديث حالة التمرين بنجاح.', 'Exercise status updated successfully.');
    } elseif ($_POST['action'] === 'delete_exercise' && isset($_POST['exercise_id'])) {
        $eId = (int)$_POST['exercise_id'];
        $stmt = $pdo->prepare("DELETE FROM exercises WHERE id = ?");
        $stmt->execute([$eId]);
        log_admin_action('exercises', 'delete_exercise', 'exercises', $eId);
        $successMsg = __('تم حذف التمرين بنجاح.', 'Exercise deleted successfully.');
    } elseif ($_POST['action'] === 'add_exercise' || $_POST['action'] === 'edit_exercise') {
        $eId = isset($_POST['exercise_id']) ? (int)$_POST['exercise_id'] : 0;
        
        $catId = (int)($_POST['category_id'] ?? 1);
        $titleAr = $_POST['title_ar'] ?? '';
        $titleEn = $_POST['title_en'] ?? '';
        $muscleAr = $_POST['muscle_target_ar'] ?? '';
        $muscleEn = $_POST['muscle_target_en'] ?? '';
        $difficulty = $_POST['difficulty_level'] ?? 'beginner';
        $instructionsAr = $_POST['instructions_ar'] ?? '';
        $instructionsEn = $_POST['instructions_en'] ?? '';
        $sets = (int)($_POST['default_sets'] ?? 3);
        $reps = (int)($_POST['default_reps'] ?? 10);
        $precautionsAr = $_POST['precautions_ar'] ?? '';
        $precautionsEn = $_POST['precautions_en'] ?? '';
        
        $thumbnail = 'default_exercise.jpg';
        $videoType = 'embed';
        $videoUrl = '';
        
        if ($_POST['action'] === 'edit_exercise') {
            $stmt = $pdo->prepare("SELECT thumbnail_image, video_type, video_url FROM exercises WHERE id = ?");
            $stmt->execute([$eId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                $thumbnail = $existing['thumbnail_image'];
                $videoType = $existing['video_type'];
                $videoUrl = $existing['video_url'];
            }
        }
        
        // Handle Thumbnail Upload securely
        $uploadFailed = false;
        if (isset($_FILES['thumbnail_image']) && $_FILES['thumbnail_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = (defined('ASSETS_PATH') ? ASSETS_PATH : dirname(__DIR__, 2) . '/assets') . '/images/exercises/';
            if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
            $thumbRes = validate_and_save_upload($_FILES['thumbnail_image'], $uploadDir, 'ex_thumb_', 'image');
            if ($thumbRes['success']) {
                $thumbnail = $thumbRes['filename'];
            } else {
                $uploadFailed = true;
                $errorMsg = __('فشل رفع الصورة المصغرة: صيغة غير مدعومة أو ملف غير صالح (JPG, PNG, WEBP, GIF فقط بحد أقصى 5 ميجابايت).', 'Thumbnail upload failed: unsupported format or invalid file (JPG, PNG, WEBP, GIF only up to 5MB).');
            }
        } elseif (isset($_FILES['thumbnail_image']) && $_FILES['thumbnail_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadFailed = true;
            $errorMsg = __('حدث خطأ أثناء رفع الصورة المصغرة.', 'An error occurred during thumbnail upload.');
        }

        // Collect new multi-video rows (YouTube embeds & uploaded MP4/WEBM files)
        $newVideos = [];
        $uploadDirVid = (defined('ASSETS_PATH') ? ASSETS_PATH : dirname(__DIR__, 2) . '/assets') . '/videos/exercises/';
        $vTypes = $_POST['video_types'] ?? [];
        $vUrls = $_POST['video_urls'] ?? [];
        $vTitles = $_POST['video_titles'] ?? [];

        if (!$uploadFailed && is_array($vTypes)) {
            foreach ($vTypes as $idx => $vTypeRaw) {
                $vType = ($vTypeRaw === 'mp4') ? 'mp4' : 'embed';
                $vTitle = trim($vTitles[$idx] ?? '');

                if ($vType === 'embed') {
                    $rawUrl = trim($vUrls[$idx] ?? '');
                    if ($rawUrl !== '') {
                        $newVideos[] = [
                            'video_type' => 'embed',
                            'video_url'  => normalize_exercise_video_url($rawUrl),
                            'title_ar'   => $vTitle !== '' ? $vTitle : null,
                            'title_en'   => $vTitle !== '' ? $vTitle : null,
                        ];
                    }
                } else {
                    if (isset($_FILES['video_files']['error'][$idx]) && $_FILES['video_files']['error'][$idx] !== UPLOAD_ERR_NO_FILE) {
                        if ($_FILES['video_files']['error'][$idx] === UPLOAD_ERR_OK) {
                            if (!is_dir($uploadDirVid)) @mkdir($uploadDirVid, 0755, true);
                            $fileEntry = [
                                'name'     => $_FILES['video_files']['name'][$idx],
                                'type'     => $_FILES['video_files']['type'][$idx],
                                'tmp_name' => $_FILES['video_files']['tmp_name'][$idx],
                                'error'    => $_FILES['video_files']['error'][$idx],
                                'size'     => $_FILES['video_files']['size'][$idx],
                            ];
                            $vidRes = validate_and_save_upload($fileEntry, $uploadDirVid, 'ex_vid_', 'video', 52428800);
                            if ($vidRes['success']) {
                                $newVideos[] = [
                                    'video_type' => 'mp4',
                                    'video_url'  => $vidRes['filename'],
                                    'title_ar'   => $vTitle !== '' ? $vTitle : null,
                                    'title_en'   => $vTitle !== '' ? $vTitle : null,
                                ];
                            } else {
                                $uploadFailed = true;
                                $errorMsg = __('فشل رفع ملف الفيديو: يجب أن يكون بتنسيق MP4 أو WEBM وبحجم لا يتجاوز 50 ميجابايت.', 'Video upload failed: file must be MP4 or WEBM format up to 50MB.');
                                break;
                            }
                        } else {
                            $uploadFailed = true;
                            $errorMsg = __('حدث خطأ أثناء رفع ملف الفيديو (تأكد أن حجم الملف ضمن المسموح به).', 'An error occurred during video upload (check file size limit).');
                            break;
                        }
                    }
                }
            }
        }

        if (!$uploadFailed) {
            if ($_POST['action'] === 'add_exercise') {
                if (!empty($newVideos)) {
                    $videoType = $newVideos[0]['video_type'];
                    $videoUrl = $newVideos[0]['video_url'];
                }
                $stmt = $pdo->prepare("INSERT INTO exercises (category_id, title_ar, title_en, muscle_target_ar, muscle_target_en, difficulty_level, video_type, video_url, thumbnail_image, instructions_ar, instructions_en, default_sets, default_reps, precautions_ar, precautions_en) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$catId, $titleAr, $titleEn, $muscleAr, $muscleEn, $difficulty, $videoType, $videoUrl, $thumbnail, $instructionsAr, $instructionsEn, $sets, $reps, $precautionsAr, $precautionsEn]);
                $newExerciseId = (int)$pdo->lastInsertId();

                if (!empty($newVideos)) {
                    $insVid = $pdo->prepare("INSERT INTO exercise_videos (exercise_id, video_type, video_url, title_ar, title_en, display_order) VALUES (?, ?, ?, ?, ?, ?)");
                    foreach ($newVideos as $order => $v) {
                        $insVid->execute([$newExerciseId, $v['video_type'], $v['video_url'], $v['title_ar'], $v['title_en'], $order + 1]);
                    }
                }
                log_admin_action('exercises', 'add_exercise', 'exercises', $newExerciseId, ['title_en' => $titleEn]);
                $successMsg = __('تم إضافة التمرين بنجاح.', 'Exercise added successfully.');
            } else {
                // Ensure legacy primary video is in exercise_videos if table was empty for this exercise
                $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM exercise_videos WHERE exercise_id = ?");
                $cntStmt->execute([$eId]);
                if ((int)$cntStmt->fetchColumn() === 0 && !empty($videoUrl)) {
                    $pdo->prepare("INSERT INTO exercise_videos (exercise_id, video_type, video_url, display_order) VALUES (?, ?, ?, 1)")
                        ->execute([$eId, $videoType, $videoUrl]);
                }

                // Delete selected existing videos
                $deleteIds = $_POST['delete_video_ids'] ?? [];
                if (is_array($deleteIds) && !empty($deleteIds)) {
                    $delCheck = $pdo->prepare("SELECT id, video_type, video_url FROM exercise_videos WHERE id = ? AND exercise_id = ?");
                    $delExec = $pdo->prepare("DELETE FROM exercise_videos WHERE id = ? AND exercise_id = ?");
                    foreach ($deleteIds as $delId) {
                        $delId = (int)$delId;
                        $delCheck->execute([$delId, $eId]);
                        $row = $delCheck->fetch(PDO::FETCH_ASSOC);
                        if ($row) {
                            if ($row['video_type'] === 'mp4' && strpos($row['video_url'], 'ex_vid_') === 0) {
                                $vPath = $uploadDirVid . basename($row['video_url']);
                                if (is_file($vPath)) @unlink($vPath);
                            }
                            $delExec->execute([$delId, $eId]);
                        }
                    }
                }

                // Append newly uploaded/added videos
                if (!empty($newVideos)) {
                    $maxOrderStmt = $pdo->prepare("SELECT COALESCE(MAX(display_order), 0) FROM exercise_videos WHERE exercise_id = ?");
                    $maxOrderStmt->execute([$eId]);
                    $orderBase = (int)$maxOrderStmt->fetchColumn();
                    $insVid = $pdo->prepare("INSERT INTO exercise_videos (exercise_id, video_type, video_url, title_ar, title_en, display_order) VALUES (?, ?, ?, ?, ?, ?)");
                    foreach ($newVideos as $idx => $v) {
                        $insVid->execute([$eId, $v['video_type'], $v['video_url'], $v['title_ar'], $v['title_en'], $orderBase + $idx + 1]);
                    }
                }

                // Sync primary video fields on exercises table with first remaining video
                $firstStmt = $pdo->prepare("SELECT video_type, video_url FROM exercise_videos WHERE exercise_id = ? ORDER BY display_order ASC, id ASC LIMIT 1");
                $firstStmt->execute([$eId]);
                $firstVid = $firstStmt->fetch(PDO::FETCH_ASSOC);
                if ($firstVid) {
                    $videoType = $firstVid['video_type'];
                    $videoUrl = $firstVid['video_url'];
                } else {
                    $videoType = 'embed';
                    $videoUrl = '';
                }

                $stmt = $pdo->prepare("UPDATE exercises SET category_id=?, title_ar=?, title_en=?, muscle_target_ar=?, muscle_target_en=?, difficulty_level=?, video_type=?, video_url=?, thumbnail_image=?, instructions_ar=?, instructions_en=?, default_sets=?, default_reps=?, precautions_ar=?, precautions_en=? WHERE id=?");
                $stmt->execute([$catId, $titleAr, $titleEn, $muscleAr, $muscleEn, $difficulty, $videoType, $videoUrl, $thumbnail, $instructionsAr, $instructionsEn, $sets, $reps, $precautionsAr, $precautionsEn, $eId]);
                log_admin_action('exercises', 'edit_exercise', 'exercises', $eId, ['title_en' => $titleEn]);
                $successMsg = __('تم تحديث التمرين بنجاح.', 'Exercise updated successfully.');
            }
        }
    }
}

// Fetch Categories for the form
$categories = $pdo->query("SELECT id, name_ar, name_en FROM exercise_categories")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Exercises
$stmt = $pdo->query("
    SELECT e.*, c.name_ar AS cat_name_ar, c.name_en AS cat_name_en 
    FROM exercises e 
    LEFT JOIN exercise_categories c ON e.category_id = c.id
    ORDER BY e.created_at DESC
");
$exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Attach exercise videos to each exercise for the admin table & edit form
$vidRows = $pdo->query("SELECT * FROM exercise_videos ORDER BY display_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
$videosByEx = [];
foreach ($vidRows as $vr) {
    $videosByEx[(int)$vr['exercise_id']][] = $vr;
}
foreach ($exercises as &$exItem) {
    $exId = (int)$exItem['id'];
    if (!empty($videosByEx[$exId])) {
        $exItem['videos'] = $videosByEx[$exId];
    } elseif (!empty($exItem['video_url'])) {
        $exItem['videos'] = [[
            'id' => 0,
            'video_type' => $exItem['video_type'] ?? 'embed',
            'video_url' => $exItem['video_url'],
            'title_ar' => '',
            'title_en' => ''
        ]];
    } else {
        $exItem['videos'] = [];
    }
}
unset($exItem);

?>
<!-- Load dotLottie for empty states -->
<script type="module" src="https://unpkg.com/@lottiefiles/dotlottie-wc@latest/dist/dotlottie-wc.js"></script>
<!-- Load GSAP -->
<script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js"></script>

<div class="dashboard-sections">
    <?php require_once __DIR__ . '/_exercises_form.php'; ?>

    <?php require_once __DIR__ . '/_exercises_table.php'; ?>
</div>

<?php require_once __DIR__ . '/_exercises_scripts.php'; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
