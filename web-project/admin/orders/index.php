<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Tier: Presentation & Application Logic / Admin
 * Description: Store orders tracking dashboard managing fulfillment status
 *              (Processing, Ready for Pickup at Saihat/Dammam/Khobar, Delivered).
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/permissions.php';
$currentModule = 'orders';
require_module_access('orders');
require_once dirname(__DIR__) . '/includes/header.php';

$pdo = Database::getConnection();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired or invalid CSRF token, please try again.');
    } else {
        $postAction = (string)$_POST['action'];
        if (isset($_POST['payment_status'])) {
            require_action_access('orders', 'update_payment_status');
        }
        require_action_access('orders', $postAction);
    }

    if (isset($errorMsg)) {
        // CSRF failed; skip mutation.
    } elseif ($_POST['action'] === 'update_status' && isset($_POST['order_id'])) {
        $oId = (int)$_POST['order_id'];
        $newStatus = $_POST['status'] ?? '';
        $validStatuses = ['processing', 'ready_for_pickup', 'out_for_delivery', 'completed', 'cancelled'];

        if (in_array($newStatus, $validStatuses, true)) {
            $prevStmt = $pdo->prepare("SELECT order_status FROM orders WHERE id = ?");
            $prevStmt->execute([$oId]);
            $prevStatus = $prevStmt->fetchColumn();

            $updateStmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
            $updateStmt->execute([$newStatus, $oId]);

            // Restore stock if transitioning from non-cancelled to cancelled
            if ($prevStatus && $prevStatus !== 'cancelled' && $newStatus === 'cancelled') {
                $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                $itemsStmt->execute([$oId]);
                $stockStmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?");
                foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $oi) {
                    $stockStmt->execute([(int)$oi['quantity'], (int)$oi['product_id']]);
                }
            }

            log_admin_action('orders', 'update_status', 'orders', $oId, ['from' => $prevStatus ?: null, 'to' => $newStatus]);
            $successMsg = __('تم تحديث حالة الطلب بنجاح.', 'Order status updated successfully.');
        }
    }
}

// Fetch Orders (optionally filtered by search term ?q=)
$searchQuery = trim($_GET['q'] ?? '');
$sql = "
    SELECT o.*, b.name_en AS pickup_branch_name_en, b.name_ar AS pickup_branch_name_ar
    FROM orders o
    LEFT JOIN branches b ON o.pickup_branch_id = b.id";
$searchParams = [];
if ($searchQuery !== '') {
    $sql .= " WHERE o.order_reference LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.customer_email LIKE ? OR o.order_status LIKE ? OR b.name_ar LIKE ? OR b.name_en LIKE ?";
    $like = '%' . $searchQuery . '%';
    $searchParams = [$like, $like, $like, $like, $like, $like, $like];
}
$sql .= " ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($searchParams);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- GSAP and Lottie Scripts -->
<script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js"></script>
<script src="https://unpkg.com/@lottiefiles/dotlottie-wc@latest/dist/dotlottie-wc.js" type="module"></script>

<div class="dashboard-sections gsap-container">

    <?php require_once __DIR__ . '/_orders_table.php'; ?>
</div>

<?php require_once __DIR__ . '/_orders_scripts.php'; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
