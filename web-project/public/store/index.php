<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Tier: Presentation / E-Commerce Catalog
 * Description: Medical rehabilitation store catalog with category filtering,
 *              price sorting, stock availability badges, and AJAX "Add to Cart" triggers.
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';

$pdo = Database::getConnection();

// --- Add to Cart Logic ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (isset($_POST['csrf_token']) && verify_csrf_token($_POST['csrf_token'])) {
        $productId = (int)$_POST['product_id'];
        
        // Fetch product info to add to cart
        $stmt = $pdo->prepare("SELECT id, name_ar, name_en, price_sar, primary_image, stock_quantity FROM products WHERE id = :id AND is_active = 1");
        $stmt->execute(['id' => $productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product && $product['stock_quantity'] > 0) {
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

            if (isset($_SESSION['cart'][$productId])) {
                // If already in cart, increment if we have enough stock
                if ($_SESSION['cart'][$productId]['quantity'] < $product['stock_quantity']) {
                    $_SESSION['cart'][$productId]['quantity']++;
                }
            } else {
                // Add new item to cart
                $_SESSION['cart'][$productId] = [
                    'id' => $product['id'],
                    'name_ar' => $product['name_ar'],
                    'name_en' => $product['name_en'],
                    'price' => $product['price_sar'],
                    'image' => $product['primary_image'],
                    'quantity' => 1
                ];
            }
            track_user_activity('cart_add', (int)$product['id'], $product['name_en'], '/store/');
            set_flash('success', __('تمت إضافة المنتج إلى السلة', 'Product added to cart'));
        } else {
            set_flash('error', __('المنتج غير متوفر حالياً', 'Product is currently out of stock'));
        }
        
        // Redirect to same page to prevent form resubmission
        header("Location: ./");
        exit;
    }
}

// --- Fetch Categories ---
$catStmt = $pdo->query("SELECT id, slug, name_ar, name_en FROM product_categories ORDER BY id");
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

// --- Fetch Products ---
$prodQuery = "
    SELECT p.*, pc.slug AS cat_slug, pc.name_ar AS cat_name_ar, pc.name_en AS cat_name_en,
           COALESCE(ROUND(AVG(pr.rating), 1), 0) AS avg_rating,
           COUNT(pr.id) AS review_count
    FROM products p
    JOIN product_categories pc ON p.category_id = pc.id
    LEFT JOIN product_reviews pr ON pr.product_id = p.id
    WHERE p.is_active = 1
    GROUP BY p.id
    ORDER BY p.is_featured DESC, p.created_at DESC
";
$prodStmt = $pdo->query($prodQuery);
$products = $prodStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = __('المتجر الطبي', 'Medical Store') . ' — ' . __(SITE_NAME_AR, SITE_NAME_EN);
$currentPage = 'store';
require_once __DIR__ . '/../../includes/layout/header.php';
track_user_activity('store_browse', null, 'Store Catalog', '/store/');
require_once __DIR__ . '/../../includes/components/cart_drawer.php';
?>

<main class="page-content bg-surface">
    <?php require_once __DIR__ . '/_store_hero.php'; ?>
<?php require_once __DIR__ . '/_store_sidebar.php'; ?>
<?php require_once __DIR__ . '/_store_grid.php'; ?>

</main>

<script nonce="<?= csp_nonce() ?>">
/**
 * Filter products by category slug
 * @param {string} slug 
 */
function filterByCategory(slug) {
    // Update active tab styling
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.target === slug);
    });

    // Show/hide product cards
    const cards = document.querySelectorAll('.product-card');
    cards.forEach(card => {
        if (slug === 'all' || card.dataset.category === slug) {
            card.style.display = '';
            // Small animation reset
            card.classList.remove('reveal-active');
            setTimeout(() => card.classList.add('reveal-active'), 50);
        } else {
            card.style.display = 'none';
        }
    });
}

/**
 * Sort products based on dropdown criteria
 * @param {string} criteria 
 */
function sortProducts(criteria) {
    const grid = document.getElementById('productsGrid');
    if (!grid) return;
    
    const cards = Array.from(grid.querySelectorAll('.product-card'));

    cards.sort((a, b) => {
        const priceA = parseFloat(a.dataset.price);
        const priceB = parseFloat(b.dataset.price);
        const dateA = parseInt(a.dataset.date);
        const dateB = parseInt(b.dataset.date);
        const featA = parseInt(a.dataset.featured);
        const featB = parseInt(b.dataset.featured);

        switch (criteria) {
            case 'price_asc':
                return priceA - priceB;
            case 'price_desc':
                return priceB - priceA;
            case 'newest':
                return dateB - dateA;
            case 'featured':
            default:
                if (featA !== featB) return featB - featA;
                return dateB - dateA; // Fallback to newest
        }
    });

    // Re-append to grid in sorted order
    cards.forEach(card => grid.appendChild(card));
}
</script>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>

