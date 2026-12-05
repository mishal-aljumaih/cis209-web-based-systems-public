<!-- ============================================================
     TOP BAR — Hotline, Branches, Accessibility Controls
     ============================================================ -->
<div class="top-bar" role="complementary" aria-label="<?= e(t('topbar.aria')) ?>">
    <div class="container top-bar__inner">
        <div class="top-bar__info">
            <span class="top-bar__item">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                <?= e(t('topbar.hotline')) ?> <span dir="ltr"><?= e(CLINIC_HOTLINE) ?></span>
            </span>
            <span class="top-bar__divider"></span>
            <span class="top-bar__item">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <?= e(t('topbar.cities')) ?>
            </span>
        </div>

        <!-- Accessibility Controls & Language -->
        <div class="a11y-controls" role="toolbar" aria-label="<?= e(t('a11y.toolbar')) ?>">
            <a href="<?= e(lang_switch_url(CURRENT_LANG === 'ar' ? 'en' : 'ar')) ?>" class="a11y-btn" style="text-decoration: none; font-weight: bold; width: auto; padding: 0 8px;" title="<?= e(t('a11y.switch_lang')) ?>">
                <?= e(t('lang.switch_to_short')) ?>
            </a>
            <span class="a11y-divider"></span>
            <button type="button" class="a11y-btn" data-font-action="decrease" aria-label="<?= e(t('a11y.font_decrease')) ?>" title="<?= e(t('a11y.font_decrease')) ?>">A-</button>
            <button type="button" class="a11y-btn" data-font-action="reset" aria-label="<?= e(t('a11y.font_reset')) ?>" title="<?= e(t('a11y.font_reset')) ?>">A</button>
            <button type="button" class="a11y-btn" data-font-action="increase" aria-label="<?= e(t('a11y.font_increase')) ?>" title="<?= e(t('a11y.font_increase')) ?>">A+</button>
            <span class="a11y-divider"></span>
            <button type="button" class="a11y-btn a11y-btn--theme" data-theme-action="toggle" aria-label="<?= e(t('a11y.toggle_theme')) ?>" title="<?= e(t('a11y.toggle_theme')) ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
            </button>
        </div>
    </div>
</div>

