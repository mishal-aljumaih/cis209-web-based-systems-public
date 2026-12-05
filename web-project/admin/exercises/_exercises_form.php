<!-- ============================================================
     SECTION 1: EXERCISE FORM (ADD / EDIT)
     ============================================================ -->
    <div class="section-card gs-reveal" style="grid-column: 1 / -1; margin-bottom: var(--space-lg); display: none;" id="exerciseFormCard">
        <div class="section-header">
            <h2 id="formTitle"><?= __('إضافة تمرين جديد', 'Add New Exercise') ?></h2>
            <button type="button" data-action="closeForm" class="btn btn-outline-secondary btn-sm" aria-label="Close">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <form method="POST" enctype="multipart/form-data" id="exerciseForm">
            <?= csrf_field() ?? '' ?>
            <input type="hidden" name="action" value="add_exercise" id="formAction">
            <input type="hidden" name="exercise_id" value="" id="formExerciseId">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-md); margin-bottom: var(--space-md);">
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('العنوان (عربي)', 'Title (AR)') ?></label>
                    <input type="text" name="title_ar" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('العنوان (إنجليزي)', 'Title (EN)') ?></label>
                    <input type="text" name="title_en" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الفئة', 'Category') ?></label>
                    <select name="category_id" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                        <?php foreach($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= (CURRENT_LANG === 'ar') ? e($c['name_ar']) : e($c['name_en']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('العضلة المستهدفة (عربي)', 'Target Muscle (AR)') ?></label>
                    <input type="text" name="muscle_target_ar" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('العضلة المستهدفة (إنجليزي)', 'Target Muscle (EN)') ?></label>
                    <input type="text" name="muscle_target_en" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('مستوى الصعوبة', 'Difficulty Level') ?></label>
                    <select name="difficulty_level" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                        <option value="beginner"><?= __('مبتدئ', 'Beginner') ?></option>
                        <option value="intermediate"><?= __('متوسط', 'Intermediate') ?></option>
                        <option value="advanced"><?= __('متقدم', 'Advanced') ?></option>
                    </select>
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الصورة المصغرة', 'Thumbnail Image') ?></label>
                    <input type="file" name="thumbnail_image" accept="image/*" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('مجموعات افتراضية', 'Default Sets') ?></label>
                    <input type="number" name="default_sets" required min="1" value="3" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('تكرارات افتراضية', 'Default Reps') ?></label>
                    <input type="number" name="default_reps" required min="1" value="10" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
            </div>

            <!-- Multi-Video Manager (MP4 or YouTube) -->
            <div style="margin-bottom: var(--space-md); padding: var(--space-md); border: 1px solid var(--clr-border); border-radius: var(--radius-md); background: var(--clr-surface);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-sm); flex-wrap: wrap; gap: 8px;">
                    <label style="font-weight: bold; margin: 0;"><?= __('فيديوهات التمرين (MP4 أو يوتيوب)', 'Exercise Videos (MP4 or YouTube)') ?></label>
                    <button type="button" data-action="addExerciseVideoRow" class="btn btn-outline-primary btn-sm">
                        + <?= __('إضافة فيديو آخر', 'Add Another Video') ?>
                    </button>
                </div>
                <div id="existingVideosList" style="display: none; margin-bottom: var(--space-sm);"></div>
                <div id="exerciseVideosContainer" style="display: flex; flex-direction: column; gap: 10px;"></div>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--space-md); margin-bottom: var(--space-md);">
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('التعليمات (عربي)', 'Instructions (AR)') ?></label>
                    <textarea name="instructions_ar" required class="form-control" rows="3" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);"></textarea>
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('التعليمات (إنجليزي)', 'Instructions (EN)') ?></label>
                    <textarea name="instructions_en" required class="form-control" rows="3" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);"></textarea>
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الاحتياطات (عربي)', 'Precautions (AR)') ?></label>
                    <textarea name="precautions_ar" class="form-control" rows="3" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);"></textarea>
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الاحتياطات (إنجليزي)', 'Precautions (EN)') ?></label>
                    <textarea name="precautions_en" class="form-control" rows="3" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);"></textarea>
                </div>
            </div>
            
            <button type="submit" class="btn btn-success" id="formSubmitBtn">
                <?= __('حفظ التمرين', 'Save Exercise') ?>
            </button>
        </form>
    </div>
