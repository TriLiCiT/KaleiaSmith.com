// Kaleia Bot page: live chat demo, question-thread demo, command explorer, streak calculator,
// practice slots, developer tabs, and scroll effects. The content comes from kaleia-bot-data.js.
(function () {
    /* ================= HELPERS ================= */
    const $ = (sel, el = document) => el.querySelector(sel);
    const $$ = (sel, el = document) => [...el.querySelectorAll(sel)];
    const esc = (t) => String(t).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const sleep = (ms) => new Promise(r => setTimeout(r, ms));
    const timeNow = () => new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function toast(text) {
        const t = $('#kbToast');
        t.textContent = text;
        t.classList.add('show');
        clearTimeout(toast.timer);
        toast.timer = setTimeout(() => t.classList.remove('show'), 1500);
    }

    async function copyText(text) {
        try {
            await navigator.clipboard.writeText(text);
            toast('📋 Copied ' + (text.length > 32 ? 'to clipboard' : text));
        } catch {
            toast('Select it and copy manually');
        }
    }

    function msgHTML(who, html) {
        const bot = who === 'k';
        return `<div class="kb-msg"><div class="kb-av ${bot ? 'bot' : 'user'}">${bot ? '🤖' : '😀'}</div><div><div class="kb-mname">${bot ? 'Kaleia<span class="kb-app">APP</span>' : 'You'} <time>Today at ${timeNow()}</time></div><div class="kb-mtext">${html}</div></div></div>`;
    }

    function typingHTML() {
        return '<div class="kb-msg" data-typing><div class="kb-av bot">🤖</div><div><div class="kb-mname">Kaleia<span class="kb-app">APP</span></div><div class="kb-typing"><i></i><i></i><i></i></div></div></div>';
    }

    /* ================= HERO: LOOPING CHAT ================= */
    const HERO_SCRIPT = [
        ['u', '<span class="kb-mention">@Kaleia</span> what\'s a fun fact about octopuses?'],
        ['k', '🐙 Octopuses have <b>three hearts</b> and <b>blue blood</b>! Two hearts pump blood to the gills, and the third pumps it to the rest of the body.'],
        ['u', '!daily'],
        ['k', '🪙 You claimed <b>410 coins</b>! 🔥 Streak: <b>day 7</b> (includes a +250 weekly bonus!)'],
        ['u', '/remind 30m feed the dog'],
        ['k', '⏰ Got it! I\'ll remind you in <b>30m</b>.']
    ];

    async function runHero() {
        const box = $('#kbHeroChat');
        if (reduceMotion) { // show the whole conversation at once
            box.innerHTML = HERO_SCRIPT.map(([w, h]) => msgHTML(w, h)).join('');
            return;
        }
        while (true) {
            box.innerHTML = '';
            for (const [who, html] of HERO_SCRIPT) {
                if (who === 'k') {
                    box.insertAdjacentHTML('beforeend', typingHTML());
                    await sleep(1100);
                    box.querySelector('[data-typing]')?.remove();
                }
                box.insertAdjacentHTML('beforeend', msgHTML(who, html));
                await sleep(who === 'u' ? 700 : 1800);
            }
            await sleep(3500);
        }
    }

    /* ================= QUESTION THREAD DEMO ================= */
    const QUESTIONS = [
        { e: '🌡️', q: 'How do I convert Celsius to Fahrenheit?', a: '🌡️ Multiply by <b>9/5</b> and add <b>32</b>.<br>Example: 20°C × 9/5 + 32 = <b>68°F</b>', f: 'what about the other way around?', fa: 'Subtract <b>32</b>, then multiply by <b>5/9</b>. So 68°F → (68 − 32) × 5/9 = <b>20°C</b> ✅' },
        { e: '🍝', q: 'Give me a quick pasta dinner idea', a: '🍝 <b>Garlic butter pasta:</b> cook spaghetti, toss with butter, sautéed garlic, parmesan, and a pinch of chili flakes. Ready in 15 minutes!', f: 'can I add chicken?', fa: 'Absolutely! Pan-sear sliced chicken breast first, then cook the garlic in the same pan for extra flavor 🍗' },
        { e: '☀️', q: 'Why is the sky blue?', a: '☀️ Sunlight scatters off air molecules, and <b>blue light scatters the most</b> because of its short wavelength. That\'s called <b>Rayleigh scattering</b>.', f: 'then why are sunsets orange?', fa: 'At sunset, light travels through <b>more atmosphere</b>, so most of the blue scatters away before it reaches you, leaving reds and oranges 🌅' }
    ];
    let demoRun = 0;

    function setStep(n) {
        $$('#kbSteps li').forEach((li, i) => li.classList.toggle('on', i < n));
    }

    async function runDemo(item) {
        const run = ++demoRun;
        const box = $('#kbDemoChat'), chan = $('#kbDemoChan'), tag = $('#kbDemoTag'), input = $('#kbDemoInput');
        const alive = () => run === demoRun;
        const add = (html) => { if (alive()) box.insertAdjacentHTML('beforeend', html); };
        const think = async (ms = 1200) => { add(typingHTML()); await sleep(ms); box.querySelector('[data-typing]')?.remove(); };
        const threadName = '❓ ' + item.q.slice(0, 40) + (item.q.length > 40 ? '…' : '');

        box.innerHTML = '';
        chan.textContent = 'general';
        tag.textContent = 'step 1';
        input.textContent = 'Message #general';
        input.classList.remove('locked');
        setStep(1);
        add(msgHTML('u', '!ask ' + esc(item.q)));
        await sleep(900); if (!alive()) return;
        await think(800); if (!alive()) return;
        add(msgHTML('k', `🧵 Answering in <span class="kb-thread-link">🧵 ${esc(threadName)}</span>`));
        setStep(2); tag.textContent = 'step 2';
        await sleep(1700); if (!alive()) return;

        // Jump into the thread
        box.innerHTML = '';
        chan.textContent = threadName;
        tag.textContent = 'in #kaleia-answers';
        input.textContent = 'Message ' + threadName;
        add(`<div class="kb-sys">❓ <b>You</b> asked in #general:<br>&gt; ${esc(item.q)}</div>`);
        await think(); if (!alive()) return;
        add(msgHTML('k', `<span class="kb-mention">@You</span><br>${item.a}`));
        setStep(3); tag.textContent = 'step 3';
        await sleep(1900); if (!alive()) return;
        add(msgHTML('u', esc(item.f)));
        setStep(4); tag.textContent = 'no @mention needed';
        await think(); if (!alive()) return;
        add(msgHTML('k', item.fa + '<br><button class="kb-dbutton" id="kbDoneBtn">✅ Done, close thread</button>'));
        tag.textContent = 'press ✅ Done';

        $('#kbDoneBtn').addEventListener('click', (e) => {
            if (!alive()) return;
            e.target.disabled = true;
            add('<div class="kb-msg"><div class="kb-av bot">🤖</div><div><div class="kb-mtext">🔒 <b>Closed by <span class="kb-mention">@You</span>.</b> Thanks for asking! Ask me again any time with <code>/ask</code>, <code>!ask</code>, or an @mention.</div></div></div>');
            setStep(5);
            tag.textContent = '🔒 locked & archived';
            input.textContent = '🔒 This thread is locked';
            input.classList.add('locked');
            toast('🔒 Thread closed!');
        });
    }

    function initDemo() {
        const pick = $('#kbQPick');
        QUESTIONS.forEach(item => {
            const b = document.createElement('button');
            b.className = 'kb-btn';
            b.textContent = `${item.e} ${item.q}`;
            b.addEventListener('click', () => runDemo(item));
            pick.appendChild(b);
        });
    }

    /* ================= FEATURE CARDS ================= */
    function initFeatures() {
        $('#kbFeatGrid').innerHTML = FEATURES.map(f =>
            `<div class="kb-feat kb-glass" data-cat="${f.c}" tabindex="0" role="button"><div class="kb-ico">${f.e}</div><h3>${f.t}</h3><p>${f.d}</p><div class="kb-more">See commands →</div></div>`
        ).join('');
        $$('.kb-feat').forEach(card => {
            const go = () => { setCat(card.dataset.cat); $('#commands').scrollIntoView(); };
            card.addEventListener('click', go);
            card.addEventListener('keydown', e => { if (e.key === 'Enter') go(); });
        });
    }

    /* ================= COMMAND EXPLORER ================= */
    let activeCat = 'all';
    let mode = 'slash';

    function setCat(c) {
        activeCat = c;
        renderCats();
        renderCmds();
    }

    function renderCats() {
        const counts = {};
        COMMANDS.forEach(x => { counts[x.c] = (counts[x.c] || 0) + 1; });
        const all = `<button class="kb-cat ${activeCat === 'all' ? 'on' : ''}" data-c="all">✨ All<small>${COMMANDS.length}</small></button>`;
        $('#kbCats').innerHTML = all + Object.entries(CATS).map(([k, v]) =>
            `<button class="kb-cat ${activeCat === k ? 'on' : ''}" data-c="${k}">${v.e} ${v.n}<small>${counts[k] || 0}</small></button>`
        ).join('');
        $$('.kb-cat').forEach(b => b.addEventListener('click', () => setCat(b.dataset.c)));
    }

    function renderCmds() {
        const q = $('#kbSearch').value.trim().toLowerCase();
        const list = COMMANDS.filter(x =>
            (activeCat === 'all' || x.c === activeCat) &&
            (!q || [x.s, ...x.p, x.d, CATS[x.c].n].join(' ').toLowerCase().includes(q))
        );

        $('#kbCmds').innerHTML = list.map(x => {
            const main = mode === 'slash' ? (x.s || x.p[0]) : (x.p.find(p => p.startsWith('!')) || x.s || x.p[0]);
            const alts = [x.s, ...x.p].filter(a => a && a !== main);
            const badges = (x.staff ? '<span class="kb-badge kb-badge-staff">STAFF</span>' : '') +
                           (x.dm ? ' <span class="kb-badge kb-badge-dm">DM OK</span>' : '');
            return `<div class="kb-cmd"><div class="kb-cmd-top"><span class="kb-cmd-name" data-copy="${esc(main)}" title="Click to copy">${CATS[x.c].e} ${esc(main)}</span><span>${badges}</span></div>` +
                   `<p>${esc(x.d)}</p>` +
                   (alts.length ? `<div class="kb-alts">${alts.map(a => `<code data-copy="${esc(a)}" title="Click to copy">${esc(a)}</code>`).join('')}</div>` : '') +
                   '</div>';
        }).join('');

        $('#kbEmpty').style.display = list.length ? 'none' : 'block';
        $$('#kbCmds [data-copy]').forEach(el => el.addEventListener('click', () => {
            const v = el.dataset.copy;
            // Copy just the command itself, without the <required> / [optional] parts
            if (v.startsWith('/') || v.startsWith('!')) copyText(v.split('  •  ')[0].split(' <')[0].split(' [')[0]);
        }));
    }

    function initCommands() {
        renderCats();
        renderCmds();
        $('#kbSearch').addEventListener('input', renderCmds);
        $$('.kb-modes button').forEach(b => b.addEventListener('click', () => {
            mode = b.dataset.mode;
            $$('.kb-modes button').forEach(x => x.classList.toggle('on', x === b));
            renderCmds();
        }));
        // Press "/" anywhere to jump to the search box
        document.addEventListener('keydown', e => {
            if (e.key === '/' && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
                e.preventDefault();
                $('#commands').scrollIntoView();
                $('#kbSearch').focus({ preventScroll: true });
            }
        });
    }

    /* ================= STREAK CALCULATOR ================= */
    function dailyReward(day) {
        const bonus = Math.min(day - 1, 10) * 10;      // +10 per streak day, max +100
        const milestone = day % 7 === 0 ? 250 : 0;     // +250 every 7th day
        return { total: 100 + bonus + milestone, bonus, milestone };
    }

    function renderStreak() {
        const day = +$('#kbDayRange').value;
        const r = dailyReward(day);
        $('#kbDayNum').textContent = day;
        $('#kbReward').textContent = r.total;
        $('#kbBreakdown').innerHTML = '100 base' +
            (r.bonus ? ` + <b>${r.bonus}</b> streak bonus` : '') +
            (r.milestone ? ' + <b style="color:var(--kb-gold)">250</b> 7-day bonus 🎉' : '');
        const weekStart = Math.floor((day - 1) / 7) * 7;
        $('#kbWeek').innerHTML = Array.from({ length: 7 }, (_, i) => {
            const d = weekStart + i + 1;
            const cls = d < day ? 'done' : d === day ? 'today' : '';
            return `<div class="${cls}">${d % 7 === 0 ? '🎁' : 'D' + d}</div>`;
        }).join('');
    }

    /* ================= PRACTICE SLOTS ================= */
    const SYMBOLS = ['🍒', '🍋', '🍇', '⭐', '💎'];
    let spinning = false;

    async function spin() {
        if (spinning) return;
        spinning = true;
        $('#kbSpinBtn').disabled = true;
        const reels = [0, 1, 2].map(i => $('#kbReel' + i));
        $('#kbSlotMsg').textContent = 'Spinning… 🎰';
        reels.forEach(r => r.classList.add('spin'));
        const result = [];
        for (let i = 0; i < 3; i++) {
            const end = Date.now() + 600 + i * 450;
            while (Date.now() < end) {
                reels[i].textContent = SYMBOLS[Math.floor(Math.random() * SYMBOLS.length)];
                await sleep(70);
            }
            result[i] = SYMBOLS[Math.floor(Math.random() * SYMBOLS.length)];
            reels[i].textContent = result[i];
            reels[i].classList.remove('spin');
        }
        const unique = new Set(result).size;
        $('#kbSlotMsg').innerHTML = unique === 1 ? '💰 JACKPOT! <span style="color:var(--kb-gold)">10× your bet!</span>'
            : unique === 2 ? '😌 Two of a kind, bet returned!'
            : '😅 No match. Try again!';
        spinning = false;
        $('#kbSpinBtn').disabled = false;
    }

    /* ================= DEVELOPER TABS ================= */
    function initDev() {
        $$('.kb-tab').forEach(tab => tab.addEventListener('click', () => {
            $$('.kb-tab').forEach(x => x.classList.toggle('on', x === tab));
            $$('.kb-panel').forEach(p => p.classList.toggle('on', p.id === 'kbTab-' + tab.dataset.tab));
        }));
        $('#kbCfg').innerHTML = CONFIG.map(([k, f, d]) => `<div><code>${esc(k)}</code> <small>${f}</small><span>${esc(d)}</span></div>`).join('');
        $('#kbData').innerHTML = DATAFILES.map(([k, d]) => `<div><code>${k}</code><span>${d}</span></div>`).join('');
        $$('.kb pre').forEach(pre => {
            const b = document.createElement('button');
            b.className = 'kb-copy';
            b.textContent = 'Copy';
            b.addEventListener('click', () => copyText(pre.querySelector('code').innerText));
            pre.appendChild(b);
        });
    }

    /* ================= PAGE BEHAVIOR ================= */
    function initPage() {
        $('#kbYear').textContent = new Date().getFullYear();

        if (INVITE_URL) {
            const invite = $('#kbInvite');
            invite.href = INVITE_URL;
            invite.style.display = 'inline-flex';
        }

        // Fade sections in as you scroll
        const io = new IntersectionObserver(entries => entries.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
        }), { threshold: 0.1 });
        $$('.kb-reveal').forEach(el => io.observe(el));

        window.addEventListener('scroll', () => $('#kbTop').classList.toggle('show', window.scrollY > 700), { passive: true });
        $('#kbTop').addEventListener('click', () => window.scrollTo({ top: 0 }));
    }

    initPage();
    initFeatures();
    initDemo();
    initCommands();
    initDev();
    $('#kbDayRange').addEventListener('input', renderStreak);
    renderStreak();
    $('#kbSpinBtn').addEventListener('click', spin);
    $('#kbGames').innerHTML = GAMES.map(g => `<div class="kb-game kb-glass"><div class="kb-e">${g.e}</div><h3>${g.t}</h3><p>${g.d}</p></div>`).join('');
    runHero();
})();
