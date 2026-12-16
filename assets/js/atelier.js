/* atelier.js — behaviour for the .at-* design system. Vanilla, no dependencies.
   Navigation, booking links and native page controls also work with JavaScript off.
   2026-12-04: re-stamped. The CDN had kept the 22 Nov file under the 27 Nov stamp. */
(function () {
    'use strict';

    var doc = document, body = doc.body;

    /* ---- header hairline once the page has moved ---- */
    var header = doc.getElementById('at-header');
    if (header) {
        var stuck = false;
        var onScroll = function () {
            var s = window.scrollY > 8;
            if (s !== stuck) { stuck = s; header.classList.toggle('is-stuck', s); }
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    /* ---- drawer ---- */
    var burger = doc.getElementById('at-burger');
    var drawer = doc.getElementById('at-drawer');
    if (burger && drawer) {
        var setOpen = function (open) {
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
            drawer.classList.toggle('is-open', open);
            drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
            if ('inert' in drawer) drawer.inert = !open;
            body.classList.toggle('at-nav-open', open);
            body.classList.toggle('at-locked', open);
        };
        setOpen(false);
        burger.addEventListener('click', function () {
            setOpen(burger.getAttribute('aria-expanded') !== 'true');
        });
        drawer.addEventListener('click', function (e) {
            if (e.target.closest && e.target.closest('a')) setOpen(false);
        });
        doc.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && burger.getAttribute('aria-expanded') === 'true') {
                setOpen(false);
                burger.focus();
            }
        });
        // Close the disclosure when keyboard focus moves to another control.
        doc.addEventListener('focusin', function (e) {
            if (burger.getAttribute('aria-expanded') !== 'true') return;
            if (!drawer.contains(e.target) && !(header && header.contains(e.target))) setOpen(false);
        });
        var mq = window.matchMedia('(min-width: 1120px)');
        var onMq = function () { if (mq.matches) setOpen(false); };
        if (mq.addEventListener) mq.addEventListener('change', onMq); else if (mq.addListener) mq.addListener(onMq);
    }

    /* ---- mobile booking bar ----
       Shown once the first booking button has scrolled away, hidden again while
       the page's own booking buttons ([data-at-bar-stop]) are on screen: two
       identical buttons stacked is noise. Pages without a [data-at-bar-start]
       show it after 400px. */
    var bar = doc.getElementById('at-bar');
    if (bar) {
        body.classList.add('at-has-bar');
        var past = false, atBooking = false;
        var render = function () {
            var on = past && !atBooking;
            bar.classList.toggle('is-on', on);
            bar.toggleAttribute('inert', !on);
            body.classList.toggle('at-bar-on', on);
            // before the first scroll the chat button would sit on the hero's own
            // buttons on a small phone, so it waits until the hero has gone
            body.classList.toggle('at-top', !past);
        };
        var start = doc.querySelector('[data-at-bar-start]');
        var stop = doc.querySelector('[data-at-bar-stop]');
        if ('IntersectionObserver' in window && start) {
            new IntersectionObserver(function (es) {
                es.forEach(function (e) { past = !e.isIntersecting && e.boundingClientRect.top < 0; });
                render();
            }).observe(start);
        } else {
            window.addEventListener('scroll', function () { past = window.scrollY > 400; render(); }, { passive: true });
            past = window.scrollY > 400;
        }
        if ('IntersectionObserver' in window && stop) {
            new IntersectionObserver(function (es) {
                es.forEach(function (e) { atBooking = e.isIntersecting; });
                render();
            }, { rootMargin: '0px 0px -72px 0px' }).observe(stop);
        }
        render();
    }

    /* ---- homepage price groups ----
       The first group is open in the HTML. On a wide screen there is room for
       all of them, and a closed list there is just an empty black field. */
    if (window.matchMedia('(min-width: 900px)').matches) {
        doc.querySelectorAll('.at-service-menu__group').forEach(function (d) { d.open = true; });
    }

    /* ---- booking source and contact taps ----
       What brought this visitor to the site, handed to /notino as ?src= so the
       server-side click count (api/notino.php) can tell Google Ads from Google
       search, Facebook, ChatGPT and the rest. A label, never an identifier.
       Nothing is stored in a visitor's browser: no cookie, no localStorage. The
       label lives in this page's memory and rides to the next page of the site
       in the link's #fragment, which is never sent to the server and is taken
       out of the address bar on arrival. Any failure here leaves the links
       exactly as they are in the HTML: the booking button must always open.

       Since 2026-11-27 the booking link also carries:
         b   which button it was (header, menu, bar, hero, footer, a section)
         v   that this version of the script prepared the link
         t   that a finger, mouse or key really touched it. A crawler that reads
             the page and follows its links never sets this, so the count can
             tell a person from a program wearing a browser's name.
         r   that it was not the first booking click from this page view
         o   that the device belongs to the salon (see "own device" below)
       and taps on phone, WhatsApp, Viber, map and review links are reported to
       api/tap.php the same way: a label for what was tapped, nothing about who. */
    try {
        var bare = function (h) { return String(h || '').toLowerCase().replace(/^www\./, ''); };
        var here = bare(location.hostname);
        var label = function (v) { return String(v || '').toLowerCase().replace(/[^a-z0-9._-]/g, '').slice(0, 30); };

        /* Own device. The salon's own phones and laptops should not count as
           clients. Opening ba-in.com/#own-device once marks this browser, and
           #own-device-off unmarks it; the stats page has a switch for the same
           thing. This is the only thing the site ever keeps in a browser, and
           only in the browsers of the people who run the salon. */
        var own = false;
        var readOwn = function () {
            try {
                var sw = /^#own-device(-off)?$/.exec(location.hash);
                if (sw) {
                    if (sw[1]) localStorage.removeItem('ba_own'); else localStorage.setItem('ba_own', '1');
                    try { history.replaceState(history.state, '', location.pathname + location.search); } catch (e) { /* cosmetic only */ }
                    var note = doc.createElement('div');
                    note.setAttribute('role', 'status');
                    note.textContent = sw[1] ? 'Това устройство отново се брои в статистиката.' : 'Това устройство вече не се брои в статистиката.';
                    note.style.cssText = 'position:fixed;left:16px;right:16px;bottom:96px;z-index:99999;margin:auto;max-width:420px;padding:14px 18px;border-radius:6px;background:#101111;color:#F2EDE6;font:15px/1.4 system-ui,sans-serif;text-align:center;box-shadow:0 6px 24px rgba(0,0,0,.25)';
                    body.appendChild(note);
                    setTimeout(function () { if (note.parentNode) note.parentNode.removeChild(note); }, 6000);
                }
                own = localStorage.getItem('ba_own') === '1';
            } catch (e) { /* storage blocked: the device is simply counted */ }
        };
        readOwn();
        window.addEventListener('hashchange', readOwn);

        var source = (function () {
            var q = location.search, m, u;
            var carried = /^#via=([a-z0-9._:-]{1,40})$/.exec(location.hash);
            if (carried) {
                try { history.replaceState(history.state, '', location.pathname + location.search); } catch (e) { /* cosmetic only */ }
                return carried[1];
            }
            if (/[?&](gclid|gbraid|wbraid)=/i.test(q)) return 'google-ads';
            m = /[?&]utm_source=([^&#]+)/i.exec(q);
            if (m) {
                try { u = label(decodeURIComponent(m[1])); } catch (e) { u = label(m[1]); }
                if (u) return (/[?&]utm_medium=(cpc|ppc|paid)/i.test(q) ? 'paid:' : 'utm:') + u;
            }
            if (/[?&]fbclid=/i.test(q)) return 'facebook';
            m = /^[a-z][a-z0-9+.-]*:\/\/([^\/?#:]+)/i.exec(doc.referrer || '');
            var r = bare(m ? m[1] : '');
            if (!r) return 'direct';
            if (r === here) return 'site';
            if (/(^|\.)google\.[a-z.]{2,6}$/.test(r) || r.indexOf('com.google.') === 0) return 'google';
            if (/(^|\.)(facebook\.com|fb\.com|fb\.me|messenger\.com)$/.test(r)) return 'facebook';
            if (/(^|\.)instagram\.com$/.test(r)) return 'instagram';
            if (/(^|\.)(chatgpt\.com|openai\.com)$/.test(r)) return 'chatgpt';
            if (/(^|\.)bing\.com$/.test(r)) return 'bing';
            if (/(^|\.)notino\.[a-z.]{2,6}$/.test(r)) return 'notino';
            return 'ref:' + label(r);
        })();

        // Where on the page the link sits. Read from the page's own structure, so
        // a new page or section is named without anyone remembering to label it.
        var spot = function (a) {
            try {
                if (a.closest('.at-bar')) return 'bar';
                if (a.closest('[class*="at-drawer"]')) return 'menu';
                if (a.closest('.at-header')) return 'header';
                if (a.closest('#ai-chat-window')) return 'chat';
                if (a.closest('footer')) return 'footer';
                if (a.closest('[class*="at-front"], [class*="at-hero"], .at-service-cover, .at-lam-cover')) return 'hero';
                if (a.closest('.blog-details-page, .blog-page')) return 'article';
                var s = a.closest('section[id], form[id]') || a.closest('section');
                if (s) {
                    if (s.id) return label(s.id) || 'section';
                    var c = / at-(?!section |on-ink |field-)([a-z0-9-]+)/.exec(' ' + s.className + ' ');
                    if (c) return label(c[1].split('__')[0]);
                    return 'section';
                }
            } catch (e) { /* fall through */ }
            return 'page';
        };

        var setq = function (a, k, v) {
            var re = new RegExp('([?&])' + k + '=[^&]*');
            var s = a.search;
            a.search = re.test(s) ? s.replace(re, '$1' + k + '=' + v) : (s ? s + '&' : '?') + k + '=' + v;
        };
        var isBooking = function (a) {
            return !!a && /^https?:$/.test(a.protocol) && bare(a.hostname) === here && a.pathname.replace(/\/+$/, '') === '/notino';
        };

        var booked = 0; // booking clicks from this page view

        // used = a person's finger, mouse or key is on the link right now
        var tag = function (a, used) {
            if (!a || !a.getAttribute || !a.getAttribute('href')) return;
            if (!/^https?:$/.test(a.protocol) || bare(a.hostname) !== here) return;
            var path = a.pathname.replace(/\/+$/, '');
            if (path === '/notino') {
                if (!/[?&]src=/.test(a.search)) setq(a, 'src', encodeURIComponent(source));
                if (!/[?&]b=/.test(a.search)) setq(a, 'b', spot(a));
                if (!/[?&]v=/.test(a.search)) setq(a, 'v', '2');
                if (own !== /[?&]o=1/.test(a.search)) {
                    if (own) setq(a, 'o', '1'); else a.search = a.search.replace(/([?&])o=1(&|$)/, '$1').replace(/[?&]$/, '');
                }
                if (used) {
                    setq(a, 't', '1');
                    if (booked > 0) setq(a, 'r', '1');
                }
                return;
            }
            // carry the label to the next page; 'site' means it was already lost
            if (source === 'site' || a.hash || a.hasAttribute('download')) return;
            if (path === location.pathname.replace(/\/+$/, '')) return;
            if (path.indexOf('/api/') === 0 || /\.(?!html?$)[a-z0-9]{2,5}$/i.test(path)) return;
            a.hash = 'via=' + source;
        };

        // booking links get it now, so long-press and middle-click carry it too
        doc.querySelectorAll('a[href]').forEach(function (a) {
            try { if (isBooking(a)) tag(a, false); } catch (e) { /* leave the link alone */ }
        });

        // What a contact link is, or '' for every other link.
        var contact = function (a) {
            var h = String(a.getAttribute('href') || '');
            if (/^tel:/i.test(h)) return 'call';
            if (/^viber:/i.test(h)) return 'viber';
            if (/^whatsapp:/i.test(h)) return 'whatsapp';
            if (!/^https?:$/.test(a.protocol)) return '';
            var host = bare(a.hostname);
            if (host === 'wa.me' || /(^|\.)whatsapp\.com$/.test(host)) return 'whatsapp';
            if (/(^|\.)notino\.[a-z.]{2,6}$/.test(host)) return 'notino-reviews';
            if (host === 'maps.app.goo.gl' || host === 'goo.gl' || host === 'g.page') return 'maps';
            if (/(^|\.)google\.[a-z.]{2,6}$/.test(host) && a.pathname.indexOf('/maps') === 0) return 'google-profile';
            if (/(^|\.)(facebook\.com|fb\.com|messenger\.com|m\.me)$/.test(host)) return 'facebook';
            if (/(^|\.)instagram\.com$/.test(host)) return 'instagram';
            return '';
        };
        var tapped = {};
        var report = function (what, a) {
            var data = 'w=' + what + '&src=' + encodeURIComponent(source) + '&b=' + spot(a)
                + (tapped[what] ? '&r=1' : '') + (own ? '&o=1' : '');
            tapped[what] = true;
            var sent = false;
            try {
                if (navigator.sendBeacon) {
                    sent = navigator.sendBeacon('/api/tap.php', new Blob([data], { type: 'application/x-www-form-urlencoded' }));
                }
            } catch (e) { sent = false; }
            if (!sent) { try { new Image().src = '/api/tap.php?' + data; } catch (e) { /* not counted */ } }
        };

        // everything else, and links added later (the chat assistant), at the moment of use
        ['pointerdown', 'touchstart', 'keydown', 'contextmenu', 'click', 'auxclick'].forEach(function (type) {
            doc.addEventListener(type, function (e) {
                try {
                    var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
                    if (!a) return;
                    if (type === 'keydown' && e.key !== 'Enter') { tag(a, false); return; }
                    tag(a, true);
                    if (type !== 'click' && type !== 'auxclick') return;
                    if (type === 'auxclick' && e.button !== 1) return;
                    if (isBooking(a)) { booked++; return; }
                    var what = contact(a);
                    if (what) report(what, a);
                } catch (err) { /* leave the link alone */ }
            }, { capture: true, passive: true });
        });
    } catch (e) { /* the links work without any of this */ }

    /* ---- chat assistant in the menu (phones and tablets) ----
       The floating chat button is hidden below 1120px (atelier.css); this puts
       one entry for it in the drawer instead, once the chat script has made it. */
    window.addEventListener('load', function () {
        var fab = doc.getElementById('ai-chat-fab');
        var meta = doc.querySelector('.at-drawer__meta');
        if (!fab || !meta || meta.querySelector('.at-drawer__chat')) return;
        var en = false;
        try { en = String(localStorage.getItem('ba_lang') || doc.documentElement.lang || 'bg').slice(0, 2) === 'en'; } catch (e) {}
        var btn = doc.createElement('button');
        btn.type = 'button';
        btn.className = 'at-drawer__chat';
        btn.textContent = en ? 'Chat with the assistant' : 'Чат с асистента';
        btn.addEventListener('click', function () {
            if (burger && burger.getAttribute('aria-expanded') === 'true') burger.click();
            fab.click();
        });
        meta.appendChild(btn);
    });

    /* ---- a link can open a chosen result: page.html#brow-result ----
       The result viewers are radio inputs; a hash naming one selects it and
       brings its section into view (the homepage's brow photo opened the lash
       result until 16 Dec 2026). */
    (function () {
        var m = /^#([a-z][a-z0-9-]*-result)$/.exec(location.hash);
        var r = m && doc.getElementById(m[1]);
        if (!r || r.type !== 'radio') return;
        r.checked = true;
        var sec = r.closest('section');
        if (sec) requestAnimationFrame(function () { sec.scrollIntoView({ block: 'start' }); });
    })();

    /* ---- footer year ---- */
    doc.querySelectorAll('.at-year').forEach(function (el) { el.textContent = new Date().getFullYear(); });
})();
