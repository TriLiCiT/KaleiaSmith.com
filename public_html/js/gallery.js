// Photos page: category filters, the left-to-right masonry layout, and the full-size viewer (lightbox) with keyboard and swipe
(function () {
    const grid = document.getElementById('photo-grid');
    const items = [...document.querySelectorAll('.photo')];
    const buttons = [...document.querySelectorAll('.filter-btn[data-filter]')];
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const ICONS = '../img/icons.svg#';

    // ==========================================================
    // 1. CATEGORY FILTERS
    //    A photo can sit in more than one category: data-category="parents sleep"
    // ==========================================================
    function filterGallery(category) {
        items.forEach(item => {
            item.hidden = category !== 'all' && !item.dataset.category.split(' ').includes(category);
        });
        buttons.forEach(btn => btn.setAttribute('aria-pressed', String(btn.dataset.filter === category)));
        layout();
    }

    buttons.forEach(btn => btn.addEventListener('click', () => filterGallery(btn.dataset.filter)));
    window.filterGallery = filterGallery;

    // ==========================================================
    // 2. MASONRY LAYOUT
    //    Without JavaScript the photos flow down in CSS columns. With it, they are
    //    placed left to right in page order, each one in the shortest column, so the
    //    favourites at the top of the list stay at the top of the page.
    // ==========================================================
    // Column count and width come from --photo-cols and --photo-min in photos.css
    let queued = false;

    function layout() {
        if (queued || !grid) return;
        queued = true;
        requestAnimationFrame(() => {
            queued = false;
            const css = getComputedStyle(grid);
            const gap = parseFloat(css.columnGap) || 16;
            const maxCols = parseInt(css.getPropertyValue('--photo-cols'), 10) || 4;
            const minWidth = parseFloat(css.getPropertyValue('--photo-min')) || 240;
            const width = grid.clientWidth;
            const cols = Math.max(1, Math.min(maxCols, Math.floor((width + gap) / (minWidth + gap))));
            const colWidth = (width - gap * (cols - 1)) / cols;
            const shown = items.filter(item => !item.hidden);
            shown.forEach(item => { item.style.width = `${colWidth}px`; });
            const heights = shown.map(item => item.offsetHeight);
            const tops = new Array(cols).fill(0);
            shown.forEach((item, i) => {
                const col = tops.indexOf(Math.min(...tops));
                item.style.left = `${col * (colWidth + gap)}px`;
                item.style.top = `${tops[col]}px`;
                tops[col] += heights[i] + gap;
            });
            grid.style.height = `${Math.max(0, Math.max(...tops) - gap)}px`;
        });
    }

    if (grid && 'ResizeObserver' in window) {
        grid.classList.add('is-masonry');
        // Lay out again whenever the page width or a photo's size changes (fonts arriving, captions wrapping)
        const watcher = new ResizeObserver(layout);
        watcher.observe(grid);
        items.forEach(item => watcher.observe(item));
        layout();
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
