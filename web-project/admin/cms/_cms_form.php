<!-- ============================================================
     SECTION 1: ADD/EDIT FORM
     ============================================================ -->
    <!-- Add/Edit Modal (Simulated as Section Card) -->
    <div class="section-card cms-form-card" style="grid-column: 1 / -1; margin-bottom: var(--space-lg); display: none;" id="cmsFormCard">
        <div class="section-header">
            <h2 id="formTitle"><?= __('إضافة محتوى جديد', 'Add New Content') ?></h2>
            <button type="button" data-action="closeForm" class="btn btn-outline-secondary btn-sm" aria-label="Close">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <form method="POST" enctype="multipart/form-data" id="cmsForm">
            <?= csrf_field() ?? '' ?>
            <input type="hidden" name="action" id="formAction" value="add_cms">
            <input type="hidden" name="cms_id" id="cmsId" value="">
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-md); margin-bottom: var(--space-md);">
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('نوع المحتوى', 'Content Type') ?></label>
                    <select name="content_type" id="contentType" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                        <?php foreach($types as $k => $v): ?>
                            <option value="<?= $k ?>"><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('نص الشارة', 'Badge Text') ?></label>
                    <input type="text" name="badge_text" id="badgeText" class="form-control" placeholder="<?= __('مثال: جديد، خصم', 'e.g. New, Sale') ?>" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('العنوان (عربي)', 'Title (AR)') ?></label>
                    <input type="text" name="title_ar" id="titleAr" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('العنوان (إنجليزي)', 'Title (EN)') ?></label>
                    <input type="text" name="title_en" id="titleEn" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                
                <div style="grid-column: 1 / -1;">
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('النص (عربي)', 'Content (AR)') ?></label>
                    <textarea name="content_ar" id="contentAr" required class="form-control" rows="4" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);"></textarea>
                </div>
                <div style="grid-column: 1 / -1;">
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('النص (إنجليزي)', 'Content (EN)') ?></label>
                    <textarea name="content_en" id="contentEn" required class="form-control" rows="4" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);"></textarea>
                </div>

                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('صالح من', 'Valid From') ?></label>
                    <input type="date" name="valid_from" id="validFrom" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('صالح حتى', 'Valid Until') ?></label>
                    <input type="date" name="valid_until" id="validUntil" required class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                </div>
                <div style="grid-column: 1 / -1;">
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الصورة المرفقة', 'Attached Image') ?></label>
                    <input type="file" name="image" accept="image/*" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                    <small id="imageHint" style="color: #64748B; display:none;"><?= __('اترك الحقل فارغاً إذا كنت لا تود تغيير الصورة', 'Leave empty if you do not want to change the image') ?></small>
                </div>
            </div>
            <button type="submit" class="btn btn-success">
                <span id="btnSubmitText"><?= __('حفظ المحتوى', 'Save Content') ?></span>
            </button>
        </form>
    </div>
