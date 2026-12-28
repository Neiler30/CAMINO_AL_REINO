<script>
// Resolve before the first paint, including when returning from the back/forward cache.
(() => {
    const key = 'camino.admin.theme';
    const root = document.documentElement;
    function apply(value) {
        const dark = value !== 'light';
        root.dataset.bsTheme = dark ? 'dark' : 'light';
        document.getElementById('admin-dark-mode')?.setAttribute('aria-checked', String(dark));
    }
    function restore() {
        try { apply(localStorage.getItem(key)); }
        catch { apply(root.dataset.bsTheme); }
    }
    restore();
    document.addEventListener('DOMContentLoaded', () => {
        const control = document.getElementById('admin-dark-mode');
        if (!control) return;
        apply(root.dataset.bsTheme);
        control.hidden = false;
        control.addEventListener('click', () => {
            apply(root.dataset.bsTheme === 'dark' ? 'light' : 'dark');
            try { localStorage.setItem(key, root.dataset.bsTheme); }
            catch { /* Private storage may be disabled. Keep the choice for this page. */ }
        });
    });
    window.addEventListener('storage', event => {
        if (event.key === key || event.key === null) restore();
    });
    window.addEventListener('pageshow', event => { if (event.persisted) restore(); });
})();
</script>
<link rel="stylesheet" href="css/admin-shell.css?v=2">
<link rel="stylesheet" href="css/admin-theme.css?v=1">
