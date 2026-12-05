    </main>
</div>

<script nonce="<?= csp_nonce() ?>">
    // Theme Toggle
    function toggleAdminTheme() {
        const html = document.documentElement;
        const current = html.getAttribute('data-theme') || 'default';
        const next = current === 'dark' ? 'default' : 'dark';
        html.setAttribute('data-theme', next);
        localStorage.setItem('<?= THEME_STORAGE_KEY ?>', next);
    }

    // Mobile Sidebar Toggle
    function toggleSidebar() {
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.querySelector('.sidebar-overlay');
        if (sidebar.classList.contains('open')) {
            sidebar.classList.remove('open');
            overlay.classList.remove('open');
        } else {
            sidebar.classList.add('open');
            overlay.classList.add('open');
        }
    }
</script>
<script src="<?= asset('js/base/events.js') ?>"></script>
<script src="<?= asset('js/admin/admin.js') ?>"></script>

</body>
</html>
