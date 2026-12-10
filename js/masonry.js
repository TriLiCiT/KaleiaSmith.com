// Masonry layout shared by the photos and videos pages.
// Without JavaScript the grid falls back to plain CSS. With it, items are placed left to right
// in page order, each one in the shortest column, so the first items stay at the top.
//   - Column count and narrowest width come from --masonry-cols and --masonry-min on the grid (CSS).
//   - An item with data-span="2" takes two columns side by side (on phones it takes the whole row).
//   - Hidden items ([hidden]) are skipped, so call the returned function again after filtering.
window.siteMasonry = function (grid, items) {
    if (!grid || !('ResizeObserver' in window)) return function () {};

    let queued = false;

    function layout() {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => {
            queued = false;
            const css = getComputedStyle(grid);
            const gap = parseFloat(css.columnGap) || 16;
            const maxCols = parseInt(css.getPropertyValue('--masonry-cols'), 10) || 4;
            const minWidth = parseFloat(css.getPropertyValue('--masonry-min')) || 240;
            const width = grid.clientWidth;
            const cols = Math.max(1, Math.min(maxCols, Math.floor((width + gap) / (minWidth + gap))));
            const colWidth = (width - gap * (cols - 1)) / cols;
            const shown = items.filter(item => !item.hidden);
            const spans = shown.map(item => Math.min(cols, parseInt(item.dataset.span, 10) || 1));

            // Set every width first, then read every height, so the page lays out only once
            shown.forEach((item, i) => { item.style.width = `${colWidth * spans[i] + gap * (spans[i] - 1)}px`; });
            const heights = shown.map(item => item.offsetHeight);

            const tops = new Array(cols).fill(0);
            shown.forEach((item, i) => {
                const span = spans[i];
                // The spot whose tallest covered column is lowest; leftmost wins a tie
                let best = 0;
                let bestTop = Infinity;
                for (let c = 0; c + span <= cols; c++) {
                    const top = Math.max(...tops.slice(c, c + span));
                    if (top < bestTop) { best = c; bestTop = top; }
                }
                item.style.left = `${best * (colWidth + gap)}px`;
                item.style.top = `${bestTop}px`;
                for (let c = best; c < best + span; c++) tops[c] = bestTop + heights[i] + gap;
            });
            grid.style.height = `${Math.max(0, Math.max(...tops) - gap)}px`;
        });
    }

    grid.classList.add('is-masonry');
    // Lay out again whenever the page width or an item's size changes (fonts arriving, captions wrapping)
    const watcher = new ResizeObserver(layout);
    watcher.observe(grid);
    items.forEach(item => watcher.observe(item));
    layout();
    return layout;
};
