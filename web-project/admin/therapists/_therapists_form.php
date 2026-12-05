<!-- ============================================================
     SECTION 1: THERAPIST FORM
     ============================================================ -->
    <div class="section-card" style="grid-column: 1 / -1; margin-bottom: var(--space-lg); display: none;" id="addTherapistCard">
        <div class="section-header">
            <h2 id="therapistFormTitle"><?= __('إضافة أخصائي جديد', 'Add New Therapist') ?></h2>
            <button type="button" data-action="hide" data-target="addTherapistCard" class="btn btn-outline-secondary btn-sm" aria-label="Close">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <form id="therapistForm" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?? '' ?>
            <input type="hidden" name="action" id="therapistFormAction" value="add_therapist">
            <input type="hidden" name="therapist_id" id="therapistId" value="">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-md); margin-bottom: var(--space-md);">
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الاسم (عربي)', 'Name (AR)') ?></label>
                    <input type="text" name="name_ar" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الاسم (إنجليزي)', 'Name (EN)') ?></label>
                    <input type="text" name="name_en" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('التخصص (عربي)', 'Specialty (AR)') ?></label>
                    <input type="text" name="specialty_ar" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('التخصص (إنجليزي)', 'Specialty (EN)') ?></label>
                    <input type="text" name="specialty_en" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('المؤهل', 'Qualification') ?></label>
                    <input type="text" name="qualification" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('سنوات الخبرة', 'Years Experience') ?></label>
                    <input type="number" name="years_experience" required min="1" value="1" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الجنسية', 'Nationality') ?></label>
                    <input type="text" name="nationality" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الفرع', 'Branch') ?></label>
                    <select name="branch_id" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                        <?php foreach($branches as $b): ?>
                            <option value="<?= $b['id'] ?>"><?= (CURRENT_LANG === 'ar') ? e($b['name_ar']) : e($b['name_en']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الصورة الشخصية', 'Profile Photo') ?></label>
                    <input type="file" name="profile_photo" accept="image/*" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                    <small style="color: #64748B;"><?= __('اترك الحقل فارغاً للإبقاء على الصورة الحالية', 'Leave empty to keep the current photo') ?></small>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: var(--space-md); margin-bottom: var(--space-md);">
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('نبذة (عربي)', 'Bio (AR)') ?></label>
                    <textarea name="bio_ar" rows="2" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);"></textarea>
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('نبذة (إنجليزي)', 'Bio (EN)') ?></label>
                    <textarea name="bio_en" rows="2" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);"></textarea>
                </div>
            </div>
            <button type="submit" id="therapistSubmitBtn" class="btn btn-success">
                <?= __('حفظ الأخصائي', 'Save Therapist') ?>
            </button>
        </form>
    </div>
