<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation & Application Logic / Admin
 * Description: Homepage Feedback & Ratings Dashboard (Registered vs Guest filter + KPIs)
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/permissions.php';
$currentModule = 'feedback';
require_module_access('feedback');
$pageTitle = __('تقييمات الموقع', 'Site Feedback');
require_once dirname(__DIR__) . '/includes/header.php';

$pdo = Database::getConnection();

// Handle Delete Actions (Site Feedback, Therapist Ratings, Product Reviews)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.');
    } else {
        require_action_access('feedback', (string)$_POST['action']);

        if ($_POST['action'] === 'delete_feedback') {
            $fbId = filter_input(INPUT_POST, 'feedback_id', FILTER_VALIDATE_INT);
            if ($fbId) {
                $pdo->prepare("DELETE FROM site_feedback WHERE id = ?")->execute([$fbId]);
                log_admin_action('feedback', 'delete_feedback', 'site_feedback', (int)$fbId);
                $successMsg = __('تم حذف التقييم بنجاح.', 'Feedback deleted successfully.');
            }
        } elseif ($_POST['action'] === 'delete_therapist_rating') {
            $trId = filter_input(INPUT_POST, 'rating_id', FILTER_VALIDATE_INT);
            if ($trId) {
                $pdo->prepare("DELETE FROM therapist_ratings WHERE id = ?")->execute([$trId]);
                log_admin_action('feedback', 'delete_therapist_rating', 'therapist_ratings', (int)$trId);
                $successMsg = __('تم حذف تقييم الأخصائي بنجاح.', 'Therapist rating deleted successfully.');
            }
        } elseif ($_POST['action'] === 'delete_product_review') {
            $prId = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT);
            if ($prId) {
                $pdo->prepare("DELETE FROM product_reviews WHERE id = ?")->execute([$prId]);
                log_admin_action('feedback', 'delete_product_review', 'product_reviews', (int)$prId);
                $successMsg = __('تم حذف مراجعة المنتج بنجاح.', 'Product review deleted successfully.');
            }
        }
    }
}

// Filters
$userType = $_GET['user_type'] ?? 'all';
$ratingFilter = filter_input(INPUT_GET, 'rating', FILTER_VALIDATE_INT);

// Overall KPIs
$kpiStmt = $pdo->query("
    SELECT COUNT(*) AS total_count,
           COALESCE(ROUND(AVG(rating), 2), 0) AS avg_rating,
           SUM(CASE WHEN is_registered = 1 THEN 1 ELSE 0 END) AS registered_count,
           SUM(CASE WHEN is_registered = 0 THEN 1 ELSE 0 END) AS guest_count
    FROM site_feedback
");
$kpis = $kpiStmt->fetch() ?: [
    'total_count' => 0,
    'avg_rating' => 0,
    'registered_count' => 0,
    'guest_count' => 0,
];

// Filtered List
$sql = "
    SELECT sf.*, UNIX_TIMESTAMP(sf.created_at) AS created_unix,
           u.username, u.email, b.name_ar AS branch_name_ar, b.name_en AS branch_name_en
    FROM site_feedback sf
    LEFT JOIN users u ON sf.user_id = u.id
    LEFT JOIN branches b ON sf.branch_id = b.id
    WHERE 1=1
";
$params = [];

if ($userType === 'registered') {
    $sql .= " AND sf.is_registered = 1";
} elseif ($userType === 'guest') {
    $sql .= " AND sf.is_registered = 0";
}

if ($ratingFilter && $ratingFilter >= 1 && $ratingFilter <= 5) {
    $sql .= " AND sf.rating = ?";
    $params[] = $ratingFilter;
}

$sql .= " ORDER BY sf.created_at DESC, sf.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$feedbacks = $stmt->fetchAll();

// Therapist Ratings
$therapistRatings = $pdo->query("
    SELECT tr.*, UNIX_TIMESTAMP(tr.created_at) AS created_unix,
           t.name_ar AS therapist_ar, t.name_en AS therapist_en, u.username
    FROM therapist_ratings tr
    JOIN therapists t ON tr.therapist_id = t.id
    LEFT JOIN users u ON tr.user_id = u.id
    ORDER BY tr.created_at DESC, tr.id DESC
")->fetchAll();

// Product Reviews
$productReviews = $pdo->query("
    SELECT pr.*, UNIX_TIMESTAMP(pr.created_at) AS created_unix,
           p.name_ar AS product_ar, p.name_en AS product_en, u.username
    FROM product_reviews pr
    JOIN products p ON pr.product_id = p.id
    LEFT JOIN users u ON pr.user_id = u.id
    ORDER BY pr.created_at DESC, pr.id DESC
")->fetchAll();
?>

<div class="dashboard-sections">
    <?php if (isset($successMsg)): ?>
        <div class="alert alert-success" style="margin-bottom: 1rem;"><?= e($successMsg) ?></div>
    <?php endif; ?>
    <?php if (isset($errorMsg)): ?>
        <div class="alert alert-danger" style="margin-bottom: 1rem;"><?= e($errorMsg) ?></div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <div class="card" style="padding: 1.25rem; text-align: center;">
            <div style="font-size: 0.85rem; color: var(--clr-text-muted);"><?= __('إجمالي التقييمات', 'Total Feedback') ?></div>
            <div style="font-size: 2rem; font-weight: 800; color: var(--clr-primary);"><?= (int)$kpis['total_count'] ?></div>
        </div>
        <div class="card" style="padding: 1.25rem; text-align: center;">
            <div style="font-size: 0.85rem; color: var(--clr-text-muted);"><?= __('متوسط التقييم', 'Average Rating') ?></div>
            <div style="font-size: 2rem; font-weight: 800; color: #f59e0b;"><?= number_format((float)$kpis['avg_rating'], 2) ?> / 5</div>
        </div>
        <div class="card" style="padding: 1.25rem; text-align: center;">
            <div style="font-size: 0.85rem; color: var(--clr-text-muted);"><?= __('مستخدمون مسجلون', 'Registered Users') ?></div>
            <div style="font-size: 2rem; font-weight: 800; color: var(--clr-success);"><?= (int)$kpis['registered_count'] ?></div>
        </div>
        <div class="card" style="padding: 1.25rem; text-align: center;">
            <div style="font-size: 0.85rem; color: var(--clr-text-muted);"><?= __('زوار غير مسجلين', 'Guest Visitors') ?></div>
            <div style="font-size: 2rem; font-weight: 800; color: var(--clr-secondary);"><?= (int)$kpis['guest_count'] ?></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card" style="padding: 1rem 1.25rem; margin-bottom: 1.5rem;">
        <form method="GET" style="display: flex; gap: 1rem; align-items: end; flex-wrap: wrap;">
            <div>
                <label for="user_type" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px;"><?= __('نوع المستخدم', 'User Type') ?></label>
                <select name="user_type" id="user_type" class="form-control">
                    <option value="all" <?= $userType === 'all' ? 'selected' : '' ?>><?= __('الكل', 'All') ?></option>
                    <option value="registered" <?= $userType === 'registered' ? 'selected' : '' ?>><?= __('مسجل فقط', 'Registered Only') ?></option>
                    <option value="guest" <?= $userType === 'guest' ? 'selected' : '' ?>><?= __('زائر فقط', 'Guest Only') ?></option>
                </select>
            </div>
            <div>
                <label for="rating" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px;"><?= __('التقييم', 'Rating') ?></label>
                <select name="rating" id="rating" class="form-control">
                    <option value=""><?= __('كل التقييمات', 'All Ratings') ?></option>
                    <?php for ($r = 5; $r >= 1; $r--): ?>
                        <option value="<?= $r ?>" <?= $ratingFilter === $r ? 'selected' : '' ?>><?= $r ?> <?= __('نجوم', 'Stars') ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><?= __('تصفية', 'Filter') ?></button>
            <a href="./" class="btn btn-outline-secondary"><?= __('إعادة تعيين', 'Reset') ?></a>
        </form>
    </div>

    <!-- Table -->
    <div class="card" style="overflow-x: auto;">
        <table class="data-table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?= __('المستخدم', 'User') ?></th>
                    <th><?= __('الحالة', 'Status') ?></th>
                    <th><?= __('الفرع', 'Branch') ?></th>
                    <th><?= __('التقييم', 'Rating') ?></th>
                    <th><?= __('الملاحظات', 'Feedback') ?></th>
                    <th><?= __('التاريخ والوقت (24 ساعة)', 'Date & Time (24h)') ?></th>
                    <th><?= __('إجراء', 'Action') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($feedbacks)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 2rem; color: var(--clr-text-muted);">
                            <?= __('لا توجد تقييمات مطابقة.', 'No matching feedback found.') ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($feedbacks as $fb): ?>
                        <tr>
                            <td><?= (int)$fb['id'] ?></td>
                            <td>
                                <?php if ((int)$fb['is_registered'] === 1 && !empty($fb['username'])): ?>
                                    <strong><?= e($fb['username']) ?></strong>
                                    <?php if (!empty($fb['email'])): ?>
                                        <div style="font-size: 0.78rem; color: var(--clr-text-muted);"><?= e($fb['email']) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color: var(--clr-text-muted);"><?= __('زائر', 'Guest') ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$fb['is_registered'] === 1): ?>
                                    <span class="badge badge-success"><?= __('مسجل', 'Registered') ?></span>
                                <?php else: ?>
                                    <span class="badge badge-secondary"><?= __('غير مسجل', 'Not Registered') ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= (!empty($fb['branch_name_ar']) || !empty($fb['branch_name_en'])) ? e($isAr ? $fb['branch_name_ar'] : $fb['branch_name_en']) : '<span style="color:var(--clr-text-muted);">—</span>' ?>
                            </td>
                            <td style="color: #f59e0b; white-space: nowrap;">
                                <?= str_repeat('&#9733;', (int)$fb['rating']) . str_repeat('&#9734;', 5 - (int)$fb['rating']) ?>
                                <span style="color: var(--clr-dark); font-size: 0.85rem;">(<?= (int)$fb['rating'] ?>/5)</span>
                            </td>
                            <td style="max-width: 340px;">
                                <?= !empty($fb['feedback_text']) ? nl2br(e($fb['feedback_text'])) : '<span style="color:var(--clr-text-muted);">—</span>' ?>
                            </td>
                            <td style="white-space: nowrap; font-size: 0.85rem;" dir="ltr">
                                <span><?= e(format_riyadh_datetime((int)$fb['created_unix'], 'Y-m-d')) ?></span>
                                <span class="badge badge-info" style="margin-inline-start: 4px;"><?= e(format_riyadh_datetime((int)$fb['created_unix'], 'H:i:s')) ?></span>
                            </td>
                            <td>
                                <form method="POST" style="margin: 0;" data-confirm="<?= e(__('هل تريد حذف هذا التقييم؟', 'Delete this feedback?')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_feedback">
                                    <input type="hidden" name="feedback_id" value="<?= (int)$fb['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><?= __('حذف', 'Delete') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Therapist Ratings Table -->
    <div class="card" style="overflow-x: auto; margin-top: 2rem;">
        <div style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--clr-border);">
            <h2 style="margin: 0; font-size: 1.15rem; color: var(--clr-primary);"><?= __('تقييمات الأخصائيين', 'Therapist Ratings') ?> (<?= count($therapistRatings) ?>)</h2>
        </div>
        <table class="data-table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?= __('الأخصائي', 'Therapist') ?></th>
                    <th><?= __('المستخدم', 'User') ?></th>
                    <th><?= __('التقييم', 'Rating') ?></th>
                    <th><?= __('الملاحظات', 'Comment') ?></th>
                    <th><?= __('التاريخ والوقت (24 ساعة)', 'Date & Time (24h)') ?></th>
                    <th><?= __('إجراء', 'Action') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($therapistRatings)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 1.5rem; color: var(--clr-text-muted);">
                            <?= __('لا توجد تقييمات للأخصائيين بعد.', 'No therapist ratings yet.') ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($therapistRatings as $tr): ?>
                        <tr>
                            <td><?= (int)$tr['id'] ?></td>
                            <td><strong><?= e($isAr ? $tr['therapist_ar'] : $tr['therapist_en']) ?></strong></td>
                            <td>
                                <?php if ((int)$tr['is_registered'] === 1 && !empty($tr['username'])): ?>
                                    <span class="badge badge-success"><?= e($tr['username']) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-secondary"><?= __('زائر', 'Guest') ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="color: #f59e0b; white-space: nowrap;">
                                <?= str_repeat('&#9733;', (int)$tr['rating']) . str_repeat('&#9734;', 5 - (int)$tr['rating']) ?>
                                <span style="color: var(--clr-dark); font-size: 0.85rem;">(<?= (int)$tr['rating'] ?>/5)</span>
                            </td>
                            <td style="max-width: 320px;">
                                <?= !empty($tr['comment']) ? nl2br(e($tr['comment'])) : '<span style="color:var(--clr-text-muted);">—</span>' ?>
                            </td>
                            <td style="white-space: nowrap; font-size: 0.85rem;" dir="ltr">
                                <span><?= e(format_riyadh_datetime((int)$tr['created_unix'], 'Y-m-d')) ?></span>
                                <span class="badge badge-info" style="margin-inline-start: 4px;"><?= e(format_riyadh_datetime((int)$tr['created_unix'], 'H:i:s')) ?></span>
                            </td>
                            <td>
                                <form method="POST" style="margin: 0;" data-confirm="<?= e(__('هل تريد حذف تقييم الأخصائي؟', 'Delete this therapist rating?')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_therapist_rating">
                                    <input type="hidden" name="rating_id" value="<?= (int)$tr['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><?= __('حذف', 'Delete') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Product Reviews Table -->
    <div class="card" style="overflow-x: auto; margin-top: 2rem;">
        <div style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--clr-border);">
            <h2 style="margin: 0; font-size: 1.15rem; color: var(--clr-primary);"><?= __('مراجعات المنتجات', 'Product Reviews') ?> (<?= count($productReviews) ?>)</h2>
        </div>
        <table class="data-table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?= __('المنتج', 'Product') ?></th>
                    <th><?= __('المستخدم', 'User') ?></th>
                    <th><?= __('التقييم', 'Rating') ?></th>
                    <th><?= __('المراجعة', 'Review') ?></th>
                    <th><?= __('التاريخ والوقت (24 ساعة)', 'Date & Time (24h)') ?></th>
                    <th><?= __('إجراء', 'Action') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productReviews)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 1.5rem; color: var(--clr-text-muted);">
                            <?= __('لا توجد مراجعات للمنتجات بعد.', 'No product reviews yet.') ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($productReviews as $pr): ?>
                        <tr>
                            <td><?= (int)$pr['id'] ?></td>
                            <td><strong><?= e($isAr ? $pr['product_ar'] : $pr['product_en']) ?></strong></td>
                            <td>
                                <?php if ((int)$pr['is_registered'] === 1 && !empty($pr['username'])): ?>
                                    <span class="badge badge-success"><?= e($pr['username']) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-secondary"><?= __('زائر', 'Guest') ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="color: #f59e0b; white-space: nowrap;">
                                <?= str_repeat('&#9733;', (int)$pr['rating']) . str_repeat('&#9734;', 5 - (int)$pr['rating']) ?>
                                <span style="color: var(--clr-dark); font-size: 0.85rem;">(<?= (int)$pr['rating'] ?>/5)</span>
                            </td>
                            <td style="max-width: 320px;">
                                <?= !empty($pr['review_text']) ? nl2br(e($pr['review_text'])) : '<span style="color:var(--clr-text-muted);">—</span>' ?>
                            </td>
                            <td style="white-space: nowrap; font-size: 0.85rem;" dir="ltr">
                                <span><?= e(format_riyadh_datetime((int)$pr['created_unix'], 'Y-m-d')) ?></span>
                                <span class="badge badge-info" style="margin-inline-start: 4px;"><?= e(format_riyadh_datetime((int)$pr['created_unix'], 'H:i:s')) ?></span>
                            </td>
                            <td>
                                <form method="POST" style="margin: 0;" data-confirm="<?= e(__('هل تريد حذف مراجعة المنتج؟', 'Delete this product review?')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_product_review">
                                    <input type="hidden" name="review_id" value="<?= (int)$pr['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><?= __('حذف', 'Delete') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
