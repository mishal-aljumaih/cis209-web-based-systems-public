<!-- ============================================================
     SECTION 1: HERO BANNER
     ============================================================ -->
<section class="hero" aria-label="البانر الرئيسي">
    <div class="hero__content" data-aos-duration="1000">
        <div class="hero__badge">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
            <?= __('المنطقة الشرقية &middot; ٣ فروع متخصصة', 'Eastern Province &middot; 3 Specialized Branches') ?>
        </div>

        <h1 class="hero__title">
            <?= CURRENT_LANG === 'en' ? 'Restore Movement<br>and Relieve Pain' : 'استعد حركتك<br>وتخلّص من الألم' ?>
        </h1>

        <p class="hero__subtitle">
            <?= CURRENT_LANG === 'en' 
                ? 'Rakeeza Medical Rehabilitation Center — Specialized medical expertise in sports injuries, spinal pain, and post-surgical rehab.' 
                : 'مركز ركـيزة للتأهيل الطبي والعلاج الطبيعي — خبرة طبية متخصصة في إصابات الملاعب، آلام العمود الفقري، والتأهيل بعد العمليات الجراحية.' ?>
        </p>

        <div class="hero__actions">
            <a href="booking/" class="btn btn-primary btn-lg">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <?= __('احجز موعدك الآن', 'Book an Appointment') ?>
            </a>
            <a href="contact/" class="btn btn-outline btn-lg">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <?= __('استكشف الفروع', 'Explore Branches') ?>
            </a>
        </div>

        <div class="hero__stats">
            <div class="hero__stat-item">
                <span class="hero__stat-number counter" data-target="12" data-duration="2000" data-suffix="+">0</span>
                <span class="hero__stat-label"><?= __('سنة خبرة طبية', 'Years of Experience') ?></span>
            </div>
            <div class="hero__stat-item">
                <span class="hero__stat-number counter" data-target="3" data-duration="1500">0</span>
                <span class="hero__stat-label"><?= __('فروع بالمنطقة الشرقية', 'Eastern Province Branches') ?></span>
            </div>
            <div class="hero__stat-item">
                <span class="hero__stat-number counter" data-target="5" data-duration="1800" data-suffix="+">0</span>
                <span class="hero__stat-label"><?= __('خدمات علاجية متخصصة', 'Specialized Services') ?></span>
            </div>
        </div>
    </div>
</section>


<!-- ============================================================
     SECTION 2: CMS DAILY REHAB TIP
     ============================================================ -->
<?php if ($dailyTip): ?>
<section class="section" aria-label="<?= __('نصيحة اليوم', 'Tip of the Day') ?>">
    <div class="container">
        <div class="tip-banner" data-aos-duration="700">
            <div class="tip-banner__icon" aria-hidden="true">
                <!-- Lottie: Animated Tip Icon -->
                <dotlottie-wc src="https://lottie.host/493ab520-2c70-4f38-89f4-b2ccb947c61f/eO4gJdY5C3.json" style="width: 48px; height: 48px;" autoplay loop></dotlottie-wc>
            </div>
            <div class="tip-banner__content">
                <?php if (!empty($dailyTip['badge_text'])): ?>
                    <span class="tip-banner__badge"><?= e(CURRENT_LANG === 'en' && $dailyTip['badge_text'] === 'نصيحة طبية' ? 'Medical Tip' : $dailyTip['badge_text']) ?></span>
                <?php endif; ?>
                <h3 class="tip-banner__title"><?= e(CURRENT_LANG === 'en' ? $dailyTip['title_en'] : $dailyTip['title_ar']) ?></h3>
                <p class="tip-banner__text"><?= e(CURRENT_LANG === 'en' ? $dailyTip['content_en'] : $dailyTip['content_ar']) ?></p>
            </div>
        </div>

        <?php if ($promoOffer): ?>
        <div class="tip-banner" style="margin-top: var(--space-md); border-color: rgba(16, 185, 129, 0.25); background: linear-gradient(135deg, rgba(16, 185, 129, 0.06), rgba(5, 191, 219, 0.04));">
            <div class="tip-banner__icon" style="background: linear-gradient(135deg, var(--clr-success), var(--clr-secondary));" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
            </div>
            <div class="tip-banner__content">
                <?php if (!empty($promoOffer['badge_text'])): ?>
                    <span class="tip-banner__badge" style="background: var(--clr-success);"><?= e($promoOffer['badge_text']) ?></span>
                <?php endif; ?>
                <h3 class="tip-banner__title"><?= e(CURRENT_LANG === 'en' ? $promoOffer['title_en'] : $promoOffer['title_ar']) ?></h3>
                <p class="tip-banner__text"><?= e(CURRENT_LANG === 'en' ? $promoOffer['content_en'] : $promoOffer['content_ar']) ?></p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>





