<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Description: E-commerce Order Confirmation
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();
$ref = trim($_GET['ref'] ?? '');

if ($ref === '') {
    redirect('./');
}

$stmt = $pdo->prepare("SELECT o.*, b.name_ar, b.name_en FROM orders o LEFT JOIN branches b ON o.pickup_branch_id = b.id WHERE o.order_reference = ?");
$stmt->execute([$ref]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', __('الطلب غير موجود', 'Order not found'));
    redirect('./');
}

// Authorization check: Prevent IDOR order enumeration
$isOwner = is_logged_in() && !empty($order['user_id']) && ((int)$order['user_id'] === current_user_id());
$isSessionOrder = (!empty($_SESSION['last_order_ref']) && $_SESSION['last_order_ref'] === $ref);
$canView = $isOwner || $isSessionOrder || has_role(['admin', 'receptionist']);

if (!$canView) {
    set_flash('error', __('لا تملك صلاحية عرض هذا الطلب.', 'You are not authorized to view this order.'));
    redirect('./');
}

require_once __DIR__ . '/../../includes/layout/header.php';
require_once __DIR__ . '/../../includes/components/cart_drawer.php';
?>

<div class="container" style="max-width:600px; margin:50px auto; padding:40px; background:white; border-radius:16px; box-shadow:0 10px 25px rgba(0,0,0,0.05); text-align:center; border-top:6px solid var(--clr-success);">
    
    <div style="font-size: 5rem; color: var(--clr-success); margin-bottom: 20px;">
        <!-- Checkmark SVG -->
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 100px; height: 100px; display:inline-block;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
    </div>
    
    <h2 style="color:var(--clr-primary); margin-bottom: 10px; font-size:2rem;"><?= __('شكرًا لتسوقك معنا!', 'Thank you for your purchase!') ?></h2>
    <p style="color:var(--clr-secondary); margin-bottom: 30px;"><?= __('تم استلام طلبك بنجاح وهو قيد المعالجة.', 'Your order has been received successfully and is being processed.') ?></p>
    
    <div style="background: var(--clr-light); border: 2px dashed var(--clr-accent); padding: 25px; border-radius: 12px; margin: 20px 0;">
        <p style="margin:0; color:var(--clr-dark); font-size:1.1rem; text-transform:uppercase; letter-spacing:1px;"><?= __('رقم الطلب', 'Order Reference') ?></p>
        <h3 style="margin:10px 0 0 0; font-size:2.5rem; letter-spacing:3px; color:var(--clr-primary); font-family:monospace;"><?= e($order['order_reference']) ?></h3>
    </div>
    
    <div style="text-align:<?= $isAr ? 'right' : 'left' ?>; margin-bottom:40px; padding: 20px; background:var(--clr-surface); border-radius:8px;">
        <p style="margin-bottom:12px; border-bottom:1px solid var(--clr-border); padding-bottom:8px;"><strong><?= __('الاسم:', 'Name:') ?></strong> <?= e($order['customer_name']) ?></p>
        <p style="margin-bottom:12px; border-bottom:1px solid var(--clr-border); padding-bottom:8px;"><strong><?= __('طريقة الاستلام:', 'Delivery:') ?></strong> 
            <?= $order['delivery_type'] === 'clinic_pickup' ? __('استلام من الفرع', 'Clinic Pickup') . ' - ' . e($isAr ? $order['name_ar'] : $order['name_en']) : __('توصيل للمنزل', 'Home Delivery') ?>
        </p>
        <p style="margin-bottom:0; font-size:1.2rem; color:var(--clr-primary);"><strong><?= __('الإجمالي:', 'Total:') ?></strong> <?= format_price($order['total_sar']) ?></p>
    </div>
    
    <a href="./" style="background:var(--clr-primary); color:white; padding:15px 40px; border-radius:30px; text-decoration:none; font-weight:bold; display:inline-block; margin-top:10px; transition:all 0.2s; box-shadow:0 4px 10px rgba(10, 77, 104, 0.2);"><?= __('العودة للمتجر', 'Back to Store') ?></a>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>


