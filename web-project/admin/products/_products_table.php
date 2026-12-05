<!-- ============================================================
     SECTION 2: PRODUCTS TABLE
     ============================================================ -->
    <!-- Products List Card -->
    <div class="section-card gs-reveal" style="grid-column: 1 / -1;">
        <div class="section-header">
            <h2><?= __('إدارة المنتجات', 'Manage Products') ?></h2>
            <button type="button" data-action="addProduct" class="btn btn-primary btn-sm">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16" style="margin-right: 4px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <?= __('إضافة منتج', 'Add Product') ?>
            </button>
        </div>
        
        <?php if (isset($successMsg)): ?>
            <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.1); color: var(--clr-success); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg);">
                <?= e($successMsg) ?>
            </div>
        <?php endif; ?>
        <?php if (isset($errorMsg)): ?>
            <div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.1); color: var(--clr-danger); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg);">
                <?= e($errorMsg) ?>
            </div>
        <?php endif; ?>

        <form method="GET" action="./" style="display: flex; gap: 8px; margin-bottom: var(--space-md); flex-wrap: wrap;">
            <input type="search" name="q" value="<?= e($searchQuery ?? '') ?>" class="form-control"
                   placeholder="<?= __('ابحث بالاسم أو الرمز أو الفئة...', 'Search by name, SKU or category...') ?>"
                   style="flex: 1; min-width: 200px; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
            <button type="submit" class="btn btn-primary btn-sm"><?= __('بحث', 'Search') ?></button>
            <?php if (!empty($searchQuery)): ?>
                <a href="./" class="btn btn-outline-secondary btn-sm"><?= __('مسح', 'Clear') ?></a>
            <?php endif; ?>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= __('الصورة', 'Image') ?></th>
                        <th><?= __('الاسم و الرمز', 'Name & SKU') ?></th>
                        <th><?= __('الفئة', 'Category') ?></th>
                        <th><?= __('السعر', 'Price') ?></th>
                        <th><?= __('المخزون', 'Stock') ?></th>
                        <th><?= __('الحالة', 'Status') ?></th>
                        <th><?= __('إجراءات', 'Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                    <tr class="product-row" data-product='<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>'>
                        <td>
                            <img src="<?= ASSETS_URL ?>/images/products/<?= e($p['primary_image'] ?? 'default_product.png') ?>" 
                                 alt="<?= e($p['name_en']) ?>" 
                                 style="width: 50px; height: 50px; border-radius: 8px; object-fit: cover; border: 1px solid var(--clr-border);">
                        </td>
                        <td>
                            <strong><?= e((CURRENT_LANG === 'ar') ? $p['name_ar'] : $p['name_en']) ?></strong><br>
                            <small style="color: #64748B;">SKU: <?= e($p['sku']) ?></small>
                        </td>
                        <td><?= e((CURRENT_LANG === 'ar') ? $p['category_name_ar'] : $p['category_name_en']) ?></td>
                        <td><?= e($p['price_sar']) ?> <?= __('ريال', 'SAR') ?></td>
                        <td>
                            <?php if ($p['stock_quantity'] <= 5): ?>
                                <span style="color: var(--clr-danger); font-weight: bold;"><?= (int)$p['stock_quantity'] ?></span>
                            <?php else: ?>
                                <?= (int)$p['stock_quantity'] ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p['is_active']): ?>
                                <span class="badge badge-success"><?= __('نشط', 'Active') ?></span>
                            <?php else: ?>
                                <span class="badge badge-warning"><?= __('غير نشط', 'Inactive') ?></span>
                            <?php endif; ?>
                            <?php if ($p['is_featured']): ?>
                                <span class="badge badge-primary" style="margin-left: 4px; font-size: 0.75rem;">★ <?= __('مميز', 'Featured') ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <button type="button" data-action="editProductRow" class="btn btn-outline-primary btn-sm" style="padding: 4px 8px; font-size: 12px;">
                                    <?= __('تعديل', 'Edit') ?>
                                </button>
                                <form method="POST" style="display: inline-block;">
                                    <?= csrf_field() ?? '' ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn <?= $p['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?> btn-sm" style="padding: 4px 8px; font-size: 12px;">
                                        <?= $p['is_active'] ? __('إيقاف', 'Deactivate') : __('تفعيل', 'Activate') ?>
                                    </button>
                                </form>
                                <?php if (can_perform_action('products', 'delete_product')): ?>
                                <form method="POST" style="display: inline-block;" data-confirm="<?= e(__('هل أنت متأكد من حذف هذا المنتج؟', 'Are you sure you want to delete this product?')) ?>">
                                    <?= csrf_field() ?? '' ?>
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" style="padding: 4px 8px; font-size: 12px;" title="<?= __('حذف', 'Delete') ?>">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 4rem 2rem;">
                            <dotlottie-wc 
                                src="https://lottie.host/82542a1f-a3ff-4235-afff-c4ff433b5c80/9y6Y1M9a0G.json" 
                                autoplay loop 
                                style="width: 150px; height: 150px; margin: 0 auto; display: block; opacity: 0.6;">
                            </dotlottie-wc>
                            <p style="color: #64748B; margin-top: 1rem; font-size: 1.1rem;">
                                <?= __('لا يوجد منتجات مضافة حتى الآن.', 'No products found.') ?>
                            </p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
