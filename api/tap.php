<?php
/**
 * Counts taps on the site's contact links: phone, WhatsApp, Viber, the map,
 * the Notino and Google review links, Facebook and Instagram.
 *
 * WHY THIS EXISTS. api/notino.php counts the booking button, but a good part
 * of the salon's clients never press it: they call, or write on WhatsApp or
 * Viber. Until 27 Nov 2026 none of that was visible anywhere, so the site
 * looked like it produced fewer enquiries than it does.
 *
 * HOW. These links cannot pass through the server the way /notino does (a
 * tel: link never leaves the phone), so assets/js/atelier.js reports the tap
 * here at the moment it happens. That also means only a real tap in a real
 * browser is ever reported: a crawler does not press links.
 *
 * WHAT IS STORED. One line per tap in ba-in-data/contact-taps.csv:
 *   date, hour, what was tapped, the page, device class, human|bot|own,
 *   what brought the visitor, which part of the page, repeat tap (1/0),
 *   two-letter browser language.
 * No IP address, no user agent, no cookie, no identifier of any kind, and
 * not the phone number or message either. It counts taps, not people.
 *
 * It answers 204 with no body whatever happens. Nothing on the site waits
 * for it and nothing breaks if it is missing.
 */

error_reporting(0);
@ini_set('display_errors', '0');

http_response_code(204);
header('Cache-Control: no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow');

if (function_exists('fastcgi_finish_request')) {
    @fastcgi_finish_request();
} elseif (function_exists('litespeed_finish_request')) {
    @litespeed_finish_request();
}

try {
    tap_count();
} catch (Throwable $e) {
    // not counted; nobody is waiting
}

function tap_field($name)
{
    if (isset($_POST[$name]) && is_string($_POST[$name])) {
        return $_POST[$name];
    }
    if (isset($_GET[$name]) && is_string($_GET[$name])) {
        return $_GET[$name];
    }
    return '';
}

function tap_count()
{
    $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
    if ($method !== 'POST' && $method !== 'GET') {
        return;
    }

    $what = strtolower(tap_field('w'));
    $known = array('call', 'whatsapp', 'viber', 'maps', 'notino-reviews', 'google-profile', 'facebook', 'instagram');
    if (!in_array($what, $known, true)) {
        return;
    }

    // Only the site's own pages report here. The page is read from the
    // Referer the browser sends with a same-site request.
    $ref = isset($_SERVER['HTTP_REFERER']) ? (string) $_SERVER['HTTP_REFERER'] : '';
    $host = strtolower((string) parse_url($ref, PHP_URL_HOST));
    $host = preg_replace('/^www\./', '', $host);
    $self = isset($_SERVER['HTTP_HOST']) ? strtolower((string) $_SERVER['HTTP_HOST']) : '';
    $self = preg_replace('/^www\./', '', preg_replace('/:\d+$/', '', $self));
    if ($host === '' || ($host !== 'ba-in.com' && $host !== $self)) {
        return;
    }
    $path = (string) parse_url($ref, PHP_URL_PATH);
    $path = preg_replace('/[^a-zA-Z0-9._\/-]/', '', $path);
    $page = ($path === '' || $path === '/' || $path === '/index.html') ? '/' : substr($path, 0, 80);

    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
    $bot = $ua === '' || preg_match(
        '/bot|crawl|spider|slurp|facebookexternalhit|facebookcatalog|meta-external|whatsapp|viber|telegram|skype|slack|discord|'
        . 'preview|embed|curl|wget|python|okhttp|go-http|java\/|libwww|httpclient|axios|node-fetch|headless|lighthouse|pagespeed|'
        . 'pingdom|uptime|monitor|scan|validator|feed|fetch/i',
        $ua
    );

    if ($bot) {
        $device = '-';
    } elseif (preg_match('/ipad|tablet|(android(?!.*mobile))/i', $ua)) {
        $device = 'tablet';
    } elseif (preg_match('/mobi|iphone|ipod|android/i', $ua)) {
        $device = 'mobile';
    } else {
        $device = 'desktop';
    }

    $src = strtolower(tap_field('src'));
    $src = ltrim(substr(preg_replace('/[^a-z0-9._:-]/', '', $src), 0, 40), '-.:');
    if ($src === '') {
        $src = 'none';
    }
    $button = strtolower(tap_field('b'));
    $button = ltrim(substr(preg_replace('/[^a-z0-9._-]/', '', $button), 0, 30), '-.');
    $repeat = tap_field('r') === '1' ? '1' : '0';
    $kind = $bot ? 'bot' : (tap_field('o') === '1' ? 'own' : 'human');

    $lang = '-';
    $al = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? (string) $_SERVER['HTTP_ACCEPT_LANGUAGE'] : '';
    if (preg_match('/^\s*([a-zA-Z]{2})(?![a-zA-Z])/', $al, $m)) {
        $lang = strtolower($m[1]);
    }

    $root = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/\\') : '';
    $dir = ($root !== '' ? dirname($root) : dirname(__DIR__, 2)) . '/ba-in-data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $file = $dir . '/contact-taps.csv';
    // Anyone can call this address; a log this size is not a salon's taps.
    if (is_file($file) && @filesize($file) > 8388608) {
        return;
    }
    $tz = new DateTimeZone('Europe/Sofia');
    $now = new DateTime('now', $tz);
    $line = $now->format('Y-m-d') . ',' . $now->format('H') . ',' . $what . ',' . $page . ',' . $device . ',' . $kind
        . ',' . $src . ',' . $button . ',' . $repeat . ',' . $lang . "\n";
    @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
}
