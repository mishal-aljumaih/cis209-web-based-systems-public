<?php
/**
 * Public Read-Only Progressive Feedback Endpoint (Cursor-Paginated JSON)
 *
 * GET parameters:
 *   - limit     (optional int, 1..12, default 4)
 *   - before_ts (optional int > 0, paired with before_id)
 *   - before_id (optional int > 0, paired with before_ts)
 *
 * Security & privacy:
 *   - Never trusts client-supplied approval/status filters.
 *   - Never returns created_at, user_id, username, email, phone, or other PII.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'code' => 'method_not_allowed', 'error' => 'Method not allowed.']);
    if (!defined('FEEDBACK_API_NO_EXIT')) {
        exit;
    }
    return;
}

// Validate limit
$rawLimit = $_GET['limit'] ?? null;
$limit = 4;
if ($rawLimit !== null && $rawLimit !== '') {
    $validatedLimit = filter_var($rawLimit, FILTER_VALIDATE_INT);
    if ($validatedLimit === false || $validatedLimit < 1 || $validatedLimit > 12) {
        http_response_code(400);
        echo json_encode(['success' => false, 'code' => 'invalid_pagination', 'error' => 'Invalid limit parameter (allowed 1-12).']);
        if (!defined('FEEDBACK_API_NO_EXIT')) {
            exit;
        }
        return;
    }
    $limit = (int) $validatedLimit;
}

// Validate cursor pair
$hasBeforeTs = isset($_GET['before_ts']) && $_GET['before_ts'] !== '';
$hasBeforeId = isset($_GET['before_id']) && $_GET['before_id'] !== '';
$beforeTs = null;
$beforeId = null;

if ($hasBeforeTs xor $hasBeforeId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'code' => 'invalid_pagination', 'error' => 'Cursor requires both before_ts and before_id.']);
    if (!defined('FEEDBACK_API_NO_EXIT')) {
        exit;
    }
    return;
}

if ($hasBeforeTs && $hasBeforeId) {
    $vTs = filter_var($_GET['before_ts'], FILTER_VALIDATE_INT);
    $vId = filter_var($_GET['before_id'], FILTER_VALIDATE_INT);
    if ($vTs === false || $vId === false || $vTs <= 0 || $vId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'code' => 'invalid_pagination', 'error' => 'Invalid cursor parameters.']);
        if (!defined('FEEDBACK_API_NO_EXIT')) {
            exit;
        }
        return;
    }
    $beforeTs = (int) $vTs;
    $beforeId = (int) $vId;
}

try {
    $pdo = db();
    $isAr = (defined('CURRENT_LANG') ? CURRENT_LANG : 'ar') === 'ar';

    $totalCount = (int) $pdo->query("
        SELECT COUNT(*) FROM site_feedback WHERE rating BETWEEN 1 AND 5
    ")->fetchColumn();

    $sql = "
        SELECT sf.id, sf.rating, sf.feedback_text,
               UNIX_TIMESTAMP(sf.created_at) AS cursor_ts,
               b.name_ar AS branch_name_ar, b.name_en AS branch_name_en
        FROM site_feedback sf
        LEFT JOIN branches b ON sf.branch_id = b.id
        WHERE sf.rating BETWEEN 1 AND 5
    ";

    if ($beforeTs !== null && $beforeId !== null) {
        $sql .= " AND (UNIX_TIMESTAMP(sf.created_at) < :ts1 OR (UNIX_TIMESTAMP(sf.created_at) = :ts2 AND sf.id < :bid))";
    }

    $sql .= " ORDER BY sf.created_at DESC, sf.id DESC LIMIT :lim";

    $stmt = $pdo->prepare($sql);
    if ($beforeTs !== null && $beforeId !== null) {
        $stmt->bindValue(':ts1', $beforeTs, PDO::PARAM_INT);
        $stmt->bindValue(':ts2', $beforeTs, PDO::PARAM_INT);
        $stmt->bindValue(':bid', $beforeId, PDO::PARAM_INT);
    }
    $stmt->bindValue(':lim', $limit + 1, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $hasMore = count($rows) > $limit;
    if ($hasMore) {
        $rows = array_slice($rows, 0, $limit);
    }

    $items = [];
    $lastTs = null;
    $lastId = null;
    foreach ($rows as $row) {
        $branchName = '';
        if (!empty($row['branch_name_ar']) || !empty($row['branch_name_en'])) {
            $branchName = (string) ($isAr ? ($row['branch_name_ar'] ?? '') : ($row['branch_name_en'] ?? ''));
        }
        $items[] = [
            'id'            => (int) $row['id'],
            'rating'        => (int) $row['rating'],
            'branch_name'   => $branchName,
            'feedback_text' => (string) ($row['feedback_text'] ?? ''),
        ];
        $lastTs = (int) $row['cursor_ts'];
        $lastId = (int) $row['id'];
    }

    echo json_encode([
        'success'    => true,
        'items'      => $items,
        'has_more'   => $hasMore,
        'pagination' => [
            'limit'          => $limit,
            'returned'       => count($items),
            'total_count'    => $totalCount,
            'next_before_ts' => $hasMore ? $lastTs : null,
            'next_before_id' => $hasMore ? $lastId : null,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('feedback_more endpoint error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'code' => 'server_error', 'error' => 'Unable to load feedback right now.']);
}
