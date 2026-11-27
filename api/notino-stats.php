<?php
/**
 * Private view of the booking counter (api/notino.php) and the contact-tap
 * counter (api/tap.php).
 *
 * Open ba-in.com/api/notino-stats.php and enter the key. The key is not in
 * this repository: it is the NOTINO_STATS_KEY constant in ba-in-config.php,
 * the file beside the web root that already holds the chat assistant's key.
 * Until that line exists this page stays closed.
 *
 *     define('NOTINO_STATS_KEY', 'a long phrase only you know');
 *
 * HOW A CLICK IS JUDGED (rebuilt 27 Nov 2026). The log keeps every hit; this
 * page decides which ones are shown as booking clicks:
 *   bot     named crawlers, link previews, monitors            -> left out
 *   own     a device the salon marked as its own                -> left out
 *   doubt   the link was followed from a page of the site but
 *           the page's script never touched it. A person's tap
 *           always passes through that script; a program that
 *           reads the page and follows its links does not       -> left out
 *   ok      everything else                                     -> counted
 * Nothing is deleted. The "Latest" table at the bottom shows each hit with
 * its verdict, so the judgement can be checked by eye.
 */

error_reporting(0);
@ini_set('display_errors', '0');
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

$root = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/\\') : '';
$base = $root !== '' ? dirname($root) : dirname(__DIR__, 2);
foreach (array('C:\\xampp\\ba-in-config.php', $base . '/ba-in-config.php', __DIR__ . '/ba-in-config.php') as $config) {
    if (is_file($config)) {
        require_once $config;
        break;
    }
}

function h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function page($body)
{
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><title>Notino clicks</title><style>'
        . ':root{--paper:#F2EDE6;--card:#FBF8F3;--ink:#101111;--soft:#5E584E;--line:#D9CFC0;--gold:#72552B;--bar:#8A6A3A;--warn:#8a2f1e}'
        . '@media (prefers-color-scheme:dark){:root{--paper:#141413;--card:#1D1C1A;--ink:#F2EDE6;--soft:#A89F91;--line:#35322D;--gold:#C9A66B;--bar:#B8935A;--warn:#E08A76}}'
        . '*{box-sizing:border-box}body{margin:0;padding:24px 18px 72px;background:var(--paper);color:var(--ink);font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;-webkit-text-size-adjust:100%}'
        . 'main{max-width:760px;margin:0 auto}h1{font:400 30px/1.15 Georgia,serif;margin:0 0 6px}'
        . 'h2{font:600 13px/1.2 system-ui,sans-serif;letter-spacing:.12em;text-transform:uppercase;color:var(--gold);margin:44px 0 6px}'
        . 'p{margin:0 0 12px;color:var(--soft)}p.note{font-size:14px;margin:8px 0 0}b,strong{color:var(--ink);font-weight:650}'
        . 'table{width:100%;border-collapse:collapse;font-variant-numeric:tabular-nums}th,td{padding:9px 10px 9px 0;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}'
        . 'th{font-size:13px;color:var(--soft);font-weight:600;white-space:nowrap}td.n,th.n{text-align:right;white-space:nowrap;padding-right:0;padding-left:10px}'
        . 'td.s{color:var(--soft);font-size:14px;text-align:right;white-space:nowrap;width:1%;padding-left:10px;padding-right:0}td.b{width:34%;padding-right:0}'
        . 'td.b i{display:block;height:8px;min-width:2px;border-radius:0 4px 4px 0;background:var(--bar)}td.b i.z{background:transparent}'
        . '.tiles{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin:20px 0 8px}@media(min-width:620px){.tiles{grid-template-columns:repeat(4,1fr)}}'
        . '.tile{background:var(--card);border:1px solid var(--line);border-radius:6px;padding:14px 14px 12px}.tile b{display:block;font:400 36px/1.05 Georgia,serif}'
        . '.tile span{display:block;font-size:14px;color:var(--ink);margin-top:4px}.tile small{display:block;font-size:13px;color:var(--soft);margin-top:2px}'
        . '.scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;margin:0 -18px;padding:0 18px}.scroll table{min-width:640px}'
        . '.wide th,.wide td{padding:8px 8px 8px 8px;text-align:right;font-size:15px}.wide th:first-child,.wide td:first-child{text-align:left;padding-left:0;white-space:nowrap}'
        . '.wide td.t{font-weight:650}.wide td.o{color:var(--soft)}.wide th.g,.wide td.g{border-left:1px solid var(--line)}.wide th:last-child,.wide td:last-child{padding-right:0}'
        . '.log td,.log th{font-size:13.5px;padding:7px 12px 7px 0;white-space:nowrap}.log td.w{white-space:normal;overflow-wrap:anywhere;min-width:150px}.log td:last-child,.log th:last-child{padding-right:0}.log td.x{color:var(--soft)}.log tr.out td{color:var(--soft)}.log em{font-style:normal;color:var(--warn)}'
        . '.two{display:grid;gap:0 36px}@media(min-width:620px){.two{grid-template-columns:1fr 1fr}}'
        . 'details{margin-top:10px}summary{cursor:pointer;color:var(--gold);font-weight:600;font-size:14px;padding:6px 0}'
        . 'input,textarea{font:inherit;padding:12px 14px;border:1px solid var(--line);border-radius:3px;background:var(--card);color:var(--ink);width:100%;box-sizing:border-box}'
        . 'input{max-width:340px}textarea{font:13px/1.45 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;height:220px;resize:vertical}'
        . 'button{font:650 16px/1 system-ui,sans-serif;margin-top:12px;padding:15px 26px;border:0;border-radius:999px;background:var(--ink);color:var(--paper);cursor:pointer}'
        . 'button.q{background:transparent;color:var(--ink);border:1px solid var(--ink);padding:12px 20px;font-size:15px}label{display:block;margin:18px 0 6px;font-weight:600}'
        . 'code{font:13px ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;background:var(--card);border:1px solid var(--line);border-radius:3px;padding:1px 5px;color:var(--ink)}'
        . '</style></head><body><main>' . $body . '</main></body></html>';
    exit;
}

if (!defined('NOTINO_STATS_KEY') || strlen((string) NOTINO_STATS_KEY) < 12) {
    page('<h1>Notino clicks</h1><p>This page is closed until a key is set. Add this line to <code>ba-in-config.php</code> (the file beside the web root that holds the chat key), with a phrase of at least 12 characters:</p>'
        . '<p><code>define(\'NOTINO_STATS_KEY\', \'your own long phrase\');</code></p>');
}

$given = isset($_POST['key']) ? (string) $_POST['key'] : '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string) NOTINO_STATS_KEY, $given)) {
    if ($given !== '') {
        sleep(2);
    }
    page('<h1>Notino clicks</h1><form method="post" autocomplete="off"><label for="k">Key</label>'
        . '<input id="k" name="key" type="password" required autofocus>'
        . ($given !== '' ? '<p style="color:var(--warn);margin-top:10px">That key is not right.</p>' : '')
        . '<div><button type="submit">Show the numbers</button></div></form>');
}

$file = $base . '/ba-in-data/notino-clicks.csv';
$tapFile = $base . '/ba-in-data/contact-taps.csv';
if (!is_file($file) && !is_file($tapFile)) {
    page('<h1>Notino clicks</h1><p>No clicks recorded yet. The log will be created at <code>' . h($file) . '</code> on the first click.'
        . (is_writable($base) ? '' : ' That folder is not writable by PHP, so nothing can be recorded until it is.') . '</p>');
}

/* ------------------------------------------------------------------ read */

function read_csv($path, $min)
{
    $rows = array();
    if (!is_file($path)) {
        return $rows;
    }
    $fh = fopen($path, 'r');
    if (!$fh) {
        return $rows;
    }
    while (($row = fgetcsv($fh, 600, ',', '"', '\\')) !== false) {
        if (count($row) >= $min && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $row[0])) {
            $rows[] = $row;
        }
    }
    fclose($fh);
    return $rows;
}

// The verdict on one booking hit. See the note at the top of the file.
function verdict($r)
{
    if ($r['kind'] === 'own') {
        return 'own';
    }
    if ($r['kind'] !== 'human') {
        return 'bot';
    }
    $onsite = $r['from'] !== '' && $r['from'][0] === '/';
    if ($r['src'] === 'none') {
        return $onsite ? 'doubt' : 'ok';
    }
    if ($r['touch'] === '0') {
        return 'doubt';
    }
    return 'ok';
}

function channel($r)
{
    $s = $r['src'];
    if ($s === 'old') {
        return 'old';
    }
    if ($s === 'google-ads' || strpos($s, 'paid:') === 0) {
        return 'paid';
    }
    if ($s === 'google' || $s === 'gbp' || strpos($s, 'utm:gbp') === 0 || strpos($s, 'utm:google') === 0) {
        return 'google';
    }
    if (preg_match('/^(utm:|ref:)?(l\.|m\.|lm\.)?(facebook|instagram|messenger|fb|ig)([._-]|$)/', $s)) {
        return 'social';
    }
    // A link to ba-in.com/notino placed somewhere by hand can name itself:
    // ba-in.com/notino?src=qr on a leaflet, ?src=gbp on the Business Profile.
    if (in_array($s, array('qr', 'print', 'card', 'leaflet', 'viber', 'whatsapp', 'sms', 'email'), true)) {
        return 'link';
    }
    if ($s === 'none') {
        // a booking link opened straight from somewhere else
        if (isset($r['from']) && preg_match('/^ext:.*(facebook|instagram|fb\.|messenger)/', $r['from'])) {
            return 'social';
        }
        if (isset($r['from']) && preg_match('/^ext:.*google\./', $r['from'])) {
            return 'google';
        }
        return 'link';
    }
    return 'other';
}

$CH = array(
    'paid' => array('Paid', 'Google Ads (paid)'),
    'google' => array('Google', 'Google, free (search, Maps, Business Profile)'),
    'social' => array('Social', 'Facebook and Instagram'),
    'link' => array('Link', 'Booking link opened directly (posts, profile, messages, QR code)'),
    'other' => array('Other', 'Other (typed address, ChatGPT, Bing, other sites, unknown)'),
    'old' => array('n/a', 'Not recorded (clicks before 22 Nov 2026)'),
);

function source_label($k)
{
    $names = array(
        'google-ads' => 'Google Ads (paid)',
        'google' => 'Google, unpaid (search, Maps, untagged Business Profile links)',
        'utm:gbp' => 'Google Business Profile (website and services links)',
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'chatgpt' => 'ChatGPT',
        'bing' => 'Bing',
        'notino' => 'Notino',
        'direct' => 'Direct (typed address, bookmark, or an app that hides where it came from)',
        'site' => 'Unknown (the source was lost between two pages of the site)',
        'none' => 'Booking link opened directly (profile link, message, QR code)',
        'old' => 'Not recorded (clicks before 22 Nov 2026)',
        'gbp' => 'Google Business Profile booking link',
        'fb' => 'Facebook, tagged booking link',
        'ig' => 'Instagram, tagged booking link',
        'qr' => 'QR code',
        'print' => 'Printed material',
    );
    if (isset($names[$k])) {
        return $names[$k];
    }
    if (strpos($k, 'paid:') === 0) {
        return 'Paid, tagged link: ' . substr($k, 5);
    }
    if (strpos($k, 'utm:') === 0) {
        return 'Tagged link: ' . substr($k, 4);
    }
    if (strpos($k, 'ref:') === 0) {
        return 'Other site: ' . substr($k, 4);
    }
    return $k;
}

function source_short($k)
{
    $names = array('google-ads' => 'Google Ads', 'google' => 'Google', 'utm:gbp' => 'Business Profile', 'facebook' => 'Facebook',
        'instagram' => 'Instagram', 'chatgpt' => 'ChatGPT', 'bing' => 'Bing', 'notino' => 'Notino', 'direct' => 'direct',
        'site' => 'unknown', 'none' => 'direct link', 'old' => 'not recorded');
    if (isset($names[$k])) {
        return $names[$k];
    }
    return preg_replace('/^(paid|utm|ref):/', '', $k);
}

function page_label($k)
{
    if ($k === 'direct') {
        return 'No page (the link was opened from outside the site)';
    }
    if ($k === '/') {
        return 'Homepage';
    }
    if (strpos($k, 'ext:') === 0) {
        return 'A link on ' . substr($k, 4);
    }
    return $k;
}

function button_label($k)
{
    $names = array(
        'header' => 'Button in the header',
        'menu' => 'Phone menu',
        'bar' => 'Bar at the bottom of the phone screen',
        'hero' => 'Top of the page (first screen)',
        'footer' => 'Footer',
        'chat' => 'Chat assistant',
        'article' => 'Inside an article',
        'zapazi' => 'Booking section at the bottom of the homepage',
        'ceni' => 'Price list on the homepage',
        'service-menu' => 'Price list on the homepage',
        'pricing' => 'Prices page',
        'appointment-form' => 'Appointment page',
        'callback-form' => 'Appointment page',
        'callback' => 'Appointment page',
        'booking' => 'Booking block',
        'visit-plan' => 'Visit plan block',
        'address' => 'Address block',
        'section' => 'A section in the page',
        'page' => 'Elsewhere on the page',
        '' => 'No button: the link was opened from outside the site',
    );
    return isset($names[$k]) ? $names[$k] : $k;
}

$TAP = array(
    'call' => 'Phone call',
    'whatsapp' => 'WhatsApp',
    'viber' => 'Viber',
    'maps' => 'Map and directions',
    'notino-reviews' => 'Notino reviews link',
    'google-profile' => 'Google profile and reviews',
    'facebook' => 'Facebook profile',
    'instagram' => 'Instagram profile',
);
$CONTACT = array('call', 'whatsapp', 'viber');

$tz = new DateTimeZone('Europe/Sofia');
$nowDt = new DateTime('now', $tz);
$today = $nowDt->format('Y-m-d');
$cut7 = (new DateTime('-6 days', $tz))->format('Y-m-d');
$cut14 = (new DateTime('-13 days', $tz))->format('Y-m-d');
$cut30 = (new DateTime('-29 days', $tz))->format('Y-m-d');

$clicks = array();   // every booking hit that is not a named bot
$left = array('bot' => 0, 'own' => 0, 'doubt' => 0);
$first = null;       // first day anything was logged
$sinceSrc = null;    // first day the source was recorded
$sinceNew = null;    // first day buttons / touch / language were recorded
$seq = 0;
foreach (read_csv($file, 5) as $row) {
    $r = array(
        'd' => $row[0], 'h' => (int) $row[1], 'from' => (string) $row[2], 'dev' => (string) $row[3], 'kind' => (string) $row[4],
        'src' => isset($row[5]) && $row[5] !== '' ? (string) $row[5] : 'old',
        'btn' => isset($row[6]) ? (string) $row[6] : '',
        'touch' => isset($row[7]) ? (string) $row[7] : '',
        'rep' => isset($row[8]) && $row[8] === '1',
        'lang' => isset($row[9]) ? (string) $row[9] : '',
        'new' => count($row) >= 10,
        'seq' => $seq++, 'what' => 'book',
    );
    if ($first === null || $r['d'] < $first) {
        $first = $r['d'];
    }
    if ($sinceSrc === null && isset($row[5])) {
        $sinceSrc = $r['d'];
    }
    if ($sinceNew === null && $r['new']) {
        $sinceNew = $r['d'];
    }
    $r['v'] = verdict($r);
    if ($r['v'] !== 'ok') {
        $left[$r['v']]++;
    }
    if ($r['v'] !== 'bot') {
        $r['ch'] = channel($r);
        $clicks[] = $r;
    }
}

$taps = array();     // contact taps, bots dropped
$tapLeft = array('bot' => 0, 'own' => 0);
$sinceTap = null;
foreach (read_csv($tapFile, 6) as $row) {
    $t = array(
        'd' => $row[0], 'h' => (int) $row[1], 'what' => (string) $row[2], 'from' => (string) $row[3], 'dev' => (string) $row[4],
        'kind' => (string) $row[5], 'src' => isset($row[6]) && $row[6] !== '' ? (string) $row[6] : 'none',
        'btn' => isset($row[7]) ? (string) $row[7] : '', 'rep' => isset($row[8]) && $row[8] === '1',
        'lang' => isset($row[9]) ? (string) $row[9] : '', 'seq' => $seq++,
    );
    if (!isset($TAP[$t['what']])) {
        continue;
    }
    if ($first === null || $t['d'] < $first) {
        $first = $t['d'];
    }
    if ($sinceTap === null) {
        $sinceTap = $t['d'];
    }
    if ($t['kind'] === 'own') {
        $tapLeft['own']++;
        $t['v'] = 'own';
    } elseif ($t['kind'] !== 'human') {
        $tapLeft['bot']++;
        continue;
    } else {
        $t['v'] = 'ok';
    }
    $taps[] = $t;
}
if ($first === null) {
    $first = $today;
}

/* --------------------------------------------------------------- compute */

function bump(&$arr, $k, $n = 1)
{
    $arr[$k] = (isset($arr[$k]) ? $arr[$k] : 0) + $n;
}

function week_of($d, $tz)
{
    $dt = new DateTime($d, $tz);
    $dt->modify('-' . ((int) $dt->format('N') - 1) . ' days');
    return $dt->format('Y-m-d');
}

$total = 0;
$last7 = 0;
$prev7 = 0;
$last30 = 0;
$rep30 = 0;
$new30 = 0;
$days = array();
$weeks = array();       // week => channel => n, plus 'all'
$chan = array();
$source = array();
$from = array();
$button = array();
$device = array();
$lang = array();
$wday = array();
$part = array();
$PARTS = array('Before 09:00', '09:00 to 12:00', '12:00 to 15:00', '15:00 to 18:00', '18:00 to 21:00', 'After 21:00');

function part_of($h)
{
    if ($h < 9) {
        return 0;
    }
    if ($h >= 21) {
        return 5;
    }
    return 1 + (int) floor(($h - 9) / 3);
}

foreach ($clicks as $r) {
    if ($r['v'] !== 'ok') {
        continue;
    }
    $total++;
    bump($days, $r['d']);
    $w = week_of($r['d'], $tz);
    if (!isset($weeks[$w])) {
        $weeks[$w] = array();
    }
    bump($weeks[$w], 'all');
    bump($weeks[$w], $r['ch'] === 'old' ? 'other' : $r['ch']);
    bump($wday, (int) (new DateTime($r['d'], $tz))->format('N'));
    bump($part, part_of($r['h']));
    if ($r['d'] >= $cut7) {
        $last7++;
    } elseif ($r['d'] >= $cut14) {
        $prev7++;
    }
    if ($r['d'] >= $cut30) {
        $last30++;
        bump($chan, $r['ch']);
        bump($source, $r['src']);
        bump($from, $r['from']);
        bump($device, $r['dev']);
        if ($r['new']) {
            $new30++;
            bump($button, $r['btn']);
            bump($lang, $r['lang'] === '' ? '-' : $r['lang']);
            if ($r['rep']) {
                $rep30++;
            }
        }
    }
}

$tapAll = array();
$tap7 = array();
$tap30 = array();
$tapDays = array();
$tapFrom = array();
$tapBtn = array();
$contact7 = 0;
$contactPrev7 = 0;
foreach ($taps as $t) {
    if ($t['v'] !== 'ok') {
        continue;
    }
    bump($tapAll, $t['what']);
    $isContact = in_array($t['what'], $CONTACT, true);
    if ($isContact) {
        bump($tapDays, $t['d']);
        $w = week_of($t['d'], $tz);
        if (!isset($weeks[$w])) {
            $weeks[$w] = array();
        }
        bump($weeks[$w], $t['what']);
        bump($wday, (int) (new DateTime($t['d'], $tz))->format('N'));
        bump($part, part_of($t['h']));
    }
    if ($t['d'] >= $cut7) {
        bump($tap7, $t['what']);
        if ($isContact) {
            $contact7++;
        }
    } elseif ($t['d'] >= $cut14 && $isContact) {
        $contactPrev7++;
    }
    if ($t['d'] >= $cut30) {
        bump($tap30, $t['what']);
        if ($isContact) {
            bump($tapFrom, $t['from']);
            bump($tapBtn, $t['btn']);
        }
    }
}

arsort($source);
arsort($from);
arsort($button);
arsort($device);
arsort($lang);
arsort($tapFrom);
arsort($tapBtn);
krsort($weeks);

/* ---------------------------------------------------------------- render */

function nice_day($d, $tz, $withYear = false)
{
    $dt = new DateTime($d, $tz);
    return $dt->format($withYear ? 'j M Y' : 'D j M');
}

// A two- or three-column table with a bar: label, bar, number, share.
function bars($head, $rows, $labeller = null, $limit = 25)
{
    if (!$rows) {
        return '<p class="note">Nothing recorded yet.</p>';
    }
    $max = max($rows);
    $sum = array_sum($rows);
    $out = '<table><tr><th>' . h($head) . '</th><th></th><th class="n">Clicks</th><th class="n">Share</th></tr>';
    foreach (array_slice($rows, 0, $limit, true) as $k => $n) {
        $label = $labeller ? call_user_func($labeller, $k) : $k;
        $out .= '<tr><td>' . h($label) . '</td><td class="b"><i' . ($n ? '' : ' class="z"') . ' style="width:' . ($max ? round(100 * $n / $max) : 0) . '%"></i></td>'
            . '<td class="n">' . (int) $n . '</td><td class="s">' . ($sum ? round(100 * $n / $sum) : 0) . '%</td></tr>';
    }
    return $out . '</table>';
}

$marks = array();
function mark(&$marks, $d, $text)
{
    if ($d) {
        $marks[$d] = isset($marks[$d]) ? $marks[$d] . '; ' . $text : $text;
    }
}
mark($marks, '2026-11-20', 'new design live, counting starts');
mark($marks, $sinceSrc, 'source of each click recorded from here');
$newFrom = $sinceNew && $sinceTap ? min($sinceNew, $sinceTap) : ($sinceNew ? $sinceNew : $sinceTap);
mark($marks, $newFrom, 'buttons, calls and messages recorded from here');
ksort($marks);

$out = '<h1>Notino clicks</h1><p>Booking clicks and contact taps on ba-in.com, counted on the server with no cookies. Counting since '
    . h(nice_day($first, $tz, true)) . '. These are clicks, not people and not bookings: Notino holds the real booking numbers.</p>';

$delta = $prev7 > 0 || $last7 > 0 ? 'previous 7 days: ' . $prev7 : '';
$out .= '<div class="tiles">'
    . '<div class="tile"><b>' . $last7 . '</b><span>booking clicks, last 7 days</span><small>' . h($delta) . '</small></div>'
    . '<div class="tile"><b>' . $last30 . '</b><span>booking clicks, last 30 days</span><small>' . ($new30 ? ($new30 - $rep30) . ' first, ' . $rep30 . ' repeat*' : '&nbsp;') . '</small></div>'
    . '<div class="tile"><b>' . $total . '</b><span>booking clicks, all time</span><small>since ' . h(nice_day($first, $tz)) . '</small></div>'
    . '<div class="tile"><b>' . ($sinceTap ? $contact7 : '&ndash;') . '</b><span>calls and messages, last 7 days</span><small>'
    . ($sinceTap ? 'phone ' . (isset($tap7['call']) ? $tap7['call'] : 0) . ', WhatsApp ' . (isset($tap7['whatsapp']) ? $tap7['whatsapp'] : 0) . ', Viber ' . (isset($tap7['viber']) ? $tap7['viber'] : 0)
        : 'nothing recorded yet') . '</small></div>'
    . '</div>';
if ($new30) {
    $out .= '<p class="note">* Of the ' . $new30 . ' clicks recorded since ' . h(nice_day($sinceNew, $tz)) . '. A repeat is a second booking click from the same page view.</p>';
}

// ---- week by week
$out .= '<h2>Week by week</h2><div class="scroll"><table class="wide"><tr><th>Week from</th><th>Booking</th>';
foreach (array('paid', 'google', 'social', 'link', 'other') as $c) {
    $out .= '<th>' . h($CH[$c][0]) . '</th>';
}
$out .= '<th class="g">Calls</th><th>WhatsApp</th><th>Viber</th></tr>';
$wk = week_of($today, $tz);
$firstWk = week_of($first, $tz);
for ($i = 0; $i < 26 && $wk >= $firstWk; $i++) {
    $row = isset($weeks[$wk]) ? $weeks[$wk] : array();
    $end = (new DateTime($wk, $tz))->modify('+6 days')->format('Y-m-d');
    $out .= '<tr><td>' . h(nice_day($wk, $tz)) . ($wk === week_of($today, $tz) ? ' <span style="color:var(--soft)">(so far)</span>' : '') . '</td>'
        . '<td class="t">' . (isset($row['all']) ? $row['all'] : 0) . '</td>';
    foreach (array('paid', 'google', 'social', 'link', 'other') as $c) {
        $n = isset($row[$c]) ? $row[$c] : 0;
        $out .= '<td' . ($n ? '' : ' class="o"') . '>' . $n . '</td>';
    }
    foreach ($CONTACT as $j => $c) {
        $known = $sinceTap && $end >= $sinceTap;
        $n = isset($row[$c]) ? $row[$c] : 0;
        $out .= '<td class="' . ($j === 0 ? 'g ' : '') . ($n ? '' : 'o') . '">' . ($known ? $n : '&ndash;') . '</td>';
    }
    $out .= '</tr>';
    $wk = (new DateTime($wk, $tz))->modify('-7 days')->format('Y-m-d');
}
$out .= '</table></div><p class="note"><b>Paid</b> Google Ads. <b>Google</b> free search, Maps and the Business Profile. <b>Social</b> Facebook and Instagram. '
    . '<b>Link</b> the booking link opened straight from a post, profile, message or QR code, without visiting the site. '
    . '<b>Other</b> typed address, ChatGPT, Bing, other sites, unknown, and clicks before 22 Nov.';
foreach ($marks as $d => $m) {
    $out .= '<br>' . h(nice_day($d, $tz)) . ': ' . h($m) . '.';
}
$out .= '</p>';

// ---- channels
$chanRows = array();
foreach (array('paid', 'google', 'social', 'link', 'other', 'old') as $c) {
    if (isset($chan[$c])) {
        $chanRows[$CH[$c][1]] = $chan[$c];
    }
}
arsort($chanRows);
$out .= '<h2>What brought the visitor, last 30 days</h2>' . bars('Channel', $chanRows);
$out .= '<details><summary>Every source, as recorded</summary>' . bars('Source', $source, 'source_label') . '</details>';

// ---- contact taps
$out .= '<h2>Calls, messages and other taps</h2>';
if (!$sinceTap) {
    $out .= '<p class="note">Nothing recorded yet. Taps on the phone number, WhatsApp, Viber, the map and the review links are counted from the moment this version went live.</p>';
} else {
    $out .= '<table><tr><th>Tapped</th><th class="n">7 days</th><th class="n">30 days</th><th class="n">All time</th></tr>';
    foreach ($TAP as $k => $name) {
        $out .= '<tr><td>' . h($name) . '</td><td class="n">' . (isset($tap7[$k]) ? $tap7[$k] : 0) . '</td><td class="n">' . (isset($tap30[$k]) ? $tap30[$k] : 0)
            . '</td><td class="n">' . (isset($tapAll[$k]) ? $tapAll[$k] : 0) . '</td></tr>';
    }
    $out .= '</table><p class="note">Counted since ' . h(nice_day($sinceTap, $tz)) . '. A tap on the phone number is not a finished call, and a tap on a computer cannot dial at all.</p>';
    if ($tapFrom) {
        $out .= '<details><summary>Calls and messages: which page and which part of it</summary>' . bars('Page', $tapFrom, 'page_label') . bars('Part of the page', $tapBtn, 'button_label') . '</details>';
    }
}

// ---- which button
$out .= '<h2>Which booking button, last 30 days</h2>';
if ($button) {
    $out .= bars('Button', $button, 'button_label') . '<p class="note">Recorded since ' . h(nice_day($sinceNew, $tz)) . '.</p>';
} else {
    $out .= '<p class="note">Nothing recorded yet. Each new click now says which button it was: header, phone menu, bottom bar, top of the page, a section, the footer.</p>';
}

// ---- pages
$out .= '<h2>Page the button was on, last 30 days</h2>' . bars('Page', $from, 'page_label');

// ---- when
$wdRows = array();
$names = array(1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');
foreach ($names as $i => $n) {
    $wdRows[$n] = isset($wday[$i]) ? $wday[$i] : 0;
}
$ptRows = array();
foreach ($PARTS as $i => $n) {
    $ptRows[$n] = isset($part[$i]) ? $part[$i] : 0;
}
$out .= '<h2>When people act, all time</h2><div class="two"><div>' . bars('Day', $wdRows) . '</div><div>' . bars('Time in Silistra', $ptRows) . '</div></div>'
    . '<p class="note">Booking clicks plus calls and messages together.</p>';

// ---- device and language
$langRows = array();
foreach ($lang as $k => $n) {
    $langRows[$k === 'bg' ? 'Bulgarian' : ($k === 'en' ? 'English' : ($k === '-' ? 'Not stated' : strtoupper($k)))] = $n;
}
$out .= '<h2>Device and browser language, last 30 days</h2><div class="two"><div>' . bars('Device', $device) . '</div><div>'
    . ($langRows ? bars('Language', $langRows) : '<p class="note" style="margin-top:14px">Language is recorded for new clicks. A phone set to Bulgarian is almost certainly local; English often means a visitor from abroad.</p>')
    . '</div></div>';

// ---- day by day
$out .= '<h2>Day by day</h2><table><tr><th>Day</th><th></th><th class="n">Booking</th><th class="n">Calls, msgs</th></tr>';
$maxDay = $days ? max($days) : 0;
for ($i = 0; $i < 30; $i++) {
    $d = (new DateTime('-' . $i . ' days', $tz))->format('Y-m-d');
    if ($d < $first) {
        break;
    }
    $n = isset($days[$d]) ? $days[$d] : 0;
    $c = isset($tapDays[$d]) ? $tapDays[$d] : 0;
    $out .= '<tr><td>' . h(nice_day($d, $tz)) . (isset($marks[$d]) ? '<br><span style="font-size:13px;color:var(--soft)">' . h($marks[$d]) . '</span>' : '') . '</td>'
        . '<td class="b"><i' . ($n ? '' : ' class="z"') . ' style="width:' . ($maxDay ? round(100 * $n / $maxDay) : 0) . '%"></i></td>'
        . '<td class="n">' . $n . '</td><td class="n">' . ($sinceTap && $d >= $sinceTap ? $c : '&ndash;') . '</td></tr>';
}
$out .= '</table>';

// ---- latest
$all = array_merge($clicks, $taps);
usort($all, function ($a, $b) {
    if ($a['d'] !== $b['d']) {
        return $a['d'] < $b['d'] ? 1 : -1;
    }
    if ($a['h'] !== $b['h']) {
        return $a['h'] < $b['h'] ? 1 : -1;
    }
    return $a['seq'] < $b['seq'] ? 1 : -1;
});
$out .= '<h2>Latest 60, one line each</h2><div class="scroll"><table class="log"><tr><th>When</th><th>What</th><th>Page</th><th>Part of page</th><th>Came from</th><th>Device</th><th>Note</th></tr>';
foreach (array_slice($all, 0, 60) as $r) {
    $what = $r['what'] === 'book' ? 'Booking click' : $TAP[$r['what']];
    $note = array();
    if ($r['v'] === 'doubt') {
        $note[] = '<em>left out: no tap</em>';
    }
    if ($r['v'] === 'own') {
        $note[] = '<em>left out: own device</em>';
    }
    if ($r['rep']) {
        $note[] = 'repeat';
    }
    $pg = $r['from'] === 'direct' ? 'none' : ($r['from'] === '/' ? 'Homepage' : $r['from']);
    $out .= '<tr' . ($r['v'] === 'ok' ? '' : ' class="out"') . '><td>' . h((new DateTime($r['d'], $tz))->format('j M')) . ', ' . sprintf('%02d', $r['h']) . 'h</td><td>' . h($what) . '</td>'
        . '<td class="w">' . h($pg) . '</td><td class="x">' . h($r['btn']) . '</td><td>' . h($r['src'] === 'none' && $r['from'] !== '' && $r['from'][0] === '/' ? 'no source' : source_short($r['src'])) . '</td>'
        . '<td class="x">' . h($r['dev'] . ($r['lang'] !== '' && $r['lang'] !== '-' ? ', ' . $r['lang'] : '')) . '</td><td>' . implode(', ', $note) . '</td></tr>';
}
$out .= '</table></div><p class="note">Hours are Silistra time. With numbers this small, this list tells more than any total above it.</p>';

// ---- left out
$out .= '<h2>Left out of every number above</h2><table>'
    . '<tr><td>Named crawlers, link previews (Facebook, Viber, WhatsApp) and monitors</td><td class="n">' . ($left['bot'] + $tapLeft['bot']) . '</td></tr>'
    . '<tr><td>Booking link followed from a page of the site with no tap seen. A person\'s tap always passes through the page\'s script; a program reading the page does not.</td><td class="n">' . $left['doubt'] . '</td></tr>'
    . '<tr><td>The salon\'s own devices</td><td class="n">' . ($left['own'] + $tapLeft['own']) . '</td></tr></table>';

// ---- own device
$out .= '<h2>This device</h2><p id="own-state">Checking&hellip;</p><button type="button" class="q" id="own-btn" hidden></button>'
    . '<p class="note">Your own test clicks should not look like clients. Switch it off once on every phone and computer you use for the site. '
    . 'For Iliyana\'s phone: open <code>ba-in.com/#own-device</code> on it once. To undo: <code>ba-in.com/#own-device-off</code>.</p>';

// ---- summary to copy
$sum = array();
$sum[] = 'BA-IN booking counter, ' . $nowDt->format('j M Y H:i') . ' Silistra time';
$sum[] = 'Counting since ' . $first . ($sinceSrc ? '; source since ' . $sinceSrc : '') . ($newFrom ? '; buttons, calls and messages since ' . $newFrom : '');
$sum[] = 'Booking clicks: last 7 days ' . $last7 . ' (previous 7: ' . $prev7 . '), last 30 days ' . $last30 . ', all time ' . $total;
if ($new30) {
    $sum[] = 'Repeat clicks: ' . $rep30 . ' of ' . $new30 . ' recorded since ' . $sinceNew;
}
$line = array();
foreach (array('paid', 'google', 'social', 'link', 'other', 'old') as $c) {
    if (isset($chan[$c])) {
        $line[] = $CH[$c][0] . ' ' . $chan[$c];
    }
}
$sum[] = 'Channels, 30 days: ' . ($line ? implode(', ', $line) : 'none');
$line = array();
foreach ($source as $k => $n) {
    $line[] = $k . ' ' . $n;
}
$sum[] = 'Sources, 30 days: ' . ($line ? implode(', ', $line) : 'none');
$line = array();
foreach (array_slice($from, 0, 15, true) as $k => $n) {
    $line[] = $k . ' ' . $n;
}
$sum[] = 'Pages, 30 days: ' . ($line ? implode(', ', $line) : 'none');
$line = array();
foreach ($button as $k => $n) {
    $line[] = ($k === '' ? 'none' : $k) . ' ' . $n;
}
$sum[] = 'Buttons, 30 days: ' . ($line ? implode(', ', $line) : 'not recorded yet');
$line = array();
foreach ($device as $k => $n) {
    $line[] = $k . ' ' . $n;
}
$sum[] = 'Devices, 30 days: ' . implode(', ', $line);
$line = array();
foreach ($lang as $k => $n) {
    $line[] = $k . ' ' . $n;
}
$sum[] = 'Languages, 30 days: ' . ($line ? implode(', ', $line) : 'not recorded yet');
$line = array();
foreach ($TAP as $k => $name) {
    $line[] = $k . ' ' . (isset($tap7[$k]) ? $tap7[$k] : 0) . '/' . (isset($tap30[$k]) ? $tap30[$k] : 0);
}
$sum[] = 'Taps, 7 days/30 days: ' . ($sinceTap ? implode(', ', $line) : 'not recorded yet');
$sum[] = 'Weeks (booking | paid, google, social, link, other | calls, whatsapp, viber):';
foreach (array_slice($weeks, 0, 12, true) as $w => $row) {
    $g = function ($k) use ($row) {
        return isset($row[$k]) ? $row[$k] : 0;
    };
    $sum[] = '  ' . $w . ': ' . $g('all') . ' | ' . $g('paid') . ', ' . $g('google') . ', ' . $g('social') . ', ' . $g('link') . ', ' . $g('other')
        . ' | ' . $g('call') . ', ' . $g('whatsapp') . ', ' . $g('viber');
}
$line = array();
for ($i = 13; $i >= 0; $i--) {
    $d = (new DateTime('-' . $i . ' days', $tz))->format('Y-m-d');
    if ($d >= $first) {
        $line[] = substr($d, 5) . ' ' . (isset($days[$d]) ? $days[$d] : 0);
    }
}
$sum[] = 'Days: ' . implode(', ', $line);
$sum[] = 'Left out: crawlers ' . ($left['bot'] + $tapLeft['bot']) . ', no tap seen ' . $left['doubt'] . ', own devices ' . ($left['own'] + $tapLeft['own']);

$out .= '<h2>Copy the numbers</h2><p class="note" style="margin:0 0 10px">One block with everything above, to paste into a chat or a note.</p>'
    . '<textarea id="sum" readonly>' . h(implode("\n", $sum)) . '</textarea><div><button type="button" class="q" id="sum-btn">Copy</button></div>';

$out .= '<script>(function(){var s=document.getElementById("own-state"),b=document.getElementById("own-btn");'
    . 'function get(){try{return localStorage.getItem("ba_own")==="1"}catch(e){return null}}'
    . 'function draw(){var v=get();if(v===null){s.textContent="This browser blocks site storage, so it cannot be marked. Its clicks are counted.";return}'
    . 's.textContent=v?"Clicks from this browser are not counted.":"Clicks from this browser are counted like a client\'s.";b.textContent=v?"Count this device again":"Stop counting this device";b.hidden=false}'
    . 'b.addEventListener("click",function(){try{if(get())localStorage.removeItem("ba_own");else localStorage.setItem("ba_own","1")}catch(e){}draw()});draw();'
    . 'var c=document.getElementById("sum-btn"),t=document.getElementById("sum");c.addEventListener("click",function(){t.select();var ok=false;'
    . 'try{if(navigator.clipboard){navigator.clipboard.writeText(t.value);ok=true}else{ok=document.execCommand("copy")}}catch(e){}c.textContent=ok?"Copied":"Select and copy by hand"})})();</script>';

page($out);
