<?php
/**
 * Layout section: footer scripts.
 * Vars: $extraJs (string|null, file under assets/js/)
 * CDN libraries are optional: if one is blocked or offline the page still works.
 */
?>
<script src="<?= asset('js/base/main.js') ?>"></script>
<script src="<?= asset('js/base/events.js') ?>"></script>
<script src="<?= asset('js/components/chatbot.js') ?>"></script>
<script src="<?= asset('vendor/counter.js') ?>"></script>
<?php if (!empty($extraJs)): ?>
    <script src="<?= asset('js/' . $extraJs) ?>"></script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.js"></script>
<script src="https://unpkg.com/@lottiefiles/dotlottie-wc@latest/dist/dotlottie-wc.js" type="module"></script>
<script nonce="<?= csp_nonce() ?>">
    // Use native hardware-accelerated browser scrolling (no Lenis wheel-hijacking)
    // and keep GSAP ScrollTrigger registered for scroll-reveal animations.
    if (typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
        gsap.registerPlugin(ScrollTrigger);
    }
</script>
