<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Site video library: product series videos, load tests, quality control and factory footage.
 *
 * Each source has a local MP4 (assets/videos/library/, git-ignored, built by tools/video-library/build.py)
 * and a YouTube id. A video shows only when its YouTube id is set or its local file exists, so a server
 * without the MP4s renders nothing until the ids are filled in at launch.
 *
 * Series videos (truck/marine + boom + capacity) are shared by every product of that series.
 */
function boblift_video_library(): array
{
    static $videos = null;
    if ($videos !== null) {
        return $videos;
    }
    $series = static function (string $use, string $boom, string $capacity, array $langs, int $duration) : array {
        $key = $use . '-' . $boom . '-' . $capacity;
        $sources = [];
        foreach ($langs as $lang) {
            $sources[$lang] = ['file' => 'videos/library/' . $key . '-' . $lang . '.mp4', 'youtube' => ''];
        }
        return ['key' => $key, 'group' => $use, 'use' => $use, 'boom' => $boom . '-boom', 'capacity' => (float) $capacity, 'sources' => $sources, 'duration' => $duration];
    };
    $clip = static function (string $key, string $group, string $title, array $langs, int $duration, string $text = '') : array {
        $sources = [];
        foreach ($langs as $lang) {
            $sources[$lang] = ['file' => 'videos/library/' . $key . '-' . $lang . '.mp4', 'youtube' => ''];
        }
        return ['key' => $key, 'group' => $group, 'title' => $title, 'text' => $text, 'sources' => $sources, 'duration' => $duration];
    };
    $both = ['en', 'zh'];
    $any = ['any'];
    $videos = [
        // SQ1ZA3+1 is rated 1.6 t, so the 1 t file matches products by that capacity.
        array_replace($series('truck', 'knuckle', '1', $any, 0), ['capacity' => 1.6]),
        $series('truck', 'knuckle', '2', $both, 0),
        $series('truck', 'knuckle', '3.2', $both, 0),
        $series('truck', 'knuckle', '4', $both, 0),
        $series('truck', 'knuckle', '5', $both, 0),
        $series('truck', 'knuckle', '6.3', $both, 0),
        $series('truck', 'knuckle', '8', $both, 0),
        $series('truck', 'knuckle', '10', $both, 0),
        $series('truck', 'knuckle', '12', $both, 0),
        $series('truck', 'knuckle', '20', $both, 0),
        $series('truck', 'knuckle', '25', $any, 0),
        $series('truck', 'knuckle', '34', $any, 0),
        $series('truck', 'telescopic', '3.2', $any, 0),
        $series('truck', 'telescopic', '4', $any, 0),
        $series('truck', 'telescopic', '5', $both, 0),
        $series('truck', 'telescopic', '8', $any, 0),
        $series('truck', 'telescopic', '10', $both, 0),
        $series('truck', 'telescopic', '12', $both, 0),
        $series('marine', 'knuckle', '3.2', $both, 0),
        $series('marine', 'knuckle', '4', $both, 0),
        $series('marine', 'knuckle', '5', $both, 0),
        $series('marine', 'knuckle', '10', $any, 0),
        $series('marine', 'knuckle', '12', $both, 0),
        $series('marine', 'knuckle', '16', ['en'], 0), // The zh cut has English subtitles, so every site plays the en file.
        $series('marine', 'knuckle', '20', $both, 0),
        $series('marine', 'knuckle', '25', $any, 0),
        $series('marine', 'telescopic', '6.3', $any, 0),
        $series('marine', 'telescopic', '12', $both, 0),
        $series('marine', 'telescopic', '20', $both, 0),
        array_replace($clip('test-load-5z', 'test', 'Load test · 5 t knuckle boom crane', $any, 0), ['shows' => ['truck', 'knuckle-boom', 5.0]]),
        array_replace($clip('test-load-10z', 'test', 'Load test · 10 t knuckle boom crane', $any, 0), ['shows' => ['truck', 'knuckle-boom', 10.0]]),
        array_replace($clip('test-load-6.3z', 'test', 'Load test · 6.3 t knuckle boom crane', $any, 0), ['shows' => ['truck', 'knuckle-boom', 6.3]]),
        array_replace($clip('test-basket-6.3z', 'test', 'Basket test · 6.3 t knuckle boom crane', $any, 0), ['shows' => ['truck', 'knuckle-boom', 6.3]]),
        array_replace($clip('test-load-marine-6.3s', 'test', 'Load test on the test rig · 6.3 t telescopic marine crane', $any, 0), ['shows' => ['marine', 'telescopic-boom', 6.3]]),
        array_replace($clip('test-load-marine-2z', 'test', 'Function test · 2 t knuckle boom marine crane', $any, 0), ['shows' => ['marine', 'knuckle-boom', 2.0]]),
        array_replace($clip('test-load-sq8za6', 'test', 'Load test · SQ8ZA6 knuckle boom truck crane', $any, 0), ['shows' => ['truck', 'knuckle-boom', 8.0], 'model' => 'SQ8ZA6']),
        array_replace($clip('test-batch-3.2z', 'test', 'One order: twenty 3.2 t knuckle boom cranes ready to ship', $any, 0), ['shows' => ['truck', 'knuckle-boom', 3.2]]),
        // Model films shot in 2026: they play beside the series video of the same type and capacity, but only on the page of
        // the model they show ('model', compared with the product's _model), so an SQ10ZA5 film never plays on the SQ10ZA6.
        array_replace($clip('truck-knuckle-sq4za3', 'truck', 'SQ4ZA3 knuckle boom crane in operation', $any, 0), ['shows' => ['truck', 'knuckle-boom', 4.0], 'model' => 'SQ4ZA3']),
        array_replace($clip('truck-knuckle-sq3.2za4', 'truck', 'SQ3.2ZA4 knuckle boom crane walk-around', $any, 0), ['shows' => ['truck', 'knuckle-boom', 3.2], 'model' => 'SQ3.2ZA4']),
        array_replace($clip('truck-knuckle-sq10za5', 'truck', 'SQ10ZA5 knuckle boom crane, presented in our factory', $both, 0), ['shows' => ['truck', 'knuckle-boom', 10.0], 'model' => 'SQ10ZA5']),
        array_replace($clip('truck-knuckle-sqz430', 'truck', 'SQZ430 knuckle boom crane walk-around', $any, 0), ['shows' => ['truck', 'knuckle-boom', 20.0], 'model' => 'SQZ430']),
        array_replace($clip('truck-telescopic-sq5sa4', 'truck', 'SQ5SA4 telescopic boom crane in operation', $any, 0), ['shows' => ['truck', 'telescopic-boom', 5.0], 'model' => 'SQ5SA4']),
        array_replace($clip('grab-sq8za4', 'truck', 'SQ8ZA4 knuckle boom crane with grab', $any, 0), ['shows' => ['truck', 'knuckle-boom', 8.0], 'model' => 'SQ8ZA4']),
        array_replace($clip('grab-sq5za4', 'truck', 'SQ5ZA4 knuckle boom crane with grab', $any, 0), ['shows' => ['truck', 'knuckle-boom', 5.0], 'model' => 'SQ5ZA4']),
        array_replace($clip('truck-knuckle-sq5za4', 'truck', 'SQ5ZA4 knuckle boom crane with clamshell bucket, load test', $any, 0), ['shows' => ['truck', 'knuckle-boom', 5.0], 'model' => 'SQ5ZA4']),
        array_replace($clip('truck-knuckle-sq6.3za3', 'truck', 'SQ6.3ZA3 knuckle boom crane walk-around', $any, 0), ['shows' => ['truck', 'knuckle-boom', 6.3], 'model' => 'SQ6.3ZA3']),
        array_replace($clip('truck-knuckle-sqz350', 'truck', 'SQZ350 knuckle boom crane walk-around', $any, 0), ['shows' => ['truck', 'knuckle-boom', 16.0], 'model' => 'SQZ350']),
        array_replace($clip('marine-knuckle-16-display', 'marine', '16 t knuckle boom marine crane on display', $any, 0), ['shows' => ['marine', 'knuckle-boom', 16.0]]),
        // Models without a product page: Video Center only.
        $clip('truck-knuckle-blz90k5', 'truck', 'BLZ90K5 knuckle boom crane, presented in our factory', $both, 0),
        $clip('truck-knuckle-sqz165kz', 'truck', 'SQZ165KZ knuckle boom crane lifting a car', $any, 0),
        $clip('test-explained', 'test', 'How we test a crane before delivery', $both, 0),
        $clip('quality-control', 'test', 'Quality control in the workshop', $both, 0),
        $clip('factory-intro', 'factory', 'Inside the BOB-LIFT factory', $both, 0),
        $clip('service-after-sales', 'service', 'After-sales support', $both, 0),
        $clip('service-before-operation', 'service', 'Checks before operating the crane', $both, 0),
        $clip('service-during-operation', 'service', 'Operating the crane safely', $both, 0),
        $clip('factory-aerial', 'aerial', 'Factory aerial view', $any, 0),
        $clip('factory-hall-door', 'aerial', 'Into the assembly hall', $any, 0),
        $clip('factory-hall-cranes', 'aerial', 'Finished cranes in the hall', $any, 0),
    ];
    // Width, height, duration and the phone cut of the aerial loops come from the encoder's manifest.
    $meta = [];
    $manifest = get_template_directory() . '/inc/video-library.json';
    foreach ((is_readable($manifest) ? (array) json_decode((string) file_get_contents($manifest), true) : []) as $row) {
        if (is_array($row) && isset($row['key'])) {
            $meta[(string) $row['key']] = $row;
        }
    }
    foreach ($videos as &$video) {
        $video['poster'] = 'images/video-posters/' . $video['key'] . '.webp';
        $row = $meta[$video['key']] ?? [];
        $video['width'] = (int) ($row['width'] ?? 1920);
        $video['height'] = (int) ($row['height'] ?? 1080);
        $video['duration'] = (int) ($row['duration'] ?? $video['duration']);
        $video['mobile'] = (string) ($row['mobile'] ?? '');
    }
    unset($video);
    return $videos;
}

// Accepts a YouTube watch/short/embed URL or a bare 11-character id.
function boblift_youtube_id(string $value): string
{
    $value = trim($value);
    if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value)) {
        return $value;
    }
    return preg_match('#(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})#', $value, $m) ? $m[1] : '';
}

function boblift_video_by_key(string $key): ?array
{
    foreach (boblift_video_library() as $video) {
        if ($video['key'] === $key) {
            return boblift_video_resolve($video);
        }
    }
    return null;
}

// Picks the source for the current language (then English, then any) and reports YouTube or local playback.
function boblift_video_resolve(array $video): ?array
{
    $language = function_exists('boblift_current_language_slug') ? (string) boblift_current_language_slug() : 'en';
    $order = array_values(array_unique([$language, 'en', 'any', 'zh']));
    foreach ($order as $lang) {
        $source = $video['sources'][$lang] ?? null;
        if (!is_array($source)) {
            continue;
        }
        $youtube = trim((string) ($source['youtube'] ?? ''));
        if ($youtube !== '') {
            return $video + ['player' => 'youtube', 'youtube' => $youtube, 'src' => '', 'src_mobile' => '', 'label' => boblift_video_title($video)];
        }
        $file = (string) ($source['file'] ?? '');
        if ($file !== '' && is_readable(get_template_directory() . '/assets/' . $file)) {
            $mobile = (string) ($video['mobile'] ?? '');
            $mobile_src = $mobile !== '' && is_readable(get_template_directory() . '/assets/' . $mobile) ? boblift_asset($mobile) : '';
            return $video + ['player' => 'local', 'youtube' => '', 'src' => boblift_asset($file), 'src_mobile' => $mobile_src, 'label' => boblift_video_title($video)];
        }
    }
    return null;
}

function boblift_video_title(array $video): string
{
    if (isset($video['capacity'])) {
        $template = [
            'truck-knuckle-boom' => '{capacity} t knuckle boom truck mounted crane',
            'truck-telescopic-boom' => '{capacity} t telescopic boom truck mounted crane',
            'marine-knuckle-boom' => '{capacity} t knuckle boom marine crane',
            'marine-telescopic-boom' => '{capacity} t telescopic boom marine crane',
        ][$video['use'] . '-' . $video['boom']] ?? '{capacity} t crane';
        $capacity = rtrim(rtrim(number_format((float) $video['capacity'], 1, '.', ''), '0'), '.');
        return str_replace('{capacity}', $capacity, boblift_localized_static_text($template));
    }
    return boblift_localized_static_text((string) ($video['title'] ?? ''));
}

function boblift_videos_in_group(string ...$groups): array
{
    $items = [];
    foreach (boblift_video_library() as $video) {
        if (in_array($video['group'], $groups, true) && ($resolved = boblift_video_resolve($video))) {
            $items[] = $resolved;
        }
    }
    return $items;
}

// Truck or marine for a product, from its categories and their ancestors ('' for every other family).
// A crane filed only under a custom child category still belongs to its family.
function boblift_product_video_use(int $english_id): string
{
    $terms = get_the_terms($english_id, 'product_category');
    $categories = [];
    foreach (is_array($terms) ? $terms : [] as $term) {
        $categories[] = (string) $term->slug;
        foreach (get_ancestors((int) $term->term_id, 'product_category', 'taxonomy') as $ancestor_id) {
            $ancestor = get_term((int) $ancestor_id, 'product_category');
            if ($ancestor instanceof WP_Term) {
                $categories[] = (string) $ancestor->slug;
            }
        }
    }
    $use = '';
    foreach ($categories as $slug) {
        if (str_ends_with($slug, 'truck-mounted-cranes')) {
            $use = 'truck';
        } elseif (str_ends_with($slug, 'marine-cranes')) {
            $use = 'marine';
        }
    }
    return $use;
}

// What a product is for matching videos: truck or marine, boom type and max lifting capacity.
function boblift_product_video_match(int $product_id): ?array
{
    $english_id = function_exists('boblift_product_english_id') ? boblift_product_english_id($product_id) : $product_id;
    $use = boblift_product_video_use($english_id);
    $boom = (string) get_post_meta($english_id, '_boom_type', true);
    $capacity = (float) (boblift_product_filter_values($english_id)['capacity'] ?? 0);
    return $use === '' || $capacity <= 0 ? null : ['use' => $use, 'boom' => $boom, 'capacity' => $capacity];
}

// The series video for a truck or marine crane with the same boom type and max lifting capacity.
function boblift_product_series_video(int $product_id): ?array
{
    $match = boblift_product_video_match($product_id);
    if (!$match) {
        return null;
    }
    foreach (boblift_video_library() as $video) {
        if (($video['use'] ?? '') === $match['use'] && ($video['boom'] ?? '') === $match['boom'] && abs((float) ($video['capacity'] ?? 0) - $match['capacity']) < 0.05) {
            return boblift_video_resolve($video);
        }
    }
    return null;
}

// Every film for a product page: its series video, then the factory tests filmed on the same crane type (a film of one
// named model only on that model's page).
// When there is any, the general "how we test" film closes the list.
function boblift_product_videos(int $product_id): array
{
    $match = boblift_product_video_match($product_id);
    if (!$match) {
        return [];
    }
    $videos = [];
    if ($series = boblift_product_series_video($product_id)) {
        $videos[] = $series;
    }
    $english_id = function_exists('boblift_product_english_id') ? boblift_product_english_id($product_id) : $product_id;
    $model = strtoupper(trim((string) get_post_meta($english_id, '_model', true)));
    foreach (boblift_video_library() as $video) {
        $shows = $video['shows'] ?? null;
        if (isset($video['model']) && strtoupper((string) $video['model']) !== $model) {
            continue;
        }
        if (is_array($shows) && $shows[0] === $match['use'] && $shows[1] === $match['boom'] && abs((float) $shows[2] - $match['capacity']) < 0.05 && ($resolved = boblift_video_resolve($video))) {
            $videos[] = $resolved;
        }
    }
    if ($videos && ($general = boblift_video_by_key('test-explained'))) {
        $videos[] = $general;
    }
    return $videos;
}

// Model animations: a short schematic film per crane model (unfolding, each extension's reach and load, the maximum boom
// angle), rendered from the model's load chart. inc/model-animations.json maps the product's model code (its _model
// meta, as on the English product) to the VideoPress file and poster, and holds the caption in each language. One file
// serves every language: the picture carries only the model, the numbers and BOB-LIFT lettered on the boom. An entry's
// optional "replaces" lists the files of earlier renders, so a copy an editor placed in the body gives way to the new one.
function boblift_model_animations(): array
{
    static $data = null;
    if ($data === null) {
        $file = get_template_directory() . '/inc/model-animations.json';
        $decoded = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
        $data = is_array($decoded) ? $decoded : [];
    }
    return $data;
}

// The animation for a product, as a player entry marked loop (it plays like a GIF), or null when its model has none.
function boblift_product_model_animation(int $product_id): ?array
{
    $data = boblift_model_animations();
    $english_id = function_exists('boblift_product_english_id') ? boblift_product_english_id($product_id) : $product_id;
    $model = strtoupper(trim((string) get_post_meta($english_id, '_model', true)));
    $entry = $model !== '' ? ($data['models'][$model] ?? null) : null;
    if (!is_array($entry) || empty($entry['src']) || empty($entry['poster'])) {
        return null;
    }
    $language = function_exists('pll_current_language') ? (string) pll_current_language('slug') : '';
    $labels = is_array($data['labels'] ?? null) ? $data['labels'] : [];
    $template = (string) ($labels[$language] ?? $labels['en'] ?? '{model}');
    $label = str_replace('{model}', $model, $template);
    // Earlier renders of the same animation that an editor may have placed in the body; the page drops those copies.
    $replaces = array_values(array_filter(array_map('strval', is_array($entry['replaces'] ?? null) ? $entry['replaces'] : [])));
    return ['key' => 'model-animation', 'group' => 'product', 'title' => $label, 'label' => $label, 'player' => 'local', 'youtube' => '', 'src' => (string) $entry['src'], 'src_mobile' => '', 'poster_src' => (string) $entry['poster'], 'duration' => 0, 'loop' => true, 'replaces' => $replaces];
}

// Films written into a product's body (a Video block or a Custom HTML figure) play in the product page's video column, so
// they are lifted out of the copy: returns the body without them and each film as a player entry, in body order. The player
// only has a URL, a poster and a plain title, so only a figure holding exactly that moves: one video with no children, an
// optional plain-text caption, a poster, URLs that are not page-relative, and no attribute beyond the plain ones listed below
// (so no anchor, no autoplay, and loop and muted only together). A video marked loop muted is a short animation (an illustration, not footage): the player shows
// it like a GIF, looping and muted with no controls, and a click pauses or resumes it. Anything else stays in the body. An
// uncaptioned film is named after the product.
function boblift_split_body_videos(string $html, string $fallback_label = ''): array
{
    $videos = [];
    if (stripos($html, 'wp-block-video') === false) {
        return [$html, $videos];
    }
    $attribute = static function (string $tag, string $name): string {
        return preg_match('/\s' . $name . '\s*=\s*(["\'])(.*?)\1/is', $tag, $match) ? html_entity_decode($match[2], ENT_QUOTES, 'UTF-8') : '';
    };
    $portable = static fn(string $url): bool => (bool) preg_match('#^(https?:)?/#i', $url);
    // The attribute names on a tag, lower-cased, with quoted values removed so a word inside a value is never a name.
    $names = static fn(string $attributes): array => array_map('strtolower', (array) preg_split('/\s+/', trim((string) preg_replace('/\s*=\s*(?:"[^"]*"|\'[^\']*\')/s', '', $attributes)), -1, PREG_SPLIT_NO_EMPTY));
    // True when every attribute on the tag is one the player can do without.
    $only = static fn(string $attributes, array $allowed): bool => !array_diff($names($attributes), $allowed);
    $body = preg_replace_callback('#<!--.*?-->(*SKIP)(*FAIL)|<figure\b[^>]*\bwp-block-video\b[^>]*>.*?</figure>#is', static function (array $figure) use (&$videos, $attribute, $portable, $names, $only): string {
        if (!preg_match('#^<figure\b([^>]*)>\s*<video\b([^>]*)>\s*</video>\s*(?:<figcaption\b([^>]*)>(.*?)</figcaption>\s*)?</figure>$#is', $figure[0], $parts)) {
            return $figure[0];
        }
        $src = $attribute($parts[2], 'src');
        $poster = $attribute($parts[2], 'poster');
        $caption_html = $parts[4] ?? '';
        $video_attributes = ['src', 'poster', 'controls', 'playsinline', 'preload', 'width', 'height', 'style', 'class', 'aria-label', 'title', 'loop', 'muted'];
        $video_names = $names($parts[2]);
        // An animation is marked loop AND muted together. Either one alone stays in the body: the ordinary player plays sound
        // (so muted alone would be lost), and loop alone may be a film with sound that the animation player would silence.
        $loop = in_array('loop', $video_names, true);
        $muted = in_array('muted', $video_names, true);
        if (!$portable($src) || !$portable($poster) || str_contains($caption_html, '<') || !$only($parts[1], ['class', 'style']) || !$only($parts[2], $video_attributes) || !$only($parts[3] ?? '', ['class', 'style']) || $loop !== $muted) {
            return $figure[0];
        }
        $caption = trim(html_entity_decode($caption_html, ENT_QUOTES, 'UTF-8'));
        $videos[] = ['key' => 'body-' . count($videos), 'group' => 'product', 'title' => $caption, 'label' => $caption, 'player' => 'local', 'youtube' => '', 'src' => $src, 'src_mobile' => '', 'poster_src' => $poster, 'duration' => 0, 'loop' => $loop];
        return '';
    }, $html);
    foreach ($videos as $index => $video) {
        if ($video['label'] === '') {
            $videos[$index]['label'] = trim($fallback_label . (count($videos) > 1 ? ' ' . ($index + 1) : ''));
        }
    }
    return [is_string($body) ? $body : $html, $videos];
}

// A library film's poster is a theme asset; a film from the product body keeps the poster URL it was written with.
function boblift_video_poster_src(array $video): string
{
    return (string) ($video['poster_src'] ?? boblift_asset((string) ($video['poster'] ?? '')));
}

function boblift_video_duration_label(array $video): string
{
    $seconds = (int) ($video['duration'] ?? 0);
    return $seconds > 0 ? sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60) : '';
}

// A poster card that opens the shared video player; attributes carry what the player needs.
function boblift_render_video_card(array $video, string $class = ''): void
{
    $label = (string) $video['label'];
    $duration = boblift_video_duration_label($video);
    $portrait = (int) ($video['height'] ?? 0) > (int) ($video['width'] ?? 0);
    ?>
    <button class="group flex w-full min-w-0 flex-col overflow-hidden rounded border border-line bg-white text-left shadow-card transition duration-300 hover:-translate-y-0.5 hover:border-blue-300 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-blue-100 <?php echo esc_attr($class); ?>" type="button" data-video-open data-video-player="<?php echo esc_attr($video['player']); ?>" data-video-src="<?php echo esc_url($video['src']); ?>" data-video-youtube="<?php echo esc_attr($video['youtube']); ?>" data-video-title="<?php echo esc_attr($label); ?>"<?php echo $portrait ? ' data-video-portrait' : ''; ?>>
        <span class="relative block aspect-video overflow-hidden bg-navy">
            <img class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]" src="<?php echo esc_url(boblift_video_poster_src($video)); ?>" alt="" loading="lazy" decoding="async">
            <span class="absolute inset-0 m-auto grid size-9 place-items-center rounded-sm bg-white/90 text-navy shadow-card transition group-hover:bg-white sm:size-12"><?php echo boblift_icon('play', 'h-4 w-4 sm:h-5 sm:w-5'); ?></span>
            <?php if ($duration !== '') : ?><span class="absolute bottom-2 right-2 rounded-sm bg-navy/80 px-1.5 py-0.5 text-[11px] font-black tabular-nums text-white"><?php echo esc_html($duration); ?></span><?php endif; ?>
        </span>
        <span class="block px-3 py-2.5 text-[13px] font-black leading-[18px] text-ink sm:px-4 sm:py-3 sm:text-sm sm:leading-5"><?php echo esc_html($label); ?></span>
    </button>
    <?php
}

// One player dialog per page, shared by every video card. It prints in the footer so no section's
// stacking context can put the floating contact bar above it.
function boblift_render_video_player(): void
{
    static $queued = false;
    if (!$queued) {
        $queued = true;
        add_action('wp_footer', 'boblift_print_video_player', 5);
    }
}

function boblift_print_video_player(): void
{
    $ui = function_exists('boblift_site_ui') ? boblift_site_ui('productDetail') : [];
    ?>
    <div class="fixed inset-0 z-[1000] hidden flex-col bg-[#040f22]" data-video-dialog role="dialog" aria-modal="true" aria-hidden="true">
        <div class="flex shrink-0 items-center justify-between gap-4 px-4 py-3 text-white md:px-6">
            <p class="min-w-0 truncate text-sm font-black" data-video-dialog-title></p>
            <button class="grid size-10 shrink-0 place-items-center rounded-sm bg-white/10 text-white transition hover:bg-white hover:text-[#071f42]" type="button" data-video-close aria-label="<?php echo esc_attr($ui['closeLabel'] ?? 'Close'); ?>"><?php echo boblift_icon('x', 'h-5 w-5'); ?></button>
        </div>
        <div class="flex min-h-0 flex-1 items-center justify-center px-3 pb-4 md:px-10" data-video-stage></div>
    </div>
    <?php
}
