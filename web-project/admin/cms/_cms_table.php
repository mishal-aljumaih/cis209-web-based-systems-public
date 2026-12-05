<!-- ============================================================
     SECTION 2: CMS DATA TABLE
     ============================================================ -->
    <!-- Data Table Card -->
    <div class="section-card cms-list-card" style="grid-column: 1 / -1;">
        <div class="section-header">
            <h2><?= __('إدارة المحتوى (CMS)', 'Manage CMS') ?></h2>
            <button type="button" data-action="openAddForm" class="btn btn-primary btn-sm">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16" style="margin-right: 4px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <?= __('إضافة محتوى', 'Add Content') ?>
            </button>
        </div>
        
        <?php if (isset($successMsg)): ?>
            <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.1); color: var(--clr-success); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg);">
                <?= e($successMsg) ?>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= __('الصورة', 'Image') ?></th>
                        <th><?= __('العنوان', 'Title') ?></th>
                        <th><?= __('النوع', 'Type') ?></th>
                        <th><?= __('المدة الصالحة', 'Validity') ?></th>
                        <th><?= __('الحالة', 'Status') ?></th>
                        <th><?= __('إجراءات', 'Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cmsItems as $item): ?>
                    <tr class="cms-row">
                        <td>
                            <?php if ($item['image_url']): ?>
                                <img src="<?= ASSETS_URL ?>/images/cms/<?= e($item['image_url']) ?>" 
                                     alt="CMS Image" 
                                     style="width: 50px; height: 50px; border-radius: 8px; object-fit: cover; border: 1px solid var(--clr-border);">
                            <?php else: ?>
                                <div style="width: 50px; height: 50px; border-radius: 8px; background: #e2e8f0; display: flex; align-items: center; justify-content: center;">
                                    <svg fill="none" stroke="#94a3b8" viewBox="0 0 24 24" width="24" height="24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= e((CURRENT_LANG === 'ar') ? $item['title_ar'] : $item['title_en']) ?></strong><br>
                            <?php if ($item['badge_text']): ?>
                                <small style="background: var(--clr-primary); color: white; padding: 2px 6px; border-radius: 4px; font-size: 10px;"><?= e($item['badge_text']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= $types[$item['content_type']] ?? $item['content_type'] ?></td>
                        <td>
                            <small><?= e($item['valid_from']) ?> ➔ <?= e($item['valid_until']) ?></small>
                        </td>
                        <td>
                            <?php if ($item['is_active'] == 1): ?>
                                <span class="badge badge-success"><?= __('نشط', 'Active') ?></span>
                            <?php else: ?>
                                <span class="badge badge-warning"><?= __('غير نشط', 'Inactive') ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <!-- Toggle Status -->
                                <form method="POST" style="display: inline-block;">
                                    <?= csrf_field() ?? '' ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="cms_id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="btn <?= $item['is_active'] == 1 ? 'btn-outline-warning' : 'btn-outline-success' ?> btn-sm" style="padding: 4px 8px; font-size: 12px;">
                                        <?= $item['is_active'] == 1 ? __('تعطيل', 'Disable') : __('تفعيل', 'Enable') ?>
                                    </button>
                                </form>
                                <!-- Edit Button -->
                                <button type="button" class="btn btn-outline-primary btn-sm" style="padding: 4px 8px; font-size: 12px;" 
                                        data-action="openEditForm" data-args="<?= e(json_encode([$item], JSON_UNESCAPED_UNICODE)) ?>">
                                    <?= __('تعديل', 'Edit') ?>
                                </button>
                                <!-- Delete Button -->
                                <form method="POST" style="display: inline-block;" data-confirm="<?= e(__('هل أنت متأكد من حذف هذا المحتوى؟', 'Are you sure you want to delete this content?')) ?>">
                                    <?= csrf_field() ?? '' ?>
                                    <input type="hidden" name="action" value="delete_cms">
                                    <input type="hidden" name="cms_id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" style="padding: 4px 8px; font-size: 12px;" title="<?= __('حذف', 'Delete') ?>">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($cmsItems)): ?>
                    <tr class="empty-state-row">
                        <td colspan="6" class="text-center" style="padding: 3rem;">
                            <!-- Lottie Empty State -->
                            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center;">
                                <dotlottie-wc src="https://lottie.host/819d4586-e72e-4b68-b7b5-2cfc85770024/7j6W0B5Z8a.json" autoplay loop style="width: 200px; height: 200px;"></dotlottie-wc>
                                <p style="color: #64748B; margin-top: 1rem; font-size: 16px;">
                                    <?= __('لا يوجد محتوى مضاف حتى الآن.', 'No content found yet.') ?>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
