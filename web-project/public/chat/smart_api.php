<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: API Layer / Logged-in Hybrid Chatbot
 * Description: Layer A (Deterministic MySQL keyword answers) + Layer B (Gemini GenAI).
 *              Abuse controls: login check, CSRF, daily limit (20/day), 3s cooldown, max length 500.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/services/gemini.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-cache, no-store, must-revalidate');
}

$smartEnd = function () {
    if (defined('SMART_API_NO_EXIT') && SMART_API_NO_EXIT) {
        return;
    }
    exit;
};

try {
    // 1. Authentication Check (Strictly login required)
    if (!is_logged_in()) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'code' => 'auth_required',
            'message' => t('chatbot.smart_login_required')
        ], JSON_UNESCAPED_UNICODE);
        $smartEnd();
        return;
    }

    $userId = (int)$_SESSION['user_id'];
    $lang = current_lang();
    $isAr = ($lang === 'ar');
    $pdo = db();

    // 2. HTTP Method & CSRF Check
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed.'], JSON_UNESCAPED_UNICODE);
        $smartEnd();
        return;
    }

    $clientCsrf = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!csrf_verify($clientCsrf)) {
        http_response_code(403);
        echo json_encode([
            'status' => 'error',
            'code' => 'csrf_failed',
            'message' => t('common.csrf_failed')
        ], JSON_UNESCAPED_UNICODE);
        $smartEnd();
        return;
    }

    // 3. Input Validation & Message Length Limit (Max 500 chars)
    $message = trim((string)($_POST['message'] ?? ''));
    if ($message === '') {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'code' => 'empty_message',
            'message' => $isAr ? 'يرجى كتابة استفسارك أولاً.' : 'Please enter your message.'
        ], JSON_UNESCAPED_UNICODE);
        $smartEnd();
        return;
    }

    if (mb_strlen($message) > 500) {
        http_response_code(422);
        echo json_encode([
            'status' => 'error',
            'code' => 'length_exceeded',
            'message' => $isAr
                ? 'الرسالة طويلة جداً. الحد الأقصى المسموح به هو 500 حرف.'
                : 'Message is too long. The maximum allowed length is 500 characters.'
        ], JSON_UNESCAPED_UNICODE);
        $smartEnd();
        return;
    }

    // 4. Abuse Controls: Per-IP + Per-Session Burst Limit (30 / 5 min), Daily Limit (20/day) & Cooldown (3s)
    $burstWait = check_endpoint_rate_limit('smart_chat', 30, 300, true);
    if ($burstWait !== null) {
        record_endpoint_rate_limit('smart_chat_throttled', true);
        http_response_code(429);
        echo json_encode([
            'status' => 'error',
            'code' => 'rate_limited',
            'message' => $isAr
                ? 'تم إرسال عدد كبير من الطلبات. يرجى الانتظار قليلاً قبل المحاولة مجدداً.'
                : 'Too many requests from your session/network. Please wait briefly before trying again.'
        ], JSON_UNESCAPED_UNICODE);
        $smartEnd();
        return;
    }
    record_endpoint_rate_limit('smart_chat', true);

    $usageStmt = $pdo->prepare('
        SELECT message_count, TIMESTAMPDIFF(SECOND, last_request_at, NOW()) AS elapsed_seconds
        FROM chat_usage
        WHERE user_id = ? AND usage_date = CURDATE()
        LIMIT 1
    ');
    $usageStmt->execute([$userId]);
    $usageRow = $usageStmt->fetch(PDO::FETCH_ASSOC);

    $currentCount = $usageRow ? (int)$usageRow['message_count'] : 0;
    $dailyLimit = 20;

    if ($usageRow) {
        $elapsed = (int)$usageRow['elapsed_seconds'];
        if ($elapsed < 3) {
            http_response_code(429);
            echo json_encode([
                'status' => 'error',
                'code' => 'cooldown',
                'message' => $isAr
                    ? 'يرجى الانتظار بضع ثوانٍ قبل إرسال الرسالة التالية.'
                    : 'Please wait a few seconds before sending another message.'
            ], JSON_UNESCAPED_UNICODE);
            $smartEnd();
            return;
        }

        if ($currentCount >= $dailyLimit) {
            http_response_code(429);
            echo json_encode([
                'status' => 'error',
                'code' => 'limit_reached',
                'message' => $isAr
                    ? 'لقد وصلت إلى الحد اليومي المسموح به (20 رسالة يومياً). يرجى العودة غداً.'
                    : 'You have reached the daily chat limit (20 messages/day). Please try again tomorrow.'
            ], JSON_UNESCAPED_UNICODE);
            $smartEnd();
            return;
        }
    }

    // 5. HYBRID ROUTING
    $replyText = '';
    $layerUsed = '';
    $tokensUsed = 0;

    // --- LAYER A: Keyword Matching for "my appointment" and "my order" ---
    $isAppointmentQuery = (bool)preg_match('/موعد|مواعيد|حجز|حجوزات|جلستي|جلساتي/u', $message) ||
                          (bool)preg_match('/\b(appointment|appointments|booking|bookings|session|sessions)\b/i', $message);

    $isOrderQuery = (bool)preg_match('/طلب|طلبي|طلبات|طلباتي|شحنة|شحنتي/u', $message) ||
                    (bool)preg_match('/\b(order|orders|tracking|purchase|purchases)\b/i', $message);

    if ($isAppointmentQuery) {
        $layerUsed = 'keyword';
        // Strictly fetch using $_SESSION['user_id']
        $stmt = $pdo->prepare("
            SELECT a.id, a.booking_reference, a.appointment_date, a.appointment_time, a.status,
                   s.title_ar AS service_ar, s.title_en AS service_en,
                   b.name_ar AS branch_ar, b.name_en AS branch_en,
                   t.name_ar AS doctor_ar, t.name_en AS doctor_en
            FROM appointments a
            JOIN services s ON a.service_id = s.id
            JOIN branches b ON a.branch_id = b.id
            JOIN therapists t ON a.therapist_id = t.id
            WHERE a.patient_id = ? AND a.status IN ('confirmed', 'pending', 'checked_in') AND a.appointment_date >= CURDATE()
            ORDER BY a.appointment_date ASC, a.appointment_time ASC
            LIMIT 3
        ");
        $stmt->execute([$userId]);
        $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($appointments)) {
            $lines = [];
            $lines[] = $isAr ? "📅 مواعيدك القادمة المسجلة في النظام:" : "📅 Your upcoming appointments in the system:";
            foreach ($appointments as $app) {
                $service = $isAr ? $app['service_ar'] : $app['service_en'];
                $branch = $isAr ? $app['branch_ar'] : $app['branch_en'];
                $date = $app['appointment_date'];
                $time = substr($app['appointment_time'], 0, 5);
                $doc = $isAr ? $app['doctor_ar'] : $app['doctor_en'];
                $ref = $app['booking_reference'];

                if ($isAr) {
                    $lines[] = "• {$service} مع {$doc}\n  📍 الفرع: {$branch}\n  ⏰ التاريخ: {$date} في تمام الساعة {$time}\n  🔖 المرجع: {$ref}";
                } else {
                    $lines[] = "• {$service} with {$doc}\n  📍 Branch: {$branch}\n  ⏰ Date: {$date} at {$time}\n  🔖 Ref: {$ref}";
                }
            }
            $replyText = implode("\n\n", $lines);
        } else {
            $replyText = $isAr
                ? "لا توجد لديك مواعيد قادمة مؤكدة حالياً. يمكنك حجز موعد جديد بسهولة عبر صفحة حجز المواعيد."
                : "You do not have any upcoming confirmed appointments. You can easily schedule a new session from our booking page.";
        }
    } elseif ($isOrderQuery) {
        $layerUsed = 'keyword';
        // Strictly fetch using $_SESSION['user_id']
        $stmt = $pdo->prepare("
            SELECT o.id, o.order_reference, o.total_sar, o.order_status, o.created_at,
                   (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) AS item_count
            FROM orders o
            WHERE o.user_id = ?
            ORDER BY o.created_at DESC
            LIMIT 3
        ");
        $stmt->execute([$userId]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($orders)) {
            $lines = [];
            $lines[] = $isAr ? "🛍️ تفاصيل أحدث طلباتك من المتجر الطبي:" : "🛍️ Details of your recent store orders:";
            foreach ($orders as $ord) {
                $statusMapAr = [
                    'processing' => 'جاري التجهيز',
                    'ready_for_pickup' => 'جاهز للاستلام من الفرع',
                    'out_for_delivery' => 'في الطريق مع مندوب التوصيل',
                    'completed' => 'مكتمل / تم التسليم',
                    'cancelled' => 'ملغي'
                ];
                $statusLabel = $isAr ? ($statusMapAr[$ord['order_status']] ?? $ord['order_status']) : ucfirst(str_replace('_', ' ', $ord['order_status']));
                $total = number_format((float)$ord['total_sar'], 2);
                $date = substr($ord['created_at'], 0, 10);
                $num = $ord['order_reference'];
                $items = (int)$ord['item_count'];

                if ($isAr) {
                    $lines[] = "• طلب رقم #{$num} ({$items} منتجات)\n  💰 الإجمالي: {$total} ر.س\n  📦 الحالة: {$statusLabel}\n  📅 التاريخ: {$date}";
                } else {
                    $lines[] = "• Order #{$num} ({$items} items)\n  💰 Total: {$total} SAR\n  📦 Status: {$statusLabel}\n  📅 Date: {$date}";
                }
            }
            $replyText = implode("\n\n", $lines);
        } else {
            $replyText = $isAr
                ? "لم تقم بطلب أي منتجات من متجر ركيزة الطبي بعد. يمكنك تصفح المستلزمات الطبية المعتمدة عبر المتجر."
                : "You have not placed any orders in our Medical Store yet. You can explore certified rehab supplies in the store.";
        }
    } else {
        // --- LAYER B: Gemini Clinical AI via Server-Side cURL ---
        $geminiRes = gemini_clinical_query($message, $lang);
        $replyText = $geminiRes['reply'];
        $layerUsed = $geminiRes['layer'];
        $tokensUsed = (int)$geminiRes['tokens'];
    }

    // 6. Record Audit Log in `chat_logs`
    $logStmt = $pdo->prepare('
        INSERT INTO chat_logs (user_id, message, reply, layer_used, tokens_used, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ');
    $logStmt->execute([$userId, $message, $replyText, $layerUsed, $tokensUsed]);

    // 7. Update Daily Usage Count & Cooldown in `chat_usage`
    $upsertUsage = $pdo->prepare('
        INSERT INTO chat_usage (user_id, usage_date, message_count, last_request_at)
        VALUES (?, CURDATE(), 1, NOW())
        ON DUPLICATE KEY UPDATE message_count = message_count + 1, last_request_at = NOW()
    ');
    $upsertUsage->execute([$userId]);

    $newCount = $currentCount + 1;
    $remaining = max(0, $dailyLimit - $newCount);

    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'reply' => $replyText,
        'layer' => $layerUsed,
        'tokens' => $tokensUsed,
        'timestamp' => date('H:i'),
        'usage' => [
            'used' => $newCount,
            'limit' => $dailyLimit,
            'remaining' => $remaining
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    error_log("Smart Chat API Exception: " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine());
    echo json_encode([
        'status' => 'error',
        'message' => 'Chatbot server error. Please try again later.'
    ], JSON_UNESCAPED_UNICODE);
}
