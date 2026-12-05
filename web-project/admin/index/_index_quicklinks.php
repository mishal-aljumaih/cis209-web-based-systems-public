<!-- ============================================================
     SECTION 3: ROLE-SCOPED QUICK LINKS
     ============================================================ -->
        <div class="section-card">
            <div class="section-header">
                <h2><?= __('روابط سريعة', 'Quick Links') ?></h2>
            </div>
            <div class="quick-links">
                <?php foreach (get_allowed_modules() as $modKey => $mod): ?>
                    <?php if ($modKey === 'dashboard') { continue; } ?>
                    <a href="<?= ADMIN_URL . e($mod['href']) ?>" class="quick-link-card">
                        <?= $mod['icon'] ?><br>
                        <?= e($isAr ? $mod['label_ar'] : $mod['label_en']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
