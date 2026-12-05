<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation & Application Layer / Admin Dashboard
 * Description: View AI Chatbot usage metrics and audit logs (Layer A & Layer B).
 *              Displays user queries, responses, layer breakdown, token counts, and daily limits.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/permissions.php';
$currentModule = 'chat_logs';
require_module_access('chat_logs');

$pageTitle = __('سجل المحادثات الذكية والذكاء الاصطناعي', 'AI Chatbot Logs & Usage');
require_once dirname(__DIR__) . '/includes/header.php';

$pdo = db();

// Filters
$filterLayer = trim((string)($_GET['layer'] ?? 'all'));
$searchQuery = trim((string)($_GET['q'] ?? ''));

// Usage Metrics
$stats = [
    'today_total' => (int)$pdo->query("SELECT COUNT(*) FROM chat_logs WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
    'layer_a' => (int)$pdo->query("SELECT COUNT(*) FROM chat_logs WHERE layer_used = 'keyword'")->fetchColumn(),
    'layer_b' => (int)$pdo->query("SELECT COUNT(*) FROM chat_logs WHERE layer_used = 'gemini'")->fetchColumn(),
    'active_users_today' => (int)$pdo->query("SELECT COUNT(DISTINCT user_id) FROM chat_usage WHERE usage_date = CURDATE()")->fetchColumn(),
    'tokens_today' => (int)$pdo->query("SELECT COALESCE(SUM(tokens_used), 0) FROM chat_logs WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
];

// Query with filters
$sql = "
    SELECT cl.id, cl.user_id, cl.message, cl.reply, cl.layer_used, cl.tokens_used, cl.created_at,
           u.username AS patient_name, u.email AS patient_email
    FROM chat_logs cl
    JOIN users u ON cl.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($filterLayer !== '' && $filterLayer !== 'all') {
    $sql .= " AND cl.layer_used = ?";
    $params[] = $filterLayer;
}

if ($searchQuery !== '') {
    $sql .= " AND (u.username LIKE ? OR cl.message LIKE ? OR cl.reply LIKE ?)";
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY cl.id DESC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2><?= __('سجل المحادثات واستخدام الذكاء الاصطناعي', 'AI Chatbot Logs & Usage') ?></h2>
            <p class="text-muted" style="margin-top: 4px;"><?= __('تتبع استعلامات المرضى، أداء الطبقة A والطبقة B، واستهلاك الرموز (Tokens).', 'Track patient queries, Layer A/B performance, and token usage.') ?></p>
        </div>
        <div>
            <a href="<?= ADMIN_URL ?>" class="btn btn-secondary btn-sm">
                ← <?= __('العودة للرئيسية', 'Back to Dashboard') ?>
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/_chat_logs_stats.php'; ?>

<?php require_once __DIR__ . '/_chat_logs_filters.php'; ?>

<?php require_once __DIR__ . '/_chat_logs_table.php'; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
