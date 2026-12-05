<?php
$currentTab = "wishlist";
require_once __DIR__ . "/_layout_top.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_wishlist') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.');
    } else {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        if ($productId) {
            $delStmt = $pdo->prepare("DELETE FROM product_wishlist WHERE user_id = ? AND product_id = ?");
            $delStmt->execute([$uid, $productId]);
            $successMsg = __('تمت إزالة المنتج من المفضلة.', 'Removed from wishlist.');
        }
    }
}

$stmtWl = $pdo->prepare("
    SELECT p.id, p.name_ar, p.name_en, p.price_sar, p.primary_image, p.stock_quantity, pw.created_at AS saved_at
    FROM product_wishlist pw
    JOIN products p ON pw.product_id = p.id
    WHERE pw.user_id = ? AND p.is_active = 1
    ORDER BY pw.created_at DESC
");
$stmtWl->execute([$uid]);
$wishlistItems = $stmtWl->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-panel" id="tab-wishlist" role="tabpanel">
    <?php if (empty($wishlistItems)): ?>
        <div class="info-card" style="text-align: center; padding: 3rem;">
            <h3 style="color: var(--clr-dark);"><?= __('قائمة المفضلة فارغة', 'Your wishlist is empty') ?></h3>
            <p style="color: var(--clr-text-muted);"><?= __('احفظ منتجات التأهيل المفضلة لديك للعودة إليها بسهولة.', 'Save your favorite rehab products to find them easily later.') ?></p>
            <a href="<?= PUBLIC_URL ?>store/" class="btn btn-primary" style="margin-top: var(--space-md); display: inline-block; text-decoration: none;">
                <?= __('تصفح المتجر', 'Browse Store') ?>
            </a>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: var(--space-md);">
            <?php foreach ($wishlistItems as $item): ?>
                <div class="info-card" style="display: flex; flex-direction: column; gap: 10px;">
                    <img src="<?= ASSETS_URL ?>/images/products/<?= e($item['primary_image']) ?>"
                         alt="<?= e($isAr ? $item['name_ar'] : $item['name_en']) ?>"
                         style="width: 100%; height: 160px; object-fit: cover; border-radius: var(--radius-md);">
                    <h4 style="margin: 0; color: var(--clr-primary);">
                        <?= e($isAr ? $item['name_ar'] : $item['name_en']) ?>
                    </h4>
                    <div style="font-weight: 700; color: var(--clr-dark);">
                        <?= format_price($item['price_sar']) ?>
                    </div>
                    <div style="display: flex; gap: 8px; margin-top: auto;">
                        <a href="<?= PUBLIC_URL ?>store/product_detail?id=<?= (int)$item['id'] ?>" class="btn btn-outline-primary btn-sm" style="flex: 1; text-align: center; text-decoration: none;">
                            <?= __('التفاصيل', 'Details') ?>
                        </a>
                        <form method="POST" style="margin: 0;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove_wishlist">
                            <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" class="btn btn-outline-secondary btn-sm" style="color: var(--clr-danger); border-color: var(--clr-danger);">
                                <?= __('إزالة', 'Remove') ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . "/_layout_bottom.php"; ?>
