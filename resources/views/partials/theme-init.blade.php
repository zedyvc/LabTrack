{{-- Applies the saved theme before the page is drawn, so there is no flash of the wrong colours. --}}
<script>
    (function () {
        var pref = 'auto';
        try { pref = localStorage.getItem('lt-theme') || 'auto'; } catch (e) { /* storage blocked */ }
        var dark = pref === 'dark' || (pref === 'auto' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme-pref', pref);
    })();
</script>
