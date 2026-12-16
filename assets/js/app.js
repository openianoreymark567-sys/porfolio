// =====================================================================
// Portfolio landing page
// =====================================================================
(function () {
    'use strict';

    const BASE_URL = window.location.origin + ((window.APP && window.APP.base) || '');
    const $ = (sel, ctx) => (ctx || document).querySelector(sel);
    const $$ = (sel, ctx) => Array.from((ctx || document).querySelectorAll(sel));
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    // Body scroll lock that works when several overlays stack
    let locks = 0;
    function lockScroll(on) {
        locks = Math.max(0, locks + (on ? 1 : -1));
        document.body.classList.toggle('no-scroll', locks > 0);
    }

    // -----------------------------------------------------------------
    // Theme
    // -----------------------------------------------------------------
    function applyThemeIcon() {
        const theme = document.documentElement.getAttribute('data-theme');
        const icon = $('#themeIcon');
        const btn = $('#themeToggle');
        if (!icon || !btn) return;
        icon.className = 'fas ' + (theme === 'light' ? 'fa-moon' : 'fa-sun');
        btn.setAttribute('aria-label', theme === 'light' ? 'Switch to dark theme' : 'Switch to light theme');
    }
    function toggleTheme() {
        const next = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
        applyThemeIcon();
    }
    window.toggleTheme = toggleTheme;

    // -----------------------------------------------------------------
    // Navigation: scrolled state, mobile menu, active section
    // -----------------------------------------------------------------
    function initNav() {
        const nav = $('#navbar');
        const toTop = $('#toTop');
        const onScroll = () => {
            const y = window.scrollY;
            nav && nav.classList.toggle('is-scrolled', y > 20);
            toTop && toTop.classList.toggle('is-visible', y > 600);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
        toTop && toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }));

        const menu = $('#mobileMenu');
        const btn = $('#menuBtn');
        const setMenu = (open) => {
            if (!menu || !btn) return;
            menu.classList.toggle('is-open', open);
            btn.setAttribute('aria-expanded', String(open));
            btn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
            btn.innerHTML = '<i class="fas ' + (open ? 'fa-xmark' : 'fa-bars') + '"></i>';
        };
        btn && btn.addEventListener('click', () => setMenu(!menu.classList.contains('is-open')));
        menu && $$('a', menu).forEach(a => a.addEventListener('click', () => setMenu(false)));
        document.addEventListener('keydown', e => { if (e.key === 'Escape') setMenu(false); });
        window.addEventListener('resize', () => { if (window.innerWidth >= 1024) setMenu(false); });

        // Highlight the section currently in view
        const links = $$('[data-nav]');
        const sections = links.map(l => document.getElementById(l.dataset.nav)).filter(Boolean);
        const unique = [...new Set(sections)];
        if ('IntersectionObserver' in window && unique.length) {
            const visible = new Map();
            const io = new IntersectionObserver(entries => {
                entries.forEach(en => visible.set(en.target.id, en.isIntersecting ? en.intersectionRatio : 0));
                let best = null, bestRatio = 0;
                visible.forEach((ratio, id) => { if (ratio > bestRatio) { best = id; bestRatio = ratio; } });
                links.forEach(l => l.classList.toggle('is-active', l.dataset.nav === best));
            }, { rootMargin: '-40% 0px -50% 0px', threshold: [0, 0.01, 0.5, 1] });
            unique.forEach(s => io.observe(s));
        }
    }

    // -----------------------------------------------------------------
    // Reveal on scroll + counters
    // -----------------------------------------------------------------
    function initReveal() {
        const els = $$('.reveal, .reveal-stagger');
        if (reduceMotion || !('IntersectionObserver' in window)) {
            els.forEach(el => el.classList.add('is-visible'));
            return;
        }
        const io = new IntersectionObserver(entries => {
            entries.forEach(en => {
                if (en.isIntersecting) {
                    en.target.classList.add('is-visible');
                    io.unobserve(en.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });
        els.forEach(el => io.observe(el));
    }

    function initCounters() {
        const counters = $$('[data-count]');
        const run = (el) => {
            const target = parseInt(el.dataset.count, 10) || 0;
            if (reduceMotion || target === 0) { el.textContent = target; return; }
            const start = performance.now();
            const duration = 1400;
            (function tick(now) {
                const p = Math.min((now - start) / duration, 1);
                el.textContent = Math.round((1 - Math.pow(1 - p, 4)) * target);
                if (p < 1) requestAnimationFrame(tick);
            })(start);
        };
        if (!('IntersectionObserver' in window)) { counters.forEach(run); return; }
        const io = new IntersectionObserver(entries => {
            entries.forEach(en => { if (en.isIntersecting) { run(en.target); io.unobserve(en.target); } });
        }, { threshold: 0.5 });
        counters.forEach(c => io.observe(c));
    }

    // -----------------------------------------------------------------
    // Typed roles in the hero
    // -----------------------------------------------------------------
    function initTyped() {
        const el = $('#typedRole');
        if (!el) return;
        let roles;
        try { roles = JSON.parse(el.dataset.roles || '[]'); } catch (e) { roles = []; }
        if (roles.length < 2 || reduceMotion) return;
        let r = 0, i = roles[0].length, deleting = true;
        const tick = () => {
            const word = roles[r];
            i += deleting ? -1 : 1;
            el.textContent = word.slice(0, i);
            let delay = deleting ? 40 : 75;
            if (!deleting && i === word.length) { deleting = true; delay = 2000; }
            else if (deleting && i === 0) { deleting = false; r = (r + 1) % roles.length; delay = 300; }
            setTimeout(tick, delay);
        };
        setTimeout(tick, 2200);
    }

    // -----------------------------------------------------------------
    // Lightbox (shared by gallery and project screenshots)
    // -----------------------------------------------------------------
    const lb = { items: [], index: 0, lastFocus: null };

    function openLightbox(items, index) {
        if (!items.length) return;
        lb.items = items;
        lb.index = index || 0;
        lb.lastFocus = document.activeElement;
        $('#lightbox').classList.add('is-open');
        lockScroll(true);
        renderLightbox();
        $('#lightbox [data-lb="close"]').focus();
    }
    function closeLightbox() {
        const box = $('#lightbox');
        if (!box.classList.contains('is-open')) return false;
        box.classList.remove('is-open');
        const video = $('#lbVideo');
        video.pause();
        lockScroll(false);
        lb.lastFocus && lb.lastFocus.focus && lb.lastFocus.focus();
        return true;
    }
    function stepLightbox(dir) {
        lb.index = (lb.index + dir + lb.items.length) % lb.items.length;
        renderLightbox();
    }
    function renderLightbox() {
        const item = lb.items[lb.index];
        const img = $('#lbImg');
        const video = $('#lbVideo');
        const isVideo = /\.(mp4|webm|ogg)$/i.test(item.src);
        video.pause();
        img.hidden = isVideo;
        video.hidden = !isVideo;
        if (isVideo) { video.src = item.src; } else { img.src = item.src; img.alt = item.caption || ''; }
        $('#lbCaption').textContent = item.caption || '';
        $('#lbCounter').textContent = lb.items.length > 1 ? (lb.index + 1) + ' / ' + lb.items.length : '';
        const multi = lb.items.length > 1;
        $('#lightbox [data-lb="prev"]').hidden = !multi;
        $('#lightbox [data-lb="next"]').hidden = !multi;
        const thumbs = $('#lbThumbs');
        thumbs.innerHTML = multi ? lb.items.map((it, i) =>
            '<button type="button" data-thumb="' + i + '" class="' + (i === lb.index ? 'is-active' : '') + '" aria-label="Image ' + (i + 1) + '">' +
            (/\.(mp4|webm|ogg)$/i.test(it.src) ? '<i class="fas fa-play" style="color:#fff"></i>' : '<img src="' + escapeHtml(it.src) + '" alt="">') +
            '</button>').join('') : '';
        const active = thumbs.querySelector('.is-active');
        active && active.scrollIntoView({ block: 'nearest', inline: 'center' });
    }
    function initLightbox() {
        const box = $('#lightbox');
        if (!box) return;
        box.addEventListener('click', e => {
            const act = e.target.closest('[data-lb]');
            const thumb = e.target.closest('[data-thumb]');
            if (act) { const a = act.dataset.lb; a === 'close' ? closeLightbox() : stepLightbox(a === 'next' ? 1 : -1); }
            else if (thumb) { lb.index = +thumb.dataset.thumb; renderLightbox(); }
            else if (e.target === box) closeLightbox();
        });
        // Swipe on touch devices
        let sx = null;
        box.addEventListener('touchstart', e => { sx = e.touches[0].clientX; }, { passive: true });
        box.addEventListener('touchend', e => {
            if (sx === null) return;
            const dx = e.changedTouches[0].clientX - sx;
            if (Math.abs(dx) > 50 && lb.items.length > 1) stepLightbox(dx < 0 ? 1 : -1);
            sx = null;
        });

        // Gallery grids
        $$('[data-lightbox-group]').forEach(grid => {
            grid.addEventListener('click', e => {
                const btn = e.target.closest('.gallery-item');
                if (!btn) return;
                const items = $$('.gallery-item:not([hidden])', grid).map(b => ({ src: b.dataset.src, caption: b.dataset.caption }));
                const idx = items.findIndex(it => it.src === btn.dataset.src);
                openLightbox(items, Math.max(0, idx));
            });
        });
    }

    // -----------------------------------------------------------------
    // Gallery tabs
    // -----------------------------------------------------------------
    function initTabs() {
        const tabs = $$('.tab[data-tab]');
        tabs.forEach(tab => tab.addEventListener('click', () => {
            tabs.forEach(t => {
                const on = t === tab;
                t.classList.toggle('is-active', on);
                t.setAttribute('aria-selected', String(on));
                const panel = document.getElementById('gallery-' + t.dataset.tab);
                if (panel) {
                    panel.hidden = !on;
                    if (on) $$('.reveal-stagger', panel).forEach(el => el.classList.add('is-visible'));
                }
            });
        }));
    }

    // -----------------------------------------------------------------
    // Projects: filter + detail drawer
    // -----------------------------------------------------------------
    function initProjects() {
        const grid = $('#projectsGrid');
        if (!grid) return;
        const cards = $$('.project-card', grid);
        const empty = $('#projectsEmpty');

        $$('.filter-btn').forEach(btn => btn.addEventListener('click', () => {
            const f = btn.dataset.filter;
            $$('.filter-btn').forEach(b => {
                b.classList.toggle('is-active', b === btn);
                b.setAttribute('aria-pressed', String(b === btn));
            });
            let shown = 0;
            cards.forEach(card => {
                const tags = (card.dataset.tags || '').split('|');
                const show = f === 'all' || tags.includes(f);
                card.hidden = !show;
                if (show) shown++;
            });
            if (empty) empty.hidden = shown > 0;
        }));

        cards.forEach(card => card.addEventListener('click', () => {
            let data = {};
            try { data = JSON.parse(card.dataset.project || '{}'); } catch (e) { /* ignore */ }
            openDrawer(data);
        }));

        const drawer = $('#projectDrawer');
        $$('[data-close]', drawer).forEach(el => el.addEventListener('click', closeDrawer));
    }

    let drawerLastFocus = null;
    function openDrawer(p) {
        const drawer = $('#projectDrawer');
        drawerLastFocus = document.activeElement;
        const images = [];
        if (p.image) images.push({ src: p.image, caption: p.title });
        (p.gallery || []).forEach((src, i) => images.push({ src, caption: p.title + ' — screenshot ' + (i + 1) }));

        $('#drawerTitle').textContent = (p.title || '').trim();
        $('#drawerDesc').textContent = p.description || 'No description yet.';
        const meta = [];
        if (p.date) meta.push('<span class="chip"><i class="far fa-calendar"></i> ' + escapeHtml(p.date) + '</span>');
        (p.tags || []).forEach(t => meta.push('<span class="chip chip-primary">' + escapeHtml(t) + '</span>'));
        $('#drawerMeta').innerHTML = meta.join('');

        const hero = $('#drawerHero');
        hero.hidden = !p.image;
        if (p.image) {
            $('#drawerImg').src = p.image;
            $('#drawerImg').alt = p.title || '';
            hero.onclick = () => openLightbox(images, 0);
        }

        const gallery = p.gallery || [];
        $('#drawerGalleryWrap').hidden = gallery.length === 0;
        $('#drawerGallery').innerHTML = gallery.map((src, i) =>
            '<button type="button" data-i="' + (i + (p.image ? 1 : 0)) + '" aria-label="Open screenshot ' + (i + 1) + '"><img src="' + escapeHtml(src) + '" alt="" loading="lazy"></button>'
        ).join('');
        $$('#drawerGallery button').forEach(b => b.addEventListener('click', () => openLightbox(images, +b.dataset.i)));

        const foot = $('#drawerFoot');
        foot.hidden = !p.url;
        if (p.url) $('#drawerLink').href = p.url;

        drawer.classList.add('is-open');
        drawer.setAttribute('aria-hidden', 'false');
        lockScroll(true);
        $('.drawer-body', drawer).scrollTop = 0;
        setTimeout(() => $('[data-close].icon-btn', drawer).focus(), 50);
    }
    function closeDrawer() {
        const drawer = $('#projectDrawer');
        if (!drawer || !drawer.classList.contains('is-open')) return false;
        drawer.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        lockScroll(false);
        drawerLastFocus && drawerLastFocus.focus && drawerLastFocus.focus();
        return true;
    }

    // -----------------------------------------------------------------
    // Contact form: client-side validation (server validates too)
    // -----------------------------------------------------------------
    function initContact() {
        const form = $('#contactForm');
        if (!form) return;
        const body = $('#c-body');
        const counter = $('#charCount');
        body && body.addEventListener('input', () => { counter.textContent = body.value.length; });

        const rules = {
            'c-name': v => v.trim().length > 0,
            'c-email': v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()),
            'c-subject': v => v.trim().length > 0,
            'c-body': v => v.trim().length >= 10,
        };
        const check = (input) => {
            const ok = rules[input.id] ? rules[input.id](input.value) : true;
            input.closest('.field').classList.toggle('has-error', !ok);
            input.setAttribute('aria-invalid', String(!ok));
            return ok;
        };
        Object.keys(rules).forEach(id => {
            const input = document.getElementById(id);
            if (!input) return;
            input.addEventListener('blur', () => { if (input.value) check(input); });
            input.addEventListener('input', () => { if (input.closest('.field').classList.contains('has-error')) check(input); });
        });
        form.addEventListener('submit', e => {
            const invalid = Object.keys(rules).map(id => document.getElementById(id)).filter(i => i && !check(i));
            if (invalid.length) { e.preventDefault(); invalid[0].focus(); return; }
            const btn = $('#contactSubmit');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Sending…';
            // Disabled buttons are not submitted; keep the flag the server looks for
            const flag = document.createElement('input');
            flag.type = 'hidden'; flag.name = 'contact_submit'; flag.value = '1';
            form.appendChild(flag);
        });
        window.addEventListener('pageshow', () => {
            const btn = $('#contactSubmit');
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send message'; }
        });
        // Clear ?sent=1 so a refresh does not show the message again
        if (/[?&]sent=1/.test(location.search)) history.replaceState({}, '', location.pathname + location.hash);
    }

    // -----------------------------------------------------------------
    // Chatbot
    // -----------------------------------------------------------------
    function initChat() {
        const box = $('#chatbot');
        const fab = $('#chatFab');
        if (!box || !fab) return;
        let loadedStatus = false;

        const setOpen = (open) => {
            box.classList.toggle('is-open', open);
            fab.setAttribute('aria-expanded', String(open));
            fab.innerHTML = open ? '<i class="fas fa-xmark"></i>' : '<i class="fas fa-comments"></i>';
            if (open) {
                setTimeout(() => $('#chatInput').focus(), 200);
                if (!loadedStatus) {
                    loadedStatus = true;
                    fetch(BASE_URL + '/api/chatbot.php').then(r => r.json()).then(d => {
                        if (d && d.provider_name) $('#chatbotStatus').textContent = d.provider_name;
                    }).catch(() => {});
                }
            }
        };
        window.toggleChatbot = () => setOpen(!box.classList.contains('is-open'));
        fab.addEventListener('click', window.toggleChatbot);
        $('#chatClose').addEventListener('click', () => setOpen(false));

        const messages = $('#chatMessages');
        const add = (html, who) => {
            const el = document.createElement('div');
            el.className = 'msg msg-' + who;
            el.innerHTML = html;
            messages.appendChild(el);
            messages.scrollTop = messages.scrollHeight;
            return el;
        };
        const md = (text) => escapeHtml(text)
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.+?)\*/g, '<em>$1</em>')
            .replace(/`(.+?)`/g, '<code>$1</code>')
            .replace(/\n/g, '<br>');

        let busy = false;
        const send = async (text) => {
            text = (text || '').trim();
            if (!text || busy) return;
            busy = true;
            const qr = $('#quickReplies');
            qr && qr.remove();
            add(escapeHtml(text), 'user');
            $('#chatInput').value = '';
            const typing = add('<span class="typing"><span></span><span></span><span></span></span>', 'bot');
            try {
                const res = await fetch(BASE_URL + '/api/chatbot.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ message: text })
                });
                const data = await res.json();
                typing.innerHTML = md(data.response || 'Sorry, something went wrong.');
            } catch (e) {
                typing.innerHTML = 'Sorry, I could not connect right now. Please try again or use the contact form.';
            }
            messages.scrollTop = messages.scrollHeight;
            busy = false;
        };
        window.quickReply = send;
        $('#chatForm').addEventListener('submit', e => { e.preventDefault(); send($('#chatInput').value); });
        messages.addEventListener('click', e => {
            const q = e.target.closest('[data-q]');
            if (q) send(q.dataset.q);
        });
    }

    // -----------------------------------------------------------------
    // About: tabs
    // -----------------------------------------------------------------
    function initAboutTabs() {
        const tabs = $$('.about-tab');
        tabs.forEach(tab => tab.addEventListener('click', () => {
            tabs.forEach(t => {
                const on = t === tab;
                t.classList.toggle('is-active', on);
                t.setAttribute('aria-selected', String(on));
                const panel = $('.about-panel[data-panel="' + t.dataset.about + '"]');
                if (panel) panel.hidden = !on;
            });
        }));
    }

    // -----------------------------------------------------------------
    // Skills: level filter, search, cursor glow
    // -----------------------------------------------------------------
    function initSkills() {
        const grid = $('#skillsGrid');
        if (!grid) return;
        const cards = $$('.skill-card', grid);
        const search = $('#skillSearch');
        const empty = $('#skillsEmpty');
        let level = 'all';

        const apply = () => {
            const q = (search ? search.value : '').trim().toLowerCase();
            let shown = 0;
            cards.forEach(c => {
                const ok = (level === 'all' || c.dataset.level === level) && (!q || c.dataset.name.includes(q));
                c.hidden = !ok;
                if (ok) {
                    shown++;
                    // replay the bar animation for cards that come back into view
                    c.classList.remove('is-shown');
                    void c.offsetWidth;
                    c.classList.add('is-shown');
                }
            });
            if (empty) empty.hidden = shown > 0;
        };
        $$('.skill-filter').forEach(btn => btn.addEventListener('click', () => {
            level = btn.dataset.level;
            $$('.skill-filter').forEach(b => {
                b.classList.toggle('is-active', b === btn);
                b.setAttribute('aria-pressed', String(b === btn));
            });
            apply();
        }));
        search && search.addEventListener('input', apply);

        grid.addEventListener('pointermove', e => {
            const card = e.target.closest('.skill-card');
            if (!card) return;
            const r = card.getBoundingClientRect();
            card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            card.style.setProperty('--my', (e.clientY - r.top) + 'px');
        });
    }

    // -----------------------------------------------------------------
    // Journey: tabs, expandable cards, scroll progress line
    // -----------------------------------------------------------------
    function initJourney() {
        const tabs = $$('.journey-tab');
        const panels = $$('.jtimeline');
        if (!panels.length) return;

        tabs.forEach(tab => tab.addEventListener('click', () => {
            tabs.forEach(t => {
                const on = t === tab;
                t.classList.toggle('is-active', on);
                t.setAttribute('aria-selected', String(on));
            });
            panels.forEach(p => {
                p.hidden = p.dataset.jpanel !== tab.dataset.journey;
                if (!p.hidden) {
                    $$('.reveal', p).forEach(el => el.classList.add('is-visible'));
                    setupPanel(p);
                }
            });
            updateLines();
        }));

        // Click / Enter / Space toggles the full description
        const toggle = card => {
            if (!card.querySelector('.jdesc')) return;
            const open = card.classList.toggle('is-open');
            card.setAttribute('aria-expanded', String(open));
            const label = card.querySelector('.jmore span');
            if (label) label.textContent = open ? 'Show less' : 'Read more';
        };
        // Cards are set up when their panel is visible (hidden panels measure 0px)
        const setupPanel = panel => {
            if (panel.hidden || panel.dataset.ready) return;
            panel.dataset.ready = '1';
            $$('.jcard', panel).forEach(setupCard);
        };
        const setupCard = card => {
            const desc = card.querySelector('.jdesc');
            // Short descriptions don't need a "Read more"
            if (desc && desc.scrollHeight <= desc.clientHeight + 4) {
                desc.style.maxHeight = 'none';
                desc.classList.add('no-fade');
                const more = card.querySelector('.jmore');
                more && more.remove();
                card.removeAttribute('role');
                card.removeAttribute('aria-expanded');
                return;
            }
            card.addEventListener('click', e => { if (!e.target.closest('a')) toggle(card); });
            card.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(card); }
            });
        };
        panels.forEach(setupPanel);

        // The colored line fills as the timeline scrolls past the middle of the screen
        function updateLines() {
            panels.forEach(p => {
                if (p.hidden) return;
                const fill = p.querySelector('.jline-fill');
                if (!fill) return;
                const r = p.getBoundingClientRect();
                const mid = window.innerHeight * 0.6;
                const pct = Math.max(0, Math.min(1, (mid - r.top) / r.height));
                fill.style.height = (pct * 100).toFixed(1) + '%';
            });
        }
        window.addEventListener('scroll', updateLines, { passive: true });
        window.addEventListener('resize', updateLines);
        updateLines();
    }

    // -----------------------------------------------------------------
    // Testimonials carousel: arrows, dots, autoplay, swipe, keyboard
    // -----------------------------------------------------------------
    function initTestimonials() {
        const root = $('#tCarousel');
        if (!root) return;
        const track = $('#tTrack', root);
        const slides = $$('.tslide', root);
        const dots = $$('.tdot', root);
        const bar = $('#tProgress');
        const INTERVAL = 6000;
        let index = 0, timer = null, paused = false;

        const go = (i) => {
            index = (i + slides.length) % slides.length;
            track.style.transform = 'translateX(' + (-index * 100) + '%)';
            slides.forEach((s, n) => {
                s.classList.toggle('is-active', n === index);
                s.setAttribute('aria-hidden', String(n !== index));
            });
            dots.forEach((d, n) => {
                d.classList.toggle('is-active', n === index);
                d.setAttribute('aria-selected', String(n === index));
            });
            restart();
        };
        const restart = () => {
            clearTimeout(timer);
            if (slides.length < 2 || reduceMotion) return;
            if (bar) {
                root.style.setProperty('--t-interval', INTERVAL + 'ms');
                bar.classList.remove('run'); void bar.offsetWidth; bar.classList.add('run');
            }
            if (!paused) timer = setTimeout(() => go(index + 1), INTERVAL);
        };
        const pause = (on) => {
            paused = on;
            root.classList.toggle('is-paused', on);
            if (on) clearTimeout(timer); else restart();
        };

        root.addEventListener('click', e => {
            const nav = e.target.closest('[data-t]');
            const dot = e.target.closest('.tdot');
            if (nav) go(index + (nav.dataset.t === 'next' ? 1 : -1));
            if (dot) go(+dot.dataset.i);
        });
        // Pause while the visitor is reading or interacting
        root.addEventListener('mouseenter', () => pause(true));
        root.addEventListener('mouseleave', () => pause(false));
        root.addEventListener('focusin', () => pause(true));
        root.addEventListener('focusout', e => { if (!root.contains(e.relatedTarget)) pause(false); });
        root.addEventListener('keydown', e => {
            if (e.key === 'ArrowLeft') go(index - 1);
            if (e.key === 'ArrowRight') go(index + 1);
        });
        // Swipe
        let sx = null;
        root.addEventListener('touchstart', e => { sx = e.touches[0].clientX; pause(true); }, { passive: true });
        root.addEventListener('touchend', e => {
            if (sx !== null) {
                const dx = e.changedTouches[0].clientX - sx;
                if (Math.abs(dx) > 40) go(index + (dx < 0 ? 1 : -1));
            }
            sx = null;
            pause(false);
        });
        // Only autoplay while the section is on screen
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(entries => {
                entries.forEach(en => { if (!root.matches(':hover')) pause(!en.isIntersecting); });
            }, { threshold: 0.3 }).observe(root);
        }
        go(0);
    }

    // -----------------------------------------------------------------
    // Global keyboard handling
    // -----------------------------------------------------------------
    document.addEventListener('keydown', e => {
        const lbOpen = $('#lightbox') && $('#lightbox').classList.contains('is-open');
        if (e.key === 'Escape') {
            if (closeLightbox()) return;
            if (closeDrawer()) return;
            const chat = $('#chatbot');
            if (chat && chat.classList.contains('is-open')) window.toggleChatbot();
        }
        if (lbOpen && lb.items.length > 1) {
            if (e.key === 'ArrowLeft') stepLightbox(-1);
            if (e.key === 'ArrowRight') stepLightbox(1);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        applyThemeIcon();
        $('#themeToggle') && $('#themeToggle').addEventListener('click', toggleTheme);
        initNav();
        initReveal();
        initCounters();
        initTyped();
        initLightbox();
        initTabs();
        initProjects();
        initContact();
        initChat();
        initAboutTabs();
        initSkills();
        initJourney();
        initTestimonials();
    });
})();
