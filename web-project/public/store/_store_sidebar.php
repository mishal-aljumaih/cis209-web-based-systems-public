<!-- Sidebar / Controls -->
                <aside class="store-sidebar reveal">
                    <div class="store-filters">
                        <!-- Category Tabs -->
                        <h3 class="mb-sm"><?= __('التصنيفات', 'Categories') ?></h3>
                        <div class="category-tabs" id="categoryTabs">
                            <button type="button" class="tab-btn active" data-target="all" data-action="filterByCategory" data-args='["all"]'>
                                <?= __('الكل', 'All') ?>
                            </button>
                            <?php foreach ($categories as $cat): ?>
                                <button type="button" class="tab-btn" data-target="<?= e($cat['slug']) ?>" data-action="filterByCategory" data-args="<?= e(json_encode([$cat['slug']])) ?>">
                                    <?= __($cat['name_ar'], $cat['name_en']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <!-- Sort Dropdown -->
                        <h3 class="mt-md mb-sm"><?= __('ترتيب حسب', 'Sort By') ?></h3>
                        <select class="form-control sort-select" id="sortProducts" data-change="sortProducts" data-pass-value>
                            <option value="featured"><?= __('المميزة', 'Featured') ?></option>
                            <option value="price_asc"><?= __('السعر: من الأقل للأعلى', 'Price: Low to High') ?></option>
                            <option value="price_desc"><?= __('السعر: من الأعلى للأقل', 'Price: High to Low') ?></option>
                            <option value="newest"><?= __('الأحدث', 'Newest') ?></option>
                        </select>
                    </div>
                </aside>

                
