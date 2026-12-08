// Photo gallery: category filter buttons + click-to-enlarge lightbox
(function () {
    // ==========================================================
    // 1. CATEGORY FILTER
    // ==========================================================
    const buttons = document.querySelectorAll('.filter-btn[data-filter]');
    const items = document.querySelectorAll('.gallery-item');

    function filterGallery(category) {
        // Show the items in this category, hide the rest
        items.forEach(item => {
            item.style.display = item.getAttribute('data-category') === category ? 'block' : 'none';
        });

        // Move the highlighted 'active' state to the matching button
        buttons.forEach(btn => btn.classList.toggle('active', btn.dataset.filter === category));
    }

    buttons.forEach(btn => btn.addEventListener('click', () => filterGallery(btn.dataset.filter)));
    window.filterGallery = filterGallery; // still works if a button uses onclick="filterGallery('...')"

    // ==========================================================
    // 2. LIGHTBOX
    // ==========================================================
    const box = document.createElement('div');
    box.className = 'lightbox';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.innerHTML =
        '<button class="lb-close" aria-label="Close">✕</button>' +
        '<button class="lb-prev" aria-label="Previous photo">‹</button>' +
        '<img alt="">' +
        '<div class="lightbox-caption"></div>' +
        '<div class="lightbox-count"></div>' +
        '<button class="lb-next" aria-label="Next photo">›</button>';
    document.body.appendChild(box);

    const bigImg = box.querySelector('img');
    const caption = box.querySelector('.lightbox-caption');
    const count = box.querySelector('.lightbox-count');
    let photos = [];
    let index = 0;

    // The caption is the next .img-caption after the photo (falls back to its alt text)
    function captionFor(img) {
        let el = img.nextElementSibling;
        while (el && !el.classList.contains('img-caption')) el = el.nextElementSibling;
        return el ? el.textContent.trim() : img.alt;
    }

    // Only photos in the category that's showing
    function visiblePhotos() {
        return [...document.querySelectorAll('.gallery-item img')].filter(img => img.closest('.gallery-item').style.display !== 'none');
    }

    function show(i) {
        index = (i + photos.length) % photos.length;
        const img = photos[index];
        bigImg.src = img.currentSrc || img.src;
        bigImg.alt = img.alt;
        caption.textContent = captionFor(img);
        count.textContent = photos.length > 1 ? `${index + 1} / ${photos.length}` : '';
        box.querySelector('.lb-prev').style.display = photos.length > 1 ? '' : 'none';
        box.querySelector('.lb-next').style.display = photos.length > 1 ? '' : 'none';
    }

    function open(img) {
        photos = visiblePhotos();
        show(photos.indexOf(img));
        box.classList.add('open');
        document.body.style.overflow = 'hidden';
        box.querySelector('.lb-close').focus();
    }

    function close() {
        box.classList.remove('open');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.gallery-item img').forEach(img => img.addEventListener('click', () => open(img)));
    box.querySelector('.lb-close').addEventListener('click', close);
    box.querySelector('.lb-prev').addEventListener('click', () => show(index - 1));
    box.querySelector('.lb-next').addEventListener('click', () => show(index + 1));
    box.addEventListener('click', e => { if (e.target === box) close(); }); // click the dark area to close

    document.addEventListener('keydown', e => {
        if (!box.classList.contains('open')) return;
        if (e.key === 'Escape') close();
        if (e.key === 'ArrowLeft') show(index - 1);
        if (e.key === 'ArrowRight') show(index + 1);
    });

    // Swipe left/right on phones
    let touchX = null;
    box.addEventListener('touchstart', e => { touchX = e.touches[0].clientX; }, { passive: true });
    box.addEventListener('touchend', e => {
        if (touchX === null) return;
        const dx = e.changedTouches[0].clientX - touchX;
        if (Math.abs(dx) > 50) show(index + (dx < 0 ? 1 : -1));
        touchX = null;
    });
})();
