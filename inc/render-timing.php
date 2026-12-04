<?php
/**
 * Temporary render profiler (2026-12-04): finds which parts of a product page are slow to build on a cache miss.
 *
 * Only a request carrying ?boblift_timing=1 records anything. It ends the page with an HTML comment listing each
 * marked step (milliseconds since the request started, milliseconds since the previous mark, database queries run so
 * far) and totals for the content filter and the product builder. Such a request is never stored by Batcache or the
 * edge cache. Everyone else gets the page unchanged. Remove this file once the slow parts are fixed.
 */

function boblift_timing_enabled(): bool
{
    static $enabled = null;
    if ($enabled === null) {
        $enabled = isset($_GET['boblift_timing']) && $_GET['boblift_timing'] === '1';
    }
    return $enabled;
}

function boblift_timing(string $label): void
{
    if (!boblift_timing_enabled()) {
        return;
    }
    $GLOBALS['boblift_timing_marks'][] = [$label, microtime(true), function_exists('get_num_queries') ? get_num_queries() : 0];
}

/** Adds the time since $started to the running total of $name. */
function boblift_timing_add(string $name, float $started): void
{
    if (!boblift_timing_enabled()) {
        return;
    }
    $GLOBALS['boblift_timing_totals'][$name]['ms'] = ($GLOBALS['boblift_timing_totals'][$name]['ms'] ?? 0) + (microtime(true) - $started) * 1000;
    $GLOBALS['boblift_timing_totals'][$name]['n'] = ($GLOBALS['boblift_timing_totals'][$name]['n'] ?? 0) + 1;
}

/** The configuration a series page is building right now, for labels. */
function boblift_timing_scope(): string
{
    $capturing = (string) ($GLOBALS['boblift_series_render']['capturing'] ?? '');
    return $capturing !== '' ? $capturing : 'page';
}

if (boblift_timing_enabled()) {
    boblift_timing('theme_loaded');
    add_action('init', static fn() => boblift_timing('init_start'), 0);
    add_action('wp_loaded', static fn() => boblift_timing('wp_loaded'), PHP_INT_MAX);
    add_action('template_redirect', static function (): void {
        boblift_timing('template_redirect');
        if (function_exists('batcache_cancel')) {
            batcache_cancel();
        }
        if (!headers_sent()) {
            nocache_headers();
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private');
        }
    }, 0);
    add_action('get_header', static fn() => boblift_timing('get_header'), 0);
    add_action('wp_head', static fn() => boblift_timing('wp_head_start'), 0);
    add_action('wp_head', static fn() => boblift_timing('wp_head_end'), PHP_INT_MAX);
    add_action('wp_body_open', static fn() => boblift_timing('body_open'), 0);
    add_action('get_footer', static fn() => boblift_timing('get_footer'), 0);
    add_action('wp_footer', static fn() => boblift_timing('wp_footer_start'), 0);
    add_action('wp_footer', static fn() => boblift_timing('wp_footer_end'), PHP_INT_MAX);

    // the_content can run inside itself (a block rendering post content), so only the outermost run is counted.
    add_filter('the_content', static function ($content) {
        $GLOBALS['boblift_timing_content_stack'][] = microtime(true);
        return $content;
    }, PHP_INT_MIN);
    add_filter('the_content', static function ($content) {
        $started = is_array($GLOBALS['boblift_timing_content_stack'] ?? null) ? array_pop($GLOBALS['boblift_timing_content_stack']) : null;
        if ($started !== null && empty($GLOBALS['boblift_timing_content_stack'])) {
            boblift_timing_add('the_content', $started);
        }
        return $content;
    }, PHP_INT_MAX);

    add_action('shutdown', static function (): void {
        if (empty($GLOBALS['boblift_timing_marks']) || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }
        $start = (float) ($_SERVER['REQUEST_TIME_FLOAT'] ?? $GLOBALS['boblift_timing_marks'][0][1]);
        $previous = $start;
        $lines = [];
        foreach ($GLOBALS['boblift_timing_marks'] as [$label, $time, $queries]) {
            $lines[] = sprintf('%-34s %7.1f %7.1f q=%d', preg_replace('/[^a-z0-9_:.+-]/i', '', $label), ($time - $start) * 1000, ($time - $previous) * 1000, $queries);
            $previous = $time;
        }
        $lines[] = sprintf('%-34s %7.1f %7.1f q=%d', 'shutdown', (microtime(true) - $start) * 1000, (microtime(true) - $previous) * 1000, function_exists('get_num_queries') ? get_num_queries() : 0);
        foreach ((array) ($GLOBALS['boblift_timing_totals'] ?? []) as $name => $total) {
            $lines[] = sprintf('total %-28s %7.1f ms n=%d', preg_replace('/[^a-z0-9_:.+-]/i', '', (string) $name), $total['ms'], $total['n']);
        }
        echo "\n<!-- boblift-timing\n" . implode("\n", $lines) . "\n-->";
    }, 0);
}
