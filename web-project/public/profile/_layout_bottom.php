</div>
<script nonce="<?= csp_nonce() ?>">
document.addEventListener('DOMContentLoaded', () => {
    if (typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
        gsap.registerPlugin(ScrollTrigger);
    }

    const heroTL = gsap.timeline({ defaults: { ease: "power3.out" } });
    heroTL.from("#avatarWrapper", { scale: 0, rotation: -180, duration: 0.8 })
          .from("#heroName", { opacity: 0, y: 20, duration: 0.5 }, "-=0.3")
          .from("#heroEmail", { opacity: 0, y: 15, duration: 0.4 }, "-=0.2")
          .from("#heroSince", { opacity: 0, y: 10, duration: 0.3 }, "-=0.15");

    const ring = document.getElementById('progressRing');
    if (ring) {
        const circumference = 2 * Math.PI * 50; 
        const offset = circumference - (<?= $profilePercent ?> / 100) * circumference;
        ring.style.strokeDasharray = circumference;
        ring.style.strokeDashoffset = circumference;
        gsap.to(ring, { strokeDashoffset: offset, duration: 2, delay: 0.5, ease: "power2.out" });
    }

    gsap.from(".gsap-stat", { y: 16, opacity: 0, duration: 0.6, stagger: 0.12, ease: "power2.out", delay: 0.3, onComplete: animateCounters });
    function animateCounters() {
        document.querySelectorAll('.counter').forEach(el => {
            const target = parseInt(el.getAttribute('data-target'));
            gsap.to(el, {
                textContent: target, duration: 1.5, ease: "power1.out", snap: { textContent: 1 },
                onUpdate: function() { el.textContent = Math.round(parseFloat(el.textContent)); }
            });
        });
    }

    gsap.utils.toArray('.gsap-card, .gsap-timeline, .gsap-order').forEach((card, i) => {
        gsap.from(card, {
            scrollTrigger: { trigger: card, start: "top 90%", toggleActions: "play none none none" },
            opacity: 0, y: 30, duration: 0.6, delay: Math.min(i * 0.1, 0.5), ease: "power2.out"
        });
    });

    const toast = document.getElementById('successToast');
    if (toast) {
        gsap.to(toast, { opacity: 1, y: 0, duration: 0.5, ease: "back.out(1.7)", delay: 0.5, onComplete: () => { gsap.to(toast, { opacity: 0, y: -20, duration: 0.4, delay: 3 }); } });
    }
});
</script>
<?php require_once __DIR__ . "/../../includes/layout/footer.php"; ?>
