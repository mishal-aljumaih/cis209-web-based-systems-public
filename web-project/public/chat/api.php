<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: API Layer / Guest Chatbot
 * Description: Decision-tree JSON endpoint for button-based guest chatbot.
 *              Fetches the requested bot node and its child options using PDO prepared statements.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache, no-store, must-revalidate');

try {
    $pdo = db();
    $lang = (isset($_GET['lang']) && in_array($_GET['lang'], ['ar', 'en'], true))
        ? $_GET['lang']
        : current_lang();
    $isAr = ($lang === 'ar');

    // Resolve URL helper for relative/absolute routes
    $resolveUrl = function (?string $url): ?string {
        if (!$url) {
            return null;
        }
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }
        $base = '/' . trim(BASE_URL, '/');
        if ($base === '/') {
            $base = '';
        }
        return $base . '/' . ltrim($url, '/');
    };

    // Sanitize requested node id
    $requestedId = isset($_GET['node_id']) ? (int)$_GET['node_id'] : 1;
    if ($requestedId <= 0) {
        $requestedId = 1;
    }

    // 1. Fetch requested node
    $stmt = $pdo->prepare(
        'SELECT id, parent_id, node_type, title_ar, title_en, message_ar, message_en, action_url, display_order
         FROM bot_nodes
         WHERE id = ? AND is_active = 1
         LIMIT 1'
    );
    $stmt->execute([$requestedId]);
    $node = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fallback to root node if requested ID does not exist or is inactive
    if (!$node) {
        $rootStmt = $pdo->query(
            'SELECT id, parent_id, node_type, title_ar, title_en, message_ar, message_en, action_url, display_order
             FROM bot_nodes
             WHERE parent_id IS NULL AND is_active = 1
             ORDER BY display_order ASC, id ASC
             LIMIT 1'
        );
        $node = $rootStmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$node) {
        throw new RuntimeException('No active chatbot root node found.');
    }

    $nodeId = (int)$node['id'];
    $parentId = $node['parent_id'] !== null ? (int)$node['parent_id'] : null;

    // 2. Fetch children / next options
    $childStmt = $pdo->prepare(
        'SELECT id, parent_id, node_type, title_ar, title_en, action_url, display_order
         FROM bot_nodes
         WHERE parent_id = ? AND is_active = 1
         ORDER BY display_order ASC, id ASC'
    );
    $childStmt->execute([$nodeId]);
    $rawChildren = $childStmt->fetchAll(PDO::FETCH_ASSOC);

    $options = [];
    foreach ($rawChildren as $c) {
        $options[] = [
            'id' => (int)$c['id'],
            'title' => $isAr ? $c['title_ar'] : $c['title_en'],
            'node_type' => $c['node_type'],
            'action_url' => $resolveUrl($c['action_url']),
        ];
    }

    // If leaf node (no children), fetch parent's title for a descriptive back button
    $parentTitle = null;
    if ($parentId !== null) {
        $pStmt = $pdo->prepare('SELECT title_ar, title_en FROM bot_nodes WHERE id = ? LIMIT 1');
        $pStmt->execute([$parentId]);
        $pRow = $pStmt->fetch(PDO::FETCH_ASSOC);
        if ($pRow) {
            $parentTitle = $isAr ? $pRow['title_ar'] : $pRow['title_en'];
        }
    }

    $loginRedirect = 'chat/smart';
    $loginUrl = $resolveUrl(PUBLIC_URL . 'auth/login?redirect=' . urlencode($loginRedirect));

    $payload = [
        'status' => 'success',
        'lang' => $lang,
        'node' => [
            'id' => $nodeId,
            'parent_id' => $parentId,
            'parent_title' => $parentTitle,
            'node_type' => $node['node_type'],
            'title' => $isAr ? $node['title_ar'] : $node['title_en'],
            'message' => $isAr ? $node['message_ar'] : $node['message_en'],
            'action_url' => $resolveUrl($node['action_url']),
        ],
        'options' => $options,
        'is_root' => ($parentId === null),
        'smart_assistant' => [
            'label' => t('chatbot.smart_assistant_btn'),
            'hint' => t('chatbot.smart_assistant_desc'),
            'url' => $loginUrl,
            'is_logged_in' => is_logged_in(),
        ],
        'nav_labels' => [
            'back' => t('chatbot.back'),
            'main_menu' => t('chatbot.main_menu'),
            'restart' => t('chatbot.restart'),
            'open_link' => t('chatbot.open_link'),
        ],
        'timestamp' => date('H:i'),
    ];

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Chatbot service error.',
    ], JSON_UNESCAPED_UNICODE);
}
