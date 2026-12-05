<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Description: E-commerce Product Detail View
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    redirect('./');
}

// Fetch Product
$stmt = $pdo->prepare("SELECT p.*, c.name_ar as cat_ar, c.name_en as cat_en 
                       FROM products p 
                       LEFT JOIN product_categories c ON p.category_id = c.id 
                       WHERE p.id = ? AND p.is_active = 1");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', __('المنتج غير موجود', 'Product not found'));
    redirect('./');
}

// Track signed-in user entering this product page
track_user_activity(
    'product_view',
    (int)$product['id'],
    trim(($product['name_en'] ?? '') . (!empty($product['name_ar']) ? ' / ' . $product['name_ar'] : '')),
    '/store/product_detail?id=' . (int)$product['id']
);

// Fetch gallery images from product_images
$galStmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, display_order ASC, id ASC");
$galStmt->execute([$id]);
$galleryPaths = $galStmt->fetchAll(PDO::FETCH_COLUMN);

$allImages = [];
if (!empty($product['primary_image'])) {
    $allImages[] = $product['primary_image'];
}
foreach ($galleryPaths as $gp) {
    if ($gp && !in_array($gp, $allImages, true)) {
        $allImages[] = $gp;
    }
}
if (empty($allImages)) {
    $allImages[] = 'placeholder.jpg';
}

// Handle Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    if (csrf_verify($_POST['csrf_token'] ?? '')) {
        $qty = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?: 1;
        
        // Initialize cart if needed
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        // Add or update quantity
        $qty = max(1, $qty);
        $newQty = (isset($_SESSION['cart'][$id]) ? (int)$_SESSION['cart'][$id]['quantity'] : 0) + $qty;
        $_SESSION['cart'][$id] = [
            'id'       => $product['id'],
            'name_ar'  => $product['name_ar'],
            'name_en'  => $product['name_en'],
            'price'    => $product['price_sar'],
            'image'    => $product['primary_image'],
            'quantity' => min($newQty, (int)$product['stock_quantity'])
        ];
        track_user_activity('cart_add', (int)$product['id'], $product['name_en'], '/store/product_detail?id=' . (int)$product['id']);
        
        set_flash('success', __('تم إضافة المنتج للسلة', 'Product added to cart'));
        redirect("cart");
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_review') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash('error', __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.'));
        redirect("product_detail?id=" . $id . "#product-reviews");
    }
    $throttleRemaining = check_endpoint_rate_limit('product_review', 5, 900);
    if ($throttleRemaining !== null) {
        record_endpoint_rate_limit('product_review_throttled');
        $mins = (int) ceil($throttleRemaining / 60);
        set_flash('error', sprintf(__('تم إرسال عدة مراجعات مؤخراً. يرجى الانتظار %d دقيقة قبل المحاولة مجدداً.', 'Too many reviews submitted recently. Please wait %d minutes before trying again.'), $mins));
        redirect("product_detail?id=" . $id . "#product-reviews");
    }

    $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
    $reviewText = trim((string)($_POST['review_text'] ?? ''));

    if (!$rating || $rating < 1 || $rating > 5) {
        set_flash('error', __('يرجى اختيار تقييم من 1 إلى 5 نجوم.', 'Please select a rating from 1 to 5 stars.'));
        redirect("product_detail?id=" . $id . "#product-reviews");
    }
    if (mb_strlen($reviewText, 'UTF-8') > 1000) {
        $reviewText = mb_substr($reviewText, 0, 1000, 'UTF-8');
    }

    $stmtRev = $pdo->prepare("
        INSERT INTO product_reviews (product_id, user_id, is_registered, rating, review_text)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmtRev->execute([
        $id,
        current_user_id(),
        is_logged_in() ? 1 : 0,
        $rating,
        $reviewText !== '' ? $reviewText : null
    ]);
    record_endpoint_rate_limit('product_review');

    set_flash('success', __('شكراً لتقييمك المنتج!', 'Thank you for reviewing this product!'));
    redirect("product_detail?id=" . $id . "#product-reviews");
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_wishlist') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash('error', __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.'));
        redirect("product_detail?id=" . $id);
    }
    if (!is_logged_in()) {
        set_flash('error', __('يرجى تسجيل الدخول لإضافة المنتجات إلى المفضلة.', 'Please log in to save products to your wishlist.'));
        redirect("product_detail?id=" . $id);
    }
    $uid = current_user_id();
    $chk = $pdo->prepare("SELECT id FROM product_wishlist WHERE user_id = ? AND product_id = ?");
    $chk->execute([$uid, $id]);
    if ($chk->fetch()) {
        $pdo->prepare("DELETE FROM product_wishlist WHERE user_id = ? AND product_id = ?")->execute([$uid, $id]);
        set_flash('success', __('تمت إزالة المنتج من المفضلة.', 'Removed from wishlist.'));
    } else {
        $pdo->prepare("INSERT INTO product_wishlist (user_id, product_id) VALUES (?, ?)")->execute([$uid, $id]);
        set_flash('success', __('تمت إضافة المنتج إلى المفضلة.', 'Added to wishlist.'));
    }
    redirect("product_detail?id=" . $id);
}

// Fetch Product Reviews & Wishlist Status
$revSummaryStmt = $pdo->prepare("SELECT COUNT(*) AS review_count, COALESCE(ROUND(AVG(rating), 1), 0) AS avg_rating FROM product_reviews WHERE product_id = ?");
$revSummaryStmt->execute([$id]);
$reviewSummary = $revSummaryStmt->fetch() ?: ['review_count' => 0, 'avg_rating' => 0];

$revListStmt = $pdo->prepare("
    SELECT pr.*, u.username
    FROM product_reviews pr
    LEFT JOIN users u ON pr.user_id = u.id
    WHERE pr.product_id = ?
    ORDER BY pr.created_at DESC
    LIMIT 20
");
$revListStmt->execute([$id]);
$productReviews = $revListStmt->fetchAll();

$isInWishlist = false;
if (is_logged_in()) {
    $wlStmt = $pdo->prepare("SELECT 1 FROM product_wishlist WHERE user_id = ? AND product_id = ?");
    $wlStmt->execute([current_user_id(), $id]);
    $isInWishlist = (bool)$wlStmt->fetchColumn();
}

$currentPage = 'store';
require_once __DIR__ . '/../../includes/layout/header.php';
require_once __DIR__ . '/../../includes/components/cart_drawer.php';
?>

<div class="container" style="max-width:1000px; margin:40px auto; padding:20px;">
    
    <a href="./" style="color:var(--clr-secondary); text-decoration:none; display:inline-block; margin-bottom:20px; font-weight:bold;">&larr; <?= __('العودة للمتجر', 'Back to Store') ?></a>

    <?php if ($flashSucc = get_flash('success')): ?>
        <div role="alert" style="background:#d1fae5; color:#065f46; padding:12px 16px; border-radius:8px; margin-bottom:16px; font-weight:600;">
            <?= implode('<br>', array_map('e', $flashSucc)) ?>
        </div>
    <?php endif; ?>
    <?php if ($flashErr = get_flash('error')): ?>
        <div role="alert" style="background:#fee2e2; color:#991b1b; padding:12px 16px; border-radius:8px; margin-bottom:16px; font-weight:600;">
            <?= implode('<br>', array_map('e', $flashErr)) ?>
        </div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:40px; background:white; padding:30px; border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.05);">
        
        <!-- Image Gallery -->
        <div>
            <div style="border-radius:12px; overflow:hidden; border:1px solid var(--clr-border); background:var(--clr-surface);">
                <img id="mainProductImg" src="<?= asset('images/products/' . $allImages[0]) ?>" alt="<?= e($product['name_en']) ?>" style="width:100%; height:auto; max-height:420px; object-fit:contain; display:block;">
            </div>
            <?php if (count($allImages) > 1): ?>
            <div id="productThumbnails" style="display:flex; flex-wrap:wrap; gap:10px; margin-top:12px;">
                <?php foreach ($allImages as $imgIdx => $imgFile): ?>
                <button type="button"
                        class="prod-thumb-btn<?= $imgIdx === 0 ? ' active' : '' ?>"
                        data-src="<?= e(asset('images/products/' . $imgFile)) ?>"
                        style="padding:0; width:68px; height:68px; border-radius:8px; overflow:hidden; border:2px solid <?= $imgIdx === 0 ? 'var(--clr-primary)' : 'var(--clr-border)' ?>; background:var(--clr-surface); cursor:pointer;">
                    <img src="<?= e(asset('images/products/' . $imgFile)) ?>" alt="<?= e($product['name_en']) ?>" style="width:100%; height:100%; object-fit:cover; display:block;">
                </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Product Info -->
        <div>
            <span style="background:var(--clr-light); color:var(--clr-primary); padding:4px 10px; border-radius:20px; font-size:0.85rem; font-weight:bold;"><?= e($isAr ? $product['cat_ar'] : $product['cat_en']) ?></span>
            
            <h1 style="color:var(--clr-dark); margin-top:10px;"><?= e($isAr ? $product['name_ar'] : $product['name_en']) ?></h1>
            <p style="color:var(--clr-secondary); font-family:monospace; margin-top:-10px;">SKU: <?= e($product['sku']) ?></p>
            
            <div style="font-size:2rem; color:var(--clr-primary); font-weight:bold; margin:20px 0 10px;">
                <?= format_price($product['price_sar']) ?>
            </div>
            <div style="margin-bottom: 16px; font-size: 0.95rem;">
                <span style="color: #f59e0b; font-weight: 700;">&#9733; <?= number_format((float)$reviewSummary['avg_rating'], 1) ?></span>
                <span style="color: var(--clr-text-muted);">(<?= (int)$reviewSummary['review_count'] ?> <?= __('تقييم', 'reviews') ?>)</span>
            </div>
            
            <p style="line-height:1.6; color:#475569; margin-bottom:30px;">
                <?= nl2br(e($isAr ? $product['description_ar'] : $product['description_en'])) ?>
            </p>
            
            <div style="margin-bottom:20px;">
                <?php if ($product['stock_quantity'] > 0): ?>
                    <span style="color:var(--clr-success); font-weight:bold;">&#10004; <?= __('متوفر في المخزون', 'In Stock') ?> (<?= $product['stock_quantity'] ?>)</span>
                <?php else: ?>
                    <span style="color:var(--clr-danger); font-weight:bold;">&#10008; <?= __('نفذت الكمية', 'Out of Stock') ?></span>
                <?php endif; ?>
            </div>

            <?php if ($product['stock_quantity'] > 0): ?>
                <form method="POST" style="display:flex; gap:15px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_to_cart">
                    <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock_quantity'] ?>" style="width:80px; padding:10px; border:1px solid var(--clr-border); border-radius:6px; text-align:center; font-size:1.1rem; outline:none;">
                    <button type="submit" style="flex:1; background:var(--clr-accent); color:white; border:none; border-radius:6px; font-weight:bold; font-size:1.1rem; cursor:pointer; transition:background 0.2s; box-shadow:0 4px 6px rgba(5,191,219,0.3);">
                        <?= __('إضافة للسلة', 'Add to Cart') ?>
                    </button>
                </form>
            <?php endif; ?>

            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-top:15px;">
                <a href="cart" style="color:var(--clr-primary); font-weight:bold; text-decoration:none;"><?= __('عرض السلة وإتمام الشراء', 'View Cart & Checkout') ?> &rarr;</a>

                <form method="POST" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_wishlist">
                    <button type="submit" class="btn btn-outline-primary btn-sm" style="display:inline-flex; align-items:center; gap:6px;">
                        <span><?= $isInWishlist ? '&#9829;' : '&#9825;' ?></span>
                        <?= $isInWishlist ? __('في المفضلة (إزالة)', 'In Wishlist (Remove)') : __('إضافة للمفضلة', 'Add to Wishlist') ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Product Reviews -->
    <section id="product-reviews" style="background:white; margin-top:30px; padding:30px; border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.05);">
        <h2 style="color:var(--clr-primary); margin-top:0;"><?= __('تقييمات ومراجعات المنتج', 'Customer Reviews') ?></h2>

        <form method="POST" style="background:var(--clr-surface); padding:16px; border-radius:8px; border:1px solid var(--clr-border); margin-bottom:24px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="submit_review">
            <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center; margin-bottom:10px;">
                <label for="prod_rating" style="font-weight:700;"><?= __('تقييمك (1-5):', 'Your Rating (1-5):') ?></label>
                <select id="prod_rating" name="rating" required style="padding:8px 12px; border:1px solid var(--clr-border); border-radius:6px; font-family:inherit;">
                    <option value=""><?= __('اختر التقييم', 'Select Rating') ?></option>
                    <option value="5">&#9733;&#9733;&#9733;&#9733;&#9733; (5)</option>
                    <option value="4">&#9733;&#9733;&#9733;&#9733; (4)</option>
                    <option value="3">&#9733;&#9733;&#9733; (3)</option>
                    <option value="2">&#9733;&#9733; (2)</option>
                    <option value="1">&#9733; (1)</option>
                </select>
            </div>
            <textarea name="review_text" rows="3" maxlength="1000" placeholder="<?= e(__('أضف مراجعتك (اختياري)...', 'Write your review (optional)...')) ?>" style="width:100%; padding:10px; border:1px solid var(--clr-border); border-radius:6px; font-family:inherit; margin-bottom:10px;"></textarea>
            <button type="submit" class="btn btn-primary btn-sm"><?= __('إرسال التقييم', 'Submit Review') ?></button>
        </form>

        <?php if (empty($productReviews)): ?>
            <p style="color:var(--clr-text-muted);"><?= __('لا توجد مراجعات لهذا المنتج بعد.', 'No reviews for this product yet.') ?></p>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:12px;">
                <?php foreach ($productReviews as $rev): ?>
                    <div style="padding:12px; border:1px solid var(--clr-border); border-radius:8px; background:var(--clr-surface);">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:4px;">
                            <div>
                                <span style="color:#f59e0b;"><?= str_repeat('&#9733;', (int)$rev['rating']) . str_repeat('&#9734;', 5 - (int)$rev['rating']) ?></span>
                            </div>
                            <small style="color:var(--clr-text-muted);"><?= e(date('Y-m-d', strtotime($rev['created_at']))) ?></small>
                        </div>
                        <?php if (!empty($rev['review_text'])): ?>
                            <p style="margin:4px 0 0; color:#334155;"><?= nl2br(e($rev['review_text'])) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Help / Usage / FAQ -->
    <section id="product-help" style="background:white; margin-top:30px; padding:30px; border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.05);">
        <h2 style="color:var(--clr-primary); margin-top:0;"><?= __('المساعدة والأسئلة الشائعة', 'Help & FAQ') ?></h2>
        <details open style="margin-bottom:12px;">
            <summary style="font-weight:bold; cursor:pointer;"><?= __('كيف أستخدم هذا المنتج؟', 'How do I use this product?') ?></summary>
            <p style="color:#475569; line-height:1.6;"><?= __('اتبع التعليمات المرفقة مع المنتج، ويُفضّل استشارة أخصائي العلاج الطبيعي لتحديد الطريقة والمدة المناسبة لحالتك.', 'Follow the instructions included with the product. We recommend consulting your physiotherapist for the right technique and duration for your condition.') ?></p>
        </details>
        <details style="margin-bottom:12px;">
            <summary style="font-weight:bold; cursor:pointer;"><?= __('كيف أختار الكمية وأكمل الطلب؟', 'How do I choose a quantity and order?') ?></summary>
            <p style="color:#475569; line-height:1.6;"><?= __('حدد الكمية من الحقل أعلاه ثم اضغط "إضافة للسلة"، وبعدها يمكنك تعديل الكمية أو الحذف من السلة ثم المتابعة للدفع.', 'Pick the quantity above and press "Add to Cart". You can then change quantities or remove items in the cart and proceed to checkout.') ?></p>
        </details>
        <details style="margin-bottom:12px;">
            <summary style="font-weight:bold; cursor:pointer;"><?= __('ما هي خيارات الاستلام والتوصيل؟', 'What are the pickup and delivery options?') ?></summary>
            <p style="color:#475569; line-height:1.6;"><?= __('يمكنك الاستلام من أحد فروعنا أو طلب التوصيل للمنزل عند إتمام الطلب.', 'You can pick up from one of our branches or choose home delivery at checkout.') ?></p>
        </details>
        <details>
            <summary style="font-weight:bold; cursor:pointer;"><?= __('هل تحتاج مساعدة إضافية؟', 'Need more help?') ?></summary>
            <p style="color:#475569; line-height:1.6;"><?= __('تواصل معنا عبر', 'Contact us via the') ?> <a href="<?= PUBLIC_URL ?>contact/" style="color:var(--clr-primary);"><?= __('صفحة التواصل', 'Contact page') ?></a>.</p>
        </details>
    </section>
</div>

<script nonce="<?= csp_nonce() ?>">
document.addEventListener('DOMContentLoaded', function () {
    const mainImg = document.getElementById('mainProductImg');
    const thumbs = document.querySelectorAll('.prod-thumb-btn');
    if (!mainImg || thumbs.length === 0) return;

    thumbs.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const newSrc = btn.getAttribute('data-src');
            if (newSrc) mainImg.src = newSrc;
            thumbs.forEach(function (b) {
                b.style.borderColor = 'var(--clr-border)';
                b.classList.remove('active');
            });
            btn.style.borderColor = 'var(--clr-primary)';
            btn.classList.add('active');
        });
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>


