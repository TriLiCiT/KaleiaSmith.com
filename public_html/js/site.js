// Shared behavior for every page: background video care + highlighting the current page in the nav bar
(function () {
    // ---------- Background sky video ----------
    const backgrounds = document.querySelectorAll('.video-container video, .page-bg video');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    function updateBackgrounds() {
        backgrounds.forEach(video => {
            if (reduceMotion.matches || document.hidden) {
                video.pause(); // respect "reduce motion", and save battery when the tab isn't visible
            } else {
                video.play().catch(() => {}); // some browsers block autoplay; the page still works
            }
        });
    }

    updateBackgrounds();
    document.addEventListener('visibilitychange', updateBackgrounds);
    if (reduceMotion.addEventListener) reduceMotion.addEventListener('change', updateBackgrounds);

    // ---------- Nav bar: highlight the page you're on ----------
    const currentPage = location.pathname.split('/').pop() || 'landing.html';
    const navList = document.querySelector('.site-nav ul');

    document.querySelectorAll('.site-nav a').forEach(link => {
        if (link.getAttribute('href') === currentPage) {
            link.classList.add('active');
            link.setAttribute('aria-current', 'page');

            // On phones, slide the bar so the current page's link is visible
            if (navList) {
                navList.scrollLeft = link.offsetLeft - (navList.clientWidth - link.clientWidth) / 2;
            }
        }
    });
})();
