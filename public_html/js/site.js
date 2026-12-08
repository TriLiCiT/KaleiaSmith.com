// Shared behaviour for every page (and the forum). Loaded in <head>, so the page knows
// straight away that JavaScript is on; everything else waits until the page has loaded.
document.documentElement.classList.add('js');

document.addEventListener('DOMContentLoaded', function () {
    // ---------- The sky video behind the page ----------
    const skies = document.querySelectorAll('.page-bg video');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    function updateSky() {
        skies.forEach(video => {
            if (reduceMotion.matches || document.hidden) {
                video.pause(); // respect "reduce motion", and save battery when the tab isn't visible
            } else {
                video.play().catch(() => {}); // some browsers block autoplay; the still sky shows instead
            }
        });
    }

    updateSky();
    document.addEventListener('visibilitychange', updateSky);
    if (reduceMotion.addEventListener) reduceMotion.addEventListener('change', updateSky);

    // ---------- Header: solid once the page scrolls ----------
    const header = document.querySelector('.site-header');
    if (!header) return;

    const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    // ---------- Header: the Menu button on phones ----------
    const toggle = header.querySelector('.menu-toggle');
    const nav = header.querySelector('.site-nav');
    if (!toggle || !nav) return;

    function setOpen(open) {
        header.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.querySelector('.label').textContent = open ? 'Close' : 'Menu';
    }

    toggle.addEventListener('click', () => setOpen(!header.classList.contains('is-open')));

    // Close it with Escape, by tapping outside, or after picking a link
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && header.classList.contains('is-open')) {
            setOpen(false);
            toggle.focus();
        }
    });
    document.addEventListener('click', e => {
        if (header.classList.contains('is-open') && !header.contains(e.target)) setOpen(false);
    });
    nav.addEventListener('click', e => {
        if (e.target.closest('a')) setOpen(false);
    });
});
