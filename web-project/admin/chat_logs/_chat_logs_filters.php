<?php
/**
 * Admin AI Chat Logs - Filters & Search Toolbar
 */
?>
<!-- Filters & Search Toolbar -->
<div class="card" style="padding: 1rem; margin-bottom: 1.5rem;">
    <form method="get" action="./" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
        <div style="flex: 1; min-width: 240px;">
            <input
                type="text"
                name="q"
                value="<?= e($searchQuery) ?>"
                placeholder="<?= __('بحث في نص الرسالة أو الرد أو اسم المريض...', 'Search message, reply, or patient name...') ?>"
                class="form-control"
                style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid var(--clr-border); border-radius: var(--radius-md);"
            >
        </div>

        <div style="min-width: 180px;">
            <select
                name="layer"
                class="form-control"
                style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid var(--clr-border); border-radius: var(--radius-md);"
            >
                <option value="all" <?= $filterLayer === 'all' ? 'selected' : '' ?>><?= __('جميع الطبقات (All Layers)', 'All Layers') ?></option>
                <option value="keyword" <?= $filterLayer === 'keyword' ? 'selected' : '' ?>><?= __('الطبقة A: بيانات النظام (MySQL)', 'Layer A: Database (MySQL)') ?></option>
                <option value="gemini" <?= $filterLayer === 'gemini' ? 'selected' : '' ?>><?= __('الطبقة B: ذكاء اصطناعي (Gemini)', 'Layer B: AI (Gemini)') ?></option>
                <option value="fallback" <?= $filterLayer === 'fallback' ? 'selected' : '' ?>><?= __('رسائل بديلة (Fallback)', 'Fallback Messages') ?></option>
            </select>
        </div>

        <div>
            <button type="submit" class="btn btn-primary btn-sm" style="padding: 0.55rem 1.25rem;">
                <?= __('تصفية', 'Filter') ?>
            </button>
            <?php if ($filterLayer !== 'all' || $searchQuery !== ''): ?>
                <a href="./" class="btn btn-secondary btn-sm" style="margin-inline-start: 4px;">
                    <?= __('إعادة تعيين', 'Reset') ?>
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>
