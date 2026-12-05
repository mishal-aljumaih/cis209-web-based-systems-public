<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation & Application Logic / Staff Portal
 * Description: Role-adaptive dashboard overview for admin, therapist, support, and receptionist.
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/permissions.php';
$currentModule = 'dashboard';
require_module_access('dashboard');

$role = current_role();
$pageTitle = match ($role) {
    'therapist'    => __('لوحة الأخصائيين', 'Therapists Dashboard'),
    'support'      => __('لوحة فريق الدعم', 'Support Team Dashboard'),
    'receptionist' => __('لوحة الاستقبال', 'Reception Dashboard'),
    default        => __('لوحة تحكم الإدارة', 'Main Admin Dashboard'),
};

require_once __DIR__ . '/includes/header.php';

$pdo = Database::getConnection();
$todayBounds = riyadh_today_bounds();
$riyadhToday = $todayBounds['date'];
$todayStartUnix = $todayBounds['start_unix'];
$todayEndUnix = $todayBounds['end_unix'];

function getStatusBadge(string $status): string
{
    $classes = [
        'confirmed'        => 'badge-success',
        'completed'        => 'badge-info',
        'checked_in'       => 'badge-info',
        'active'           => 'badge-success',
        'paused'           => 'badge-warning',
        'pending'          => 'badge-warning',
        'new'              => 'badge-warning',
        'in_progress'      => 'badge-info',
        'resolved'         => 'badge-success',
        'archived'         => 'badge-secondary',
        'cancelled'        => 'badge-danger',
        'processing'       => 'badge-warning',
        'ready_for_pickup' => 'badge-info',
        'out_for_delivery' => 'badge-info',
        'shipped'          => 'badge-info',
        'delivered'        => 'badge-success',
        'paid'             => 'badge-success',
        'unpaid'           => 'badge-warning',
    ];

    $labels = [
        'confirmed'        => __('مؤكد', 'Confirmed'),
        'completed'        => __('مكتمل', 'Completed'),
        'checked_in'       => __('حاضر', 'Checked-in'),
        'active'           => __('نشطة', 'Active'),
        'paused'           => __('موقوفة', 'Paused'),
        'pending'          => __('قيد الانتظار', 'Pending'),
        'new'              => __('جديد', 'New'),
        'in_progress'      => __('قيد المعالجة', 'In Progress'),
        'resolved'         => __('محلول', 'Resolved'),
        'archived'         => __('مؤرشف', 'Archived'),
        'cancelled'        => __('ملغي', 'Cancelled'),
        'processing'       => __('قيد التجهيز', 'Processing'),
        'ready_for_pickup' => __('جاهز للاستلام', 'Ready for Pickup'),
        'out_for_delivery' => __('قيد التوصيل', 'Out for Delivery'),
        'shipped'          => __('مشحون', 'Shipped'),
        'delivered'        => __('تم التوصيل', 'Delivered'),
        'paid'             => __('مدفوع', 'Paid'),
        'unpaid'           => __('غير مدفوع', 'Unpaid'),
    ];

    $key = strtolower($status);
    $class = $classes[$key] ?? 'badge-secondary';
    $label = $labels[$key] ?? ucfirst($status);

    return '<span class="badge ' . $class . '">' . e($label) . '</span>';
}

$dashboardKpis = [];
$dashboardTables = [];

if ($role === 'admin') {
    $stmtAppt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date = ?");
    $stmtAppt->execute([$riyadhToday]);
    $todayAppointments = (int) $stmtAppt->fetchColumn();

    $registeredPatients = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient'")->fetchColumn();
    $totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(total_sar), 0) FROM orders WHERE payment_status = 'paid' AND order_status != 'cancelled'")->fetchColumn();
    $pendingInquiries = (int) $pdo->query("SELECT COUNT(*) FROM contact_inquiries WHERE status = 'new'")->fetchColumn();

    $dashboardKpis = [
        ['color' => 'blue',   'label' => __('مواعيد اليوم', "Today's Appointments"), 'value' => (string) $todayAppointments, 'icon' => 'calendar'],
        ['color' => 'cyan',   'label' => __('المرضى المسجلين', 'Registered Patients'), 'value' => (string) $registeredPatients, 'icon' => 'users'],
        ['color' => 'green',  'label' => __('إجمالي الإيرادات', 'Total Revenue'), 'value' => format_price($totalRevenue), 'icon' => 'revenue'],
        ['color' => 'yellow', 'label' => __('استفسارات جديدة', 'Pending Inquiries'), 'value' => (string) $pendingInquiries, 'icon' => 'mail'],
    ];

    $recentAppointments = $pdo->query("
        SELECT a.booking_reference, a.appointment_date, a.appointment_time, a.status,
               u.username AS patient_name
        FROM appointments a
        JOIN users u ON a.patient_id = u.id
        ORDER BY a.created_at DESC, a.id DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $recentOrders = $pdo->query("
        SELECT order_reference, customer_name, total_sar, order_status
        FROM orders ORDER BY created_at DESC, id DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    ensure_user_tracking_tables($pdo);
    $recentProductVisits = $pdo->query("
        SELECT username, target_label, event_type, UNIX_TIMESTAMP(created_at) AS created_unix
        FROM user_activity_logs
        WHERE event_type IN ('product_view', 'cart_add', 'checkout_complete')
        ORDER BY created_at DESC, id DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $recentBookingDropoffs = $pdo->query("
        SELECT username, highest_step, last_step_label, status, stop_reason,
               UNIX_TIMESTAMP(updated_at) AS updated_unix,
               TIMESTAMPDIFF(SECOND, updated_at, NOW()) AS idle_seconds
        FROM user_booking_funnels
        WHERE status = 'stopped' OR (status = 'in_progress' AND updated_at < (NOW() - INTERVAL 10 MINUTE))
        ORDER BY updated_at DESC, id DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $dashboardTables = [
        [
            'title'     => __('أحدث المواعيد', 'Recent Appointments'),
            'href'      => ADMIN_URL . 'appointments/',
            'headers'   => [__('المرجع', 'Ref'), __('المريض', 'Patient'), __('التاريخ والوقت', 'Date & Time'), __('الحالة', 'Status')],
            'empty_msg' => __('لا توجد مواعيد حديثة', 'No recent appointments'),
            'rows'      => array_map(static fn ($a) => [
                '<small>' . e($a['booking_reference']) . '</small>',
                e($a['patient_name']),
                e($a['appointment_date']) . '<br><small class="text-muted">' . e(substr((string) $a['appointment_time'], 0, 5)) . '</small>',
                getStatusBadge($a['status']),
            ], $recentAppointments),
        ],
        [
            'title'     => __('أحدث الطلبات', 'Recent Orders'),
            'href'      => ADMIN_URL . 'orders/',
            'headers'   => [__('الطلب', 'Order'), __('العميل', 'Customer'), __('المبلغ', 'Total'), __('الحالة', 'Status')],
            'empty_msg' => __('لا توجد طلبات حديثة', 'No recent orders'),
            'rows'      => array_map(static fn ($o) => [
                '<small>' . e($o['order_reference']) . '</small>',
                e($o['customer_name']),
                format_price($o['total_sar']),
                getStatusBadge($o['order_status']),
            ], $recentOrders),
        ],
        [
            'title'     => __('دخول المسجلين للمنتجات', 'Signed-In Product Page Visits'),
            'href'      => ADMIN_URL . 'audit_logs/#user-journey',
            'headers'   => [__('المستخدم', 'User'), __('المنتج', 'Product'), __('النشاط', 'Event'), __('الوقت (24h)', 'Time (24h)')],
            'empty_msg' => __('لا توجد زيارات منتجات لمسجلين بعد', 'No signed-in product visits recorded yet'),
            'rows'      => array_map(static fn ($pv) => [
                e($pv['username']),
                e($pv['target_label'] ?: '—'),
                '<span class="badge badge-info">' . e($pv['event_type']) . '</span>',
                '<small dir="ltr">' . e(format_riyadh_datetime((int)$pv['created_unix'], 'Y-m-d H:i')) . '</small>',
            ], $recentProductVisits),
        ],
        [
            'title'     => __('توقفوا قبل إتمام الموعد', 'Stopped Before Appointment'),
            'href'      => ADMIN_URL . 'audit_logs/#booking-dropoffs',
            'headers'   => [__('المستخدم', 'User'), __('آخر خطوة', 'Last Step'), __('السبب', 'Stop Reason'), __('الوقت (24h)', 'Time (24h)')],
            'empty_msg' => __('لا توجد حالات توقف قبل الحجز', 'No abandoned booking sessions detected'),
            'rows'      => array_map(static fn ($bd) => [
                e($bd['username']),
                '<span class="badge badge-warning">' . (int)$bd['highest_step'] . '/5</span> ' . e($bd['last_step_label']),
                '<small>' . e($bd['stop_reason'] ?: 'Idle > 10m') . '</small>',
                '<small dir="ltr">' . e(format_riyadh_datetime((int)$bd['updated_unix'], 'Y-m-d H:i')) . '</small>',
            ], $recentBookingDropoffs),
        ],
    ];
} elseif ($role === 'therapist') {
    $linkedTherapistId = get_linked_therapist_id();
    $isDemoTherapist = is_demo_therapist_account();

    if ($linkedTherapistId !== null) {
        $stmtActive = $pdo->prepare("SELECT COUNT(*) FROM patient_exercise_plans WHERE status = 'active' AND therapist_id = ?");
        $stmtActive->execute([$linkedTherapistId]);
        $activePlans = (int) $stmtActive->fetchColumn();

        $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM patient_exercise_plans WHERE therapist_id = ?");
        $stmtTotal->execute([$linkedTherapistId]);
        $totalPlans = (int) $stmtTotal->fetchColumn();

        $stmtRecentPlans = $pdo->prepare("
            SELECT pep.sets, pep.reps, pep.status,
                   COALESCE(NULLIF(p.full_name_ar, ''), u.username) AS pat_ar,
                   COALESCE(NULLIF(p.full_name_en, ''), u.username) AS pat_en,
                   e.title_ar AS ex_ar, e.title_en AS ex_en
            FROM patient_exercise_plans pep
            JOIN users u ON pep.patient_id = u.id
            LEFT JOIN patient_profiles p ON u.id = p.user_id
            JOIN exercises e ON pep.exercise_id = e.id
            WHERE pep.therapist_id = ?
            ORDER BY pep.id DESC LIMIT 5
        ");
        $stmtRecentPlans->execute([$linkedTherapistId]);
        $recentPlans = $stmtRecentPlans->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($isDemoTherapist) {
        $activePlans = (int) $pdo->query("SELECT COUNT(*) FROM patient_exercise_plans WHERE status = 'active'")->fetchColumn();
        $totalPlans = (int) $pdo->query("SELECT COUNT(*) FROM patient_exercise_plans")->fetchColumn();
        $recentPlans = $pdo->query("
            SELECT pep.sets, pep.reps, pep.status,
                   COALESCE(NULLIF(p.full_name_ar, ''), u.username) AS pat_ar,
                   COALESCE(NULLIF(p.full_name_en, ''), u.username) AS pat_en,
                   e.title_ar AS ex_ar, e.title_en AS ex_en
            FROM patient_exercise_plans pep
            JOIN users u ON pep.patient_id = u.id
            LEFT JOIN patient_profiles p ON u.id = p.user_id
            JOIN exercises e ON pep.exercise_id = e.id
            ORDER BY pep.id DESC LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Unlinked production therapist fails closed
        $activePlans = 0;
        $totalPlans = 0;
        $recentPlans = [];
    }

    $publishedExercises = (int) $pdo->query("SELECT COUNT(*) FROM exercises WHERE is_published = 1")->fetchColumn();
    $registeredPatients = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient'")->fetchColumn();

    $dashboardKpis = [
        ['color' => 'green',  'label' => __('خطط المرضى النشطة', 'Active Patient Plans'), 'value' => (string) $activePlans, 'icon' => 'plan'],
        ['color' => 'blue',   'label' => __('إجمالي الخطط الموصوفة', 'Total Prescribed Plans'), 'value' => (string) $totalPlans, 'icon' => 'plan'],
        ['color' => 'cyan',   'label' => __('التمارين المنشورة', 'Published Exercises'), 'value' => (string) $publishedExercises, 'icon' => 'exercise'],
        ['color' => 'yellow', 'label' => __('المرضى المسجلين', 'Registered Patients'), 'value' => (string) $registeredPatients, 'icon' => 'users'],
    ];

    $recentExercises = $pdo->query("
        SELECT e.title_ar, e.title_en, e.difficulty_level, e.default_sets, e.default_reps,
               ec.name_ar AS cat_ar, ec.name_en AS cat_en
        FROM exercises e
        JOIN exercise_categories ec ON e.category_id = ec.id
        WHERE e.is_published = 1
        ORDER BY e.id DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $dashboardTables = [
        [
            'title'     => __('أحدث خطط المرضى', 'Recent Patient Plans'),
            'href'      => ADMIN_URL . 'exercise_plans/',
            'headers'   => [__('المريض', 'Patient'), __('التمرين', 'Exercise'), __('الجرعة', 'Sets × Reps'), __('الحالة', 'Status')],
            'empty_msg' => __('لا توجد خطط تمارين موصوفة بعد', 'No prescribed plans found'),
            'rows'      => array_map(static fn ($pl) => [
                e($isAr ? $pl['pat_ar'] : $pl['pat_en']),
                e($isAr ? $pl['ex_ar'] : $pl['ex_en']),
                '<span class="badge badge-info">' . (int) $pl['sets'] . ' × ' . (int) $pl['reps'] . '</span>',
                getStatusBadge($pl['status']),
            ], $recentPlans),
        ],
        [
            'title'     => __('ملخص التمارين المنشورة', 'Published Exercises Summary'),
            'href'      => ADMIN_URL . 'exercises/',
            'headers'   => [__('التمرين', 'Exercise'), __('التصنيف', 'Category'), __('المستوى', 'Difficulty'), __('الجرعة الافتراضية', 'Default Sets × Reps')],
            'empty_msg' => __('لا توجد تمارين منشورة', 'No published exercises'),
            'rows'      => array_map(static fn ($ex) => [
                e($isAr ? $ex['title_ar'] : $ex['title_en']),
                e($isAr ? $ex['cat_ar'] : $ex['cat_en']),
                '<span class="badge badge-secondary">' . e(ucfirst($ex['difficulty_level'])) . '</span>',
                (int) $ex['default_sets'] . ' × ' . (int) $ex['default_reps'],
            ], $recentExercises),
        ],
    ];
} elseif ($role === 'support') {
    $newInquiries = (int) $pdo->query("SELECT COUNT(*) FROM contact_inquiries WHERE status = 'new'")->fetchColumn();
    $fbSummary = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(ROUND(AVG(rating), 2), 0) AS avg_r FROM site_feedback")->fetch(PDO::FETCH_ASSOC);
    $fbTotal = (int) ($fbSummary['cnt'] ?? 0);
    $fbAvg = number_format((float) ($fbSummary['avg_r'] ?? 0), 2);
    $activeCms = (int) $pdo->query("SELECT COUNT(*) FROM site_cms WHERE is_active = 1")->fetchColumn();

    $stmtChatToday = $pdo->prepare("SELECT COUNT(*) FROM chat_logs WHERE created_at >= FROM_UNIXTIME(?) AND created_at < FROM_UNIXTIME(?)");
    $stmtChatToday->execute([$todayStartUnix, $todayEndUnix]);
    $chatsToday = (int) $stmtChatToday->fetchColumn();

    $dashboardKpis = [
        ['color' => 'yellow', 'label' => __('استفسارات جديدة', 'New Inquiries'), 'value' => (string) $newInquiries, 'icon' => 'mail'],
        ['color' => 'blue',   'label' => __('التقييمات والمتوسط', 'Total Feedback & Avg'), 'value' => $fbTotal . ' (' . $fbAvg . '/5)', 'icon' => 'star'],
        ['color' => 'green',  'label' => __('عناصر المحتوى النشطة', 'Active CMS Items'), 'value' => (string) $activeCms, 'icon' => 'cms'],
        ['color' => 'cyan',   'label' => __('محادثات الذكاء اليوم', 'AI Chats Today'), 'value' => (string) $chatsToday, 'icon' => 'chat'],
    ];

    $recentInquiries = $pdo->query("
        SELECT sender_name, subject, status, UNIX_TIMESTAMP(created_at) AS created_unix
        FROM contact_inquiries ORDER BY created_at DESC, id DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $recentFeedback = $pdo->query("
        SELECT sf.rating, sf.feedback_text, UNIX_TIMESTAMP(sf.created_at) AS created_unix,
               b.name_ar AS branch_ar, b.name_en AS branch_en
        FROM site_feedback sf
        LEFT JOIN branches b ON sf.branch_id = b.id
        ORDER BY sf.created_at DESC, sf.id DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $dashboardTables = [
        [
            'title'     => __('أحدث الاستفسارات', 'Recent Inquiries'),
            'href'      => ADMIN_URL . 'inquiries/',
            'headers'   => [__('المرسل', 'Sender'), __('الموضوع', 'Subject'), __('الحالة', 'Status'), __('التاريخ والوقت (24h)', 'Date & Time (24h)')],
            'empty_msg' => __('لا توجد استفسارات حديثة', 'No recent inquiries'),
            'rows'      => array_map(static fn ($i) => [
                e($i['sender_name']),
                e($i['subject']),
                getStatusBadge($i['status']),
                '<small dir="ltr">' . e(format_riyadh_datetime((int) $i['created_unix'], 'Y-m-d H:i:s')) . '</small>',
            ], $recentInquiries),
        ],
        [
            'title'     => __('أحدث تقييمات الموقع', 'Recent Site Feedback'),
            'href'      => ADMIN_URL . 'feedback/',
            'headers'   => [__('التقييم', 'Rating'), __('الفرع', 'Branch'), __('الملاحظة', 'Feedback'), __('التاريخ والوقت (24h)', 'Date & Time (24h)')],
            'empty_msg' => __('لا توجد تقييمات حديثة', 'No recent feedback'),
            'rows'      => array_map(static function ($fb) use ($isAr) {
                $branch = (!empty($fb['branch_ar']) || !empty($fb['branch_en']))
                    ? e($isAr ? $fb['branch_ar'] : $fb['branch_en'])
                    : '—';
                $text = trim((string) ($fb['feedback_text'] ?? ''));
                $snippet = $text !== '' ? e(mb_strimwidth($text, 0, 60, '...', 'UTF-8')) : '—';
                return [
                    '<span style="color:#f59e0b;">' . (int) $fb['rating'] . '/5 &#9733;</span>',
                    $branch,
                    $snippet,
                    '<small dir="ltr">' . e(format_riyadh_datetime((int) $fb['created_unix'], 'Y-m-d H:i:s')) . '</small>',
                ];
            }, $recentFeedback),
        ],
    ];
} elseif ($role === 'receptionist') {
    $stmtAppt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date = ?");
    $stmtAppt->execute([$riyadhToday]);
    $todayAppointments = (int) $stmtAppt->fetchColumn();

    $processingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'processing'")->fetchColumn();
    $lowStockProducts = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock_quantity <= 10")->fetchColumn();
    $newInquiries = (int) $pdo->query("SELECT COUNT(*) FROM contact_inquiries WHERE status = 'new'")->fetchColumn();

    $dashboardKpis = [
        ['color' => 'blue',   'label' => __('مواعيد اليوم', "Today's Appointments"), 'value' => (string) $todayAppointments, 'icon' => 'calendar'],
        ['color' => 'green',  'label' => __('طلبات قيد التجهيز', 'Processing Orders'), 'value' => (string) $processingOrders, 'icon' => 'orders'],
        ['color' => 'yellow', 'label' => __('منتجات منخفضة المخزون (≤10)', 'Low-Stock Products (≤10)'), 'value' => (string) $lowStockProducts, 'icon' => 'box'],
        ['color' => 'cyan',   'label' => __('استفسارات جديدة', 'New Inquiries'), 'value' => (string) $newInquiries, 'icon' => 'mail'],
    ];

    $recentAppointments = $pdo->query("
        SELECT a.booking_reference, a.appointment_date, a.appointment_time, a.status,
               u.username AS patient_name
        FROM appointments a
        JOIN users u ON a.patient_id = u.id
        ORDER BY a.created_at DESC, a.id DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $recentOrders = $pdo->query("
        SELECT order_reference, customer_name, total_sar, order_status
        FROM orders ORDER BY created_at DESC, id DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    ensure_user_tracking_tables($pdo);
    $recentProductVisits = $pdo->query("
        SELECT username, target_label, event_type, UNIX_TIMESTAMP(created_at) AS created_unix
        FROM user_activity_logs
        WHERE event_type IN ('product_view', 'cart_add', 'checkout_complete')
        ORDER BY created_at DESC, id DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $recentBookingDropoffs = $pdo->query("
        SELECT username, highest_step, last_step_label, status, stop_reason,
               UNIX_TIMESTAMP(updated_at) AS updated_unix,
               TIMESTAMPDIFF(SECOND, updated_at, NOW()) AS idle_seconds
        FROM user_booking_funnels
        WHERE status = 'stopped' OR (status = 'in_progress' AND updated_at < (NOW() - INTERVAL 10 MINUTE))
        ORDER BY updated_at DESC, id DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $dashboardTables = [
        [
            'title'     => __('أحدث المواعيد', 'Recent Appointments'),
            'href'      => ADMIN_URL . 'appointments/',
            'headers'   => [__('المرجع', 'Ref'), __('المريض', 'Patient'), __('التاريخ والوقت', 'Date & Time'), __('الحالة', 'Status')],
            'empty_msg' => __('لا توجد مواعيد حديثة', 'No recent appointments'),
            'rows'      => array_map(static fn ($a) => [
                '<small>' . e($a['booking_reference']) . '</small>',
                e($a['patient_name']),
                e($a['appointment_date']) . '<br><small class="text-muted">' . e(substr((string) $a['appointment_time'], 0, 5)) . '</small>',
                getStatusBadge($a['status']),
            ], $recentAppointments),
        ],
        [
            'title'     => __('أحدث الطلبات', 'Recent Orders'),
            'href'      => ADMIN_URL . 'orders/',
            'headers'   => [__('الطلب', 'Order'), __('العميل', 'Customer'), __('المبلغ', 'Total'), __('الحالة', 'Status')],
            'empty_msg' => __('لا توجد طلبات حديثة', 'No recent orders'),
            'rows'      => array_map(static fn ($o) => [
                '<small>' . e($o['order_reference']) . '</small>',
                e($o['customer_name']),
                format_price($o['total_sar']),
                getStatusBadge($o['order_status']),
            ], $recentOrders),
        ],
        [
            'title'     => __('دخول المسجلين للمنتجات', 'Signed-In Product Page Visits'),
            'href'      => ADMIN_URL . 'audit_logs/#user-journey',
            'headers'   => [__('المستخدم', 'User'), __('المنتج', 'Product'), __('النشاط', 'Event'), __('الوقت (24h)', 'Time (24h)')],
            'empty_msg' => __('لا توجد زيارات منتجات لمسجلين بعد', 'No signed-in product visits recorded yet'),
            'rows'      => array_map(static fn ($pv) => [
                e($pv['username']),
                e($pv['target_label'] ?: '—'),
                '<span class="badge badge-info">' . e($pv['event_type']) . '</span>',
                '<small dir="ltr">' . e(format_riyadh_datetime((int)$pv['created_unix'], 'Y-m-d H:i')) . '</small>',
            ], $recentProductVisits),
        ],
        [
            'title'     => __('توقفوا قبل إتمام الموعد', 'Stopped Before Appointment'),
            'href'      => ADMIN_URL . 'audit_logs/#booking-dropoffs',
            'headers'   => [__('المستخدم', 'User'), __('آخر خطوة', 'Last Step'), __('السبب', 'Stop Reason'), __('الوقت (24h)', 'Time (24h)')],
            'empty_msg' => __('لا توجد حالات توقف قبل الحجز', 'No abandoned booking sessions detected'),
            'rows'      => array_map(static fn ($bd) => [
                e($bd['username']),
                '<span class="badge badge-warning">' . (int)$bd['highest_step'] . '/5</span> ' . e($bd['last_step_label']),
                '<small>' . e($bd['stop_reason'] ?: 'Idle > 10m') . '</small>',
                '<small dir="ltr">' . e(format_riyadh_datetime((int)$bd['updated_unix'], 'Y-m-d H:i')) . '</small>',
            ], $recentBookingDropoffs),
        ],
    ];
}
?>

<?php require_once __DIR__ . '/index/_index_kpis.php'; ?>

<?php require_once __DIR__ . '/index/_index_tables.php'; ?>

<?php require_once __DIR__ . '/index/_index_quicklinks.php'; ?>

<?php require_once __DIR__ . '/index/_index_scripts.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
