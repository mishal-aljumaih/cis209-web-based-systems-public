<!-- ============================================================
     SECTION 3: SCRIPTS
     ============================================================ -->
<script nonce="<?= csp_nonce() ?>">
    // GSAP Entrance Animations
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof gsap !== 'undefined') {
            gsap.from(".gsap-card", {
                y: 30,
                opacity: 0,
                duration: 0.6,
                stagger: 0.2,
                ease: "power3.out"
            });
            
            gsap.from(".gsap-row", {
                opacity: 0,
                x: -15,
                duration: 0.4,
                stagger: 0.05,
                ease: "power2.out",
                delay: 0.3
            });
        }
    });
</script>
