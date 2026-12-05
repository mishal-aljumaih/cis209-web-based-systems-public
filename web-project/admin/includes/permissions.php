<?php
/**
 * Central Staff Portal Permission Registry & Authorization Helpers
 *
 * Defines STAFF_ROLES and ADMIN_MODULES for the 4-role unified staff portal:
 *   - admin:        Main Admin (full access)
 *   - therapist:    Therapists Dashboard (dashboard, exercise_plans, exercises)
 *   - support:      Support Team Dashboard (dashboard, feedback, cms, chat_logs, inquiries)
 *   - receptionist: Reception Dashboard (dashboard, appointments, products, orders, inquiries)
 */

if (defined('ADMIN_PERMISSIONS_LOADED')) {
    return;
}
define('ADMIN_PERMISSIONS_LOADED', true);

const STAFF_ROLES = ['admin', 'therapist', 'support', 'receptionist'];

const ADMIN_MODULES = [
    'dashboard' => [
        'roles'    => ['admin', 'therapist', 'support', 'receptionist'],
        'label_ar' => 'لوحة التحكم',
        'label_en' => 'Dashboard',
        'href'     => '',
        'icon'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>',
    ],
    'appointments' => [
        'roles'    => ['admin', 'receptionist'],
        'label_ar' => 'المواعيد',
        'label_en' => 'Appointments',
        'href'     => 'appointments/',
        'icon'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>',
    ],
    'therapists' => [
        'roles'    => ['admin'],
        'label_ar' => 'الأخصائيين',
        'label_en' => 'Therapists',
        'href'     => 'therapists/',
        'icon'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>',
    ],
    'products' => [
        'roles'    => ['admin', 'receptionist'],
        'label_ar' => 'المنتجات',
        'label_en' => 'Products',
        'href'     => 'products/',
        'icon'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>',
    ],
    'orders' => [
        'roles'    => ['admin', 'receptionist'],
        'label_ar' => 'الطلبات',
        'label_en' => 'Orders',
        'href'     => 'orders/',
        'icon'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>',
    ],
    'inquiries' => [
        'roles'    => ['admin', 'support', 'receptionist'],
        'label_ar' => 'الاستفسارات',
        'label_en' => 'Inquiries',
        'href'     => 'inquiries/',
        'icon'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>',
    ],
    'feedback' => [
        'roles'    => ['admin', 'support'],
        'label_ar' => 'التقييمات',
        'label_en' => 'Feedback',
        'href'     => 'feedback/',
        'icon'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>',
    ],
    'cms' => [
        'roles'    => ['admin', 'support'],
        'label_ar' => 'المحتوى',
        'label_en' => 'CMS',
        'href'     => 'cms/',
        'icon'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>',
    ],
    'exercises' => [
        'roles'    => ['admin', 'therapist'],
        'label_ar' => 'التمارين',
        'label_en' => 'Exercises',
        'href'     => 'exercises/',
        'icon'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
    ],
    'exercise_plans' => [
        'roles'    => ['admin', 'therapist'],
        'label_ar' => 'خطط المرضى',
        'label_en' => 'Patient Plans',
        'href'     => 'exercise_plans/',
        'icon'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>',
    ],
    'chat_logs' => [
        'roles'    => ['admin', 'support'],
        'label_ar' => 'سجل المحادثات الذكية',
        'label_en' => 'AI Chat Logs',
        'href'     => 'chat_logs/',
        'icon'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>',
    ],
    'audit_logs' => [
        'roles'    => ['admin'],
        'label_ar' => 'سجل التدقيق والنشاط',
        'label_en' => 'Audit Logs',
        'href'     => 'audit_logs/',
        'icon'     => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>',
    ],
];

const ADMIN_ACTION_PERMISSIONS = [
    'appointments' => [
        'update_status'     => ['admin', 'receptionist'],
        'barcode_checkin'   => ['admin', 'receptionist'],
        'save_doctor_notes' => ['admin'],
    ],
    'therapists' => [
        'add_therapist'    => ['admin'],
        'edit_therapist'   => ['admin'],
        'toggle_status'    => ['admin'],
        'delete_therapist' => ['admin'],
    ],
    'products' => [
        'add_product'    => ['admin', 'receptionist'],
        'edit_product'   => ['admin', 'receptionist'],
        'toggle_status'  => ['admin', 'receptionist'],
        'delete_product' => ['admin'],
    ],
    'orders' => [
        'update_status'         => ['admin', 'receptionist'],
        'update_payment_status' => ['admin'],
        'delete_order'          => ['admin'],
    ],
    'inquiries' => [
        'update_status'  => ['admin', 'support', 'receptionist'],
        'delete_inquiry' => ['admin'],
    ],
    'feedback' => [
        'delete_feedback'         => ['admin', 'support'],
        'delete_therapist_rating' => ['admin', 'support'],
        'delete_product_review'   => ['admin', 'support'],
    ],
    'cms' => [
        'add_cms'       => ['admin', 'support'],
        'edit_cms'      => ['admin', 'support'],
        'toggle_status' => ['admin', 'support'],
        'delete_cms'    => ['admin', 'support'],
    ],
    'exercises' => [
        'add_exercise'    => ['admin', 'therapist'],
        'edit_exercise'   => ['admin', 'therapist'],
        'toggle_status'   => ['admin', 'therapist'],
        'delete_exercise' => ['admin', 'therapist'],
    ],
    'exercise_plans' => [
        'assign_exercise'    => ['admin', 'therapist'],
        'update_plan_status' => ['admin', 'therapist'],
        'delete_plan'        => ['admin', 'therapist'],
    ],
    'chat_logs' => [
        'view' => ['admin', 'support'],
    ],
    'audit_logs' => [
        'view' => ['admin'],
    ],
];

if (!function_exists('current_role')) {
    function current_role(): ?string
    {
        return !empty($_SESSION['user_id']) ? ($_SESSION['user_role'] ?? 'patient') : null;
    }
}

/**
 * Resolve the current admin module key from the executing script path.
 * Fails closed (returns '') for unrecognized paths.
 */
function resolve_current_admin_module(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? ''));
    if (preg_match('#/admin/([a-z0-9_]+)/#i', $script, $m)) {
        $seg = strtolower($m[1]);
        if (isset(ADMIN_MODULES[$seg])) {
            return $seg;
        }
        return '';
    }
    if (preg_match('#/admin/index\.php$#i', $script) || preg_match('#/admin/?$#i', $script)) {
        return 'dashboard';
    }
    return '';
}

function can_access_module(string $moduleKey, ?string $role = null): bool
{
    $role = $role ?? current_role();
    if ($role === null || !in_array($role, STAFF_ROLES, true)) {
        return false;
    }
    if (!isset(ADMIN_MODULES[$moduleKey])) {
        return false;
    }
    return in_array($role, ADMIN_MODULES[$moduleKey]['roles'], true);
}

function get_allowed_modules(?string $role = null): array
{
    $role = $role ?? current_role();
    if ($role === null || !in_array($role, STAFF_ROLES, true)) {
        return [];
    }
    $allowed = [];
    foreach (ADMIN_MODULES as $key => $meta) {
        if (in_array($role, $meta['roles'], true)) {
            $allowed[$key] = $meta;
        }
    }
    return $allowed;
}

function get_role_label(?string $role = null): string
{
    $role = $role ?? (current_role() ?? '');
    $labels = [
        'admin'        => ['ar' => 'المدير العام', 'en' => 'Main Admin'],
        'therapist'    => ['ar' => 'لوحة الأخصائيين', 'en' => 'Therapists'],
        'support'      => ['ar' => 'فريق الدعم', 'en' => 'Support Team'],
        'receptionist' => ['ar' => 'الاستقبال', 'en' => 'Reception'],
    ];
    if (!isset($labels[$role])) {
        return '';
    }
    $isAr = (defined('CURRENT_LANG') ? CURRENT_LANG : 'ar') === 'ar';
    return $isAr ? $labels[$role]['ar'] : $labels[$role]['en'];
}

function can_perform_action(string $moduleKey, string $action, ?string $role = null): bool
{
    $role = $role ?? current_role();
    if (!can_access_module($moduleKey, $role)) {
        return false;
    }
    if (!isset(ADMIN_ACTION_PERMISSIONS[$moduleKey][$action])) {
        return false;
    }
    return in_array($role, ADMIN_ACTION_PERMISSIONS[$moduleKey][$action], true);
}

function abort_admin_forbidden(bool $isApi = false): void
{
    http_response_code(403);
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'code' => 'forbidden', 'error' => 'Forbidden.']);
        exit;
    }
    require BASE_PATH . '/public/errors/403.php';
    exit;
}

function require_module_access(string $moduleKey, bool $isApi = false): void
{
    require_staff($isApi);
    if (!can_access_module($moduleKey)) {
        abort_admin_forbidden($isApi);
    }
}

function require_action_access(string $moduleKey, string $action, bool $isApi = false): void
{
    require_module_access($moduleKey, $isApi);
    if (!can_perform_action($moduleKey, $action)) {
        abort_admin_forbidden($isApi);
    }
}

/**
 * Look up the therapists.id mapped to a staff user account (or null if unlinked).
 */
function get_linked_therapist_id(?int $userId = null): ?int
{
    $uid = $userId ?? current_user_id();
    if ($uid === null || $uid <= 0) {
        return null;
    }
    $stmt = db()->prepare("SELECT id FROM therapists WHERE user_id = ? LIMIT 1");
    $stmt->execute([$uid]);
    $tid = $stmt->fetchColumn();
    return $tid ? (int)$tid : null;
}

/**
 * Explicit demo-therapist policy: only the designated DEMO_THERAPIST_USERNAME
 * without a linked therapist record may browse/select therapists in demo mode.
 * Production therapist accounts without a therapists.user_id row fail closed.
 */
function is_demo_therapist_account(): bool
{
    if (current_role() !== 'therapist') {
        return false;
    }
    $demoUsername = defined('DEMO_THERAPIST_USERNAME') ? DEMO_THERAPIST_USERNAME : 'rakeeza_therapist';
    return get_username() === $demoUsername && get_linked_therapist_id() === null;
}

/**
 * Ensure the admin_audit_logs table exists.
 */
function ensure_admin_audit_logs_table(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admin_audit_logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            actor_user_id INT UNSIGNED DEFAULT NULL,
            actor_username VARCHAR(50) NOT NULL DEFAULT '',
            actor_role VARCHAR(30) NOT NULL,
            module_key VARCHAR(50) NOT NULL,
            action VARCHAR(60) NOT NULL,
            target_table VARCHAR(60) NOT NULL,
            target_id INT UNSIGNED DEFAULT NULL,
            details VARCHAR(500) DEFAULT NULL,
            ip_address VARCHAR(45) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_audit_created (created_at),
            INDEX idx_audit_actor (actor_user_id, created_at),
            INDEX idx_audit_module (module_key, action)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

/**
 * Record an immutable audit log entry for an admin/staff mutation.
 * Strips sensitive keys defensively and never leaks secrets or card data.
 */
function log_admin_action(
    string $moduleKey,
    string $action,
    string $targetTable,
    ?int $targetId = null,
    array $meta = []
): void {
    try {
        $pdo = db();
        ensure_admin_audit_logs_table($pdo);

        $blockedKeys = ['password', 'password_hash', 'csrf_token', 'session_id', 'card', 'cvv', 'token'];
        $safeMeta = [];
        foreach ($meta as $k => $v) {
            $lk = strtolower((string) $k);
            $isBlocked = false;
            foreach ($blockedKeys as $bk) {
                if (str_contains($lk, $bk)) {
                    $isBlocked = true;
                    break;
                }
            }
            if (!$isBlocked && (is_scalar($v) || $v === null)) {
                $safeMeta[(string) $k] = $v;
            }
        }

        $details = !empty($safeMeta) ? json_encode($safeMeta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        if ($details !== null && mb_strlen($details, 'UTF-8') > 500) {
            $details = mb_substr($details, 0, 497, 'UTF-8') . '...';
        }

        $stmt = $pdo->prepare("
            INSERT INTO admin_audit_logs
                (actor_user_id, actor_username, actor_role, module_key, action, target_table, target_id, details, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            current_user_id(),
            get_username(),
            current_role() ?? 'unknown',
            $moduleKey,
            $action,
            $targetTable,
            $targetId,
            $details,
            get_client_ip(),
        ]);
    } catch (Throwable $e) {
        error_log('Admin audit log error: ' . $e->getMessage());
    }
}
