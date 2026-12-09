// Category buttons + search box, shared by the photos and videos pages.
//   - An item can sit in more than one category: data-category="parents sleep".
//   - The search looks at each item's caption, its description, and the words in
//     data-keywords on its category buttons (so "sleep" also finds Sweet Dreams).
//   - Each word typed must start a word in the item: "dad" finds "Dad" and "Daddy's", not "Grandad".
//   - The counts on the buttons follow the search.
window.siteFilters = function ({ items, buttons, input, empty, status, noun, onChange }) {
    const words = text => String(text || '')
        .toLowerCase()
        .replace(/&/g, ' and ')
        .replace(/['’]/g, '')
        .replace(/[^a-z0-9]+/g, ' ')
        .trim();

    const keywords = {};
    buttons.forEach(btn => { keywords[btn.dataset.filter] = btn.dataset.keywords || ''; });

    const searchText = new Map(items.map(item => {
        const media = item.querySelector('img, video');
        const parts = [
            item.querySelector('figcaption') && item.querySelector('figcaption').textContent,
            media && (media.getAttribute('alt') || media.getAttribute('aria-label')),
            ...item.dataset.category.split(' ').map(c => keywords[c] || ''),
        ];
        return [item, ` ${words(parts.join(' '))} `];
    }));

    const pressed = buttons.find(btn => btn.getAttribute('aria-pressed') === 'true');
    let category = pressed ? pressed.dataset.filter : 'all';

    const inCategory = (item, c) => c === 'all' || item.dataset.category.split(' ').includes(c);

    function apply() {
        const query = words(input ? input.value : '').split(' ').filter(Boolean);
        const matches = item => query.every(w => searchText.get(item).includes(` ${w}`));

        let shown = 0;
        items.forEach(item => {
            item.hidden = !(inCategory(item, category) && matches(item));
            if (!item.hidden) shown++;
        });

        buttons.forEach(btn => {
            btn.setAttribute('aria-pressed', String(btn.dataset.filter === category));
            const count = btn.querySelector('.count');
            if (count) count.textContent = items.filter(item => inCategory(item, btn.dataset.filter) && matches(item)).length;
        });

        if (empty) empty.hidden = shown > 0;
        if (status) status.textContent = query.length ? `${shown} ${noun}${shown === 1 ? '' : 's'} found` : '';
        if (onChange) onChange();
    }

    buttons.forEach(btn => btn.addEventListener('click', () => {
        category = btn.dataset.filter;
        apply();
    }));

    if (input) {
        input.addEventListener('input', apply);
        input.addEventListener('keydown', e => {
            if (e.key === 'Escape' && input.value) {
                input.value = '';
                apply();
            }
        });
    }

    // Let the page pick a category itself, e.g. siteFilters(...)('sleep')
    return function setCategory(c) {
        category = c;
        apply();
    };
};
