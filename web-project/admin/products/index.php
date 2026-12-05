<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation & Application Logic / Admin
 * Description: E-commerce products management supporting GSAP animations and DB CRUD.
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/permissions.php';
$currentModule = 'products';
require_module_access('products');
require_once dirname(__DIR__) . '/includes/header.php';

$pdo = Database::getConnection();

// Handle Form Submissions (Add, Edit, Toggle Status, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired or invalid CSRF token, please try again.');
    } else {
        require_action_access('products', (string)$_POST['action']);
    }

    if (isset($errorMsg)) {
        // CSRF failed; skip mutation.
    } elseif ($_POST['action'] === 'toggle_status' && isset($_POST['product_id'])) {
        $pId = (int)$_POST['product_id'];
        $stmt = $pdo->prepare("SELECT is_active FROM products WHERE id = ?");
        $stmt->execute([$pId]);
        $current = $stmt->fetchColumn();
        
        $newStatus = $current ? 0 : 1;
        $updateStmt = $pdo->prepare("UPDATE products SET is_active = ? WHERE id = ?");
        $updateStmt->execute([$newStatus, $pId]);
        log_admin_action('products', 'toggle_status', 'products', $pId, ['is_active' => $newStatus]);
        
        $successMsg = __('تم تحديث حالة المنتج بنجاح.', 'Product status updated successfully.');
    } elseif ($_POST['action'] === 'delete_product' && isset($_POST['product_id'])) {
        $pId = (int)$_POST['product_id'];
        try {
            $oldImgStmt = $pdo->prepare("SELECT primary_image FROM products WHERE id = ?");
            $oldImgStmt->execute([$pId]);
            $oldImage = $oldImgStmt->fetchColumn();

            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$pId]);

            if ($oldImage && $oldImage !== 'default_product.png' && strpos($oldImage, 'product_') === 0) {
                $oldPath = (defined('ASSETS_PATH') ? ASSETS_PATH : dirname(__DIR__, 2) . '/assets') . '/images/products/' . basename($oldImage);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            log_admin_action('products', 'delete_product', 'products', $pId);
            $successMsg = __('تم حذف المنتج بنجاح.', 'Product deleted successfully.');
        } catch(PDOException $e) {
            $errorMsg = __('لا يمكن حذف المنتج لارتباطه ببيانات أخرى (مثل الطلبات).', 'Cannot delete product because it is linked to other data (like orders).');
        }
    } elseif ($_POST['action'] === 'add_product' || $_POST['action'] === 'edit_product') {
        $catId = (int)($_POST['category_id'] ?? 1);
        $sku = trim($_POST['sku'] ?? '');
        $nameAr = trim($_POST['name_ar'] ?? '');
        $nameEn = trim($_POST['name_en'] ?? '');
        $descAr = trim($_POST['description_ar'] ?? '');
        $descEn = trim($_POST['description_en'] ?? '');
        $price = max(0, (float)($_POST['price_sar'] ?? 0));
        $stock = max(0, (int)($_POST['stock_quantity'] ?? 0));
        $pickup = trim($_POST['pickup_hours_estimate'] ?? 'Ready in 2 hours') ?: 'Ready in 2 hours';
        $featured = isset($_POST['is_featured']) ? 1 : 0;
        $active = isset($_POST['is_active']) ? 1 : 0;
        
        $photoQuery = "";
        $photoParam = null;
        $uploadDir = (defined('ASSETS_PATH') ? ASSETS_PATH : dirname(__DIR__, 2) . '/assets') . '/images/products/';
        $uploadFailed = false;

        if ($sku === '' || $nameAr === '' || $nameEn === '' || $price <= 0) {
            $uploadFailed = true;
            $errorMsg = __('يرجى تعبئة جميع الحقول المطلوبة وإدخال سعر صالح.', 'Please fill all required fields and enter a valid price.');
        }

        if (isset($_FILES['primary_image']) && $_FILES['primary_image']['error'] === UPLOAD_ERR_OK) {
            $uploadRes = validate_and_save_upload($_FILES['primary_image'], $uploadDir, 'product_', 'image');
            if ($uploadRes['success']) {
                $photoParam = $uploadRes['filename'];
                $photoQuery = ", primary_image = ?";
            } else {
                $uploadFailed = true;
                $errorMsg = __('صيغة الصورة غير مدعومة أو ملف غير صالح (JPG, PNG, WEBP, GIF فقط بحد أقصى 5 ميجابايت).', 'Unsupported image format or invalid file (JPG, PNG, WEBP, GIF only up to 5MB).');
            }
        } elseif (isset($_FILES['primary_image']) && $_FILES['primary_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadFailed = true;
            $errorMsg = __('فشل رفع الصورة.', 'Image upload failed.');
        }

        if ($uploadFailed) {
            // Do not save the product when the chosen image could not be stored.
        } elseif ($_POST['action'] === 'add_product') {
            $photoToInsert = $photoParam ?? 'default_product.png';
            try {
                $stmt = $pdo->prepare("INSERT INTO products (category_id, sku, name_ar, name_en, description_ar, description_en, price_sar, stock_quantity, primary_image, pickup_hours_estimate, is_featured, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$catId, $sku, $nameAr, $nameEn, $descAr, $descEn, $price, $stock, $photoToInsert, $pickup, $featured, $active]);
                $newProductId = (int)$pdo->lastInsertId();

                // Save additional gallery photos if uploaded
                if (isset($_FILES['gallery_images']['name']) && is_array($_FILES['gallery_images']['name'])) {
                    $insGal = $pdo->prepare("INSERT INTO product_images (product_id, image_path, display_order, is_primary) VALUES (?, ?, ?, 0)");
                    $order = 1;
                    foreach ($_FILES['gallery_images']['name'] as $gIdx => $gName) {
                        if ($_FILES['gallery_images']['error'][$gIdx] === UPLOAD_ERR_OK) {
                            $gFile = [
                                'name'     => $_FILES['gallery_images']['name'][$gIdx],
                                'type'     => $_FILES['gallery_images']['type'][$gIdx],
                                'tmp_name' => $_FILES['gallery_images']['tmp_name'][$gIdx],
                                'error'    => $_FILES['gallery_images']['error'][$gIdx],
                                'size'     => $_FILES['gallery_images']['size'][$gIdx],
                            ];
                            $gRes = validate_and_save_upload($gFile, $uploadDir, 'product_', 'image');
                            if ($gRes['success']) {
                                $insGal->execute([$newProductId, $gRes['filename'], $order++]);
                            }
                        }
                    }
                }
                log_admin_action('products', 'add_product', 'products', $newProductId, ['sku' => $sku, 'price' => $price, 'stock' => $stock]);
                $successMsg = __('تم إضافة المنتج بنجاح.', 'Product added successfully.');
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $errorMsg = __('SKU موجود مسبقاً. يرجى استخدام SKU فريد.', 'SKU already exists. Please use a unique SKU.');
                } else {
                    $errorMsg = __('حدث خطأ في قاعدة البيانات.', 'A database error occurred.');
                }
            }
        } else {
            $pId = (int)$_POST['product_id'];

            // Remember the current image so it can be removed from disk after replacement
            $oldImgStmt = $pdo->prepare("SELECT primary_image FROM products WHERE id = ?");
            $oldImgStmt->execute([$pId]);
            $oldImage = $oldImgStmt->fetchColumn();
            
            $sql = "UPDATE products SET category_id=?, sku=?, name_ar=?, name_en=?, description_ar=?, description_en=?, price_sar=?, stock_quantity=?, pickup_hours_estimate=?, is_featured=?, is_active=?";
            $params = [$catId, $sku, $nameAr, $nameEn, $descAr, $descEn, $price, $stock, $pickup, $featured, $active];
            
            if ($photoParam) {
                $sql .= ", primary_image=?";
                $params[] = $photoParam;
            }
            $sql .= " WHERE id=?";
            $params[] = $pId;
            
            try {
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);

                if ($photoParam && $oldImage && $oldImage !== 'default_product.png' && strpos($oldImage, 'product_') === 0) {
                    $oldPath = $uploadDir . basename($oldImage);
                    if (is_file($oldPath)) @unlink($oldPath);
                }

                // Delete checked gallery images
                $delGalIds = $_POST['delete_product_images'] ?? [];
                if (is_array($delGalIds) && !empty($delGalIds)) {
                    $chkGal = $pdo->prepare("SELECT id, image_path FROM product_images WHERE id = ? AND product_id = ?");
                    $delGal = $pdo->prepare("DELETE FROM product_images WHERE id = ? AND product_id = ?");
                    foreach ($delGalIds as $dId) {
                        $dId = (int)$dId;
                        $chkGal->execute([$dId, $pId]);
                        $gRow = $chkGal->fetch(PDO::FETCH_ASSOC);
                        if ($gRow) {
                            if (strpos($gRow['image_path'], 'product_') === 0) {
                                $gPath = $uploadDir . basename($gRow['image_path']);
                                if (is_file($gPath)) @unlink($gPath);
                            }
                            $delGal->execute([$dId, $pId]);
                        }
                    }
                }

                // Append newly uploaded gallery images
                if (isset($_FILES['gallery_images']['name']) && is_array($_FILES['gallery_images']['name'])) {
                    $maxOrdStmt = $pdo->prepare("SELECT COALESCE(MAX(display_order), 0) FROM product_images WHERE product_id = ?");
                    $maxOrdStmt->execute([$pId]);
                    $order = (int)$maxOrdStmt->fetchColumn() + 1;
                    $insGal = $pdo->prepare("INSERT INTO product_images (product_id, image_path, display_order, is_primary) VALUES (?, ?, ?, 0)");
                    foreach ($_FILES['gallery_images']['name'] as $gIdx => $gName) {
                        if ($_FILES['gallery_images']['error'][$gIdx] === UPLOAD_ERR_OK) {
                            $gFile = [
                                'name'     => $_FILES['gallery_images']['name'][$gIdx],
                                'type'     => $_FILES['gallery_images']['type'][$gIdx],
                                'tmp_name' => $_FILES['gallery_images']['tmp_name'][$gIdx],
                                'error'    => $_FILES['gallery_images']['error'][$gIdx],
                                'size'     => $_FILES['gallery_images']['size'][$gIdx],
                            ];
                            $gRes = validate_and_save_upload($gFile, $uploadDir, 'product_', 'image');
                            if ($gRes['success']) {
                                $insGal->execute([$pId, $gRes['filename'], $order++]);
                            }
                        }
                    }
                }

                log_admin_action('products', 'edit_product', 'products', $pId, ['sku' => $sku, 'price' => $price, 'stock' => $stock]);
                $successMsg = __('تم تحديث المنتج بنجاح.', 'Product updated successfully.');
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $errorMsg = __('SKU موجود مسبقاً. يرجى استخدام SKU فريد.', 'SKU already exists. Please use a unique SKU.');
                } else {
                    $errorMsg = __('حدث خطأ في قاعدة البيانات.', 'A database error occurred.');
                }
            }
        }
    }
}

// Fetch Categories for the form
$categories = $pdo->query("SELECT id, name_ar, name_en FROM product_categories")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Products (optionally filtered by search term ?q=)
$searchQuery = trim($_GET['q'] ?? '');
$sql = "
    SELECT p.*, c.name_en AS category_name_en, c.name_ar AS category_name_ar 
    FROM products p 
    JOIN product_categories c ON p.category_id = c.id";
$searchParams = [];
if ($searchQuery !== '') {
    $sql .= " WHERE p.name_ar LIKE ? OR p.name_en LIKE ? OR p.sku LIKE ? OR c.name_ar LIKE ? OR c.name_en LIKE ?";
    $like = '%' . $searchQuery . '%';
    $searchParams = [$like, $like, $like, $like, $like];
}
$sql .= " ORDER BY p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($searchParams);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Attach gallery images to each product for the edit form
$galRows = $pdo->query("SELECT id, product_id, image_path, display_order FROM product_images ORDER BY display_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
$galByProd = [];
foreach ($galRows as $gr) {
    $galByProd[(int)$gr['product_id']][] = $gr;
}
foreach ($products as &$prodItem) {
    $prodItem['gallery_images'] = $galByProd[(int)$prodItem['id']] ?? [];
}
unset($prodItem);

?>

<script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js"></script>
<script type="module" src="https://unpkg.com/@lottiefiles/dotlottie-wc@latest/dist/dotlottie-wc.js"></script>

<div class="dashboard-sections">
    <?php require_once __DIR__ . '/_products_form.php'; ?>

    <?php require_once __DIR__ . '/_products_table.php'; ?>
</div>

<?php require_once __DIR__ . '/_products_scripts.php'; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
