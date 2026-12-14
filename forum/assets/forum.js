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

    // ---------- Phone alerts on this device (My account) ----------
    const push = document.querySelector('[data-push]');
    if (push) {
        setUpPhoneAlerts(push);
    }

    // ---------- Don't let a double-click post the same thing twice ----------
    document.querySelectorAll('form.kf-form').forEach(form => {
        form.addEventListener('submit', () => {
            const submit = form.querySelector('button[type="submit"]:not([name])');
            if (submit) {
                setTimeout(() => { submit.disabled = true; }, 0);
            }
        });
    });

    function setUpPhoneAlerts(box) {
        const status = box.querySelector('.kf-push-status');
        const steps = box.querySelector('.kf-push-steps');
        const on = box.querySelector('[data-push-on]');
        const off = box.querySelector('[data-push-off]');
        const test = box.querySelector('[data-push-test]');
        const ua = navigator.userAgent;
        const isApple = /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
        const fromHomeScreen = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
        const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
        let registration = null;

        const show = (message, buttons) => {
            status.textContent = message;
            on.hidden = !buttons.includes('on');
            off.hidden = !buttons.includes('off');
            test.hidden = !buttons.includes('test');
        };
        const send = async (action, subscription) => {
            const keys = subscription.toJSON().keys || {};
            const body = new URLSearchParams({ csrf: box.dataset.csrf, action, endpoint: subscription.endpoint, p256dh: keys.p256dh || '', auth: keys.auth || '' });
            const response = await fetch(box.dataset.url, { method: 'POST', body, credentials: 'same-origin' });
            let answer = {};
            try { answer = await response.json(); } catch (e) { /* not JSON: signed out, or a server problem */ }
            if (!response.ok || !answer.ok) {
                throw new Error(answer.message || 'The community didn’t answer. Please reload the page and try again.');
            }
        };
        const keyBytes = () => {
            const text = box.dataset.key.replace(/-/g, '+').replace(/_/g, '/');
            const raw = atob(text + '='.repeat((4 - text.length % 4) % 4));
            return Uint8Array.from(raw, c => c.charCodeAt(0));
        };
        const busy = (button, yes) => { button.disabled = yes; };

        box.hidden = false;
        if (!supported) {
            if (isApple && !fromHomeScreen) {
                show('On iPhone and iPad, alerts work once the community is on your Home Screen (iOS 16.4 or newer):', []);
                steps.hidden = false;
            } else {
                show('This browser can’t show alerts. They work in Chrome or Firefox on Android, in Safari on iPhone from the Home Screen, and in desktop browsers.', []);
            }
            return;
        }

        const refresh = async () => {
            registration = await navigator.serviceWorker.register(box.dataset.sw, { scope: box.dataset.scope });
            const subscription = await registration.pushManager.getSubscription();
            if (subscription && Notification.permission === 'granted') {
                await send('subscribe', subscription).catch(() => {}); // keeps the community's copy up to date
                show('Phone alerts are on for this device.', ['test', 'off']);
            } else if (Notification.permission === 'denied') {
                show('Alerts are blocked for this site. Allow notifications for this site in your browser or phone settings, then reload this page.', []);
            } else {
                const others = Number(box.dataset.devices || 0);
                show(others > 0 ? `Phone alerts are off for this device (on for ${others} of your other devices).` : 'Phone alerts are off for this device.', ['on']);
            }
        };

        on.addEventListener('click', async () => {
            busy(on, true);
            try {
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') {
                    show(permission === 'denied'
                        ? 'Alerts are blocked for this site. Allow notifications for this site in your browser or phone settings, then reload this page.'
                        : 'Alerts stay off. Press the button again whenever you’d like them.', permission === 'denied' ? [] : ['on']);
                    return;
                }
                let subscription;
                try {
                    subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyBytes() });
                } catch (e) {
                    // An old subscription made with a different key gets in the way: clear it and try once more.
                    const old = await registration.pushManager.getSubscription();
                    if (!old) throw e;
                    await old.unsubscribe();
                    subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyBytes() });
                }
                await send('subscribe', subscription);
                show('Phone alerts are on for this device. Press “Send a test alert” to see one.', ['test', 'off']);
            } catch (e) {
                show('Phone alerts couldn’t be turned on: ' + e.message, ['on']);
            } finally {
                busy(on, false);
            }
        });

        off.addEventListener('click', async () => {
            busy(off, true);
            try {
                const subscription = await registration.pushManager.getSubscription();
                if (subscription) {
                    await send('unsubscribe', subscription).catch(() => {});
                    await subscription.unsubscribe();
                }
                show('Phone alerts are off for this device.', ['on']);
            } catch (e) {
                show('Something went wrong: ' + e.message, ['off']);
            } finally {
                busy(off, false);
            }
        });

        test.addEventListener('click', async () => {
            busy(test, true);
            try {
                const subscription = await registration.pushManager.getSubscription();
                if (!subscription) {
                    show('Phone alerts are off for this device.', ['on']);
                    return;
                }
                await send('test', subscription);
                show('Test alert sent. It should pop up in a few seconds.', ['test', 'off']);
            } catch (e) {
                show(e.message, ['test', 'off']);
            } finally {
                busy(test, false);
            }
        });

        refresh().catch(e => show('Phone alerts aren’t available here: ' + e.message, []));
    }
})();

// ---------- Show / Hide the password on the sign-in page ----------
(function () {
    document.querySelectorAll('[data-reveal]').forEach(button => {
        const field = document.querySelector(button.dataset.reveal);
        if (!field) return;
        button.hidden = false;
        button.addEventListener('click', () => {
            const show = field.type === 'password';
            field.type = show ? 'text' : 'password';
            button.textContent = show ? 'Hide' : 'Show';
            button.setAttribute('aria-pressed', String(show));
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            field.focus();
        });
        // Never submit the password as visible text left on screen
        field.form && field.form.addEventListener('submit', () => { field.type = 'password'; });
    });
})();
