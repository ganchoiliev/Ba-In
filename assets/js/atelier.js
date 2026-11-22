/* atelier.js — behaviour for the .at-* design system. Vanilla, no dependencies.
   Navigation, booking links and native page controls also work with JavaScript off. */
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

    /* ---- booking source ----
       What brought this visitor to the site, handed to /notino as ?src= so the
       server-side click count (api/notino.php) can tell Google Ads from Google
       search, Facebook, ChatGPT and the rest. A label, never an identifier.
       Nothing is stored in the browser: no cookie, no localStorage. The label
       lives in this page's memory and rides to the next page of the site in
       the link's #fragment, which is never sent to the server and is taken out
       of the address bar on arrival. Any failure here leaves the links exactly
       as they are in the HTML: the booking button must always open. */
    try {
        var bare = function (h) { return String(h || '').toLowerCase().replace(/^www\./, ''); };
        var here = bare(location.hostname);
        var label = function (v) { return String(v || '').toLowerCase().replace(/[^a-z0-9._-]/g, '').slice(0, 30); };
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

        var tag = function (a) {
            if (!a || !a.getAttribute || !a.getAttribute('href')) return;
            if (!/^https?:$/.test(a.protocol) || bare(a.hostname) !== here) return;
            var path = a.pathname.replace(/\/+$/, '');
            if (path === '/notino') {
                if (!/[?&]src=/.test(a.search)) a.search = (a.search ? a.search + '&' : '?') + 'src=' + encodeURIComponent(source);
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
            try {
                if (/^https?:$/.test(a.protocol) && bare(a.hostname) === here && a.pathname.replace(/\/+$/, '') === '/notino') tag(a);
            } catch (e) { /* leave the link alone */ }
        });
        // everything else, and links added later (the chat assistant), at the moment of use
        ['pointerdown', 'keydown', 'click', 'auxclick'].forEach(function (type) {
            doc.addEventListener(type, function (e) {
                try { tag(e.target && e.target.closest ? e.target.closest('a[href]') : null); } catch (err) { /* leave the link alone */ }
            }, true);
        });
    } catch (e) { /* the links work without any of this */ }

    /* ---- footer year ---- */
    doc.querySelectorAll('.at-year').forEach(function (el) { el.textContent = new Date().getFullYear(); });
})();
