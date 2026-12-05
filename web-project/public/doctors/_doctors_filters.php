<div class="filters-section">
    <form method="GET" style="display: flex; gap: var(--space-md); flex-wrap: wrap; align-items: center;" class="filter-card">
        <div style="min-width: 210px;">
            <label for="filter-branch" style="font-weight: bold; font-size: 0.9rem; margin-bottom: 4px; display: block; color: var(--clr-text);">
                <?= __('الفرع', 'Branch') ?>
            </label>
            <select id="filter-branch" name="branch_id" class="form-control" style="padding: 10px 14px; border-radius: var(--radius-md); border: 1px solid var(--clr-border); min-width: 210px;">
                <option value=""><?= __('جميع الفروع', 'All Branches') ?></option>
                <?php foreach ($branches as $b): ?>
                    <option value="<?= $b['id'] ?>" <?= $branch_id == $b['id'] ? 'selected' : '' ?>>
                        <?= e((CURRENT_LANG === 'ar') ? $b['name_ar'] : $b['name_en']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="min-width: 210px;">
            <label for="filter-specialty" style="font-weight: bold; font-size: 0.9rem; margin-bottom: 4px; display: block; color: var(--clr-text);">
                <?= __('التخصص', 'Specialty') ?>
            </label>
            <select id="filter-specialty" name="specialty" class="form-control" style="padding: 10px 14px; border-radius: var(--radius-md); border: 1px solid var(--clr-border); min-width: 210px;">
                <option value=""><?= __('جميع التخصصات', 'All Specialties') ?></option>
                <?php foreach ($specialties as $s): ?>
                    <option value="<?= e($s['specialty_en']) ?>" <?= $specialty === $s['specialty_en'] ? 'selected' : '' ?>>
                        <?= e((CURRENT_LANG === 'ar') ? $s['specialty_ar'] : $s['specialty_en']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display: flex; gap: 8px; align-items: flex-end; align-self: flex-end;">
            <button type="submit" class="btn btn-primary" style="padding: 10px 24px;"><?= __('تصفية', 'Filter') ?></button>
            <?php if ($branch_id || $specialty): ?>
                <a href="<?= BASE_URL ?>public/doctors/" class="btn btn-outline-secondary" style="padding: 10px 24px; text-decoration: none;"><?= __('إلغاء', 'Clear') ?></a>
            <?php endif; ?>
        </div>
    </form>
</div>



