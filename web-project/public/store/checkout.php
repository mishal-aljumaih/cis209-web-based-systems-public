<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Description: E-commerce Checkout
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();
$isAr = current_lang() === 'ar';

if (empty($_SESSION['cart'])) {
    redirect('cart');
}

// Calculate totals
$ids = array_keys($_SESSION['cart']);
$inQuery = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT id, price_sar, stock_quantity FROM products WHERE id IN ($inQuery)");
$stmt->execute($ids);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$subtotal = 0;
$items_data = [];
foreach ($products as $p) {
    $qty = min((int)($_SESSION['cart'][$p['id']]['quantity'] ?? 1), (int)$p['stock_quantity']);
    if ($qty <= 0) {
        continue;
    }
    $subtotal += $qty * $p['price_sar'];
    $items_data[] = [
        'id' => $p['id'],
        'qty' => $qty,
        'price' => $p['price_sar'],
        'subtotal' => $qty * $p['price_sar']
    ];
}

if (empty($items_data)) {
    set_flash('error', __('المنتجات في السلة غير متوفرة حالياً.', 'Items in your cart are currently out of stock.'));
    redirect('cart');
}

$tax = round($subtotal * VAT_RATE, 2);
$delivery_fee = DELIVERY_FEE;
$total = round($subtotal + $tax, 2);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? '')) {
    $name = trim($_POST['name'] ?? '');
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $phone = trim($_POST['phone'] ?? '');
    $delivery_type = in_array($_POST['delivery_type'] ?? '', ['clinic_pickup', 'home_delivery'], true)
        ? $_POST['delivery_type']
        : 'clinic_pickup';
    $payment_method = in_array($_POST['payment_method'] ?? '', ['mada', 'apple_pay', 'cash_on_pickup'], true)
        ? $_POST['payment_method']
        : 'mada';
    
    $branch_id = null;
    $address = null;
    $shipping_fee = 0.00;
    
    if ($delivery_type === 'home_delivery') {
        $address = trim($_POST['address'] ?? '');
        $shipping_fee = $delivery_fee;
        $order_total = round($total + $shipping_fee, 2);
    } else {
        $branch_id = filter_input(INPUT_POST, 'branch_id', FILTER_VALIDATE_INT);
        $order_total = $total;
    }

    $delivery_valid = ($delivery_type === 'home_delivery' && $address !== '')
        || ($delivery_type === 'clinic_pickup' && !empty($branch_id));
    
    if ($name !== '' && $email && $phone !== '' && $delivery_valid) {
        try {
            $pdo->beginTransaction();
            
            $ref = 'ORD-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $user_id = is_logged_in() ? current_user()['id'] : null;
            $payment_status = in_array($payment_method, ['mada', 'apple_pay'], true) ? 'paid' : 'pending';
            
            $stmt = $pdo->prepare("
                INSERT INTO orders (
                    order_reference, user_id, customer_name, customer_email, customer_phone,
                    delivery_type, pickup_branch_id, delivery_address,
                    payment_method, payment_status,
                    subtotal_sar, tax_sar, shipping_fee_sar, total_sar
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $ref, $user_id, $name, $email, $phone,
                $delivery_type, $branch_id, $address,
                $payment_method, $payment_status,
                $subtotal, $tax, $shipping_fee, $order_total
            ]);
            $order_id = $pdo->lastInsertId();
            
            $stmt_item = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price_sar, subtotal_sar) VALUES (?, ?, ?, ?, ?)");
            $stmt_stock = $pdo->prepare("UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?");
            
            $purchased_ids = [];
            foreach ($items_data as $item) {
                $stmt_item->execute([$order_id, $item['id'], $item['qty'], $item['price'], $item['subtotal']]);
                $stmt_stock->execute([$item['qty'], $item['id']]);
                $purchased_ids[] = $item['id'];
            }
            
            $pdo->commit();
            record_endpoint_rate_limit('store_checkout');
            track_user_activity('checkout_complete', (int)$order_id, $ref, '/store/checkout');
            
            // Set past purchases cookie (for homepage section 7)
            $existing_past = isset($_COOKIE['past_purchases']) ? json_decode($_COOKIE['past_purchases'], true) : [];
            if (!is_array($existing_past)) $existing_past = [];
            $new_past = array_unique(array_merge($existing_past, $purchased_ids));
            setcookie('past_purchases', json_encode(array_slice($new_past, 0, 10)), [
                'expires'  => time() + (86400 * 30),
                'path'     => '/',
                'secure'   => is_https(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            
            $_SESSION['last_order_ref'] = $ref;
            unset($_SESSION['cart']);
            redirect("order_success?ref=" . urlencode($ref));
            
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', __('حدث خطأ أثناء معالجة الطلب.', 'An error occurred while processing the order.'));
        }
    } else {
        set_flash('error', __('الرجاء تعبئة جميع الحقول المطلوبة.', 'Please fill all required fields.'));
    }
}

// Prefill if logged in
$prefill = ['name'=>'', 'email'=>'', 'phone'=>''];
if (is_logged_in()) {
    $u_stmt = $pdo->prepare("SELECT u.email, u.phone, p.full_name_ar, p.full_name_en FROM users u LEFT JOIN patient_profiles p ON u.id = p.user_id WHERE u.id = ?");
    $u_stmt->execute([current_user()['id']]);
    if ($u = $u_stmt->fetch()) {
        $prefill['email'] = $u['email'] ?? '';
        $prefill['name'] = $isAr ? ($u['full_name_ar'] ?: ($u['full_name_en'] ?? '')) : ($u['full_name_en'] ?: ($u['full_name_ar'] ?? ''));
        $prefill['phone'] = $u['phone'] ?? '';
    }
}

require_once __DIR__ . '/../../includes/layout/header.php';
require_once __DIR__ . '/../../includes/components/cart_drawer.php';
?>

<div class="container" style="max-width:1000px; margin:40px auto; padding:20px;">
    <h1 style="color:var(--clr-primary); margin-bottom:30px;"><?= __('إتمام الطلب', 'Checkout') ?></h1>

    <?php if ($flash = get_flash('error')): ?>
        <div style="color:var(--clr-danger); background:#fee2e2; padding:15px; border-radius:5px; margin-bottom:20px;">
            <?= implode('<br>', array_map('e', $flash)) ?>
        </div>
    <?php endif; ?>

    <form method="POST" style="display:grid; grid-template-columns: 1fr 350px; gap:30px;">
        <?= csrf_field() ?>
        
        <!-- Forms -->
        <div>
            <!-- Personal Details -->
            <div style="background:white; border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.05); padding:25px; margin-bottom:20px;">
                <h3 style="margin-top:0; color:var(--clr-secondary); border-bottom:1px solid var(--clr-border); padding-bottom:10px;"><?= __('بيانات المشتري', 'Personal Details') ?></h3>
                
                <div style="margin-bottom:15px;">
                    <label style="display:block; margin-bottom:5px; font-weight:bold; color:var(--clr-dark);"><?= __('الاسم الكامل', 'Full Name') ?></label>
                    <input type="text" name="name" value="<?= e(old('name', $prefill['name'])) ?>" required style="width:100%; padding:12px; border:1px solid var(--clr-border); border-radius:6px; outline:none;">
                </div>
                
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                    <div>
                        <label style="display:block; margin-bottom:5px; font-weight:bold; color:var(--clr-dark);"><?= __('البريد الإلكتروني', 'Email') ?></label>
                        <input type="email" name="email" value="<?= e(old('email', $prefill['email'])) ?>" required style="width:100%; padding:12px; border:1px solid var(--clr-border); border-radius:6px; outline:none;">
                    </div>
                    <div>
                        <label style="display:block; margin-bottom:5px; font-weight:bold; color:var(--clr-dark);"><?= __('رقم الجوال', 'Phone') ?></label>
                        <input type="text" name="phone" value="<?= e(old('phone', $prefill['phone'])) ?>" placeholder="05XXXXXXXX" required style="width:100%; padding:12px; border:1px solid var(--clr-border); border-radius:6px; outline:none;">
                    </div>
                </div>
            </div>
            
            <!-- Delivery -->
            <div style="background:white; border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.05); padding:25px; margin-bottom:20px;">
                <h3 style="margin-top:0; color:var(--clr-secondary); border-bottom:1px solid var(--clr-border); padding-bottom:10px;"><?= __('طريقة الاستلام', 'Delivery Method') ?></h3>
                
                <div style="display:flex; gap:20px; margin-bottom:20px;">
                    <label style="flex:1; border:1px solid var(--clr-border); padding:15px; border-radius:8px; cursor:pointer; background:var(--clr-surface);">
                        <input type="radio" name="delivery_type" value="clinic_pickup" checked data-change="layoutToggle" data-block="pickup_options" data-hide="delivery_options,delivery_fee_row"> 
                        <strong><?= __('الاستلام من الفرع', 'Clinic Pickup') ?></strong> (<?= __('مجاناً', 'Free') ?>)
                    </label>
                    <label style="flex:1; border:1px solid var(--clr-border); padding:15px; border-radius:8px; cursor:pointer; background:var(--clr-surface);">
                        <input type="radio" name="delivery_type" value="home_delivery" data-change="layoutToggle" data-block="delivery_options" data-flex="delivery_fee_row" data-hide="pickup_options"> 
                        <strong><?= __('توصيل للمنزل', 'Home Delivery') ?></strong> (<?= format_price($delivery_fee) ?>)
                    </label>
                </div>
                
                <div id="pickup_options">
                    <label style="display:block; margin-bottom:5px; font-weight:bold; color:var(--clr-dark);"><?= __('اختر الفرع', 'Select Branch') ?></label>
                    <select name="branch_id" style="width:100%; padding:12px; border:1px solid var(--clr-border); border-radius:6px; outline:none;">
                        <?php foreach($pdo->query("SELECT * FROM branches")->fetchAll() as $b): ?>
                            <option value="<?= $b['id'] ?>"><?= e($isAr ? $b['name_ar'] : $b['name_en']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div id="delivery_options" style="display:none;">
                    <label style="display:block; margin-bottom:5px; font-weight:bold; color:var(--clr-dark);"><?= __('العنوان بالكامل', 'Full Address') ?></label>
                    <textarea name="address" rows="3" style="width:100%; padding:12px; border:1px solid var(--clr-border); border-radius:6px; outline:none; resize:vertical;"></textarea>
                </div>
            </div>

            <!-- Payment Method -->
            <div style="background:white; border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.05); padding:25px;">
                <h3 style="margin-top:0; color:var(--clr-secondary); border-bottom:1px solid var(--clr-border); padding-bottom:10px;"><?= __('طريقة الدفع', 'Payment Method') ?></h3>
                
                <div style="display:flex; flex-direction:column; gap:10px;">
                    <label style="border:1px solid var(--clr-border); padding:15px; border-radius:8px; cursor:pointer; background:var(--clr-surface);">
                        <input type="radio" name="payment_method" value="mada" checked> <?= __('مدى', 'Mada') ?>
                    </label>
                    <label style="border:1px solid var(--clr-border); padding:15px; border-radius:8px; cursor:pointer; background:var(--clr-surface);">
                        <input type="radio" name="payment_method" value="apple_pay"> <?= __('أبل باي', 'Apple Pay') ?>
                    </label>
                    <label style="border:1px solid var(--clr-border); padding:15px; border-radius:8px; cursor:pointer; background:var(--clr-surface);">
                        <input type="radio" name="payment_method" value="cash_on_pickup"> <?= __('الدفع عند الاستلام', 'Pay on Pickup/Delivery') ?>
                    </label>
                </div>
            </div>
        </div>
        
        <!-- Summary Sidebar -->
        <div>
            <div style="background:var(--clr-surface); border:1px solid var(--clr-border); border-radius:12px; padding:25px; position:sticky; top:20px;">
                <h3 style="margin-top:0; color:var(--clr-dark); border-bottom:1px solid var(--clr-border); padding-bottom:15px;"><?= __('ملخص الطلب', 'Order Summary') ?></h3>
                
                <div style="display:flex; justify-content:space-between; margin-bottom:15px;">
                    <span><?= __('المجموع الفرعي', 'Subtotal') ?></span>
                    <strong><?= format_price($subtotal) ?></strong>
                </div>
                
                <div style="display:flex; justify-content:space-between; margin-bottom:15px;">
                    <span><?= __('الضريبة', 'VAT') ?> (15%)</span>
                    <strong><?= format_price($tax) ?></strong>
                </div>

                <div id="delivery_fee_row" style="display:none; justify-content:space-between; margin-bottom:15px; color:var(--clr-secondary);">
                    <span><?= __('التوصيل', 'Delivery') ?></span>
                    <strong><?= format_price($delivery_fee) ?></strong>
                </div>
                
                <div style="display:flex; justify-content:space-between; margin-top:20px; padding-top:15px; border-top:1px solid var(--clr-border); font-size:1.2rem; color:var(--clr-primary);">
                    <strong><?= __('الإجمالي', 'Total') ?></strong>
                    <strong id="final_total" data-base="<?= $total ?>" data-fee="<?= $delivery_fee ?>"><?= format_price($total) ?></strong>
                </div>
                
                <button type="submit" style="display:block; width:100%; text-align:center; background:var(--clr-accent); color:white; padding:15px; border:none; border-radius:8px; font-weight:bold; font-size:1.1rem; margin-top:25px; cursor:pointer; box-shadow:0 4px 6px rgba(5,191,219,0.3); transition:all 0.2s;">
                    <?= __('إتمام الطلب الآن', 'Complete Order Now') ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script nonce="<?= csp_nonce() ?>">
    // Simple script to update total if home delivery is selected
    const radios = document.querySelectorAll('input[name="delivery_type"]');
    const totalEl = document.getElementById('final_total');
    const baseTotal = parseFloat(totalEl.getAttribute('data-base'));
    const fee = parseFloat(totalEl.getAttribute('data-fee'));
    const isAr = <?= $isAr ? 'true' : 'false' ?>;
    
    radios.forEach(r => {
        r.addEventListener('change', (e) => {
            let newTotal = baseTotal;
            if (e.target.value === 'home_delivery') {
                newTotal += fee;
            }
            totalEl.innerText = newTotal.toFixed(2) + (isAr ? ' ر.س' : ' SAR');
        });
    });
</script>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>

