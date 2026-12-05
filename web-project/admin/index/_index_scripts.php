<!-- ============================================================
     SECTION 4: SCRIPTS
     ============================================================ -->
        <script nonce="<?= csp_nonce() ?>">
        document.addEventListener("DOMContentLoaded", function() {
            // Dashboard Entry Animations using GSAP Timelines
            const tl = gsap.timeline();
            
            // 1. Animate Header
            tl.fromTo(".header-top", { opacity: 0, y: -20 }, { opacity: 1, y: 0, duration: 0.5, ease: "power2.out" })
            
            // 2. Stagger KPI Cards
              .fromTo(".kpi-card", { opacity: 0, x: -30 }, { opacity: 1, x: 0, duration: 0.5, stagger: 0.1, ease: "power2.out" }, "-=0.2")
              
            // 3. Stagger Section Cards (Tables & Quick Links)
              .fromTo(".section-card", { opacity: 0, y: 30 }, { opacity: 1, y: 0, duration: 0.5, stagger: 0.15, ease: "power2.out" }, "-=0.2");
        });
        </script>
