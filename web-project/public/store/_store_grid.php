<!-- Product Grid -->
                <div class="store-main">
                    <?php if ($flashSucc = get_flash('success')): ?>
                        <div style="color:var(--clr-success); background:#d1fae5; padding:15px; border-radius:8px; margin-bottom:20px; font-weight:bold;">
                            <?= implode('<br>', array_map('e', $flashSucc)) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($flashErr = get_flash('error')): ?>
                        <div style="color:var(--clr-danger); background:#fee2e2; padding:15px; border-radius:8px; margin-bottom:20px; font-weight:bold;">
                            <?= implode('<br>', array_map('e', $flashErr)) ?>
                        </div>
                    <?php endif; ?>
                    <?php if (empty($products)): ?>
                        <div class="empty-state text-center reveal">
                            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="var(--clr-border)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="mb-md">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                            </svg>
                            <h3><?= __('لا توجد منتجات حالياً', 'No products available at the moment') ?></h3>
                        </div>
                    <?php else: ?>
                        <div class="store-products-grid" id="productsGrid">
                            <?php foreach ($products as $idx => $product): ?>
                                <?php
                                    $stockStatus = 'in';
                                    $stockText = __('متوفر', 'In Stock');
                                    if ($product['stock_quantity'] == 0) {
                                        $stockStatus = 'out';
                                        $stockText = __('نفذت الكمية', 'Out of Stock');
                                    } elseif ($product['stock_quantity'] <= 5) {
                                        $stockStatus = 'in';
                                        $stockText = __('كمية محدودة', 'Low Stock');
                                    }
                                ?>
                                <article class="product-card reveal" 
                                         data-category="<?= e($product['cat_slug']) ?>" 
                                         data-price="<?= $product['price_sar'] ?>"
                                         data-featured="<?= $product['is_featured'] ?>"
                                         data-date="<?= strtotime($product['created_at']) ?>"
                                         style="transition-delay: <?= ($idx % 4) * 100 ?>ms; display: flex; flex-direction: column;">
                                    
                                    <div class="product-card__image-wrap">
                                        <a href="product_detail?id=<?= (int)$product['id'] ?>" style="display: block; width: 100%; height: 100%;">
                                            <img src="<?= ASSETS_URL ?>/images/products/<?= e($product['primary_image']) ?>" 
                                                 alt="<?= e(__($product['name_ar'], $product['name_en'])) ?>"
                                                 class="product-card__image"
                                                 loading="lazy">
                                        </a>
                                        
                                        <span class="product-card__stock product-card__stock--<?= $stockStatus ?>"><?= $stockText ?></span>
                                    </div>
                                    
                                    <div class="product-card__body" style="display: flex; flex-direction: column; flex: 1;">
                                        <span class="badge badge-info" style="margin-bottom: var(--space-sm); align-self: flex-start;"><?= e(__($product['cat_name_ar'], $product['cat_name_en'])) ?></span>
                                        <h3 class="product-card__title">
                                            <a href="product_detail?id=<?= (int)$product['id'] ?>" style="color: inherit; text-decoration: none;">
                                                <?= e(__($product['name_ar'], $product['name_en'])) ?>
                                            </a>
                                        </h3>
                                        <?php if ((int)($product['review_count'] ?? 0) > 0): ?>
                                            <div style="font-size: 0.84rem; color: #f59e0b; font-weight: 700; margin-bottom: 4px;">
                                                &#9733; <?= number_format((float)$product['avg_rating'], 1) ?>
                                                <span style="color: var(--clr-text-muted); font-weight: 400;">(<?= (int)$product['review_count'] ?>)</span>
                                            </div>
                                        <?php endif; ?>
                                        <div class="product-card__price" style="margin-top: auto;">
                                            <?= format_price($product['price_sar']) ?>
                                        </div>

                                        <div style="display: flex; gap: var(--space-sm); margin-top: var(--space-sm);">
                                            <a href="product_detail?id=<?= (int)$product['id'] ?>" class="btn btn-outline-primary btn-sm" style="flex: 1; justify-content: center;">
                                                <?= __('التفاصيل', 'Details') ?>
                                            </a>
                                            <form method="POST" action="./" class="add-to-cart-form" style="flex: 1; display: flex; margin: 0;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                                <button type="submit" name="add_to_cart" class="btn btn-primary btn-sm" style="width: 100%; justify-content: center;" <?= ($product['stock_quantity'] <= 0) ? 'disabled' : '' ?>>
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-inline-end: 4px;">
                                                        <circle cx="9" cy="21" r="1"></circle>
                                                        <circle cx="20" cy="21" r="1"></circle>
                                                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                                    </svg>
                                                    <?= __('أضف للسلة', 'Add to Cart') ?>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </section>

