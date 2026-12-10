// Videos page: category buttons and search (js/filters.js), the masonry layout (js/masonry.js),
// a big play button over each poster, and only one video plays at a time
(function () {
    const grid = document.getElementById('video-grid');
    const buttons = [...document.querySelectorAll('.filter-btn[data-filter]')];
    const cards = [...document.querySelectorAll('.video-card')];
    const videos = [...document.querySelectorAll('.video-card video')];

    // Videos read left to right in page order, each one in the shortest column
    const layout = window.siteMasonry ? window.siteMasonry(grid, cards) : function () {};

    // ==========================================================
    // 1. CATEGORY BUTTONS AND SEARCH (js/filters.js)
    // ==========================================================
    if (window.siteFilters) {
        window.filterVideos = window.siteFilters({
            items: cards,
            buttons,
            input: document.getElementById('video-search'),
            empty: document.getElementById('video-empty'),
            status: document.getElementById('video-status'),
            noun: 'video',
            onChange: () => {
                // Pause anything playing that's now hidden, then lay out again
                cards.forEach(card => { if (card.hidden) card.querySelectorAll('video').forEach(v => v.pause()); });
                layout();
            },
        });
    }

    // ==========================================================
    // 2. A BIG PLAY BUTTON OVER EACH POSTER (computers with a mouse;
    //    phones already show their own)
    // ==========================================================
    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        videos.forEach(video => {
            const card = video.closest('.video-card');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'video-play';
            button.setAttribute('aria-label', `Play: ${video.getAttribute('aria-label') || 'video'}`);
            button.addEventListener('click', () => video.play().catch(() => {}));
            video.closest('.frame').appendChild(button);
        });
    }

    // ==========================================================
    // 3. ONE VIDEO AT A TIME (+ a glow around the one playing)
    // ==========================================================
    videos.forEach(video => {
        const card = video.closest('.video-card');
        video.addEventListener('play', () => {
            videos.forEach(other => { if (other !== video) other.pause(); });
            card.classList.add('playing', 'started');
            card.style.removeProperty('--rx');
            card.style.removeProperty('--ry');
        });
        video.addEventListener('pause', () => card.classList.remove('playing'));
        video.addEventListener('ended', () => card.classList.remove('playing'));
    });
})();
