<!-- ============================================================
     SECTION 2: EXERCISES TABLE
     ============================================================ -->
    <div class="section-card gs-reveal" style="grid-column: 1 / -1;">
        <div class="section-header">
            <h2><?= __('إدارة التمارين', 'Manage Exercises') ?></h2>
            <button data-action="openForm" class="btn btn-primary btn-sm">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16" style="margin-right: 4px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <?= __('إضافة تمرين', 'Add Exercise') ?>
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

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= __('الصورة', 'Thumbnail') ?></th>
                        <th><?= __('العنوان', 'Title') ?></th>
                        <th><?= __('الفئة', 'Category') ?></th>
                        <th><?= __('الصعوبة', 'Difficulty') ?></th>
                        <th><?= __('العضلة', 'Target Muscle') ?></th>
                        <th><?= __('الحالة', 'Status') ?></th>
                        <th><?= __('إجراءات', 'Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exercises as $e): ?>
                    <tr>
                        <td>
                            <img src="<?= ASSETS_URL ?>/images/exercises/<?= e($e['thumbnail_image'] ?? 'default_exercise.jpg') ?>" 
                                 alt="<?= e($e['title_en']) ?>" 
                                 style="width: 60px; height: 45px; border-radius: 4px; object-fit: cover; border: 1px solid var(--clr-border);">
                        </td>
                        <td>
                            <strong><?= e((CURRENT_LANG === 'ar') ? $e['title_ar'] : $e['title_en']) ?></strong>
                        </td>
                        <td><?= e((CURRENT_LANG === 'ar') ? ($e['cat_name_ar'] ?? '-') : ($e['cat_name_en'] ?? '-')) ?></td>
                        <td>
                            <span class="badge" style="background-color: var(--clr-surface-alt); color: var(--clr-text);">
                                <?= ucfirst($e['difficulty_level']) ?>
                            </span>
                        </td>
                        <td><?= e((CURRENT_LANG === 'ar') ? $e['muscle_target_ar'] : $e['muscle_target_en']) ?></td>
                        <td>
                            <?php if ($e['is_published'] == 1): ?>
                                <span class="badge badge-success"><?= __('منشور', 'Published') ?></span>
                            <?php else: ?>
                                <span class="badge badge-warning"><?= __('مسودة', 'Draft') ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <button type="button" data-action="openForm" data-args="<?= e(json_encode([$e], JSON_UNESCAPED_UNICODE)) ?>" class="btn btn-outline-primary btn-sm" style="padding: 4px 8px; font-size: 12px;">
                                    <?= __('تعديل', 'Edit') ?>
                                </button>
                                
                                <form method="POST" style="display: inline-block;">
                                    <?= csrf_field() ?? '' ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="exercise_id" value="<?= $e['id'] ?>">
                                    <button type="submit" class="btn <?= $e['is_published'] == 1 ? 'btn-outline-warning' : 'btn-outline-success' ?> btn-sm" style="padding: 4px 8px; font-size: 12px;">
                                        <?= $e['is_published'] == 1 ? __('إلغاء النشر', 'Unpublish') : __('نشر', 'Publish') ?>
                                    </button>
                                </form>
                                <form method="POST" style="display: inline-block;" data-confirm="<?= e(__('هل أنت متأكد من حذف هذا التمرين؟', 'Are you sure you want to delete this exercise?')) ?>">
                                    <?= csrf_field() ?? '' ?>
                                    <input type="hidden" name="action" value="delete_exercise">
                                    <input type="hidden" name="exercise_id" value="<?= $e['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" style="padding: 4px 8px; font-size: 12px;" title="<?= __('حذف', 'Delete') ?>">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($exercises)): ?>
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 3rem; color: #64748B;">
                            <dotlottie-wc src="https://lottie.host/8c6ecdc5-ec7e-405d-ac9d-d15f3ecff885/Z90J4O4i6B.json" autoplay loop style="width: 150px; height: 150px; margin: 0 auto; display: block;"></dotlottie-wc>
                            <p style="margin-top: 1rem;"><?= __('لا يوجد تمارين مضافة.', 'No exercises found.') ?></p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
