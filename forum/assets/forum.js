// Kaleia's Community Forum: small page helpers (no inline scripts, so the strict security policy can stay on)
(function () {
    // ---------- Show every date and time in the visitor's own time zone ----------
    const dateTime = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' });
    const dateOnly = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' });

    document.querySelectorAll('time[data-local]').forEach(el => {
        const when = new Date(el.getAttribute('datetime'));
        if (isNaN(when)) return;
        el.textContent = (el.dataset.local === 'date' ? dateOnly : dateTime).format(when);
        el.title = when.toLocaleString();
    });

    // ---------- "Are you sure?" before removing things ----------
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-confirm]');
        if (button && !window.confirm(button.dataset.confirm)) {
            event.preventDefault();
        }
    });

    // ---------- Copy buttons for invite and reset links ----------
    document.querySelectorAll('[data-copy]').forEach(button => {
        button.addEventListener('click', async () => {
            const field = document.querySelector(button.dataset.copy);
            if (!field) return;
            const original = button.textContent;
            try {
                await navigator.clipboard.writeText(field.value);
            } catch (e) {
                field.select();          // older browsers: select it so it can be copied by hand
                document.execCommand && document.execCommand('copy');
            }
            button.textContent = 'Copied ✓';
            setTimeout(() => { button.textContent = original; }, 2000);
        });
    });

    // ---------- Don't let a double-click post the same thing twice ----------
    document.querySelectorAll('form.kf-form').forEach(form => {
        form.addEventListener('submit', () => {
            const submit = form.querySelector('button[type="submit"]:not([name])');
            if (submit) {
                setTimeout(() => { submit.disabled = true; }, 0);
            }
        });
    });
})();
