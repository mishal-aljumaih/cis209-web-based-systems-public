<!-- ============================================================
     MAIN NAVIGATION
     ============================================================ -->
<header class="site-header" role="banner">
    <div class="container site-header__inner">
        <!-- Brand Logo -->
        <a href="<?= PUBLIC_URL ?>" class="brand-logo" aria-label="<?= e(t('common.home')) ?> — <?= e(t('brand.name')) ?>">
            <span class="brand-logo__icon" style="background: none; border-radius: 0; display: flex; align-items: center; justify-content: center; width: auto; height: 40px; margin-inline-end: 8px;">
                <img src="<?= asset('images/main_logo.jpg') ?>" alt="<?= e(t('brand.logo_alt')) ?>" style="height: 100%; width: auto; border-radius: 8px; object-fit: contain;">
            </span>
            <span class="brand-logo__text" style="font-weight: 700; font-size: 1.5rem;"><?= e(t('brand.short')) ?></span>
        </a>

        <!-- Mobile Menu Toggle -->
        <button type="button" class="nav-toggle" id="navToggle" data-action="toggleMobileMenu" aria-expanded="false" aria-controls="mainNav" aria-label="<?= e(t('nav.open_menu')) ?>">
            <span class="nav-toggle__bar"></span>
            <span class="nav-toggle__bar"></span>
            <span class="nav-toggle__bar"></span>
        </button>

        <!-- Navigation Links -->
        <nav id="mainNav" class="main-nav" role="navigation" aria-label="<?= e(t('nav.aria')) ?>">
            <ul class="nav-links">
                <li><a href="<?= PUBLIC_URL ?>" class="nav-link <?= ($currentPage ?? '') === 'home' ? 'nav-link--active' : '' ?>"><?= e(t('common.home')) ?></a></li>
                <li><a href="<?= PUBLIC_URL ?>doctors/" class="nav-link <?= ($currentPage ?? '') === 'doctors' ? 'nav-link--active' : '' ?>"><?= e(t('nav.doctors')) ?></a></li>
                <li><a href="<?= PUBLIC_URL ?>booking/" class="nav-link <?= ($currentPage ?? '') === 'booking' ? 'nav-link--active' : '' ?>"><?= e(t('nav.booking')) ?></a></li>
                <li><a href="<?= PUBLIC_URL ?>store/" class="nav-link <?= ($currentPage ?? '') === 'store' ? 'nav-link--active' : '' ?>"><?= e(t('nav.store')) ?></a></li>
                <li><a href="<?= PUBLIC_URL ?>exercises/" class="nav-link <?= ($currentPage ?? '') === 'exercises' ? 'nav-link--active' : '' ?>"><?= e(t('nav.exercises')) ?></a></li>
                <li><a href="<?= PUBLIC_URL ?>contact/" class="nav-link <?= ($currentPage ?? '') === 'contact' ? 'nav-link--active' : '' ?>"><?= e(t('nav.contact')) ?></a></li>
            </ul>

            <div class="nav-actions">
                <!-- Cart Icon -->
                <button type="button" class="nav-cart-btn" data-action="toggleCartDrawer" data-args="[true]" aria-label="<?= e(t('nav.cart')) ?> (<?= get_cart_count() ?>)">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <?php if (get_cart_count() > 0): ?>
                        <span class="cart-badge"><?= get_cart_count() ?></span>
                    <?php endif; ?>
                </button>

                <!-- User Menu -->
                <?php if (is_logged_in()): ?>
                    <div class="user-menu">
                        <a href="<?= PUBLIC_URL ?>profile/" class="nav-user-btn" aria-label="<?= e(t('nav.my_account')) ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span><?= e(get_username()) ?></span>
                        </a>
                        <?php if (is_staff()): ?>
                            <a href="<?= ADMIN_URL ?>" class="nav-link nav-link--admin"><?= e(t('nav.dashboard')) ?></a>
                        <?php endif; ?>
                        <form method="post" action="<?= PUBLIC_URL ?>auth/logout" class="logout-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="nav-link nav-link--logout"><?= e(t('nav.logout')) ?></button>
                        </form>
                    </div>
                <?php else: ?>
                    <a href="<?= PUBLIC_URL ?>auth/login" class="btn btn-primary btn-sm"><?= e(t('nav.login')) ?></a>
                <?php endif; ?>

                <!-- Language & Theme Controls (combined from top bar) -->
                <div class="nav-utility-controls" role="toolbar" aria-label="<?= e(t('a11y.toolbar')) ?>">
                    <a href="<?= e(lang_switch_url(CURRENT_LANG === 'ar' ? 'en' : 'ar')) ?>" class="nav-utility-btn nav-utility-btn--lang" title="<?= e(t('a11y.switch_lang')) ?>">
                        <?= e(t('lang.switch_to_short')) ?>
                    </a>
                    <button type="button" class="nav-utility-btn" data-theme-action="toggle" aria-label="<?= e(t('a11y.toggle_theme')) ?>" title="<?= e(t('a11y.toggle_theme')) ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                    </button>
                </div>

                <!-- Primary CTA -->
                <a href="<?= PUBLIC_URL ?>booking/" class="btn btn-primary btn-sm nav-cta-book">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <?= e(t('nav.book_now')) ?>
                </a>
            </div>
        </nav>
    </div>
</header>
