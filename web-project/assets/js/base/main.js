/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation / Client-Side Logic
 * Description: Accessibility & UI controls — theme switching
 *              (default/dark) with localStorage persistence.
 */

(function () {
    'use strict';

    /* ==========================================================
       THEME SWITCHING
       ========================================================== */
    const THEMES = ['default', 'dark'];
    const THEME_KEY = 'rakeeza_theme';

    /**
     * Apply the saved theme preference on page load.
     */
    function initTheme() {
        const saved = localStorage.getItem(THEME_KEY) || 'default';
        document.documentElement.setAttribute('data-theme', saved);
    }

    /**
     * Cycle through themes: default → dark → default.
     */
    function cycleTheme() {
        const current = document.documentElement.getAttribute('data-theme') || 'default';
        const next = current === 'default' ? 'dark' : 'default';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem(THEME_KEY, next);
    }

    /* ==========================================================
       EVENT BINDING
       ========================================================== */
    function bindControls() {
        /* Theme toggle button */
        document.querySelectorAll('[data-theme-action="toggle"]').forEach(function (btn) {
            btn.addEventListener('click', cycleTheme);
        });
    }

    /* ==========================================================
       SCROLL-BASED SECTION REVEAL (Intersection Observer)
       ========================================================== */
    function initRevealAnimations() {
        if (!('IntersectionObserver' in window)) {
            /* Fallback: make all reveal elements visible immediately */
            document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale').forEach(function (el) {
                el.classList.add('visible');
            });
            return;
        }

        var observer = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.1, rootMargin: '0px 0px -40px 0px' }
        );

        document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale').forEach(function (el) {
            observer.observe(el);
        });
    }

    /* ==========================================================
       INITIALIZATION
       ========================================================== */
    initTheme();

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            bindControls();
            initRevealAnimations();
        });
    } else {
        bindControls();
        initRevealAnimations();
    }
})();
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('booking-wizard-container');
    if (!container) return;
    
    // Add custom styles for the wizard dynamically
    const style = document.createElement('style');
    style.innerHTML = `
        @keyframes spin { 100% { transform: rotate(360deg); } }
        .booking-wizard-container { overflow: hidden; }
    `;
    document.head.appendChild(style);

    container.classList.add('booking-wizard-container');
    if (typeof gsap !== 'undefined') {
        gsap.from(container, { opacity: 0, y: 20, duration: 0.6, ease: "power3.out" });
    }

    document.body.addEventListener('submit', async (e) => {
        const form = e.target.closest('form.booking-form');
        if (!form) return;
        
        e.preventDefault();
        const submitter = e.submitter;
        const formData = new FormData(form);
        if (submitter && submitter.name) { formData.append(submitter.name, submitter.value); }

        const btns = form.querySelectorAll('button');
        btns.forEach(b => {
            b.disabled = true;
            b.style.opacity = '0.7';
            b.style.cursor = 'not-allowed';
            if (b.type === 'submit' && b === submitter) {
                b.innerHTML = '<span style="display:inline-block; animation: spin 1s linear infinite;">↻</span> ' + b.innerHTML;
            }
        });
        
        try {
            const res = await fetch(form.action, { method: form.method, body: formData, redirect: 'follow' });
            
            if (res.url.includes('login') || res.url.includes('booking_confirmation')) {
                if (typeof gsap !== 'undefined') {
                    gsap.to(container, { opacity: 0, y: -20, duration: 0.4, onComplete: () => window.location.href = res.url });
                } else {
                    window.location.href = res.url;
                }
                return;
            }
            
            const html = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newContent = doc.getElementById('booking-wizard-container');
            
            if (newContent) {
                const isBack = submitter && submitter.name === 'back';
                const xOffsetOut = isBack ? 50 : -50;
                const xOffsetIn = isBack ? -50 : 50;
                
                if (typeof gsap !== 'undefined') {
                    await gsap.to(container, { opacity: 0, x: xOffsetOut, duration: 0.3, ease: "power2.in" });
                }
                
                container.innerHTML = newContent.innerHTML;
                
                // Update URL to match current step smoothly
                history.pushState(null, '', res.url);
                
                if (typeof gsap !== 'undefined') {
                    gsap.set(container, { x: xOffsetIn });
                    gsap.to(container, { opacity: 1, x: 0, duration: 0.4, ease: "power2.out" });
                }
                
                const rect = container.getBoundingClientRect();
                if (rect.top < 0 || rect.top > window.innerHeight) {
                    window.scrollTo({ top: container.offsetTop - 100, behavior: 'smooth' });
                }
            }
        } catch (err) {
            window.location.reload();
        }
    });
});
