<!-- ============================================================
     GLOBAL FOOTER
     ============================================================ -->
<footer class="site-footer" role="contentinfo">
    <div class="container">
        <div class="footer-grid">
            <!-- Column 1: About -->
            <div class="footer-col">
                <div class="footer-brand">
                    <span class="footer-brand__icon">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                    </span>
                    <span class="footer-brand__name"><?= e(t('brand.name')) ?></span>
                </div>
                <p class="footer-about">
                    <?= e(t('footer.about')) ?>
                </p>
                <div class="footer-emergency">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    <span><?= e(t('footer.emergency')) ?> <strong dir="ltr"><?= e(CLINIC_HOTLINE) ?></strong></span>
                </div>
            </div>

            <!-- Column 2: Our Branches -->
            <div class="footer-col">
                <h4 class="footer-col__title"><?= e(t('footer.our_branches')) ?></h4>
                <div class="footer-branches">
                    <div class="footer-branch">
                        <strong><?= e(t('footer.branch1_name')) ?></strong>
                        <span><?= e(t('footer.branch1_addr')) ?></span>
                        <span dir="ltr">08:00 AM - 10:00 PM</span>
                        <a href="https://maps.google.com/?q=26.3192283,50.1580578" target="_blank" rel="noopener noreferrer"><?= e(t('common.view_on_map')) ?></a>
                    </div>
                    <div class="footer-branch">
                        <strong><?= e(t('footer.branch2_name')) ?></strong>
                        <span><?= e(t('footer.branch2_addr')) ?></span>
                        <span dir="ltr">09:00 AM - 09:00 PM</span>
                        <a href="https://maps.google.com/?q=26.4884093,50.1331535" target="_blank" rel="noopener noreferrer"><?= e(t('common.view_on_map')) ?></a>
                    </div>
                    <div class="footer-branch">
                        <strong><?= e(t('footer.branch3_name')) ?></strong>
                        <span><?= e(t('footer.branch3_addr')) ?></span>
                        <span dir="ltr">09:00 AM - 10:00 PM</span>
                        <a href="https://maps.google.com/?q=26.317743,50.202637" target="_blank" rel="noopener noreferrer"><?= e(t('common.view_on_map')) ?></a>
                    </div>
                </div>
            </div>

            <!-- Column 3: Quick Links -->
            <div class="footer-col">
                <h4 class="footer-col__title"><?= e(t('footer.quick_links')) ?></h4>
                <ul class="footer-links">
                    <li><a href="<?= PUBLIC_URL ?>doctors/"><?= e(t('footer.link_doctors')) ?></a></li>
                    <li><a href="<?= PUBLIC_URL ?>booking/"><?= e(t('footer.link_booking')) ?></a></li>
                    <li><a href="<?= PUBLIC_URL ?>store/"><?= e(t('nav.store')) ?></a></li>
                    <li><a href="<?= PUBLIC_URL ?>exercises/"><?= e(t('footer.link_exercises')) ?></a></li>
                    <li><a href="<?= PUBLIC_URL ?>contact/"><?= e(t('footer.link_contact')) ?></a></li>
                    <?php if (!is_logged_in()): ?>
                        <li><a href="<?= PUBLIC_URL ?>auth/login"><?= e(t('nav.login')) ?></a></li>
                        <li><a href="<?= PUBLIC_URL ?>auth/register"><?= e(t('footer.link_register')) ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Column 4: Contact & Inquiries -->
            <div class="footer-col">
                <h4 class="footer-col__title"><?= e(t('footer.link_contact')) ?></h4>
                <div class="footer-contact-info">
                    <div class="footer-contact-row">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        <a href="mailto:<?= e(CLINIC_EMAIL) ?>"><?= e(CLINIC_EMAIL) ?></a>
                    </div>
                    <div class="footer-contact-row">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <span dir="ltr"><?= e(CLINIC_HOTLINE) ?></span>
                    </div>
                </div>
                <a href="<?= PUBLIC_URL ?>contact/" class="btn btn-outline-primary btn-sm" style="margin-top: var(--space-md);">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    <?= e(t('footer.send_inquiry')) ?>
                </a>
            </div>
        </div>

        <!-- Copyright Bar -->
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> <?= e(t('brand.name')) ?>. <?= e(t('footer.rights')) ?></p>
            <p class="footer-bottom__credits"><?= e(t('footer.credits')) ?></p>
        </div>
    </div>
</footer>
