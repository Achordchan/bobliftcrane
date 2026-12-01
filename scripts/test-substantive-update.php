<?php
// Checks the "Updated" date rules in inc/substantive-update.php without WordPress: php scripts/test-substantive-update.php
define('ABSPATH', __DIR__);
class WP_Post { public $ID; public $date; public $time; public function __construct($id, $date, $time = '09:30:00') { $this->ID = $id; $this->date = $date; $this->time = $time; } }
$GLOBALS['posts'] = [];
$GLOBALS['meta'] = [];
$GLOBALS['english'] = [];
function get_post($p) { return $p instanceof WP_Post ? $p : ($GLOBALS['posts'][(int) $p] ?? null); }
function get_post_meta($id, $key, $single) { return $GLOBALS['meta'][$id] ?? ''; }
function pll_get_post($id, $lang) { return $GLOBALS['english'][$id] ?? $id; }
function get_the_date($format, $post) { return $post->date; }
function wp_timezone() { return new DateTimeZone('Asia/Shanghai'); }
function get_post_time($format, $gmt, $post) {
    $local = new DateTimeImmutable($post->date . ' ' . $post->time, wp_timezone());
    if ($format === 'H:i:s') return $local->format('H:i:s');
    return $local->setTimezone(new DateTimeZone('UTC'))->format('c');
}
function add_action(...$a) {}
$GLOBALS['supports'] = [];
function register_post_meta($type, $key, $args) { $GLOBALS['registered'][$type][$key] = $args; }
function add_post_type_support($type, $feature) { $GLOBALS['supports'][$type][] = $feature; }
function add_filter(...$a) {}
require __DIR__ . '/../inc/substantive-update.php';

$fail = 0;
$check = static function (string $label, $got, $want) use (&$fail): void {
    if ($got !== $want) { $fail++; fwrite(STDERR, "FAIL $label: got " . var_export($got, true) . ", want " . var_export($want, true) . "\n"); }
};
$GLOBALS['posts'] = [1 => new WP_Post(1, '2026-10-27'), 2 => new WP_Post(2, '2026-10-27'), 3 => new WP_Post(3, '2026-10-28'), 4 => new WP_Post(4, '2026-11-02')];
$GLOBALS['english'] = [3 => 1];

// No hand-set date: nothing shown, dateModified = datePublished.
$check('none', boblift_substantive_update_date(2), '');
$check('none schema', boblift_schema_date_modified(2), '2026-10-27T01:30:00+00:00');
// Hand-set date after publishing shows; dateModified uses it at the publish time of day.
$GLOBALS['meta'][1] = '2026-12-01';
$check('set', boblift_substantive_update_date(1), '2026-12-01');
$check('set schema', boblift_schema_date_modified(1), '2026-12-01T01:30:00+00:00');
// A translation without its own date uses the English post's.
$check('translation', boblift_substantive_update_date(3), '2026-12-01');
// Same day as or before publishing, or not a date: ignored.
$GLOBALS['meta'][4] = '2026-11-02';
$check('same day', boblift_substantive_update_date(4), '');
$GLOBALS['meta'][4] = '2026-13-40';
$check('bad date', boblift_substantive_update_date(4), '');
$check('sanitize', boblift_sanitize_substantive_update(' 2026-12-01 '), '2026-12-01');
$check('sanitize bad', boblift_sanitize_substantive_update('12/01/2026'), '');
$check('null byte', boblift_sanitize_substantive_update("2026-12\0-01"), '');
$check('array', boblift_sanitize_substantive_update(['2026-12-01']), '');

// Registration: each type gets the meta over REST and custom-fields support, which core REST needs to carry it.
boblift_register_substantive_update_meta();
foreach (['post', 'case', 'feedback'] as $type) {
    $check("$type registered", ($GLOBALS['registered'][$type][BOBLIFT_SUBSTANTIVE_UPDATE_META]['show_in_rest'] ?? false), true);
    $check("$type custom-fields", in_array('custom-fields', $GLOBALS['supports'][$type] ?? [], true), true);
}

echo $fail ? "$fail failed\n" : "ok\n";
exit($fail ? 1 : 0);
