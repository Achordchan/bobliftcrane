<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * A time-limited first slide for the home page hero (a trade show film, say): while it is live it leads the carousel,
 * the saved slides named in "keep" follow in that order, and the others step aside. After its last day the hero goes
 * back to the saved slides by itself, so nobody has to remember to undo it.
 *
 * It is home.hero.event in each language's theme options, written as the boblift_home_hero_event field on wp/v2/pages
 * (context edit, manage_options) for the language of the page sent, since the WordPress.com connector reaches only the
 * core routes. Send it on its own with the page id: the page itself is saved unchanged.
 *
 * Read: {"event": {...}, "live": true}. Write {"event": null} to remove it, or
 * {"event": {"tab": "bauma 2026", "tab_short": "", "title": "...", "text": "...", "button_label": "Watch the recap",
 *            "link": "/bauma-china-2026-bob-lift-cranes.html#bauma-recap",
 *            "video_src": "https://videos.files.wordpress.com/.../film.mp4", "poster": 24334, "poster_alt": "...",
 *            "starts_on": "", "ends_on": "2026-12-31", "keep": [1, 0], "tabs_short": ["Truck", "Marine"]}}
 * It needs "title" and at least one of "link" and "video_src". "poster" is a media library id or an image URL. "keep" lists the indexes of the saved slides to show after it (empty:
 * all of them). "tabs_short" gives the kept slides shorter tab words for phones, in the order of "keep", so three tabs
 * stay on one line each; "tab_short" does the same for the event's own tab. Dates are Y-m-d in China time, both optional.
 *
 * With a "link" (the event's story, where its film plays), the slide is only a picture: its play button and its main
 * button both lead there, and the home page loads no film at all. A path without a language prefix gets the page's own.
 * Without one, the image's play button and the main button play "video_src" in place of the image (never on its own:
 * the film loads only when asked for).
 */

function boblift_home_hero_event_text_keys(): array
{
    return ['tab', 'tab_short', 'title', 'text', 'button_label', 'link', 'video_src', 'poster_alt', 'starts_on', 'ends_on'];
}

/** The event to show now, or null: it needs its title, its story or its film, and today inside its dates. */
function boblift_home_hero_live_event(array $hero): ?array
{
    $event = is_array($hero['event'] ?? null) ? $hero['event'] : [];
    $clean = [];
    foreach (boblift_home_hero_event_text_keys() as $key) {
        $clean[$key] = trim((string) ($event[$key] ?? ''));
    }
    if ($clean['title'] === '' || ($clean['link'] === '' && $clean['video_src'] === '') || !boblift_notice_live($clean['starts_on'], $clean['ends_on'])) {
        return null;
    }
    $clean['poster'] = $event['poster'] ?? '';
    $clean['keep'] = array_values(array_map('intval', is_array($event['keep'] ?? null) ? $event['keep'] : []));
    $clean['tabs_short'] = array_values(array_map(static fn($value): string => trim((string) $value), is_array($event['tabs_short'] ?? null) ? $event['tabs_short'] : []));
    return $clean;
}

/**
 * The slides the hero shows now: the saved ones, or, while an event is live, the event first and then the kept ones.
 * An event slide carries "image" (the poster) and "link" (its story) or "video" (the film); tab_short is set where phones
 * get shorter words.
 */
function boblift_home_hero_slides_with_event(array $slides, array $hero): array
{
    $event = boblift_home_hero_live_event($hero);
    if ($event === null) {
        return $slides;
    }
    $kept = [];
    foreach ($event['keep'] === [] ? array_keys($slides) : $event['keep'] as $position => $index) {
        if (!isset($slides[$index])) {
            continue;
        }
        $slide = $slides[$index];
        if (($event['tabs_short'][$position] ?? '') !== '') {
            $slide['tab_short'] = $event['tabs_short'][$position];
        }
        $kept[] = $slide;
    }
    $poster = $event['poster'];
    $image = is_numeric($poster) && (int) $poster > 0 ? ['id' => (int) $poster] : (is_string($poster) ? trim($poster) : '');
    $first = [
        'tab' => $event['tab'] !== '' ? $event['tab'] : $event['title'],
        'tab_short' => $event['tab_short'],
        'title' => $event['title'],
        'text' => $event['text'],
        'primary_label' => $event['button_label'],
        'image' => $image,
        'image_alt' => $event['poster_alt'],
        'link' => $event['link'] !== '' ? boblift_url($event['link']) : '',
        'video' => $event['link'] !== '' ? '' : $event['video_src'],
    ];
    return array_merge([$first], $kept);
}

function boblift_home_hero_event_clean(mixed $event): array|WP_Error
{
    $allowed = array_merge(boblift_home_hero_event_text_keys(), ['poster', 'keep', 'tabs_short']);
    if (!is_array($event) || array_diff(array_keys($event), $allowed) !== []) {
        return new WP_Error('boblift_home_hero_event_invalid', 'Send "event" with only these keys: ' . implode(', ', $allowed) . ', or null.', ['status' => 400]);
    }
    $clean = [];
    foreach (boblift_home_hero_event_text_keys() as $key) {
        $raw = (string) ($event[$key] ?? '');
        if ($key === 'link' && trim($raw) !== '' && !preg_match('#^(https?://|/)#i', trim($raw))) {
            return new WP_Error('boblift_home_hero_event_invalid', '"link" is a full https:// address or a path starting with /.', ['status' => 400]);
        }
        $value = trim(in_array($key, ['video_src', 'link'], true) ? esc_url_raw(trim($raw)) : sanitize_text_field($raw));
        if (in_array($key, ['starts_on', 'ends_on'], true) && $value !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if (!$date || $date->format('Y-m-d') !== $value) {
                return new WP_Error('boblift_home_hero_event_invalid', sprintf('"%s" is a date written Y-m-d, or empty.', $key), ['status' => 400]);
            }
        }
        $clean[$key] = $value;
    }
    if ($clean['title'] === '' || ($clean['link'] === '' && $clean['video_src'] === '')) {
        return new WP_Error('boblift_home_hero_event_invalid', '"title" and "link" or "video_src" are needed; send "event": null to remove the slide.', ['status' => 400]);
    }
    $poster = $event['poster'] ?? '';
    $clean['poster'] = is_numeric($poster) ? max(0, (int) $poster) : esc_url_raw(trim((string) $poster));
    foreach (['keep', 'tabs_short'] as $key) {
        if (isset($event[$key]) && !is_array($event[$key])) {
            return new WP_Error('boblift_home_hero_event_invalid', sprintf('"%s" is a list.', $key), ['status' => 400]);
        }
    }
    $clean['keep'] = array_values(array_map(static fn($index): int => max(0, (int) $index), $event['keep'] ?? []));
    $clean['tabs_short'] = array_values(array_map(static fn($value): string => trim(sanitize_text_field((string) $value)), $event['tabs_short'] ?? []));
    return $clean;
}

function boblift_home_hero_event_save(string $language, ?array $event): true|WP_Error
{
    global $wpdb;
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $stored = boblift_filter_bins_stored($language);
        $options = $stored['options'];
        $options['home'] = is_array($options['home'] ?? null) ? $options['home'] : [];
        $options['home']['hero'] = is_array($options['home']['hero'] ?? null) ? $options['home']['hero'] : [];
        if ($event === null) {
            unset($options['home']['hero']['event']);
        } else {
            $options['home']['hero']['event'] = $event;
        }
        if ($options === $stored['options']) {
            return true;
        }
        if ($stored['raw'] === null) {
            $done = add_option($stored['name'], $options, '', false);
        } else {
            $done = (bool) $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s", maybe_serialize($options), $stored['name'], $stored['raw']));
        }
        wp_cache_delete($stored['name'], 'options');
        wp_cache_delete('alloptions', 'options');
        if ($done) {
            return true;
        }
    }
    return new WP_Error('boblift_home_hero_event_busy', 'The settings kept changing while saving; try again.', ['status' => 409]);
}

function boblift_home_hero_event_register_page_field(): void
{
    register_rest_field('page', 'boblift_home_hero_event', [
        'get_callback' => static function (array $post) {
            $page = get_post((int) $post['id']);
            if (!$page instanceof WP_Post || !current_user_can('manage_options')) {
                return null;
            }
            $hero = boblift_filter_bins_stored(boblift_filter_bins_page_language($page))['options']['home']['hero'] ?? [];
            $hero = is_array($hero) ? $hero : [];
            return ['event' => is_array($hero['event'] ?? null) ? $hero['event'] : null, 'live' => boblift_home_hero_live_event($hero) !== null];
        },
        'update_callback' => static function ($value, WP_Post $post) {
            if (!current_user_can('manage_options')) {
                return new WP_Error('boblift_home_hero_event_forbidden', 'Changing the home hero needs manage_options.', ['status' => 403]);
            }
            if (!is_array($value) || !array_key_exists('event', $value)) {
                return new WP_Error('boblift_home_hero_event_invalid', 'Send {"event": {...} | null}.', ['status' => 400]);
            }
            $event = $value['event'];
            if ($event !== null) {
                $event = boblift_home_hero_event_clean($event);
                if (is_wp_error($event)) {
                    return $event;
                }
            }
            $saved = boblift_home_hero_event_save(boblift_filter_bins_page_language($post), $event);
            return is_wp_error($saved) ? $saved : true;
        },
        'schema' => [
            'description' => 'Time-limited first slide of the home hero for this page\'s language. Write {"event": {...} | null}.',
            'type' => ['object', 'null'],
            'context' => ['edit'],
        ],
    ]);
}
add_action('rest_api_init', 'boblift_home_hero_event_register_page_field');
