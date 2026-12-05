    // Mobile Nav Toggle Logic
    function toggleMobileMenu() {
        var navToggle = document.getElementById('navToggle');
        var mainNav = document.getElementById('mainNav');
        if (!navToggle || !mainNav) return;
        
        var isOpen = mainNav.classList.contains('open');
        
        if (isOpen) {
            mainNav.classList.remove('open');
            navToggle.setAttribute('aria-expanded', 'false');
        } else {
            mainNav.classList.add('open');
            navToggle.setAttribute('aria-expanded', 'true');
        }
        
        // Animate hamburger to X
        var bars = navToggle.querySelectorAll('.nav-toggle__bar');
        if (bars.length === 3) {
            if (isOpen) {
                // Close it (revert to hamburger)
                bars[0].style.transform = 'none';
                bars[1].style.opacity = '1';
                bars[2].style.transform = 'none';
            } else {
                // Open it (turn to X)
                bars[0].style.transform = 'translateY(7px) rotate(45deg)';
                bars[1].style.opacity = '0';
                bars[2].style.transform = 'translateY(-7px) rotate(-45deg)';
            }
        }
    }
