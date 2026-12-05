<?php
$currentTab = "orders";
require_once __DIR__ . "/_layout_top.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_order' && !empty($_POST['id'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.');
    } else {
        $orderId = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE orders SET order_status = 'cancelled' WHERE id = ? AND user_id = ? AND order_status IN ('pending', 'processing')");
        $stmt->execute([$orderId, $uid]);
        if ($stmt->rowCount() > 0) {
            // Restore stock for cancelled order items
            $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $itemsStmt->execute([$orderId]);
            $stockStmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?");
            foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $oi) {
                $stockStmt->execute([(int)$oi['quantity'], (int)$oi['product_id']]);
            }
            $successMsg = __('تم إلغاء الطلب بنجاح.', 'Order cancelled successfully.');
        } else {
            $errorMsg = __('لا يمكن إلغاء هذا الطلب.', 'Cannot cancel this order.');
        }
    }
}

$stmt = $pdo->prepare("
    SELECT o.*, b.name_en AS branch_en, b.name_ar AS branch_ar
    FROM orders o
    LEFT JOIN branches b ON o.pickup_branch_id = b.id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
");
$stmt->execute([$uid]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch order items for all user orders in a single query
$orderItemsByOrder = [];
if (!empty($orders)) {
    $orderIds = array_column($orders, 'id');
    $inPlaceholders = implode(',', array_fill(0, count($orderIds), '?'));
    $oiStmt = $pdo->prepare("
        SELECT oi.*, p.name_ar, p.name_en, p.primary_image, p.sku
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id IN ($inPlaceholders)
    ");
    $oiStmt->execute($orderIds);
    foreach ($oiStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $orderItemsByOrder[(int)$row['order_id']][] = $row;
    }
}
?>

    <div class="tab-panel" id="tab-orders" role="tabpanel">
        <?php if (empty($orders)): ?>
            <div class="info-card" style="text-align: center; padding: 4rem;">
                <dotlottie-wc src="https://lottie.host/76e3de3f-e86c-4d51-88b9-1e837e4cef21/VRFWxm3pNr.lottie" style="width: 200px; height: 200px; margin: 0 auto;" autoplay loop></dotlottie-wc>
                <h3 style="margin-top: var(--space-md); color: var(--clr-dark);"><?= __('لا توجد طلبات بعد', 'No orders yet') ?></h3>
                <p style="color: var(--clr-dark); opacity: 0.6;"><?= __('تصفح متجرنا للأدوات التأهيلية', 'Browse our rehab equipment store') ?></p>
                <a href="<?= PUBLIC_URL ?>store/" class="btn btn-primary" style="margin-top: var(--space-md); display: inline-block; text-decoration: none;">
                    <?= __('تصفح المتجر', 'Browse Store') ?>
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $o):
                $statusLabels = [
                    'processing' => __('قيد المعالجة', 'Processing'),
                    'ready_for_pickup' => __('جاهز للاستلام', 'Ready for Pickup'),
                    'out_for_delivery' => __('في الطريق', 'Out for Delivery'),
                    'completed' => __('مكتمل', 'Completed'),
                    'cancelled' => __('ملغى', 'Cancelled')
                ];
                $statusColors = [
                    'processing' => 'badge-warning', 'ready_for_pickup' => 'badge-info',
                    'out_for_delivery' => 'badge-primary', 'completed' => 'badge-success', 'cancelled' => 'badge-danger'
                ];
            ?>
            <div class="order-card gsap-order" style="flex-wrap: wrap;">
                <div>
                    <strong style="color: var(--clr-primary);"><?= e($o['order_reference']) ?></strong>
                    <p style="font-size: 0.85rem; color: var(--clr-dark); opacity: 0.7; margin-top: 2px;">
                        <?= e(date('Y-m-d H:i', strtotime($o['created_at']))) ?>
                    </p>
                </div>
                <div style="text-align: center;">
                    <p style="font-size: 0.8rem; opacity: 0.7; margin-bottom: 2px;"><?= __('نوع التوصيل', 'Delivery') ?></p>
                    <strong><?= $o['delivery_type'] === 'clinic_pickup' ? __('استلام من الفرع', 'Pickup') : __('توصيل منزلي', 'Home Delivery') ?></strong>
                </div>
                <div style="text-align: center;">
                    <p style="font-size: 1.2rem; font-weight: 700; color: var(--clr-primary);"><?= number_format($o['total_sar'], 2) ?> SAR</p>
                </div>
                <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                    <span class="badge <?= $statusColors[$o['order_status']] ?? 'badge-secondary' ?>">
                        <?= $statusLabels[$o['order_status']] ?? e($o['order_status']) ?>
                    </span>
                    <div style="display: flex; gap: 6px; align-items: center;">
                        <button type="button" class="btn btn-outline-primary btn-sm" style="padding: 3px 10px; font-size: 0.75rem; min-height: auto;" data-action="toggleDisplay" data-target="order-details-<?= (int)$o['id'] ?>">
                            <?= __('تفاصيل الفاتورة', 'View Receipt') ?>
                        </button>
                        <?php if (in_array($o['order_status'], ['pending', 'processing'])): ?>
                            <form method="POST" style="margin: 0;" data-confirm="<?= e(__('هل أنت متأكد من إلغاء الطلب؟', 'Are you sure you want to cancel this order?')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="cancel_order">
                                <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm" style="color: var(--clr-danger); border-color: var(--clr-danger); padding: 3px 8px; font-size: 0.75rem; min-height: auto;"><?= __('إلغاء', 'Cancel') ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Expandable Order Items & Receipt Breakdown -->
                <div id="order-details-<?= (int)$o['id'] ?>" style="display: none; flex-basis: 100%; width: 100%; margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--clr-border);">
                    <?php foreach (($orderItemsByOrder[(int)$o['id']] ?? []) as $it): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; background: var(--clr-surface); padding: 8px 12px; border-radius: 8px; margin-bottom: 8px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <img src="<?= ASSETS_URL ?>/images/products/<?= e($it['primary_image']) ?>" alt="" style="width: 42px; height: 42px; border-radius: 6px; object-fit: cover;" data-fallback-src="https://via.placeholder.com/42?text=Item">
                                <div>
                                    <a href="<?= PUBLIC_URL ?>store/product_detail?id=<?= (int)$it['product_id'] ?>" style="font-weight: 600; color: var(--clr-dark); font-size: 0.9rem;"><?= e($isAr ? $it['name_ar'] : $it['name_en']) ?></a>
                                    <div style="font-size: 0.78rem; color: var(--clr-text-muted);"><?= __('الكمية:', 'Qty:') ?> <?= (int)$it['quantity'] ?> &times; <?= number_format($it['unit_price_sar'], 2) ?> SAR</div>
                                </div>
                            </div>
                            <strong style="color: var(--clr-primary); font-size: 0.9rem;"><?= number_format($it['subtotal_sar'], 2) ?> SAR</strong>
                        </div>
                    <?php endforeach; ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; font-size: 0.82rem; color: var(--clr-text-muted); margin-top: 6px;">
                        <div>
                            <span><?= __('الفرعي:', 'Subtotal:') ?> <?= number_format($o['subtotal_sar'], 2) ?> SAR</span> &middot;
                            <span><?= __('الضريبة:', 'VAT:') ?> <?= number_format($o['tax_sar'], 2) ?> SAR</span> &middot;
                            <span><?= __('التوصيل:', 'Shipping:') ?> <?= number_format($o['shipping_fee_sar'], 2) ?> SAR</span>
                        </div>
                        <a href="<?= PUBLIC_URL ?>store/order_success?ref=<?= urlencode($o['order_reference']) ?>" class="btn btn-outline-primary btn-sm" style="padding: 4px 12px; font-size: 0.75rem; min-height: auto; text-decoration: none;"><?= __('عرض الإيصال الكامل', 'Full Receipt') ?></a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
