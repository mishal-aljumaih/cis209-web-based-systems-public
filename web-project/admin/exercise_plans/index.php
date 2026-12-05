<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation & Application Logic / Admin Portal
 * Description: Prescribe and manage personalized rehabilitation exercise plans for patients
 *              with strict role & therapist ownership isolation.
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/permissions.php';
$currentModule = 'exercise_plans';
require_module_access('exercise_plans');

$pageTitle = __('خطط التمارين للمرضى', 'Patient Exercise Plans');
require_once dirname(__DIR__) . '/includes/header.php';

$pdo = Database::getConnection();
$role = current_role();
$linkedTherapistId = ($role === 'therapist') ? get_linked_therapist_id() : null;
$isDemoTherapist = is_demo_therapist_account();
$isUnlinkedProductionTherapist = ($role === 'therapist' && $linkedTherapistId === null && !$isDemoTherapist);
$canViewAllPlans = ($role === 'admin') || $isDemoTherapist;

// Enforce URL query scope authorization before rendering or mutating
$requestedScope = trim((string)($_GET['scope'] ?? ''));
$requestedTherapistId = isset($_GET['therapist_id']) ? (int)$_GET['therapist_id'] : 0;

if ($role === 'therapist' && $linkedTherapistId !== null) {
    if ($requestedScope === 'all' || ($requestedTherapistId > 0 && $requestedTherapistId !== $linkedTherapistId)) {
        abort_admin_forbidden();
    }
} elseif ($isUnlinkedProductionTherapist) {
    if ($requestedScope === 'all' || $requestedTherapistId > 0) {
        abort_admin_forbidden();
    }
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.');
    } else {
        $postAction = (string)$_POST['action'];
        require_action_access('exercise_plans', $postAction);
        if ($isUnlinkedProductionTherapist) {
            abort_admin_forbidden();
        }
    }

    if (!isset($errorMsg) && $_POST['action'] === 'assign_exercise') {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $therapistId = !empty($_POST['therapist_id']) ? (int)$_POST['therapist_id'] : null;

        if ($role === 'therapist' && $linkedTherapistId !== null) {
            if ($therapistId !== null && $therapistId !== $linkedTherapistId) {
                abort_admin_forbidden();
            }
            $therapistId = $linkedTherapistId;
        }

        $exerciseId = (int)($_POST['exercise_id'] ?? 0);
        $sets = max(1, (int)($_POST['sets'] ?? 3));
        $reps = max(1, (int)($_POST['reps'] ?? 10));
        $frequency = trim((string)($_POST['frequency'] ?? 'Once daily'));
        $notes = trim((string)($_POST['doctor_notes'] ?? ''));

        if ($patientId > 0 && $exerciseId > 0) {
            $stmt = $pdo->prepare("
                INSERT INTO patient_exercise_plans
                (patient_id, therapist_id, exercise_id, sets, reps, frequency, doctor_notes, status, assigned_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?)
            ");
            $todayRiyadh = riyadh_today_bounds()['date'];
            $stmt->execute([$patientId, $therapistId, $exerciseId, $sets, $reps, $frequency, $notes, $todayRiyadh]);
            log_admin_action('exercise_plans', 'assign_exercise', 'patient_exercise_plans', (int)$pdo->lastInsertId(), ['patient_id' => $patientId, 'therapist_id' => $therapistId, 'exercise_id' => $exerciseId]);
            $successMsg = __('تم تخصيص التمرين للمريض بنجاح.', 'Exercise prescribed to patient successfully.');
        } else {
            $errorMsg = __('يرجى اختيار المريض والتمرين.', 'Please select both patient and exercise.');
        }
    } elseif (!isset($errorMsg) && $_POST['action'] === 'delete_plan' && !empty($_POST['plan_id'])) {
        $pId = (int)$_POST['plan_id'];
        if ($role === 'therapist' && $linkedTherapistId !== null) {
            $ownStmt = $pdo->prepare("SELECT therapist_id FROM patient_exercise_plans WHERE id = ? LIMIT 1");
            $ownStmt->execute([$pId]);
            $ownerTid = $ownStmt->fetchColumn();
            if ($ownerTid === false || (int)$ownerTid !== $linkedTherapistId) {
                abort_admin_forbidden();
            }
        }
        $stmt = $pdo->prepare("DELETE FROM patient_exercise_plans WHERE id = ?");
        $stmt->execute([$pId]);
        log_admin_action('exercise_plans', 'delete_plan', 'patient_exercise_plans', $pId);
        $successMsg = __('تم حذف التمرين من خطة المريض.', 'Exercise removed from patient plan.');
    } elseif (!isset($errorMsg) && $_POST['action'] === 'update_plan_status' && !empty($_POST['plan_id'])) {
        $pId = (int)$_POST['plan_id'];
        if ($role === 'therapist' && $linkedTherapistId !== null) {
            $ownStmt = $pdo->prepare("SELECT therapist_id FROM patient_exercise_plans WHERE id = ? LIMIT 1");
            $ownStmt->execute([$pId]);
            $ownerTid = $ownStmt->fetchColumn();
            if ($ownerTid === false || (int)$ownerTid !== $linkedTherapistId) {
                abort_admin_forbidden();
            }
        }
        $newStatus = in_array($_POST['status'] ?? '', ['active', 'completed', 'paused'], true) ? $_POST['status'] : 'active';
        $stmt = $pdo->prepare("UPDATE patient_exercise_plans SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $pId]);
        log_admin_action('exercise_plans', 'update_plan_status', 'patient_exercise_plans', $pId, ['status' => $newStatus]);
        $successMsg = __('تم تحديث حالة الخطة بنجاح.', 'Plan status updated successfully.');
    }
}

// Fetch lists for dropdowns
$patients = $pdo->query("
    SELECT u.id, u.username, u.email, p.full_name_ar, p.full_name_en
    FROM users u
    LEFT JOIN patient_profiles p ON u.id = p.user_id
    WHERE u.role = 'patient'
    ORDER BY u.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

if ($role === 'therapist' && $linkedTherapistId !== null) {
    $thStmt = $pdo->prepare("SELECT id, name_ar, name_en, specialty_ar, specialty_en FROM therapists WHERE id = ? LIMIT 1");
    $thStmt->execute([$linkedTherapistId]);
    $therapists = $thStmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $therapists = $pdo->query("
        SELECT id, name_ar, name_en, specialty_ar, specialty_en
        FROM therapists
        ORDER BY name_en ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

$exercises = $pdo->query("
    SELECT id, title_ar, title_en, default_sets, default_reps, difficulty_level
    FROM exercises
    WHERE is_published = 1
    ORDER BY title_en ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Filters
$selectedPatientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
if ($role === 'therapist' && $linkedTherapistId !== null) {
    $selectedTherapistId = $linkedTherapistId;
    $activeScope = 'mine';
} elseif ($canViewAllPlans) {
    $selectedTherapistId = $requestedTherapistId;
    $activeScope = ($requestedScope === 'mine' && $selectedTherapistId > 0) ? 'therapist' : ($selectedTherapistId > 0 ? 'therapist' : 'all');
} else {
    $selectedTherapistId = 0;
    $activeScope = 'none';
}

// Fetch prescribed plans with strict server-side scope
$query = "
    SELECT pep.*,
           u.username, u.phone AS patient_phone,
           p.full_name_ar AS patient_name_ar, p.full_name_en AS patient_name_en,
           e.title_ar AS exercise_title_ar, e.title_en AS exercise_title_en,
           t.name_ar AS therapist_name_ar, t.name_en AS therapist_name_en
    FROM patient_exercise_plans pep
    JOIN users u ON pep.patient_id = u.id
    LEFT JOIN patient_profiles p ON u.id = p.user_id
    JOIN exercises e ON pep.exercise_id = e.id
    LEFT JOIN therapists t ON pep.therapist_id = t.id
";
$where = [];
$params = [];

if ($isUnlinkedProductionTherapist) {
    $where[] = "1 = 0";
} elseif ($role === 'therapist' && $linkedTherapistId !== null) {
    $where[] = "pep.therapist_id = ?";
    $params[] = $linkedTherapistId;
} elseif ($selectedTherapistId > 0) {
    $where[] = "pep.therapist_id = ?";
    $params[] = $selectedTherapistId;
}

if ($selectedPatientId > 0) {
    $where[] = "pep.patient_id = ?";
    $params[] = $selectedPatientId;
}

if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}
$query .= " ORDER BY pep.id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content-wrapper" style="padding: 1.5rem;">
    <?php if ($isDemoTherapist): ?>
        <div class="alert alert-info" style="background: rgba(5, 191, 219, 0.1); color: var(--clr-primary); padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; border: 1px solid rgba(5, 191, 219, 0.3);">
            <?= __('وضع الأخصائي التجريبي: يمكنك عرض جميع الخطط واختيار الأخصائي المشرف للعرض التوضيحي.', 'Demo Therapist Mode: Viewing and prescribing across therapists is enabled for this dedicated demo account.') ?>
        </div>
    <?php elseif ($isUnlinkedProductionTherapist): ?>
        <div class="alert alert-warning" style="background: rgba(245, 158, 11, 0.12); color: #92400e; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; border: 1px solid rgba(245, 158, 11, 0.35);">
            <?= __('هذا الحساب غير مرتبط بملف أخصائي في النظام. يرجى التواصل مع المدير العام لربط الحساب.', 'This therapist account is not linked to a therapist profile. Please contact Main Admin.') ?>
        </div>
    <?php endif; ?>

    <!-- Feedback Alerts -->
    <?php if (isset($successMsg)): ?>
        <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.1); color: var(--clr-success); padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;">
            <?= e($successMsg) ?>
        </div>
    <?php endif; ?>
    <?php if (isset($errorMsg)): ?>
        <div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.1); color: var(--clr-danger); padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;">
            <?= e($errorMsg) ?>
        </div>
    <?php endif; ?>

    <!-- Action Bar & Add Form Toggle -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
        <div>
            <h2 style="margin: 0; color: var(--clr-primary);"><?= __('إدارة خطط التمارين المنزلية', 'Prescribe Home Exercise Plans') ?></h2>
            <p style="margin: 4px 0 0; color: var(--clr-text-muted); font-size: 0.9rem;">
                <?= __('تخصيص التمارين لكل مريض مع عدد المجموعات والتكرارات والتوجيهات الطبية', 'Assign custom exercises per patient with dosage, frequency, and clinical notes') ?>
            </p>
        </div>
        <?php if (!$isUnlinkedProductionTherapist): ?>
            <button type="button" class="btn btn-primary" data-action="toggleDisplay" data-target="assignPlanCard">
                + <?= __('تخصيص تمرين جديد لمريض', 'Prescribe Exercise to Patient') ?>
            </button>
        <?php endif; ?>
    </div>

    <?php if (!$isUnlinkedProductionTherapist): ?>
        <?php require_once __DIR__ . '/_plans_form.php'; ?>
    <?php endif; ?>

    <?php require_once __DIR__ . '/_plans_table.php'; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
