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

    // ---------- Photo and video cards tilt toward the pointer ----------
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
    if (finePointer.matches && !reduceMotion.matches) {
        document.querySelectorAll('.photo, .video-card').forEach(card => {
            card.addEventListener('pointermove', e => {
                if (card.classList.contains('playing')) return; // hold still while a video plays
                const box = card.getBoundingClientRect();
                const x = (e.clientX - box.left) / box.width;
                const y = (e.clientY - box.top) / box.height;
                card.style.setProperty('--ry', `${((x - 0.5) * 7).toFixed(2)}deg`);
                card.style.setProperty('--rx', `${((0.5 - y) * 7).toFixed(2)}deg`);
                card.style.setProperty('--mx', `${(x * 100).toFixed(1)}%`);
                card.style.setProperty('--my', `${(y * 100).toFixed(1)}%`);
            });
            card.addEventListener('pointerleave', () => {
                card.style.removeProperty('--rx');
                card.style.removeProperty('--ry');
            });
        });
    }

    // ---------- Header: solid once the page scrolls, with a line that fills as you read ----------
    const header = document.querySelector('.site-header');
    if (!header) return;

    const progress = document.createElement('div');
    progress.className = 'scroll-progress';
    progress.setAttribute('aria-hidden', 'true');
    header.appendChild(progress);

    const onScroll = () => {
        header.classList.toggle('is-scrolled', window.scrollY > 8);
        const room = document.documentElement.scrollHeight - window.innerHeight;
        progress.style.setProperty('--progress', room > 0 ? Math.min(1, window.scrollY / room).toFixed(4) : 0);
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);

    // ---------- Header: a glowing pill glides to the link under the pointer ----------
    const list = header.querySelector('.site-nav ul');
    if (list) {
        const glow = document.createElement('li');
        glow.className = 'nav-glow';
        glow.setAttribute('aria-hidden', 'true');
        list.prepend(glow);
        list.classList.add('has-glow');
        const current = list.querySelector('a[aria-current="page"]');

        function moveGlow(link, resting) {
            if (!link) {
                glow.classList.remove('is-on', 'is-rest');
                return;
            }
            glow.style.setProperty('--glow-x', `${link.closest('li').offsetLeft + link.offsetLeft}px`);
            glow.style.setProperty('--glow-w', `${link.offsetWidth}px`);
            glow.classList.add('is-on');
            glow.classList.toggle('is-rest', resting);
        }

        list.querySelectorAll('a').forEach(link => {
            link.addEventListener('pointerenter', () => moveGlow(link, false));
            link.addEventListener('focus', () => moveGlow(link, false));
        });
        list.addEventListener('pointerleave', () => moveGlow(current, true));
        list.addEventListener('focusout', e => { if (!list.contains(e.relatedTarget)) moveGlow(current, true); });
        // Fonts change the link widths, so place it once they're in
        const rest = () => moveGlow(current, true);
        rest();
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(rest);
        window.addEventListener('resize', rest);
    }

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
