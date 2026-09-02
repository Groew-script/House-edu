<script>
    // FOUC Prevention Script - Theme Loader
    (function() {
        try {
            var theme = localStorage.getItem('theme');
            if (!theme) {
                theme = '<?= isset($_SESSION['tema']) ? $_SESSION['tema'] : 'light' ?>';
            }
            theme = (theme === 'dark' || theme === 'escuro') ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('theme', theme);
        } catch (e) {
            console.error('Error loading theme preference', e);
        }
    })();
</script>
