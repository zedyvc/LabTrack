{{-- Sets the sidebar state before the page is drawn, so it never flashes.
     Saved choice wins; otherwise expanded at ≥ 1280 px and an icon rail from 992 to 1279 px. --}}
<script>
    (function () {
        var saved = null;
        try { saved = localStorage.getItem('lt-sidebar'); } catch (e) { /* storage blocked */ }
        var state = (saved === 'collapsed' || saved === 'expanded') ? saved : (window.innerWidth >= 1280 ? 'expanded' : 'collapsed');
        var root = document.documentElement;
        root.setAttribute('data-sidebar', state);
        root.classList.add('lt-preload');
    })();
</script>
