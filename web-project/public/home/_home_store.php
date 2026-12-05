<!-- ============================================================
     SECTION 6: REHABILITATION EQUIPMENT STORE TEASER
     ============================================================ -->
<?php if (!empty($featuredProducts)): ?>
<section class="section" aria-labelledby="store-heading">
    <div class="container">
        <div class="section-header">
            <span class="section-badge"><?= __('المتجر الطبي', 'Medical Store') ?></span>
            <h2 id="store-heading" class="section-title"><?= __('مستلزمات التأهيل المنزلي', 'Home Rehabilitation Equipment') ?></h2>
            <p class="section-subtitle"><?= __('دعامات طبية وأحزمة مقاومة وكمادات علاجية — متاحة للشراء واستلام فوري من أي فرع', 'Medical braces, resistance bands, and therapeutic packs — available for purchase with instant pickup at any branch.') ?></p>
        </div>

        <div class="swiper productsSwiper">
            <div class="swiper-wrapper">
                <?php foreach ($featuredProducts as $idx => $product): 
                    $prodName = CURRENT_LANG === 'en' ? $product['name_en'] : $product['name_ar'];
                ?>
                <div class="swiper-slide">
                    <article class="product-card card-hover" data-aos-delay="<?= $idx * 100 ?>">
                        <div class="product-card__image-wrap">
                            <img src="<?= ASSETS_URL ?>/images/products/<?= e($product['primary_image']) ?>"
                                 alt="<?= e($prodName) ?>"
                                 class="product-card__image"
                                 loading="lazy"
                                 data-hide-on-error>

                            <?php if ($product['stock_quantity'] > 0): ?>
                                <span class="product-card__stock product-card__stock--in"><?= __('متوفر', 'In Stock') ?></span>
                            <?php else: ?>
                                <span class="product-card__stock product-card__stock--out"><?= __('نفد المخزون', 'Out of Stock') ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="product-card__body">
                            <span class="badge badge-info" style="margin-bottom: var(--space-sm);"><?= e(CURRENT_LANG === 'en' ? $product['category_name_en'] : $product['category_name_ar']) ?></span>
                            <h3 class="product-card__title"><?= e($prodName) ?></h3>
                            <div class="product-card__price"><?= format_price($product['price_sar']) ?></div>

                            <div style="display: flex; gap: var(--space-sm); margin-top: var(--space-sm);">
                                <a href="store/product_detail?id=<?= (int)$product['id'] ?>" class="btn btn-outline-primary btn-sm" style="flex: 1; justify-content: center;">
                                    <?= __('التفاصيل', 'Details') ?>
                                </a>
                                <?php if ($product['stock_quantity'] > 0): ?>
                                <button type="button"
                                        class="btn btn-primary btn-sm"
                                        style="flex: 1; justify-content: center;"
                                        data-action="addToCartFromHomepage" data-args="<?= e(json_encode([(int)$product['id'], $prodName, (float)$product['price_sar'], $product['primary_image']], JSON_UNESCAPED_UNICODE)) ?>">
                                    <?= __('أضف للسلة', 'Add to Cart') ?>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="swiper-pagination"></div>
        </div>

        <div class="text-center" style="margin-top: var(--space-2xl);">
            <a href="store/" class="btn btn-outline-primary">
                <?= __('تصفح جميع المنتجات', 'Browse All Products') ?>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
        </div>
    </div>
</section>
<?php endif; ?>


<!-- ============================================================
     SECTION 7: RETURNING PATIENT PAST PURCHASES (COOKIE)
     ============================================================ -->
<?php if (!empty($pastPurchaseProducts)): ?>
<section class="section section--alt" aria-labelledby="past-heading">
    <div class="container">
        <div class="section-header">
            <span class="section-badge">مرحباً بعودتك</span>
            <h2 id="past-heading" class="section-title">مشترياتك السابقة</h2>
            <p class="section-subtitle">منتجات طلبتها مسبقاً — يمكنك إعادة الطلب بنقرة واحدة</p>
        </div>

        <div class="past-purchases__scroll">
            <?php foreach ($pastPurchaseProducts as $product): ?>
            <article class="product-card">
                <div class="product-card__image-wrap">
                    <img src="<?= ASSETS_URL ?>/images/products/<?= e($product['primary_image']) ?>"
                         alt="<?= e($product['name_ar']) ?>"
                         class="product-card__image"
                         loading="lazy"
                         data-hide-on-error>
                    <?php if ($product['stock_quantity'] > 0): ?>
                        <span class="product-card__stock product-card__stock--in">متوفر</span>
                    <?php endif; ?>
                </div>
                <div class="product-card__body">
                    <h3 class="product-card__title"><?= e($product['name_ar']) ?></h3>
                    <div class="product-card__price"><?= format_price($product['price_sar']) ?></div>
                    <a href="store/product_detail?id=<?= (int)$product['id'] ?>" class="btn btn-primary btn-sm" style="width: 100%; justify-content: center; margin-top: var(--space-sm);">
                        أعد الطلب
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>





