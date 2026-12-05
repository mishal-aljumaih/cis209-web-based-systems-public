<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Description: Shopping Cart View
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart additions, updates, and removals BEFORE outputting header HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    $pid = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    
    if ($action === 'add' && $pid) {
        $stmtProd = $pdo->prepare("SELECT id, name_ar, name_en, price_sar, primary_image, stock_quantity FROM products WHERE id = ? AND is_active = 1");
        $stmtProd->execute([$pid]);
        $prod = $stmtProd->fetch(PDO::FETCH_ASSOC);
        if ($prod && $prod['stock_quantity'] > 0) {
            $addQty = max(1, (int)($_POST['quantity'] ?? 1));
            $currentQty = isset($_SESSION['cart'][$pid]) ? (int)$_SESSION['cart'][$pid]['quantity'] : 0;
            $_SESSION['cart'][$pid] = [
                'id'       => $prod['id'],
                'name_ar'  => $prod['name_ar'],
                'name_en'  => $prod['name_en'],
                'price'    => $prod['price_sar'],
                'image'    => $prod['primary_image'],
                'quantity' => min($currentQty + $addQty, (int)$prod['stock_quantity'])
            ];
            set_flash('success', __('تم إضافة المنتج للسلة', 'Product added to cart'));
        } else {
            set_flash('error', __('المنتج غير متوفر حالياً', 'Product is currently out of stock'));
        }
        redirect('cart');
    }
    elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
        set_flash('success', __('تم إفراغ السلة', 'Cart cleared'));
        redirect('cart');
    }
    elseif ($action === 'remove' && $pid) {
        unset($_SESSION['cart'][$pid]);
        set_flash('success', __('تم إزالة المنتج', 'Item removed'));
        redirect('cart');
    }
    elseif ($action === 'update' && $pid) {
        $qty = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
        if ($qty !== false && $qty !== null && $qty > 0) {
            $stmtStock = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = ? AND is_active = 1");
            $stmtStock->execute([$pid]);
            $maxStock = (int)$stmtStock->fetchColumn();
            if ($maxStock > 0 && isset($_SESSION['cart'][$pid])) {
                $_SESSION['cart'][$pid]['quantity'] = min($qty, $maxStock);
            } else {
                unset($_SESSION['cart'][$pid]);
            }
        } else {
            unset($_SESSION['cart'][$pid]);
        }
        redirect('cart');
    }
}

// Fetch products in cart
$cart_items = [];
$subtotal = 0;
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $inQuery = implode(',', array_fill(0, count($ids), '?'));
    
    $stmt = $pdo->prepare("SELECT id, name_ar, name_en, price_sar, primary_image, stock_quantity FROM products WHERE id IN ($inQuery) AND is_active = 1");
    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($products as $p) {
        if ($p['stock_quantity'] <= 0) {
            unset($_SESSION['cart'][$p['id']]);
            continue;
        }
        $qty = min((int)($_SESSION['cart'][$p['id']]['quantity'] ?? 1), (int)$p['stock_quantity']); // cap at stock
        $_SESSION['cart'][$p['id']] = [
            'id'       => $p['id'],
            'name_ar'  => $p['name_ar'],
            'name_en'  => $p['name_en'],
            'price'    => $p['price_sar'],
            'image'    => $p['primary_image'],
            'quantity' => $qty
        ];
        $item_subtotal = $qty * $p['price_sar'];
        $subtotal += $item_subtotal;
        
        $p['cart_quantity'] = $qty;
        $p['item_subtotal'] = $item_subtotal;
        $cart_items[] = $p;
    }
}

$currentPage = 'store';
require_once __DIR__ . '/../../includes/layout/header.php';
require_once __DIR__ . '/../../includes/components/cart_drawer.php';
?>

<div class="container" style="max-width:1000px; margin:40px auto; padding:20px;">
    <h1 style="color:var(--clr-primary); margin-bottom:30px;"><?= __('سلة المشتريات', 'Shopping Cart') ?></h1>

    <?php if ($flash = get_flash('success')): ?>
        <div style="color:var(--clr-success); background:#d1fae5; padding:15px; border-radius:5px; margin-bottom:20px;">
            <?= implode('<br>', array_map('e', $flash)) ?>
        </div>
    <?php endif; ?>

    <?php if ($flashErr = get_flash('error')): ?>
        <div style="color:var(--clr-danger); background:#fee2e2; padding:15px; border-radius:5px; margin-bottom:20px;">
            <?= implode('<br>', array_map('e', $flashErr)) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>
        <div style="background:white; padding:40px; text-align:center; border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.05);">
            <p style="font-size:1.2rem; color:var(--clr-secondary);"><?= __('سلتك فارغة', 'Your cart is empty') ?></p>
            <a href="./" style="display:inline-block; margin-top:15px; background:var(--clr-primary); color:white; padding:10px 20px; border-radius:6px; text-decoration:none; font-weight:bold;"><?= __('تسوق الآن', 'Shop Now') ?></a>
        </div>
    <?php else: ?>
        <div style="display:grid; grid-template-columns: 1fr 350px; gap:30px;">
            <!-- Cart Items -->
            <div style="background:white; border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.05); padding:20px;">
                <?php foreach($cart_items as $item): ?>
                    <div style="display:flex; align-items:center; gap:20px; padding:15px 0; border-bottom:1px solid var(--clr-border);">
                        <img src="<?= asset('images/products/' . ($item['primary_image'] ?: 'placeholder.jpg')) ?>" style="width:80px; height:80px; object-fit:cover; border-radius:8px; border:1px solid var(--clr-border);">
                        
                        <div style="flex:1;">
                            <a href="product_detail?id=<?= $item['id'] ?>" style="color:var(--clr-dark); text-decoration:none; font-weight:bold; font-size:1.1rem;"><?= e($isAr ? $item['name_ar'] : $item['name_en']) ?></a>
                            <p style="color:var(--clr-primary); font-weight:bold; margin:5px 0;"><?= format_price($item['price_sar']) ?></p>
                        </div>
                        
                        <form method="POST" style="display:flex; align-items:center; gap:10px;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                            <input type="number" name="quantity" value="<?= $item['cart_quantity'] ?>" min="1" max="<?= $item['stock_quantity'] ?>" data-change="submitForm" style="width:60px; padding:8px; border:1px solid var(--clr-border); border-radius:4px; text-align:center; outline:none;">
                        </form>
                        
                        <div style="font-weight:bold; width:100px; text-align:<?= $isAr ? 'left' : 'right' ?>;">
                            <?= format_price($item['item_subtotal']) ?>
                        </div>
                        
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                            <button type="submit" style="background:none; border:none; color:var(--clr-danger); cursor:pointer; font-size:1.2rem;" title="<?= __('حذف', 'Remove') ?>">&times;</button>
                        </form>
                    </div>
                <?php endforeach; ?>
                <form method="POST" style="margin-top:15px; text-align:<?= $isAr ? 'left' : 'right' ?>;" data-confirm="<?= e(__('هل تريد حذف جميع المنتجات من السلة؟', 'Remove all items from the cart?')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" style="background:none; border:1px solid var(--clr-danger); color:var(--clr-danger); padding:8px 16px; border-radius:6px; cursor:pointer; font-weight:bold;"><?= __('إفراغ السلة', 'Clear Cart') ?></button>
                </form>
            </div>
            
            <!-- Summary -->
            <div>
                <div style="background:var(--clr-surface); border:1px solid var(--clr-border); border-radius:12px; padding:25px; position:sticky; top:20px;">
                    <h3 style="margin-top:0; color:var(--clr-dark); border-bottom:1px solid var(--clr-border); padding-bottom:15px;"><?= __('ملخص الطلب', 'Order Summary') ?></h3>
                    
                    <div style="display:flex; justify-content:space-between; margin-bottom:15px;">
                        <span><?= __('المجموع الفرعي', 'Subtotal') ?></span>
                        <strong><?= format_price($subtotal) ?></strong>
                    </div>
                    
                    <div style="display:flex; justify-content:space-between; margin-bottom:15px;">
                        <span><?= __('الضريبة', 'VAT') ?> (15%)</span>
                        <strong><?= format_price($subtotal * 0.15) ?></strong>
                    </div>
                    
                    <div style="display:flex; justify-content:space-between; margin-top:20px; padding-top:15px; border-top:1px solid var(--clr-border); font-size:1.2rem; color:var(--clr-primary);">
                        <strong><?= __('الإجمالي', 'Total') ?></strong>
                        <strong><?= format_price($subtotal * 1.15) ?></strong>
                    </div>
                    
                    <a href="checkout" style="display:block; text-align:center; background:var(--clr-accent); color:white; padding:15px; border-radius:8px; text-decoration:none; font-weight:bold; font-size:1.1rem; margin-top:25px; box-shadow:0 4px 6px rgba(5,191,219,0.3); transition:all 0.2s;"><?= __('متابعة للدفع', 'Proceed to Checkout') ?></a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>


