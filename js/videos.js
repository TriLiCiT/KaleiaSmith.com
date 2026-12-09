// Videos page: category filters, the masonry layout (js/masonry.js), and only one video plays at a time
(function () {
    const grid = document.getElementById('video-grid');
    const buttons = [...document.querySelectorAll('.filter-btn[data-filter]')];
    const cards = [...document.querySelectorAll('.video-card')];
    const videos = [...document.querySelectorAll('.video-card video')];

    // Videos read left to right in page order, each one in the shortest column
    const layout = window.siteMasonry ? window.siteMasonry(grid, cards) : function () {};

    // ==========================================================
    // 1. CATEGORY FILTERS
    //    A video can sit in more than one category: data-category="sleep parents"
    // ==========================================================
    function filterVideos(category) {
        cards.forEach(card => {
            const show = category === 'all' || card.dataset.category.split(' ').includes(category);
            card.hidden = !show;
            // Pause anything playing in a category that's now hidden
            if (!show) card.querySelectorAll('video').forEach(v => v.pause());
        });
        buttons.forEach(btn => btn.setAttribute('aria-pressed', String(btn.dataset.filter === category)));
        layout();
    }

    buttons.forEach(btn => btn.addEventListener('click', () => filterVideos(btn.dataset.filter)));
    window.filterVideos = filterVideos;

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
            button.innerHTML = '<svg class="icon" aria-hidden="true"><use href="../img/icons.svg#play-solid"/></svg>';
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
