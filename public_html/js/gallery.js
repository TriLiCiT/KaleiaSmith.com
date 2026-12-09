// Photos page: category buttons and search (js/filters.js), the masonry layout (js/masonry.js),
// and the full-size viewer (lightbox) with keyboard and swipe
(function () {
    const grid = document.getElementById('photo-grid');
    const items = [...document.querySelectorAll('.photo')];
    const buttons = [...document.querySelectorAll('.filter-btn[data-filter]')];
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    // The icon file, with the same version as the icons already on the page
    const firstIcon = document.querySelector('svg use');
    const ICONS = (firstIcon ? firstIcon.getAttribute('href').split('#')[0] : '../img/icons.svg') + '#';

    // ==========================================================
    // 1. MASONRY LAYOUT (js/masonry.js): photos read left to right in page order
    // ==========================================================
    const layout = window.siteMasonry ? window.siteMasonry(grid, items) : function () {};

    // ==========================================================
    // 2. CATEGORY BUTTONS AND SEARCH (js/filters.js)
    // ==========================================================
    if (window.siteFilters) {
        window.filterGallery = window.siteFilters({
            items,
            buttons,
            input: document.getElementById('photo-search'),
            empty: document.getElementById('photo-empty'),
            status: document.getElementById('photo-status'),
            noun: 'photo',
            onChange: layout,
        });
    }

    // Little looping clips (the GIFs) rest when the visitor prefers less motion
    function updateClips() {
        document.querySelectorAll('.photo video').forEach(v => (reduceMotion.matches ? v.pause() : v.play().catch(() => {})));
    }
    updateClips();
    if (reduceMotion.addEventListener) reduceMotion.addEventListener('change', updateClips);

    // ==========================================================
    // 3. LIGHTBOX
    // ==========================================================
    const icon = name => `<svg class="icon" aria-hidden="true"><use href="${ICONS}${name}"/></svg>`;
    const box = document.createElement('div');
    box.className = 'lightbox';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.setAttribute('aria-label', 'Photo viewer');
    box.innerHTML =
        `<button class="lb-close" type="button" aria-label="Close">${icon('close')}</button>` +
        `<button class="lb-prev" type="button" aria-label="Previous photo">${icon('chevron-left')}</button>` +
        '<div class="lightbox-media"></div>' +
        '<div class="lightbox-caption"></div>' +
        '<div class="lightbox-count" aria-live="polite"></div>' +
        `<button class="lb-next" type="button" aria-label="Next photo">${icon('chevron-right')}</button>`;
    document.body.appendChild(box);

    const media = box.querySelector('.lightbox-media');
    const caption = box.querySelector('.lightbox-caption');
    const count = box.querySelector('.lightbox-count');
    const prevBtn = box.querySelector('.lb-prev');
    const nextBtn = box.querySelector('.lb-next');
    let shown = [];
    let index = 0;
    let opener = null;

    function show(i) {
        index = (i + shown.length) % shown.length;
        const item = shown[index];
        const link = item.querySelector('a');
        const text = item.querySelector('figcaption')?.textContent.trim() || '';

        if (link.dataset.clip) {
            const video = document.createElement('video');
            video.src = link.dataset.clip;
            video.poster = link.dataset.poster || '';
            video.loop = video.muted = video.playsInline = true;
            video.autoplay = !reduceMotion.matches;
            video.controls = reduceMotion.matches;
            video.setAttribute('aria-label', text);
            media.replaceChildren(video);
        } else {
            // Show the small preview straight away, then swap in the full-size photo from R2 once it arrives
            const thumb = item.querySelector('img');
            const img = document.createElement('img');
            img.src = thumb.currentSrc || thumb.src;
            img.alt = thumb.alt;
            media.replaceChildren(img);
            const full = new Image();
            full.onload = () => { if (media.contains(img)) img.src = full.src; };
            full.src = link.href;
        }

        caption.textContent = text;
        count.textContent = shown.length > 1 ? `${index + 1} of ${shown.length}` : '';
        prevBtn.hidden = nextBtn.hidden = shown.length < 2;

        // Start loading the next full-size photo early so swiping feels quicker
        const next = shown[(index + 1) % shown.length]?.querySelector('a');
        if (next && !next.dataset.clip) new Image().src = next.href;
    }

    function open(item) {
        shown = items.filter(it => !it.hidden);
        opener = item.querySelector('a');
        show(shown.indexOf(item));
        box.classList.add('open');
        document.body.style.overflow = 'hidden';
        box.querySelector('.lb-close').focus();
    }

    function close() {
        box.classList.remove('open');
        media.replaceChildren();
        document.body.style.overflow = '';
        if (opener) opener.focus();
    }

    items.forEach(item => item.querySelector('a').addEventListener('click', e => {
        e.preventDefault();
        open(item);
    }));
    box.querySelector('.lb-close').addEventListener('click', close);
    prevBtn.addEventListener('click', () => show(index - 1));
    nextBtn.addEventListener('click', () => show(index + 1));
    box.addEventListener('click', e => { if (e.target === box || e.target === media) close(); });

    document.addEventListener('keydown', e => {
        if (!box.classList.contains('open')) return;
        if (e.key === 'Escape') close();
        if (e.key === 'ArrowLeft') show(index - 1);
        if (e.key === 'ArrowRight') show(index + 1);
        // Keep keyboard focus inside the viewer
        if (e.key === 'Tab') {
            const focusable = [...box.querySelectorAll('button:not([hidden])')];
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });

    // Swipe left or right on phones
    let touchX = null;
    box.addEventListener('touchstart', e => { touchX = e.touches[0].clientX; }, { passive: true });
    box.addEventListener('touchend', e => {
        if (touchX === null) return;
        const dx = e.changedTouches[0].clientX - touchX;
        if (Math.abs(dx) > 50 && shown.length > 1) show(index + (dx < 0 ? 1 : -1));
        touchX = null;
    });
})();
