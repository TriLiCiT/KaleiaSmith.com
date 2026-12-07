// Video gallery: category filter buttons + only one video plays at a time
(function () {
    const buttons = document.querySelectorAll('.filter-btn[data-filter]');
    const items = document.querySelectorAll('.video-item');
    const videos = document.querySelectorAll('.video-item video');

    // ==========================================================
    // 1. CATEGORY FILTER
    // ==========================================================
    function filterVideos(category) {
        items.forEach(item => {
            if (item.getAttribute('data-category') === category) {
                item.style.display = 'block'; // Show matching category
            } else {
                item.style.display = 'none';  // Hide mismatching category
                // SAFETY: pause anything playing in a hidden category
                item.querySelectorAll('video').forEach(video => video.pause());
            }
        });

        // Move the highlighted 'active' button
        buttons.forEach(btn => btn.classList.toggle('active', btn.dataset.filter === category));
    }

    buttons.forEach(btn => btn.addEventListener('click', () => filterVideos(btn.dataset.filter)));
    window.filterVideos = filterVideos; // still works if a button uses onclick="filterVideos('...')"

    // ==========================================================
    // 2. ONE VIDEO AT A TIME (+ glow on the one playing)
    // ==========================================================
    videos.forEach(video => {
        video.addEventListener('play', () => {
            videos.forEach(other => { if (other !== video) other.pause(); });
            video.closest('.video-item').classList.add('playing');
        });
        video.addEventListener('pause', () => video.closest('.video-item').classList.remove('playing'));
        video.addEventListener('ended', () => video.closest('.video-item').classList.remove('playing'));
    });
})();
