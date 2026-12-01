<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * The "Updated" date readers and search engines see.
 *
 * WordPress moves a post's modified time on every save: an internal link added to an old article, one corrected
 * sentence, a re-saved translation. Google asks sites not to change a page's date unless its content has changed
 * substantially (developers.google.com/search/docs/fundamentals/gen-ai-attribution-factuality, "Keep important
 * information accurate and up to date"), so the visible "Updated" line and Article dateModified no longer follow
 * that time.
 *
 * _boblift_substantive_update (Y-m-d, on wp/v2/posts, cases and feedback as meta) is set by hand when an article is
 * really rewritten or extended: new sections, new data, a new table or drawing. Small fixes leave it alone.
 * Until it is set (or when it is not after the publish date), the page shows only its publish date and dateModified
 * equals datePublished. Each language's translation is its own post; one without its own date uses the English
 * post's, so an upgraded English article and its translations show the same day.
 *
 * The XML sitemap's lastmod still follows the modified time: Google counts link changes as significant there
 * (developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap).
 */
const BOBLIFT_SUBSTANTIVE_UPDATE_META = '_boblift_substantive_update';

function boblift_register_substantive_update_meta(): void
{
    foreach (['post', 'case', 'feedback'] as $post_type) {
        register_post_meta($post_type, BOBLIFT_SUBSTANTIVE_UPDATE_META, [
            'type' => 'string',
            'single' => true,
            'default' => '',
            'show_in_rest' => true,
            'sanitize_callback' => 'boblift_sanitize_substantive_update',
            'auth_callback' => static fn($allowed, $meta_key, $post_id): bool => current_user_can('edit_post', (int) $post_id),
        ]);
        // Core REST only carries registered meta for types that support custom fields. case-rest.php and
        // feedback-record.php already add it; stated here too so this field does not depend on those modules.
        add_post_type_support($post_type, 'custom-fields');
    }
}
add_action('init', 'boblift_register_substantive_update_meta');

/** A valid Y-m-d date, or '' (clears it). */
function boblift_sanitize_substantive_update($value): string
{
    $value = is_scalar($value) ? trim((string) $value) : '';
    // Shape first: createFromFormat() throws on a null byte instead of returning false.
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
        return '';
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : '';
}

/**
 * The post's substantive update date as Y-m-d, or '' when it has none later than its publish date.
 * Falls back to the English post's date for a translation that has none of its own.
 */
function boblift_substantive_update_date($post = null): string
{
    $post = get_post($post);
    if (!$post instanceof WP_Post) {
        return '';
    }
    $date = boblift_sanitize_substantive_update(get_post_meta($post->ID, BOBLIFT_SUBSTANTIVE_UPDATE_META, true));
    if ($date === '' && function_exists('pll_get_post')) {
        $english = (int) pll_get_post($post->ID, 'en');
        if ($english && $english !== $post->ID) {
            $date = boblift_sanitize_substantive_update(get_post_meta($english, BOBLIFT_SUBSTANTIVE_UPDATE_META, true));
        }
    }
    return $date !== '' && $date > get_the_date('Y-m-d', $post) ? $date : '';
}

/**
 * Article dateModified: the substantive update date at the post's publish time of day in the site's time zone,
 * or datePublished when there is none. Same ISO 8601 shape as get_post_time('c', true).
 */
function boblift_schema_date_modified($post = null): string
{
    $post = get_post($post);
    if (!$post instanceof WP_Post) {
        return '';
    }
    $published = (string) get_post_time('c', true, $post);
    $date = boblift_substantive_update_date($post);
    if ($date === '') {
        return $published;
    }
    $local = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date . ' ' . get_post_time('H:i:s', false, $post), wp_timezone());
    return $local ? $local->setTimezone(new DateTimeZone('UTC'))->format('c') : $published;
}

/** Jetpack's article:modified_time follows the same date as dateModified, not the last save. */
function boblift_substantive_update_og_tags(array $tags): array
{
    if (isset($tags['article:modified_time']) && is_singular(['post', 'case', 'feedback'])) {
        $tags['article:modified_time'] = boblift_schema_date_modified(get_queried_object_id());
    }
    return $tags;
}
add_filter('jetpack_open_graph_tags', 'boblift_substantive_update_og_tags', 30);
