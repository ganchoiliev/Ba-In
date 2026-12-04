#!/usr/bin/env python3
"""
verify-deploy.py - after a deploy, check that each stamped CSS and JS URL
serves the bytes its stamp was computed from.

WHY THIS EXISTS (2026-12-04). cache-bust.py makes the URL change when a file
changes. It cannot make the server hold the new file at the moment a cache
first asks for the new URL. On 2026-11-27 the pages went up before assets/,
the CDN fetched atelier.js?v=162e6812 in that gap, received the previous
file, and served it under the new stamp for a week. Every status code was 200.
The site looked fine and ran a script five days old.

The stamp is the first 8 hex characters of the file's sha256. So the check is
exact: fetch the URL the pages name, hash what comes back, compare.

Reads the pages in this checkout (already stamped by cache-bust.py in the
deploy job), not the live pages: those are cached for five minutes and would
still name the previous stamps.

Exit 1 on a mismatch. A URL that cannot be fetched is reported as a warning
and does not fail the run.

Usage:  python3 scripts/verify-deploy.py [--site https://ba-in.com]
"""
import hashlib, pathlib, re, sys, time, urllib.error, urllib.request

ROOT = pathlib.Path(__file__).resolve().parent.parent
SITE = 'https://ba-in.com'
if '--site' in sys.argv:
    SITE = sys.argv[sys.argv.index('--site') + 1].rstrip('/')

REF = re.compile(r'(?:href|src)="(assets/[^"?#]+\.(?:css|js))\?v=([0-9a-f]{8})"')
UA = 'Mozilla/5.0 (compatible; ba-in-deploy-check)'
TRIES, WAIT = 2, 5
GIVE_UP_AFTER = 3   # unreachable URLs in a row: the site cannot be reached from here


def served(url):
    req = urllib.request.Request(url, headers={'User-Agent': UA, 'Cache-Control': 'no-cache'})
    with urllib.request.urlopen(req, timeout=30) as r:
        return hashlib.sha256(r.read()).hexdigest()[:8]


refs = {}
for html in sorted(ROOT.glob('*.html')):
    for path, stamp in REF.findall(html.read_text(encoding='utf-8')):
        refs.setdefault((path, stamp), html.name)

wrong, unreachable, streak, matched = [], [], 0, 0
for (path, stamp), page in sorted(refs.items()):
    if streak >= GIVE_UP_AFTER:
        print(f'::warning::{SITE} could not be reached from here; the remaining files were not checked')
        break
    url = f'{SITE}/{path}?v={stamp}'
    got = err = None
    for attempt in range(TRIES):
        try:
            got, err = served(url), None
        except (urllib.error.URLError, OSError) as e:
            got, err = None, e
        if got == stamp:
            break
        if attempt < TRIES - 1:
            time.sleep(WAIT)
    if got == stamp:
        streak = 0
        matched += 1
        continue
    if got is None:
        streak += 1
        unreachable.append((url, err))
        print(f'::warning::could not fetch {url}: {err}')
    else:
        streak = 0
        wrong.append((url, stamp, got, page))
        print(f'::error::{url} serves {got}, the pages expect {stamp} (first named in {page})')

skipped = len(refs) - matched - len(wrong) - len(unreachable)
print(f'{len(refs)} stamped CSS and JS URLs named by the pages, checked against {SITE}: '
      f'{matched} match, {len(wrong)} wrong, {len(unreachable)} not fetched, {skipped} not tried')
if wrong:
    print('A cache is serving the wrong file under a current stamp. Change that file so its stamp changes, then deploy again.')
    sys.exit(1)
