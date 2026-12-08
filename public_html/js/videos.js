// Videos page: category filters + only one video plays at a time
(function () {
    const buttons = [...document.querySelectorAll('.filter-btn[data-filter]')];
    const cards = [...document.querySelectorAll('.video-card')];
    const videos = [...document.querySelectorAll('.video-card video')];

    // ==========================================================
    // 1. CATEGORY FILTERS
    // ==========================================================
    function filterVideos(category) {
        cards.forEach(card => {
            const show = card.dataset.category === category;
            card.hidden = !show;
            // Pause anything playing in a category that's now hidden
            if (!show) card.querySelectorAll('video').forEach(v => v.pause());
        });
        buttons.forEach(btn => btn.setAttribute('aria-pressed', String(btn.dataset.filter === category)));
    }

    buttons.forEach(btn => btn.addEventListener('click', () => filterVideos(btn.dataset.filter)));
    window.filterVideos = filterVideos;

    // ==========================================================
    // 2. ONE VIDEO AT A TIME (+ a glow around the one playing)
    // ==========================================================
    videos.forEach(video => {
        const card = video.closest('.video-card');
        video.addEventListener('play', () => {
            videos.forEach(other => { if (other !== video) other.pause(); });
            card.classList.add('playing');
        });
        video.addEventListener('pause', () => card.classList.remove('playing'));
        video.addEventListener('ended', () => card.classList.remove('playing'));
    });
})();
