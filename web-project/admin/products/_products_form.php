<!-- ============================================================
     SECTION 1: PRODUCT FORM
     ============================================================ -->
    <!-- Add/Edit Product Card (Hidden by Default) -->
    <div class="section-card gs-reveal" style="grid-column: 1 / -1; margin-bottom: var(--space-lg); display: none;" id="productFormCard">
        <div class="section-header">
            <h2 id="formTitle"><?= __('إضافة منتج جديد', 'Add New Product') ?></h2>
            <button type="button" data-action="hide" data-target="productFormCard" class="btn btn-outline-secondary btn-sm" aria-label="Close">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <form id="productForm" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?? '' ?>
            <input type="hidden" name="action" id="formAction" value="add_product">
            <input type="hidden" name="product_id" id="productId" value="">
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-md); margin-bottom: var(--space-md);">
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('SKU (رمز المنتج)', 'SKU') ?></label>
                    <input type="text" name="sku" id="sku" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الفئة', 'Category') ?></label>
                    <select name="category_id" id="categoryId" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                        <?php foreach($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= (CURRENT_LANG === 'ar') ? e($c['name_ar']) : e($c['name_en']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('اسم المنتج (عربي)', 'Name (AR)') ?></label>
                    <input type="text" name="name_ar" id="nameAr" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('اسم المنتج (إنجليزي)', 'Name (EN)') ?></label>
                    <input type="text" name="name_en" id="nameEn" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div style="grid-column: 1 / -1; display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-md);">
                    <div>
                        <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الوصف (عربي)', 'Description (AR)') ?></label>
                        <textarea name="description_ar" id="descAr" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border); min-height: 80px;"></textarea>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الوصف (إنجليزي)', 'Description (EN)') ?></label>
                        <textarea name="description_en" id="descEn" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border); min-height: 80px;"></textarea>
                    </div>
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('السعر (ريال)', 'Price (SAR)') ?></label>
                    <input type="number" step="0.01" name="price_sar" id="priceSar" required min="0" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الكمية المتوفرة', 'Stock Quantity') ?></label>
                    <input type="number" name="stock_quantity" id="stockQty" required min="0" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('وقت الاستلام المقدر', 'Estimated Pickup Time') ?></label>
                    <input type="text" name="pickup_hours_estimate" id="pickupTime" value="Ready in 2 hours" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الصورة الأساسية', 'Primary Image') ?></label>
                    <input type="file" name="primary_image" accept="image/*" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                    <small style="color: #64748B;"><?= __('اترك الحقل فارغاً إذا لم ترغب بتغيير الصورة', 'Leave empty if you don\'t want to change the image') ?></small>
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('صور إضافية من جميع الجهات', 'Additional Side Photos (Multiple)') ?></label>
                    <input type="file" name="gallery_images[]" multiple accept="image/*" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                    <small style="color: #64748B;"><?= __('يمكنك تحديد أكثر من صورة (أمام، خلف، جوانب)', 'You can select multiple photos (front, back, sides)') ?></small>
                </div>
                <div id="existingGalleryContainer" style="grid-column: 1 / -1; display: none;"></div>
                <div style="display: flex; gap: var(--space-lg); align-items: center; padding-top: var(--space-sm);">
                    <label style="display: flex; align-items: center; gap: 8px; font-weight: bold; cursor: pointer;">
                        <input type="checkbox" name="is_featured" id="isFeatured" value="1">
                        <?= __('منتج مميز', 'Featured Product') ?>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-weight: bold; cursor: pointer;">
                        <input type="checkbox" name="is_active" id="isActive" value="1" checked>
                        <?= __('مفعل', 'Active') ?>
                    </label>
                </div>
            </div>
            <button type="submit" id="submitBtn" class="btn btn-success">
                <?= __('حفظ المنتج', 'Save Product') ?>
            </button>
        </form>
    </div>
