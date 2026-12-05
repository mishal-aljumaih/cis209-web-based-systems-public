<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation & Application Logic / Main Admin Only
 * Description: Comprehensive Admin Audit, Security Activity, Signed-In Product Visits,
 *              and Booking Funnel Drop-Off Logs (24-hour Asia/Riyadh timestamps).
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/permissions.php';
$currentModule = 'audit_logs';
require_module_access('audit_logs');

$pageTitle = __('سجل التدقيق والنشاط الشامل', 'System Audit & Activity Logs');
require_once dirname(__DIR__) . '/includes/header.php';

$pdo = Database::getConnection();
ensure_admin_audit_logs_table($pdo);
ensure_rate_limits_table($pdo);
ensure_login_attempts_table($pdo);
ensure_user_tracking_tables($pdo);

$todayBounds = riyadh_today_bounds();
$startUnix = $todayBounds['start_unix'];
$endUnix = $todayBounds['end_unix'];

// Filters
$filterModule = trim((string)($_GET['module'] ?? 'all'));
$filterRole = trim((string)($_GET['role'] ?? 'all'));
$filterEvent = trim((string)($_GET['event'] ?? 'all'));
$searchQuery = trim((string)($_GET['q'] ?? ''));

// KPIs
$totalAudit = (int) $pdo->query("SELECT COUNT(*) FROM admin_audit_logs")->fetchColumn();
$stmtToday = $pdo->prepare("SELECT COUNT(*) FROM admin_audit_logs WHERE created_at >= FROM_UNIXTIME(?) AND created_at < FROM_UNIXTIME(?)");
$stmtToday->execute([$startUnix, $endUnix]);
$auditToday = (int) $stmtToday->fetchColumn();

$loginAttempts24h = (int) $pdo->query("
    SELECT COUNT(*) FROM login_attempts
    WHERE attempted_at >= (NOW() - INTERVAL 86400 SECOND)
")->fetchColumn();

$rateHits24h = (int) $pdo->query("
    SELECT COUNT(*) FROM rate_limits
    WHERE hit_at >= (NOW() - INTERVAL 86400 SECOND)
      AND rate_key LIKE 'ip:%'
")->fetchColumn();

$productViews24h = (int) $pdo->query("
    SELECT COUNT(*) FROM user_activity_logs
    WHERE event_type = 'product_view'
      AND created_at >= (NOW() - INTERVAL 86400 SECOND)
")->fetchColumn();

$bookingDropoffs24h = (int) $pdo->query("
    SELECT COUNT(*) FROM user_booking_funnels
    WHERE started_at >= (NOW() - INTERVAL 86400 SECOND)
      AND (status = 'stopped' OR (status = 'in_progress' AND updated_at < (NOW() - INTERVAL 10 MINUTE)))
")->fetchColumn();

// Audit Logs Query
$sql = "
    SELECT id, actor_user_id, actor_username, actor_role, module_key, action,
           target_table, target_id, details, ip_address,
           UNIX_TIMESTAMP(created_at) AS created_unix
    FROM admin_audit_logs
    WHERE 1=1
";
$params = [];
if ($filterModule !== '' && $filterModule !== 'all') {
    $sql .= " AND module_key = ?";
    $params[] = $filterModule;
}
if ($filterRole !== '' && $filterRole !== 'all') {
    $sql .= " AND actor_role = ?";
    $params[] = $filterRole;
}
if ($searchQuery !== '') {
    $like = '%' . $searchQuery . '%';
    $sql .= " AND (actor_username LIKE ? OR action LIKE ? OR target_table LIKE ? OR details LIKE ? OR ip_address LIKE ?)";
    array_push($params, $like, $like, $like, $like, $like);
}
$sql .= " ORDER BY created_at DESC, id DESC LIMIT 150";
$stmtLogs = $pdo->prepare($sql);
$stmtLogs->execute($params);
$auditRows = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

// Recent failed login attempts (last 25, kept even after successful login clears lockout)
$recentLoginAttempts = $pdo->query("
    SELECT id, ip_address, username,
           UNIX_TIMESTAMP(attempted_at) AS attempted_unix,
           UNIX_TIMESTAMP(cleared_at) AS cleared_unix
    FROM login_attempts
    ORDER BY attempted_at DESC, id DESC LIMIT 25
")->fetchAll(PDO::FETCH_ASSOC);

// Recent public rate-limit events grouped by bucket (count unique IP hits cleanly)
$recentRateLimits = $pdo->query("
    SELECT bucket,
           COALESCE(NULLIF(SUM(CASE WHEN rate_key LIKE 'ip:%' THEN 1 ELSE 0 END), 0), COUNT(*)) AS hits,
           MAX(UNIX_TIMESTAMP(hit_at)) AS last_unix
    FROM rate_limits
    WHERE hit_at >= (NOW() - INTERVAL 86400 SECOND)
    GROUP BY bucket
    ORDER BY last_unix DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Signed-In User Booking Funnel & Drop-off Monitor (last 40 sessions)
$funnelRows = $pdo->query("
    SELECT f.*,
           UNIX_TIMESTAMP(f.started_at) AS started_unix,
           UNIX_TIMESTAMP(f.updated_at) AS updated_unix,
           UNIX_TIMESTAMP(f.completed_at) AS completed_unix,
           TIMESTAMPDIFF(SECOND, f.updated_at, NOW()) AS idle_seconds,
           b.name_en AS branch_en, b.name_ar AS branch_ar,
           s.title_en AS service_en, s.title_ar AS service_ar,
           t.name_en AS therapist_en, t.name_ar AS therapist_ar
    FROM user_booking_funnels f
    LEFT JOIN branches b ON f.branch_id = b.id
    LEFT JOIN services s ON f.service_id = s.id
    LEFT JOIN therapists t ON f.therapist_id = t.id
    ORDER BY f.updated_at DESC, f.id DESC
    LIMIT 40
")->fetchAll(PDO::FETCH_ASSOC);

// Signed-In User Activity & Product Page Visits
$ualSql = "
    SELECT id, user_id, username, user_role, event_type, target_id, target_label, page_path, ip_address,
           UNIX_TIMESTAMP(created_at) AS created_unix
    FROM user_activity_logs
    WHERE 1=1
";
$ualParams = [];
if ($filterEvent !== '' && $filterEvent !== 'all') {
    if ($filterEvent === 'booking_step') {
        $ualSql .= " AND event_type LIKE 'booking_step_%'";
    } else {
        $ualSql .= " AND event_type = ?";
        $ualParams[] = $filterEvent;
    }
}
if ($searchQuery !== '') {
    $like = '%' . $searchQuery . '%';
    $ualSql .= " AND (username LIKE ? OR target_label LIKE ? OR page_path LIKE ? OR ip_address LIKE ?)";
    array_push($ualParams, $like, $like, $like, $like);
}
$ualSql .= " ORDER BY created_at DESC, id DESC LIMIT 100";
$stmtUal = $pdo->prepare($ualSql);
$stmtUal->execute($ualParams);
$userActivityRows = $stmtUal->fetchAll(PDO::FETCH_ASSOC);

$isArLang = (defined('CURRENT_LANG') ? CURRENT_LANG : 'ar') === 'ar';
?>

<div class="content-wrapper">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 1.5rem;">
        <div>
            <h2 style="margin: 0; color: var(--clr-primary);"><?= __('سجل التدقيق والنشاط الشامل', 'System Audit & Activity Logs') ?></h2>
            <p style="margin: 4px 0 0; color: var(--clr-text-muted); font-size: 0.9rem;">
                <?= __('تتبع تعديلات الإدارة، محاولات الدخول الفاشلة، تقييد المعدل، ودخول المسجلين للمنتجات أو توقفهم قبل الموعد (24 ساعة بتوقيت الرياض)', 'Track staff mutations, failed logins, rate activity, signed-in product visits & booking drop-offs in Asia/Riyadh (24h)') ?>
            </p>
        </div>
        <a href="<?= ADMIN_URL ?>" class="btn btn-outline-secondary btn-sm">&larr; <?= __('العودة للرئيسية', 'Back to Dashboard') ?></a>
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid">
        <div class="kpi-card blue">
            <div class="kpi-info">
                <h3><?= __('إجمالي عمليات التدقيق', 'Total Logged Actions') ?></h3>
                <p><?= $totalAudit ?></p>
            </div>
        </div>
        <div class="kpi-card green">
            <div class="kpi-info">
                <h3><?= __('عمليات اليوم (الرياض)', 'Actions Today (Riyadh)') ?></h3>
                <p><?= $auditToday ?></p>
            </div>
        </div>
        <div class="kpi-card yellow">
            <div class="kpi-info">
                <h3><?= __('محاولات دخول فاشلة (24 ساعة)', 'Failed Logins (24h)') ?></h3>
                <p><?= $loginAttempts24h ?></p>
            </div>
        </div>
        <div class="kpi-card cyan">
            <div class="kpi-info">
                <h3><?= __('طلبات مقيدة بالمعدل (24 ساعة)', 'Rate-Tracked Hits (24h)') ?></h3>
                <p><?= $rateHits24h ?></p>
            </div>
        </div>
        <div class="kpi-card blue">
            <div class="kpi-info">
                <h3><?= __('دخول المسجلين للمنتجات (24 ساعة)', 'Signed-In Product Views (24h)') ?></h3>
                <p><?= $productViews24h ?></p>
            </div>
        </div>
        <div class="kpi-card yellow">
            <div class="kpi-info">
                <h3><?= __('توقفوا قبل إتمام الموعد (24 ساعة)', 'Stopped Before Appointment (24h)') ?></h3>
                <p><?= $bookingDropoffs24h ?></p>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="section-card" style="margin-bottom: 1.5rem;">
        <form method="GET" style="display: flex; gap: 1rem; align-items: end; flex-wrap: wrap;">
            <div>
                <label for="module" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px;"><?= __('القسم', 'Module') ?></label>
                <select name="module" id="module" class="form-control">
                    <option value="all"><?= __('الكل', 'All Modules') ?></option>
                    <option value="auth" <?= $filterModule === 'auth' ? 'selected' : '' ?>>auth</option>
                    <?php foreach (array_keys(ADMIN_MODULES) as $mk): ?>
                        <?php if ($mk === 'dashboard' || $mk === 'audit_logs') { continue; } ?>
                        <option value="<?= e($mk) ?>" <?= $filterModule === $mk ? 'selected' : '' ?>><?= e($mk) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="role" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px;"><?= __('الدور', 'Role') ?></label>
                <select name="role" id="role" class="form-control">
                    <option value="all"><?= __('الكل', 'All Roles') ?></option>
                    <?php foreach (STAFF_ROLES as $sr): ?>
                        <option value="<?= e($sr) ?>" <?= $filterRole === $sr ? 'selected' : '' ?>><?= e($sr) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="event" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px;"><?= __('نشاط المسجلين', 'User Event') ?></label>
                <select name="event" id="event" class="form-control">
                    <option value="all"><?= __('الكل', 'All Events') ?></option>
                    <option value="sign_in" <?= $filterEvent === 'sign_in' ? 'selected' : '' ?>><?= __('تسجيل دخول', 'Sign In') ?></option>
                    <option value="product_view" <?= $filterEvent === 'product_view' ? 'selected' : '' ?>><?= __('دخول صفحة منتج', 'Product Page Visit') ?></option>
                    <option value="cart_add" <?= $filterEvent === 'cart_add' ? 'selected' : '' ?>><?= __('إضافة للسلة', 'Added to Cart') ?></option>
                    <option value="checkout_complete" <?= $filterEvent === 'checkout_complete' ? 'selected' : '' ?>><?= __('إتمام طلب متجر', 'Order Placed') ?></option>
                    <option value="booking_step" <?= $filterEvent === 'booking_step' ? 'selected' : '' ?>><?= __('خطوة حجز موعد', 'Booking Step') ?></option>
                    <option value="booking_stopped" <?= $filterEvent === 'booking_stopped' ? 'selected' : '' ?>><?= __('توقف قبل الموعد', 'Stopped Before Appointment') ?></option>
                    <option value="booking_completed" <?= $filterEvent === 'booking_completed' ? 'selected' : '' ?>><?= __('إتمام موعد', 'Appointment Completed') ?></option>
                </select>
            </div>
            <div style="flex: 1; min-width: 200px;">
                <label for="q" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px;"><?= __('بحث', 'Search') ?></label>
                <input type="search" name="q" id="q" value="<?= e($searchQuery) ?>" class="form-control" placeholder="<?= e(__('المستخدم، المنتج، الإجراء، IP...', 'Username, product, action, IP...')) ?>">
            </div>
            <button type="submit" class="btn btn-primary"><?= __('تصفية', 'Filter') ?></button>
            <a href="./" class="btn btn-outline-secondary"><?= __('إعادة تعيين', 'Reset') ?></a>
        </form>
    </div>

    <!-- Booking Drop-Off Monitor (Signed-In Users Who Stopped Before Booking) -->
    <div class="section-card" id="booking-dropoffs" style="margin-bottom: 1.5rem;">
        <div class="section-header">
            <h2><?= __('تتبع مسار حجز الموعد والتوقف قبل التأكيد', 'Appointment Funnel & Drop-Off Monitor') ?> (<?= count($funnelRows) ?>)</h2>
        </div>
        <div class="table-responsive" style="overflow-x: auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= __('المستخدم', 'User') ?></th>
                        <th><?= __('أعلى خطوة وصل لها', 'Highest Step') ?></th>
                        <th><?= __('الاختيارات', 'Selections') ?></th>
                        <th><?= __('الحالة', 'Status') ?></th>
                        <th><?= __('سبب / مكان التوقف', 'Stop Reason / Ref') ?></th>
                        <th><?= __('آخر نشاط (24h)', 'Last Active (24h)') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($funnelRows)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 1.5rem; color: var(--clr-text-muted);">
                                <?= __('لا توجد جلسات حجز مسجلة بعد.', 'No signed-in booking funnel sessions recorded yet.') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($funnelRows as $fr): ?>
                            <?php
                                $rawStatus = (string)$fr['status'];
                                $idleSecs = (int)($fr['idle_seconds'] ?? 0);
                                $isIdleDropped = ($rawStatus === 'in_progress' && $idleSecs >= 600);
                                if ($rawStatus === 'completed') {
                                    $statusBadge = '<span class="badge badge-success">' . __('أتم الحجز', 'Completed') . '</span>';
                                } elseif ($rawStatus === 'stopped' || $isIdleDropped) {
                                    $statusBadge = '<span class="badge badge-danger">' . __('توقف قبل الحجز', 'Stopped Before Booking') . '</span>';
                                } else {
                                    $statusBadge = '<span class="badge badge-info">' . __('جاري الآن', 'In Progress') . '</span>';
                                }
                                $reasonText = $fr['stop_reason'] ?: ($isIdleDropped ? 'Idle > 10m without completing' : ($fr['appointment_ref'] ? ('Ref: ' . $fr['appointment_ref']) : 'Active'));
                                $selParts = [];
                                if (!empty($fr['branch_en']) || !empty($fr['branch_ar'])) {
                                    $selParts[] = $isArLang ? ($fr['branch_ar'] ?: $fr['branch_en']) : ($fr['branch_en'] ?: $fr['branch_ar']);
                                }
                                if (!empty($fr['service_en']) || !empty($fr['service_ar'])) {
                                    $selParts[] = $isArLang ? ($fr['service_ar'] ?: $fr['service_en']) : ($fr['service_en'] ?: $fr['service_ar']);
                                }
                                if (!empty($fr['therapist_en']) || !empty($fr['therapist_ar'])) {
                                    $selParts[] = $isArLang ? ($fr['therapist_ar'] ?: $fr['therapist_en']) : ($fr['therapist_en'] ?: $fr['therapist_ar']);
                                }
                                if (!empty($fr['selected_date'])) {
                                    $selParts[] = $fr['selected_date'] . (!empty($fr['selected_time']) ? (' ' . substr((string)$fr['selected_time'], 0, 5)) : '');
                                }
                            ?>
                            <tr>
                                <td><strong><?= e($fr['username']) ?></strong><br><small class="text-muted">ID #<?= (int)$fr['user_id'] ?></small></td>
                                <td><span class="badge badge-warning"><?= (int)$fr['highest_step'] ?>/5</span> <?= e($fr['last_step_label']) ?></td>
                                <td style="font-size: 0.85rem;"><?= !empty($selParts) ? e(implode(' · ', $selParts)) : '<span class="text-muted">—</span>' ?></td>
                                <td><?= $statusBadge ?></td>
                                <td style="max-width: 240px; word-break: break-word; font-size: 0.82rem;"><?= e($reasonText) ?></td>
                                <td dir="ltr" style="white-space: nowrap;"><?= e(format_riyadh_datetime((int)$fr['updated_unix'], 'Y-m-d H:i:s')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Signed-In User Activity & Product Page Tracker -->
    <div class="section-card" id="user-journey" style="margin-bottom: 1.5rem;">
        <div class="section-header">
            <h2><?= __('سجل نشاط المسجلين ودخول صفحات المنتجات', 'Signed-In User Activity & Product Page Visits') ?> (<?= count($userActivityRows) ?>)</h2>
        </div>
        <div class="table-responsive" style="overflow-x: auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= __('التاريخ والوقت (24h)', 'Date & Time (24h)') ?></th>
                        <th><?= __('المستخدم', 'User') ?></th>
                        <th><?= __('الحدث', 'Event') ?></th>
                        <th><?= __('المنتج / الهدف', 'Product / Target') ?></th>
                        <th><?= __('المسار', 'Page Path') ?></th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($userActivityRows)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 1.5rem; color: var(--clr-text-muted);">
                                <?= __('لا يوجد نشاط مسجل مطابق للفلتر الحالي.', 'No signed-in user activity recorded matching the current filter.') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($userActivityRows as $ua): ?>
                            <?php
                                $ev = (string)$ua['event_type'];
                                $evClass = match (true) {
                                    $ev === 'product_view' => 'badge-info',
                                    $ev === 'cart_add', $ev === 'checkout_complete' => 'badge-success',
                                    $ev === 'booking_stopped' => 'badge-danger',
                                    $ev === 'booking_completed' => 'badge-success',
                                    str_starts_with($ev, 'booking_step_') => 'badge-warning',
                                    default => 'badge-secondary',
                                };
                            ?>
                            <tr>
                                <td dir="ltr" style="white-space: nowrap;"><?= e(format_riyadh_datetime((int)$ua['created_unix'], 'Y-m-d H:i:s')) ?></td>
                                <td><strong><?= e($ua['username']) ?></strong> <span class="badge badge-secondary"><?= e($ua['user_role']) ?></span></td>
                                <td><span class="badge <?= $evClass ?>"><?= e($ev) ?></span></td>
                                <td style="max-width: 260px; word-break: break-word; font-size: 0.85rem;">
                                    <?= $ua['target_label'] ? e($ua['target_label']) : '<span class="text-muted">—</span>' ?>
                                </td>
                                <td dir="ltr"><code><?= e($ua['page_path']) ?></code></td>
                                <td dir="ltr"><code><?= e($ua['ip_address']) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Main Staff Audit Log Table -->
    <div class="section-card" style="margin-bottom: 1.5rem;">
        <div class="section-header">
            <h2><?= __('سجل عمليات الإدارة والطاقم', 'Staff & Admin Mutation Audit Log') ?> (<?= count($auditRows) ?>)</h2>
        </div>
        <div class="table-responsive" style="overflow-x: auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= __('التاريخ والوقت (24 ساعة)', 'Date & Time (24h)') ?></th>
                        <th><?= __('المنفذ', 'Actor') ?></th>
                        <th><?= __('القسم', 'Module') ?></th>
                        <th><?= __('الإجراء', 'Action') ?></th>
                        <th><?= __('الهدف', 'Target') ?></th>
                        <th><?= __('التفاصيل', 'Details') ?></th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($auditRows)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 2rem; color: var(--clr-text-muted);">
                                <?= __('لا توجد عمليات مسجلة مطابقة للفلتر الحالي.', 'No audit log records match the current filters.') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($auditRows as $row): ?>
                            <tr>
                                <td><?= (int)$row['id'] ?></td>
                                <td dir="ltr" style="white-space: nowrap;">
                                    <span><?= e(format_riyadh_datetime((int)$row['created_unix'], 'Y-m-d')) ?></span>
                                    <span class="badge badge-info"><?= e(format_riyadh_datetime((int)$row['created_unix'], 'H:i:s')) ?></span>
                                </td>
                                <td>
                                    <strong><?= e($row['actor_username'] ?: ('#' . (int)$row['actor_user_id'])) ?></strong><br>
                                    <span class="badge badge-secondary"><?= e($row['actor_role']) ?></span>
                                </td>
                                <td><code><?= e($row['module_key']) ?></code></td>
                                <td><span class="badge badge-warning"><?= e($row['action']) ?></span></td>
                                <td dir="ltr"><code><?= e($row['target_table']) ?><?= $row['target_id'] ? ' #' . (int)$row['target_id'] : '' ?></code></td>
                                <td style="max-width: 280px; word-break: break-word; font-size: 0.8rem;">
                                    <?= $row['details'] ? e($row['details']) : '<span class="text-muted">—</span>' ?>
                                </td>
                                <td dir="ltr"><code><?= e($row['ip_address']) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Security Telemetry: Failed Login Attempts & Public Rate Limits -->
    <div class="dashboard-sections">
        <div class="section-card">
            <div class="section-header">
                <h2><?= __('أحدث محاولات الدخول الفاشلة', 'Recent Failed Login Attempts') ?> (<?= count($recentLoginAttempts) ?>)</h2>
            </div>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><?= __('اسم المستخدم المدخل', 'Username Input') ?></th>
                            <th>IP</th>
                            <th><?= __('الحالة', 'Status') ?></th>
                            <th><?= __('الوقت (24h)', 'Time (24h)') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentLoginAttempts)): ?>
                            <tr><td colspan="4" style="text-align: center; padding: 1rem;"><?= __('لا توجد محاولات فاشلة حديثة', 'No recent failed login attempts') ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($recentLoginAttempts as $la): ?>
                                <tr>
                                    <td><?= e($la['username']) ?></td>
                                    <td dir="ltr"><code><?= e($la['ip_address']) ?></code></td>
                                    <td>
                                        <?php if (!empty($la['cleared_unix'])): ?>
                                            <span class="badge badge-secondary"><?= __('مُصفّر بعد الدخول', 'Cleared on Login') ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-danger"><?= __('محاولة نشطة', 'Active') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td dir="ltr"><?= e(format_riyadh_datetime((int)$la['attempted_unix'], 'Y-m-d H:i:s')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="section-card">
            <div class="section-header">
                <h2><?= __('ملخص تقييد الطلبات العامة (24 ساعة)', 'Public Endpoint Rate Activity (24h)') ?> (<?= count($recentRateLimits) ?>)</h2>
            </div>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><?= __('المسار / الفئة', 'Bucket') ?></th>
                            <th><?= __('عدد الطلبات المسجلة', 'Recorded Hits') ?></th>
                            <th><?= __('آخر نشاط (24h)', 'Last Hit (24h)') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentRateLimits)): ?>
                            <tr><td colspan="3" style="text-align: center; padding: 1rem;"><?= __('لا يوجد نشاط خلال 24 ساعة', 'No rate-limited activity in last 24h') ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($recentRateLimits as $rl): ?>
                                <tr>
                                    <td><code><?= e($rl['bucket']) ?></code></td>
                                    <td><span class="badge badge-info"><?= (int)$rl['hits'] ?></span></td>
                                    <td dir="ltr"><?= e(format_riyadh_datetime((int)$rl['last_unix'], 'Y-m-d H:i:s')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
