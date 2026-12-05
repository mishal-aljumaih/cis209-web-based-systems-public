<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation Layer / Component
 * Description: Slide-in shopping cart drawer with session cart items,
 *              quantity controls, subtotal/VAT/total, and checkout link.
 */

$cartItems = $_SESSION['cart'] ?? [];
$cartSubtotal = 0;
foreach ($cartItems as $item) {
    $cartSubtotal += ($item['price'] ?? 0) * ($item['quantity'] ?? 1);
}
$cartVat = $cartSubtotal * VAT_RATE;
$cartTotal = $cartSubtotal + $cartVat;
?>

<!-- Cart Drawer Overlay -->
<div id="cartDrawerOverlay" class="cart-drawer-overlay" data-action="toggleCartDrawer" data-args="[false]" aria-hidden="true"></div>

<!-- Cart Drawer Panel -->
<aside id="cartDrawer" class="cart-drawer" aria-labelledby="cartDrawerTitle" role="dialog" aria-modal="true">
    <div class="drawer-header">
        <h3 id="cartDrawerTitle">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-left: 8px;"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            <?= __('سلة المستلزمات التأهيلية', 'Rehab Supplies Cart') ?>
        </h3>
        <button type="button" class="close-drawer-btn" data-action="toggleCartDrawer" data-args="[false]" aria-label="<?= __('إغلاق السلة', 'Close Cart') ?>">&times;</button>
    </div>

    <div class="drawer-body">
        <?php if (empty($cartItems)): ?>
            <div class="empty-cart-msg">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--clr-text-light)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin: 0 auto var(--space-md); display: block;"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                <p><?= __('السلة فارغة حالياً', 'Your cart is currently empty') ?></p>
                <a href="<?= PUBLIC_URL ?>store/" class="btn btn-primary btn-sm" style="margin-top: var(--space-md);"><?= __('تصفح المتجر', 'Browse Store') ?></a>
            </div>
        <?php else: ?>
            <ul class="drawer-items-list">
                <?php foreach ($cartItems as $productId => $item): ?>
                    <li class="drawer-item">
                        <img src="<?= ASSETS_URL ?>/images/products/<?= e($item['image'] ?? 'placeholder.jpg') ?>"
                             alt="<?= e(__($item['name_ar'] ?? '', $item['name_en'] ?? '')) ?>"
                             class="drawer-item__img"
                             loading="lazy">
                        <div class="drawer-item__info">
                            <div class="drawer-item__name"><?= e(__($item['name_ar'] ?? 'منتج', $item['name_en'] ?? 'Product')) ?></div>
                            <div class="drawer-item__price"><?= format_price($item['price'] ?? 0) ?></div>
                            <div class="drawer-item__qty">
                                <form method="POST" action="<?= PUBLIC_URL ?>store/cart" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="product_id" value="<?= (int)$productId ?>">
                                    <input type="hidden" name="quantity" value="<?= (int)($item['quantity'] ?? 1) - 1 ?>">
                                    <button type="submit" aria-label="<?= __('تقليل الكمية', 'Decrease Quantity') ?>">−</button>
                                </form>
                                <span><?= (int)($item['quantity'] ?? 1) ?></span>
                                <form method="POST" action="<?= PUBLIC_URL ?>store/cart" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="product_id" value="<?= (int)$productId ?>">
                                    <input type="hidden" name="quantity" value="<?= (int)($item['quantity'] ?? 1) + 1 ?>">
                                    <button type="submit" aria-label="<?= __('زيادة الكمية', 'Increase Quantity') ?>">+</button>
                                </form>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="drawer-summary">
                <div class="drawer-summary__row">
                    <span><?= __('المجموع الفرعي', 'Subtotal') ?></span>
                    <span><?= format_price($cartSubtotal) ?></span>
                </div>
                <div class="drawer-summary__row">
                    <span><?= __('ضريبة القيمة المضافة (15%)', 'VAT (15%)') ?></span>
                    <span><?= format_price($cartVat) ?></span>
                </div>
                <div class="drawer-summary__row drawer-summary__row--total">
                    <span><?= __('الإجمالي', 'Total') ?></span>
                    <span><?= format_price($cartTotal) ?></span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($cartItems)): ?>
        <div class="drawer-actions">
            <a href="<?= PUBLIC_URL ?>store/cart" class="btn btn-outline-primary"><?= __('عرض السلة كاملة', 'View Full Cart') ?></a>
            <a href="<?= PUBLIC_URL ?>store/checkout" class="btn btn-primary"><?= __('إتمام الشراء', 'Checkout') ?></a>
        </div>
    <?php endif; ?> 
</aside>

<script nonce="<?= csp_nonce() ?>">
/**
 * Toggle the cart drawer open/closed state.
 * @param {boolean} open - true to open, false to close
 */
function toggleCartDrawer(open) {
    const drawer = document.getElementById('cartDrawer');
    const overlay = document.getElementById('cartDrawerOverlay');
    if (!drawer || !overlay) return;

    if (open) {
        drawer.classList.add('open');
        overlay.classList.add('open');
        overlay.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        /* Trap focus inside drawer */
        const firstFocusable = drawer.querySelector('button, a, input');
        if (firstFocusable) firstFocusable.focus();
    } else {
        drawer.classList.remove('open');
        overlay.classList.remove('open');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }
}

/* Close drawer on Escape key */
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        toggleCartDrawer(false);
    }
});
</script>
