<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * REST: the write-only boblift_content_insert field on wp/v2 posts, cases, products and pages. It adds one piece of
 * HTML after a given paragraph without sending the whole body back, so an internal link can go into an old classic-HTML
 * article (which has no blocks for the section routes to edit) through the WordPress.com connector.
 *
 * Write: {"after": "a snippet of the paragraph's raw HTML", "html": "<p>New sentence with a link.</p>"}, or a list of
 * those. The snippet must occur exactly once in the content. The HTML goes after the element that holds it: the
 * paragraph or heading, or the whole outermost list, table, blockquote or figure when the snippet sits inside one, and
 * after the block's closing comment if one follows. HTML that is already in the content is skipped, so sending the same
 * request twice changes nothing. A request that also sends "content" is refused: send one or the other.
 *
 * An item can instead correct a phrase: {"replace": "slew 360° continuously", "with": "slew 360°"}. Both are plain text
 * (no "<", ">" or quotes); "replace" must occur exactly once in page text (never inside a tag, attribute, comment,
 * script or style), not counting occurrences inside an occurrence of "with". When it no longer occurs and "with" does,
 * the item is already done and is skipped, so this too can be sent again safely. "replace" items go on their own or
 * only with other "replace" items: a request that mixes one with any other kind of item is refused. Each item of a list
 * is checked and skipped as above, the result must leave every item done (its "with" present, no "replace" left
 * outside it), so items that overlap or cut into each other are refused, and the whole list is saved at once or not at
 * all. A table can hold the same value in two rows (33 t·m for two models), which no plain phrase can tell apart; such an
 * item names its row: {"replace": "33 t·m", "with": "34.8 t·m", "row": "1,450 kg at 15.9 m"}. "row" is plain text that
 * occurs exactly once in page text, inside a <tr>; the item then works only inside that <tr>, with the same rules
 * (exactly once there, done when only "with" is left), so it too can be sent again safely.
 *
 * An item can also swap an image for a newer copy in the media library: {"image": "/wp-content/uploads/2026/09/a.png",
 * "src": "/wp-content/uploads/2026/11/a-v2.png", "alt": "New alt text"}. "image" is the current src of exactly one
 * <img> in the content; its src becomes "src" (a file in this site's media library) and, when "alt" is sent, its alt
 * becomes that plain text. Other attributes stay as they are. When no <img> has the old src and one has the new src, the
 * item is already done and is skipped. The old srcset and sizes are removed. Like "replace", an "image" item goes on its
 * own, one per request. A chart that has a phone layout sits in <picture> with one <source>; swapping its <img> needs the
 * new phone file too, so the two never show different editions: {"image": "/…/a-en.png", "src": "/…/a-v2-en.png",
 * "alt": "…", "source": "/…/a-mobile-v2-en.png", "width": 600, "height": 1180} also points that <source> (its srcset,
 * and its data-article-photo-full when that named the old phone file) at "source", an image in this site's media
 * library, with "width" and "height" its size in CSS pixels. Without "source" an <img> inside <picture> is refused.
 *
 * An item can also point a link at a newer file, such as a revised drawing PDF: {"link": "/wp-content/uploads/2026/10/
 * a.pdf", "href": "/wp-content/uploads/2026/11/a-v2.pdf"}. "link" is the current href of exactly one <a> in the content;
 * its href becomes "href" (a root-relative or absolute http(s) URL). Link text and other attributes stay as they are.
 * When no <a> has the old href and one has the new href, the item is already done and is skipped. Like "image", a
 * "link" item goes on its own, one per request.
 *
 * An item can also point a video at a newer file, such as a sharper re-upload: {"video": "https://videos.files.
 * wordpress.com/AbC/a.mp4", "src": "https://videos.files.wordpress.com/XyZ/a-hd.mp4", "poster": "/wp-content/uploads/
 * 2026/11/a-poster.jpg"}. "video" is the current src of exactly one <video> in the content; its src becomes "src" and,
 * when "poster" is sent, its poster becomes that URL (both root-relative or absolute http(s) URLs). Other attributes
 * stay as they are. Only a <video> in classic HTML or a core/html block is swapped: a core/video block keeps the
 * attachment ID in its own attributes, so it is refused. In the body's own JSON-LD scripts, a string value that is
 * exactly the old URL (a VideoObject contentUrl) is pointed at the new one too; other copies (a link, text) are not
 * changed. When no <video> has the old src and one has the new src, the swap is already done and only that JSON-LD
 * step runs. Like "image", a "video" item goes on its own, one per request.
 *
 * An item can also give a chart a narrow layout for phones: {"picture": "/wp-content/uploads/2026/11/a-en.png",
 * "srcset": "/wp-content/uploads/2026/11/a-mobile-en.png", "width": 600, "height": 1180}. "picture" is the src of exactly
 * one <img> in the content, in classic HTML, a core/html block or a core/image block (which then becomes a core/html
 * block, since an image block's saved markup cannot hold <picture>); it is wrapped in <picture> with a
 * <source media="(max-width: 700px)" srcset width height data-article-photo-full> in front of it, so phones download
 * only the narrow file and the photo viewer opens it. "srcset" must be an image in this site's media library; "width"
 * and "height" are its size in CSS pixels; "media" may be sent as "(max-width: Npx)" or "(min-width: Npx)". When the
 * <img> is already in a <picture> with one <source>, that source is pointed at the new file (a revised narrow layout);
 * when it already has these exact values the item is done and skipped. The <img> itself is never changed. Several
 * "picture" items can go in one request, one per chart, but not with any other kind of item.
 *
 * rest_pre_insert_{type} takes a per-post lock that is held until the save is done, every REST update of the item takes
 * the same lock before it loads the post, and any other save takes it just before its row is written, so nothing lands
 * in between; the request's own core update writes the body as stored at that moment. It then checks the insertion
 * against the stored body before anything is saved, so a snippet that cannot be placed refuses the whole request. The
 * field's update callback writes the insertion with a byte-for-byte compare-and-set on the body it read, retrying from
 * the fresh body if it changed, and the response shows the saved body. The HTML goes through the same KSES filter a
 * normal save applies for the user, and the new body is kept as a revision.
 */
function boblift_content_insert_types(): array
{
    return ['post', 'case', 'product', 'page'];
}

function boblift_register_rest_content_insert_field(): void
{
    register_rest_field(boblift_content_insert_types(), 'boblift_content_insert', [
        'get_callback' => null,
        'update_callback' => static function ($value, WP_Post $post) {
            $saved = boblift_rest_save_content_insert($post->ID, $value);
            if (is_wp_error($saved)) {
                return $saved;
            }
            // The response is built from this object, so it should show the body as saved.
            $post->post_content = $saved;
            return true;
        },
        'schema' => [
            'description' => 'Write only: {"after": snippet, "html": html} adds html after the element holding the snippet; {"replace": text, "with": text} corrects a plain-text phrase (alone, or in a list of "replace" items that do not interfere), and with "row": text it works only inside the one table row that holds that text; {"image": old src, "src": new src, "alt": text} swaps an image for another media library file (inside <picture> also send "source", "width" and "height" for the phone file); {"link": old href, "href": new href} points one link at another URL; {"video": old src, "src": new src, "poster": url} points one <video> at another file; {"picture": img src, "srcset": phone file, "width": w, "height": h} wraps one <img> in <picture> with a phone layout. One item or a list.',
            'type' => ['object', 'array'],
            'context' => ['edit'],
        ],
    ]);
}
add_action('rest_api_init', 'boblift_register_rest_content_insert_field');

function boblift_rest_pre_insert_content_insert(stdClass|WP_Error $prepared, WP_REST_Request $request): stdClass|WP_Error
{
    $value = $request['boblift_content_insert'];
    if (is_wp_error($prepared) || $value === null) {
        return $prepared;
    }
    if ($request['content'] !== null) {
        return new WP_Error('boblift_insert_content', 'Send either "content" or "boblift_content_insert", not both.', ['status' => 400]);
    }
    // The core update that runs before the field callback writes the whole post back, body included. Holding this lock
    // from here until rest_after_insert keeps a second insertion request from writing a body it loaded before the first
    // one's insertion was saved.
    $post_id = (int) ($prepared->ID ?? 0);
    if ($post_id > 0) {
        if (!boblift_content_insert_lock($post_id)) {
            return new WP_Error('boblift_insert_busy', 'Another save of this item is in progress; try again.', ['status' => 409]);
        }
        boblift_content_insert_active($post_id);
        // This request loaded the post before the lock was held; drop that copy so nothing reuses it.
        clean_post_cache($post_id);
    }
    $checked = boblift_content_insert_apply(boblift_content_insert_stored($post_id), $value);
    if (is_wp_error($checked)) {
        boblift_content_insert_release();
        return $checked;
    }
    return $prepared;
}
foreach (boblift_content_insert_types() as $boblift_insert_type) {
    add_filter('rest_pre_insert_' . $boblift_insert_type, 'boblift_rest_pre_insert_content_insert', 10, 2);
    add_action('rest_after_insert_' . $boblift_insert_type, 'boblift_content_insert_release');
}
unset($boblift_insert_type);
add_action('shutdown', 'boblift_content_insert_release');

/**
 * Every update of one of these items takes the same per-post lock just before its row is written, so no other save can
 * land between an insertion request's core update and its own write. Limit: a non-REST save (quick edit, a plugin
 * calling wp_update_post()) loads the post inside wp_update_post() before this filter, so if it loads in the moment
 * between an insertion's write and its own lock, it can write the older body back. That is WordPress's usual
 * last-save-wins for such saves, the same as two editors saving one post; insertions are rare manual operator writes,
 * so it is accepted rather than wrapping every save in the site. Within an insertion request the core update
 * writes the body as stored at that moment, never the copy loaded earlier; other saves hold the lock only until their
 * row is written (wp_insert_post). If the lock cannot be had within 10 seconds an ordinary save goes ahead unlocked, as
 * it would without this file.
 */
function boblift_content_insert_guard_core_write(array $data, array $postarr, array $unsanitized, bool $update): array
{
    $post_id = (int) ($postarr['ID'] ?? 0);
    if (!$update || $post_id <= 0 || !in_array($data['post_type'] ?? '', boblift_content_insert_types(), true)) {
        return $data;
    }
    if (boblift_content_insert_active() === $post_id) {
        $data['post_content'] = wp_slash(boblift_content_insert_stored($post_id));
        return $data;
    }
    boblift_content_insert_lock($post_id);
    return $data;
}

/**
 * A REST update of one of these items takes the lock before its handler loads the post and keeps it until the response is
 * built, so a title-only update cannot load a body, wait, and then write it back over an insertion saved meanwhile. The
 * post cache is dropped once the lock is held, so the handler loads the body as stored.
 */
function boblift_content_insert_lock_rest_update($response, $handler, WP_REST_Request $request)
{
    if (!in_array($request->get_method(), ['POST', 'PUT', 'PATCH'], true) || !preg_match('~^/wp/v2/[a-z0-9_-]+/(\d+)$~', $request->get_route(), $id)) {
        return $response;
    }
    $post = get_post((int) $id[1]);
    if ($post instanceof WP_Post && in_array($post->post_type, boblift_content_insert_types(), true) && boblift_content_insert_lock($post->ID)) {
        clean_post_cache($post->ID);
    }
    return $response;
}
add_filter('rest_request_before_callbacks', 'boblift_content_insert_lock_rest_update', 10, 3);
add_filter('rest_request_after_callbacks', static function ($response) {
    boblift_content_insert_release();
    return $response;
});
add_filter('wp_insert_post_data', 'boblift_content_insert_guard_core_write', PHP_INT_MAX, 4);
add_action('wp_insert_post', static function (int $post_id): void {
    if (boblift_content_insert_active() !== $post_id) {
        boblift_content_insert_lock(0, $post_id);
    }
});

/** The item an insertion request in this process is working on, 0 when none; set it by passing an ID. */
function boblift_content_insert_active(?int $set = null): int
{
    static $active = 0;
    if ($set !== null) {
        $active = $set;
    }
    return $active;
}

/** Ends the insertion request's hold: forgets the active item and releases its lock. */
function boblift_content_insert_release(): void
{
    boblift_content_insert_lock(0);
    boblift_content_insert_active(0);
}

/**
 * A named database lock per post. Pass an ID to take it (waiting up to 10 seconds; taking it again is a no-op); pass 0
 * to release whatever is held, or 0 and an ID to release it only if it is that post's. MySQL also drops it when the
 * connection closes.
 */
function boblift_content_insert_lock(int $post_id, int $only = 0): bool
{
    global $wpdb;
    static $held = 0;
    if ($post_id > 0) {
        if ($held !== $post_id) {
            boblift_content_insert_lock(0);
            if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 10)', 'boblift_content_insert_' . $post_id)) !== 1) {
                return false;
            }
            $held = $post_id;
        }
        return true;
    }
    if ($held > 0 && ($only === 0 || $only === $held)) {
        $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', 'boblift_content_insert_' . $held));
        $held = 0;
    }
    return true;
}

/** The body as stored right now, read past the object cache. */
function boblift_content_insert_stored(int $post_id): string
{
    global $wpdb;
    return $post_id > 0 ? (string) $wpdb->get_var($wpdb->prepare("SELECT post_content FROM {$wpdb->posts} WHERE ID = %d", $post_id)) : '';
}

/** Applies every insertion in a request value to $content, filtering the HTML the way a save by this user would. */
function boblift_content_insert_apply(string $content, $value): string|WP_Error
{
    $inserts = is_array($value) && (array_key_exists('after', $value) || array_key_exists('replace', $value) || array_key_exists('image', $value) || array_key_exists('link', $value) || array_key_exists('video', $value) || array_key_exists('picture', $value)) ? [$value] : (array) $value;
    // A replacement or an image swap can remove what another item of the request checks for (its own "with", an
    // insertion's HTML, another swap's src), so a retry could not tell that item was done: such an item goes alone.
    // The exception is a list made only of "replace" items: once all are applied, the result is checked against every
    // item's retry condition (boblift_content_insert_replaces_settled()), so a list is only saved when sending it again
    // would find each item done.
    $replaces = array_filter($inserts, static fn($insert): bool => is_array($insert) && array_key_exists('replace', $insert));
    $replace_list = count($inserts) > 1 && count($replaces) === count($inserts);
    if (!$replace_list && count($inserts) > 1 && array_filter($inserts, static fn($insert): bool => is_array($insert) && (array_key_exists('replace', $insert) || array_key_exists('image', $insert) || array_key_exists('link', $insert) || array_key_exists('video', $insert))) !== []) {
        return new WP_Error('boblift_insert_replace', 'Send an "image", "link" or "video" item on its own, one per request, and "replace" items alone or only with other "replace" items.', ['status' => 400]);
    }
    // A picture item can wrap an <img> that an "after" item of the same request inserted, and then a retry would no longer
    // find that HTML and insert it again: picture items go only with other picture items.
    $pictures = array_filter($inserts, static fn($insert): bool => is_array($insert) && array_key_exists('picture', $insert));
    if ($pictures !== [] && count($pictures) !== count($inserts)) {
        return new WP_Error('boblift_insert_picture', 'Send "picture" items only together with other "picture" items.', ['status' => 400]);
    }
    foreach ($inserts as $insert) {
        if (is_array($insert) && array_key_exists('replace', $insert)) {
            $content = boblift_content_insert_replace($content, (string) ($insert['replace'] ?? ''), (string) ($insert['with'] ?? ''), (string) ($insert['row'] ?? ''));
            if (is_wp_error($content)) {
                return $content;
            }
            continue;
        }
        if (is_array($insert) && array_key_exists('image', $insert)) {
            $alt = array_key_exists('alt', $insert) ? (string) $insert['alt'] : null;
            $source = array_key_exists('source', $insert) ? ['src' => (string) $insert['source'], 'width' => $insert['width'] ?? null, 'height' => $insert['height'] ?? null] : null;
            $content = boblift_content_insert_image($content, (string) ($insert['image'] ?? ''), (string) ($insert['src'] ?? ''), $alt, $source);
            if (is_wp_error($content)) {
                return $content;
            }
            continue;
        }
        if (is_array($insert) && array_key_exists('link', $insert)) {
            $content = boblift_content_insert_link($content, (string) ($insert['link'] ?? ''), (string) ($insert['href'] ?? ''));
            if (is_wp_error($content)) {
                return $content;
            }
            continue;
        }
        if (is_array($insert) && array_key_exists('picture', $insert)) {
            $content = boblift_content_insert_picture($content, (string) ($insert['picture'] ?? ''), (string) ($insert['srcset'] ?? ''), $insert['width'] ?? null, $insert['height'] ?? null, (string) ($insert['media'] ?? '(max-width: 700px)'));
            if (is_wp_error($content)) {
                return $content;
            }
            continue;
        }
        if (is_array($insert) && array_key_exists('video', $insert)) {
            $poster = array_key_exists('poster', $insert) ? (string) $insert['poster'] : null;
            $content = boblift_content_insert_video($content, (string) ($insert['video'] ?? ''), (string) ($insert['src'] ?? ''), $poster);
            if (is_wp_error($content)) {
                return $content;
            }
            continue;
        }
        $html = is_array($insert) ? (string) ($insert['html'] ?? '') : '';
        if (!current_user_can('unfiltered_html')) {
            $html = wp_kses_post($html);
        }
        $content = boblift_content_insert_after($content, is_array($insert) ? (string) ($insert['after'] ?? '') : '', $html);
        if (is_wp_error($content)) {
            return $content;
        }
    }
    if ($replace_list) {
        $settled = boblift_content_insert_replaces_settled($content, $inserts);
        if (is_wp_error($settled)) {
            return $settled;
        }
    }
    return $content;
}

/** Writes the insertion and returns the body as saved. */
function boblift_rest_save_content_insert(int $post_id, $value): string|WP_Error
{
    global $wpdb;
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $stored = boblift_content_insert_stored($post_id);
        $content = boblift_content_insert_apply($stored, $value);
        if (is_wp_error($content) || $content === $stored) {
            return $content;
        }
        // Compare-and-set, byte for byte (the column collation ignores case and accents): only replace the body this
        // attempt read; any save in between makes this match nothing.
        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->posts} SET post_content = %s, post_modified = %s, post_modified_gmt = %s WHERE ID = %d AND BINARY post_content = BINARY %s",
            $content,
            current_time('mysql'),
            current_time('mysql', true),
            $post_id,
            $stored
        ));
        if ($updated === 1) {
            clean_post_cache($post_id);
            wp_save_post_revision($post_id);
            return $content;
        }
    }
    return new WP_Error('boblift_insert_busy', 'The item kept changing while the insertion was saved; try again.', ['status' => 409]);
}

/**
 * Checks a body after a list of "replace" items against every item's retry condition: each "with" is there and no
 * "replace" is left outside it. One item can otherwise create, hide or cut into another's phrase (for example "Max
 * reach" and "reach 10 m" on the same words), and sending the same list again would then fail or change the text twice.
 */
function boblift_content_insert_replaces_settled(string $content, array $items): true|WP_Error
{
    foreach ($items as $item) {
        $from = (string) ($item['replace'] ?? '');
        $to = (string) ($item['with'] ?? '');
        if (boblift_content_insert_replace($content, $from, $to, (string) ($item['row'] ?? '')) !== $content) {
            return new WP_Error('boblift_insert_replace', sprintf('The "replace" items interfere with each other at "%s": after the list is applied that item would not be found done. Send overlapping items in separate requests.', $from), ['status' => 400]);
        }
    }
    return true;
}

/**
 * Replaces one plain-text phrase in page text, the way boblift_specs "replace" does for products. With $row, only inside
 * the one table row (<tr>…</tr>) whose page text holds $row, which must occur exactly once in the page text.
 */
function boblift_content_insert_replace(string $content, string $from, string $to, string $row = ''): string|WP_Error
{
    if ($from === '' || $to === '' || $from === $to || preg_match('/[<>"\'\x00]/', $from . $to . $row)) {
        return new WP_Error('boblift_insert_replace', 'A "replace" item needs plain-text "replace" and a different, non-empty "with" (no "<", ">" or quotes); "row", when sent, is plain text too.', ['status' => 400]);
    }
    if ($row === '') {
        return boblift_product_specs_replace_one($content, $from, $to, 'content');
    }
    $mask = boblift_product_specs_text_mask($content);
    $found = $mask === null ? [] : array_values(array_filter(
        boblift_product_specs_offsets($content, $row),
        static fn(int $at): bool => !str_contains(substr($mask, $at, strlen($row)), "\0")
    ));
    if (count($found) !== 1) {
        return new WP_Error('boblift_insert_replace', sprintf('The "row" text "%s" occurs %d times in page text; it must occur exactly once.', $row, count($found)), ['status' => 400]);
    }
    $at = $found[0];
    // The row runs from the last <tr> tag opened before the text to the first </tr> tag after it, with no other row tag
    // between. Tags are taken from the same scan as the page-text mask, so a "<tr>" inside an attribute value, a
    // comment or a script or style body is never taken for a row boundary.
    $start = null;
    $close = null;
    foreach (boblift_content_insert_row_tags($content) as [$offset, $length, $opens]) {
        if ($offset < $at) {
            $start = $opens ? $offset : null;
        } elseif ($close === null) {
            $close = $opens ? false : $offset + $length;
        }
    }
    if ($start === null || !is_int($close)) {
        return new WP_Error('boblift_insert_replace', sprintf('The "row" text "%s" is not inside a table row.', $row), ['status' => 400]);
    }
    $end = $close;
    $piece = boblift_product_specs_replace_one(substr($content, $start, $end - $start), $from, $to, 'row');
    if (is_wp_error($piece)) {
        return $piece;
    }
    return substr($content, 0, $start) . $piece . substr($content, $end);
}

/**
 * The <tr> and </tr> tags of an HTML string, as [offset, length, opens] in order. The string is tokenised the way
 * boblift_product_specs_text_mask() does, so comments and script, style, textarea or title bodies are single tokens and
 * an attribute value stays inside its tag: only real row tags are listed.
 */
function boblift_content_insert_row_tags(string $html): array
{
    $tags = [];
    if (preg_match_all('~<!--.*?(?:-->|\z)|<(script|style|textarea|title)\b.*?(?:</\1\s*>|\z)|<(?:[^>"\']|"[^"]*"|\'[^\']*\')*(?:>|\z)~is', $html, $matches, PREG_OFFSET_CAPTURE) === false) {
        return [];
    }
    foreach ($matches[0] as [$token, $offset]) {
        if (preg_match('~^<(/?)tr(?:[\s/>]|\z)~i', $token, $name) === 1) {
            $tags[] = [$offset, strlen($token), $name[1] === ''];
        }
    }
    return $tags;
}

/**
 * Points the one <a> whose href is $old at $new, a root-relative or absolute http(s) URL; link text and other
 * attributes are kept. Done already (content returned unchanged) when no <a> has $old and one has $new. Like the image
 * swap, tags are found with WordPress's HTML tag processor, so an href inside another attribute or a comment is skipped.
 */
function boblift_content_insert_link(string $content, string $old, string $new): string|WP_Error
{
    if ($old === '' || $new === '' || $old === $new || preg_match('~[\s<>"\'\x00]~', $old . $new) === 1) {
        return new WP_Error('boblift_insert_link', 'A "link" item needs the current href in "link" and a different new href in "href" (no spaces, "<", ">" or quotes).', ['status' => 400]);
    }
    if (preg_match('~^(/(?!/)|https?://)~i', $new) !== 1) {
        return new WP_Error('boblift_insert_link', 'The new "href" must be a root-relative (/wp-content/…) or absolute http(s) URL.', ['status' => 400]);
    }
    $found = 0;
    $done = false;
    $scan = new WP_HTML_Tag_Processor($content);
    while ($scan->next_tag('a')) {
        $href = $scan->get_attribute('href');
        if ($href === $old) {
            $found++;
        } elseif ($href === $new) {
            $done = true;
        }
    }
    if ($found === 0) {
        return $done ? $content : new WP_Error('boblift_insert_link', sprintf('No <a> has the href "%s".', $old), ['status' => 400]);
    }
    if ($found > 1) {
        return new WP_Error('boblift_insert_link', sprintf('%d <a> tags have the href "%s"; it must be exactly one.', $found, $old), ['status' => 400]);
    }
    $edit = new WP_HTML_Tag_Processor($content);
    while ($edit->next_tag('a')) {
        if ($edit->get_attribute('href') === $old) {
            $edit->set_attribute('href', $new);
            break;
        }
    }
    return $edit->get_updated_html();
}

/**
 * Points the one <img> whose src is $old at $new, a file in this site's media library, and sets its alt to $alt when
 * one is given. The old srcset and sizes are dropped, since they list files of the old image. The image's attachment
 * identity follows the file: a wp-image-<id> class is set to the new attachment's ID (other classes kept), and so is
 * the "id" of the image block that encloses this <img>, if any; other blocks are never touched. An <img> inside
 * <picture> is swapped only with $source (['src', 'width', 'height']), which points the picture's one <source> at the new
 * phone file in the same edit (boblift_content_insert_image_source); an <img> inside another kind of block is refused
 * (see boblift_content_insert_image_block_id). $new must be an
 * image attachment, not a PDF or video. Done already (content returned unchanged) when no <img> has $old and one has $new.
 * Elements and attributes are found with WordPress's HTML tag processor, so a src inside another attribute's value or
 * inside a comment is never taken for an image. A root-relative $new resolves against the site's scheme and host, not its home path, so it also
 * works when WordPress lives in a subdirectory.
 */
function boblift_content_insert_image(string $content, string $old, string $new, ?string $alt, ?array $source = null): string|WP_Error
{
    $bad_url = static fn(string $url): bool => $url === '' || preg_match('~[\s<>"\'\x00]~', $url) === 1;
    if ($bad_url($old) || $bad_url($new) || $old === $new) {
        return new WP_Error('boblift_insert_image', 'An "image" item needs the current src in "image" and a different new src in "src" (no spaces, "<", ">" or quotes).', ['status' => 400]);
    }
    if ($alt !== null && ($alt === '' || preg_match('/[<>"\x00]/', $alt))) {
        return new WP_Error('boblift_insert_image', 'An "image" item\'s "alt" is plain, non-empty text (no "<", ">" or double quotes).', ['status' => 400]);
    }
    // Only a root-relative or absolute http(s) URL renders the same on every page; an uploads-relative path such as
    // "2026/11/chart.png" would resolve against the article's own URL.
    if (preg_match('~^(/(?!/)|https?://)~i', $new) !== 1) {
        return new WP_Error('boblift_insert_image', 'The new "src" must be a root-relative (/wp-content/…) or absolute http(s) URL.', ['status' => 400]);
    }
    $absolute = $new;
    if (str_starts_with($new, '/')) {
        $home = wp_parse_url(home_url());
        if (!is_array($home) || empty($home['host'])) {
            return new WP_Error('boblift_insert_image', 'The site address could not be read to resolve the new src.', ['status' => 500]);
        }
        $absolute = ($home['scheme'] ?? 'https') . '://' . $home['host'] . (isset($home['port']) ? ':' . $home['port'] : '') . $new;
    }
    $new_id = (int) attachment_url_to_postid($absolute);
    if ($new_id <= 0 || !wp_attachment_is_image($new_id)) {
        return new WP_Error('boblift_insert_image', sprintf('"%s" is not an image in this site\'s media library.', $new), ['status' => 400]);
    }
    $source_new = '';
    $source_width = 0;
    $source_height = 0;
    if ($source !== null) {
        $source_new = (string) ($source['src'] ?? '');
        $source_width = is_numeric($source['width'] ?? null) ? (int) $source['width'] : 0;
        $source_height = is_numeric($source['height'] ?? null) ? (int) $source['height'] : 0;
        if ($bad_url($source_new) || preg_match('~^(/(?!/)|https?://)~i', $source_new) !== 1 || $source_width <= 0 || $source_height <= 0 || $source_width > 4000 || $source_height > 8000) {
            return new WP_Error('boblift_insert_image', 'An "image" item\'s "source" is a root-relative or absolute http(s) URL, sent with "width" and "height", its size in CSS pixels.', ['status' => 400]);
        }
        $source_absolute = $source_new;
        if (str_starts_with($source_new, '/')) {
            $home = wp_parse_url(home_url());
            if (!is_array($home) || empty($home['host'])) {
                return new WP_Error('boblift_insert_image', 'The site address could not be read to resolve the new source.', ['status' => 500]);
            }
            $source_absolute = ($home['scheme'] ?? 'https') . '://' . $home['host'] . (isset($home['port']) ? ':' . $home['port'] : '') . $source_new;
        }
        $source_id = (int) attachment_url_to_postid($source_absolute);
        if ($source_id <= 0 || !wp_attachment_is_image($source_id)) {
            return new WP_Error('boblift_insert_image', sprintf('"%s" is not an image in this site\'s media library.', $source_new), ['status' => 400]);
        }
    }
    $found = 0;
    $done = false;
    $scan = new WP_HTML_Tag_Processor($content);
    while ($scan->next_tag('img')) {
        $src = $scan->get_attribute('src');
        if ($src === $old) {
            $found++;
        } elseif ($src === $new) {
            $done = true;
        }
    }
    if ($found === 0) {
        return $done ? $content : new WP_Error('boblift_insert_image', sprintf('No <img> has the src "%s".', $old), ['status' => 400]);
    }
    if ($found > 1) {
        return new WP_Error('boblift_insert_image', sprintf('%d <img> tags have the src "%s"; it must be exactly one.', $found, $old), ['status' => 400]);
    }
    // A one-off boolean attribute marks the swapped <img> so its offset can be found in the result, then is removed.
    $marker = 'data-boblift-swap-' . bin2hex(random_bytes(6));
    $edit = new WP_HTML_Tag_Processor($content);
    $picture_depth = 0;
    // The <source> tags of the innermost open <picture>, counted on parsed tags (never on raw text, so a "<picture"
    // inside a comment or an attribute value is not mistaken for one); the last one is kept as a bookmark.
    $picture_sources = 0;
    while ($edit->next_tag(['tag_closers' => 'visit'])) {
        $tag = $edit->get_tag();
        if ($tag === 'PICTURE') {
            $picture_depth = max(0, $picture_depth + ($edit->is_tag_closer() ? -1 : 1));
            $picture_sources = 0;
            continue;
        }
        if ($tag === 'SOURCE' && $picture_depth > 0 && !$edit->is_tag_closer()) {
            $picture_sources++;
            $edit->set_bookmark('boblift-source');
            continue;
        }
        if ($tag !== 'IMG' || $edit->is_tag_closer() || $edit->get_attribute('src') !== $old) {
            continue;
        }
        if ($picture_depth > 0 && $source === null) {
            return new WP_Error('boblift_insert_image', 'This image is inside <picture>; send the new phone file as "source" with its "width" and "height" so both are swapped together.', ['status' => 400]);
        }
        if ($picture_depth === 0 && $source !== null) {
            return new WP_Error('boblift_insert_image', 'This image is not inside <picture>; send it without "source".', ['status' => 400]);
        }
        if ($source !== null) {
            if ($picture_sources !== 1) {
                return new WP_Error('boblift_insert_image', sprintf('This image is in a <picture> with %d <source> tags; only one can be swapped safely.', $picture_sources), ['status' => 400]);
            }
            // Swap the phone file in the same pass, so every later offset is read from the final HTML. Its old "type"
            // (for example image/avif) would no longer describe the new file, so it goes, as with a picture item.
            $edit->set_bookmark('boblift-img');
            $edit->seek('boblift-source');
            $old_srcset = (string) $edit->get_attribute('srcset');
            $edit->set_attribute('srcset', $source_new);
            $edit->set_attribute('width', (string) $source_width);
            $edit->set_attribute('height', (string) $source_height);
            $edit->remove_attribute('type');
            if ($edit->get_attribute('data-article-photo-full') === $old_srcset) {
                $edit->set_attribute('data-article-photo-full', $source_new);
            }
            $edit->seek('boblift-img');
            $edit->release_bookmark('boblift-source');
            $edit->release_bookmark('boblift-img');
        }
        $edit->set_attribute('src', $new);
        $edit->remove_attribute('srcset');
        $edit->remove_attribute('sizes');
        if ($alt !== null) {
            $edit->set_attribute('alt', $alt);
        }
        $had_class = false;
        foreach (iterator_to_array($edit->class_list(), false) as $class) {
            if (preg_match('/^wp-image-\d+$/', $class) === 1) {
                $had_class = true;
                $edit->remove_class($class);
            }
        }
        if ($had_class) {
            $edit->add_class('wp-image-' . $new_id);
        }
        $edit->set_attribute($marker, true);
        break;
    }
    $content = $edit->get_updated_html();
    $at = strpos($content, ' ' . $marker);
    if ($at === false) {
        return new WP_Error('boblift_insert_image', 'The image could not be located after the swap.', ['status' => 500]);
    }
    $content = substr_replace($content, '', $at, strlen($marker) + 1);
    return boblift_content_insert_image_block_id($content, $at, $new_id);
}

/**
 * Keeps the block metadata of the swapped <img> (at byte offset $at) consistent. The enclosing block is found by walking
 * the block comments before $at with a stack. Classic HTML (no block) and a core/html block have no metadata to keep.
 * A core/image block gets its top-level "id" set to $new_id when it has exactly one. Any other enclosing block (cover,
 * media & text and the like keep the image URL in their own attributes) is refused rather than left half-updated.
 * Block comments are matched on the raw text, the same way WordPress's own block parser reads them.
 */
function boblift_content_insert_image_block_id(string $content, int $at, int $new_id): string|WP_Error
{
    $block = boblift_content_insert_enclosing_block($content, $at);
    if ($block === false || in_array($block['name'], ['html', 'core/html'], true)) {
        return $content;
    }
    if (!in_array($block['name'], ['image', 'core/image'], true)) {
        return new WP_Error('boblift_insert_image', sprintf('This image is inside a "%s" block, whose own attributes keep the image; only image blocks and classic HTML can be swapped.', $block['name']), ['status' => 400]);
    }
    $raw = $block['json'];
    $json = trim($raw);
    $attrs = $json === '' ? null : json_decode($json, true);
    if (!is_array($attrs) || !is_int($attrs['id'] ?? null) || $attrs['id'] === $new_id) {
        return $content;
    }
    // JSON allows whitespace around the colon and before the next comma or brace; keep it as written.
    $id_pattern = '~("id"\s*:\s*)' . $attrs['id'] . '(?=\s*[,}])~';
    if (preg_match_all($id_pattern, $raw) !== 1) {
        return $content;
    }
    $raw_new = preg_replace_callback($id_pattern, static fn(array $m): string => $m[1] . $new_id, $raw);
    return substr_replace($content, $raw_new, $block['offset'], strlen($raw));
}

/**
 * The innermost block open at byte offset $at, as ['name' => …, 'json' => its raw attribute JSON, 'offset' => where that
 * JSON starts], or false in classic HTML. Found by walking the block comments before $at with a stack, matched on the
 * raw text the way WordPress's own block parser reads them.
 */
function boblift_content_insert_enclosing_block(string $content, int $at): array|false
{
    $head = substr($content, 0, $at);
    preg_match_all('~<!--\s+(/?)wp:([a-z][a-z0-9_-]*(?:/[a-z][a-z0-9_-]*)?)(\s+\{.*?\})?\s+(/?)-->~s', $head, $tokens, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    $stack = [];
    foreach ($tokens as $token) {
        $name = $token[2][0];
        if ($token[1][0] === '/') {
            // Close the innermost block of that name; a stray closer is ignored.
            for ($i = count($stack) - 1; $i >= 0; $i--) {
                if ($stack[$i]['name'] === $name) {
                    array_splice($stack, $i);
                    break;
                }
            }
        } elseif (($token[4][0] ?? '') !== '/') {
            $stack[] = ['name' => $name, 'json' => $token[3][0] ?? '', 'offset' => $token[3][1] ?? -1];
        }
    }
    return end($stack);
}

/**
 * Wraps the one <img> whose src is $img in <picture> with a <source> for the narrow layout in $srcset (an image in this
 * site's media library, $width × $height CSS pixels, shown when $media matches), so a phone downloads only that file;
 * data-article-photo-full on the source tells the photo viewer to open it. The <img> is left as it is. When the <img> is
 * already in a <picture> with one <source>, that source is updated instead (its old type dropped), and when it already
 * carries these values the content comes back unchanged, so the item can be sent again. Only classic HTML, core/html
 * and core/image blocks are changed, the last turned into core/html; an <img> in any other block (a cover, media & text)
 * is refused. Tags are found with WordPress's HTML tag
 * processor, so a src in another attribute, a comment or a script is never taken for an image.
 */
function boblift_content_insert_picture(string $content, string $img, string $srcset, $width, $height, string $media): string|WP_Error
{
    $bad_url = static fn(string $url): bool => $url === '' || preg_match('~[\s<>"\'\x00,]~', $url) === 1;
    if ($bad_url($img) || $bad_url($srcset) || $img === $srcset) {
        return new WP_Error('boblift_insert_picture', 'A "picture" item needs the <img> src in "picture" and a different phone file in "srcset" (one URL: no spaces, commas, "<", ">" or quotes).', ['status' => 400]);
    }
    if (preg_match('~^(/(?!/)|https?://)~i', $srcset) !== 1) {
        return new WP_Error('boblift_insert_picture', 'The "srcset" file must be a root-relative (/wp-content/…) or absolute http(s) URL.', ['status' => 400]);
    }
    $size = static fn($v): int => (is_int($v) || (is_string($v) && preg_match('/^\d{1,5}$/', $v) === 1)) && (int) $v >= 1 && (int) $v <= 10000 ? (int) $v : 0;
    $width = $size($width);
    $height = $size($height);
    if ($width === 0 || $height === 0) {
        return new WP_Error('boblift_insert_picture', 'A "picture" item needs the phone file\'s "width" and "height" as whole numbers from 1 to 10000.', ['status' => 400]);
    }
    if (preg_match('~^\((?:max|min)-width: ?\d{2,4}px\)$~', $media) !== 1) {
        return new WP_Error('boblift_insert_picture', 'A "picture" item\'s "media" must read "(max-width: Npx)" or "(min-width: Npx)".', ['status' => 400]);
    }
    $absolute = $srcset;
    if (str_starts_with($srcset, '/')) {
        $home = wp_parse_url(home_url());
        if (!is_array($home) || empty($home['host'])) {
            return new WP_Error('boblift_insert_picture', 'The site address could not be read to resolve the phone file.', ['status' => 500]);
        }
        $absolute = ($home['scheme'] ?? 'https') . '://' . $home['host'] . (isset($home['port']) ? ':' . $home['port'] : '') . $srcset;
    }
    $file_id = (int) attachment_url_to_postid($absolute);
    if ($file_id <= 0 || !wp_attachment_is_image($file_id)) {
        return new WP_Error('boblift_insert_picture', sprintf('"%s" is not an image in this site\'s media library.', $srcset), ['status' => 400]);
    }
    $want = ['media' => $media, 'srcset' => $srcset, 'width' => (string) $width, 'height' => (string) $height, 'data-article-photo-full' => $srcset];

    // Pass 1: find the <img> and, if it is in a <picture>, that picture's number and its <source> tags.
    $found = 0;
    $in_picture = -1;
    $sources = [];
    $pictures = -1;
    $open = -1;
    $scan = new WP_HTML_Tag_Processor($content);
    while ($scan->next_tag(['tag_closers' => 'visit'])) {
        $tag = $scan->get_tag();
        if ($tag === 'PICTURE') {
            if ($scan->is_tag_closer()) {
                $open = -1;
            } else {
                $open = ++$pictures;
                $sources[$open] = [];
            }
            continue;
        }
        if ($scan->is_tag_closer()) {
            continue;
        }
        if ($tag === 'SOURCE' && $open >= 0) {
            $attrs = [];
            foreach (array_keys($want) as $name) {
                $value = $scan->get_attribute($name);
                $attrs[$name] = is_string($value) ? $value : null;
            }
            $sources[$open][] = $attrs;
        } elseif ($tag === 'IMG' && $scan->get_attribute('src') === $img) {
            $found++;
            $in_picture = $open;
        }
    }
    if ($found === 0) {
        return new WP_Error('boblift_insert_picture', sprintf('No <img> has the src "%s".', $img), ['status' => 400]);
    }
    if ($found > 1) {
        return new WP_Error('boblift_insert_picture', sprintf('%d <img> tags have the src "%s"; it must be exactly one.', $found, $img), ['status' => 400]);
    }

    if ($in_picture >= 0) {
        if (count($sources[$in_picture]) !== 1) {
            return new WP_Error('boblift_insert_picture', sprintf('This image is already in a <picture> with %d <source> tags; only one can be updated safely.', count($sources[$in_picture])), ['status' => 400]);
        }
        if ($sources[$in_picture][0] === $want) {
            return $content;
        }
        // Pass 2: point that picture's one source at the new file.
        $edit = new WP_HTML_Tag_Processor($content);
        $pictures = -1;
        $open = -1;
        $marker = 'data-boblift-swap-' . bin2hex(random_bytes(6));
        while ($edit->next_tag(['tag_closers' => 'visit'])) {
            $tag = $edit->get_tag();
            if ($tag === 'PICTURE') {
                $open = $edit->is_tag_closer() ? -1 : ++$pictures;
                continue;
            }
            if ($tag === 'SOURCE' && !$edit->is_tag_closer() && $open === $in_picture) {
                foreach ($want as $name => $value) {
                    $edit->set_attribute($name, $value);
                }
                // A type left from the old file (image/avif, say) would make browsers skip the new one.
                $edit->remove_attribute('type');
                $edit->set_attribute($marker, true);
                break;
            }
        }
        $content = $edit->get_updated_html();
        $at = strpos($content, ' ' . $marker);
        if ($at === false) {
            return new WP_Error('boblift_insert_picture', 'The picture source could not be located after the update.', ['status' => 500]);
        }
        $content = substr_replace($content, '', $at, strlen($marker) + 1);
        return boblift_content_insert_picture_block($content, $at);
    }

    // Pass 2: mark the <img>. A new attribute is written straight after the tag name, so the tag starts just before it.
    $marker = 'data-boblift-swap-' . bin2hex(random_bytes(6));
    $edit = new WP_HTML_Tag_Processor($content);
    while ($edit->next_tag('img')) {
        if ($edit->get_attribute('src') === $img) {
            $edit->set_attribute($marker, true);
            break;
        }
    }
    $content = $edit->get_updated_html();
    $at = strpos($content, ' ' . $marker);
    if ($at === false || $at < 4 || strcasecmp(substr($content, $at - 4, 4), '<img') !== 0) {
        return new WP_Error('boblift_insert_picture', 'The image could not be located to wrap it.', ['status' => 500]);
    }
    $content = substr_replace($content, '', $at, strlen($marker) + 1);
    $start = $at - 4;
    // The whole start tag, attribute values quoted or not (the tag processor has already read it as one tag).
    if (preg_match('~\G<img(?:\s+[^\s"\'>/=]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?)*\s*/?>~i', $content, $tag, 0, $start) !== 1) {
        return new WP_Error('boblift_insert_picture', 'The image tag could not be read to wrap it.', ['status' => 500]);
    }
    $source = '<source';
    foreach ($want as $name => $value) {
        $source .= ' ' . $name . '="' . esc_attr($value) . '"';
    }
    $source .= '>';
    $content = substr_replace($content, '<picture>' . $source . $tag[0] . '</picture>', $start, strlen($tag[0]));
    return boblift_content_insert_picture_block($content, $start);
}

/**
 * Keeps the block markup around the picture change at byte offset $at valid. Classic HTML and a core/html block need
 * nothing. A core/image block's saved markup can never hold <picture>, so the block editor would call it invalid and
 * could drop the phone layout on recovery; that one block becomes a core/html block instead (same HTML, its image
 * attributes dropped with the old comment). An image block is converted only when every attribute is one whose effect is
 * already in its saved markup (id, sizeSlug, linkDestination, align, className, width, height, aspectRatio, scale, and metadata holding only the
 * editor's block name);
 * one with lightbox, bindings, style or other render-time attributes is refused. Any other block keeps the image in its
 * own attributes and is refused.
 */
function boblift_content_insert_picture_block(string $content, int $at): string|WP_Error
{
    $block = boblift_content_insert_enclosing_block($content, $at);
    if ($block === false || in_array($block['name'], ['html', 'core/html'], true)) {
        return $content;
    }
    if (!in_array($block['name'], ['image', 'core/image'], true)) {
        return new WP_Error('boblift_insert_picture', sprintf('This image is inside a "%s" block, whose own attributes keep the image; only classic HTML, HTML blocks and image blocks can take a picture.', $block['name']), ['status' => 400]);
    }
    // The opener is the last image-block comment before $at; an image block has no inner blocks, so its closer is the
    // first image-block closer after $at.
    $head = substr($content, 0, $at);
    if (preg_match_all('~<!--\s+wp:(?:core/)?image(?:\s+\{.*?\})?\s+-->~s', $head, $open, PREG_OFFSET_CAPTURE) < 1
        || preg_match('~<!--\s+/wp:(?:core/)?image\s+-->~', $content, $close, PREG_OFFSET_CAPTURE, $at) !== 1) {
        return new WP_Error('boblift_insert_picture', 'The image block around this image could not be read to turn it into an HTML block.', ['status' => 500]);
    }
    $opener = end($open[0]);
    // Only attributes whose effect is already in the saved markup (or that only the editor reads) may be dropped with
    // the comment. Anything WordPress applies when it renders the block (lightbox, block bindings, duotone and other
    // styles, block metadata) would be lost silently as HTML, so such a block is refused rather than converted.
    $json = trim((string) preg_replace('~^<!--\s+wp:(?:core/)?image\s*|\s*-->$~s', '', $opener[0]));
    $attrs = $json === '' ? [] : json_decode($json, true);
    $safe = ['id', 'sizeSlug', 'linkDestination', 'align', 'className', 'width', 'height', 'aspectRatio', 'scale'];
    $extra = is_array($attrs) ? array_diff(array_keys($attrs), $safe) : ['(unreadable attributes)'];
    // Block metadata that only names the block in the editor's list view is safe to drop; anything else in it is not.
    if (is_array($attrs) && isset($attrs['metadata']) && is_array($attrs['metadata']) && array_diff(array_keys($attrs['metadata']), ['name']) === []) {
        $extra = array_diff($extra, ['metadata']);
    }
    if ($extra !== []) {
        return new WP_Error('boblift_insert_picture', sprintf('This image block has attributes WordPress applies when it renders the block (%s); turning it into an HTML block would drop them, so it is left alone.', implode(', ', $extra)), ['status' => 400]);
    }
    $content = substr_replace($content, '<!-- /wp:html -->', $close[0][1], strlen($close[0][0]));
    return substr_replace($content, '<!-- wp:html -->', $opener[1], strlen($opener[0]));
}

/**
 * Points the one <video> whose src is $old at $new and, when $poster is given, sets its poster. Both must be
 * root-relative or absolute http(s) URLs. Only classic HTML and core/html blocks are swapped; a <video> in any other
 * block (core/video keeps the attachment in its attributes) is refused. Tags are found with WordPress's HTML tag
 * processor, so a src in another attribute, a comment or a script is never touched. Done already (content returned
 * unchanged) when no <video> has $old and one has $new.
 */
function boblift_content_insert_video(string $content, string $old, string $new, ?string $poster): string|WP_Error
{
    $bad_url = static fn(string $url): bool => $url === '' || preg_match('~[\s<>"\'\x00]~', $url) === 1;
    if ($bad_url($old) || $bad_url($new) || $old === $new || ($poster !== null && $bad_url($poster))) {
        return new WP_Error('boblift_insert_video', 'A "video" item needs the current src in "video" and a different new src in "src", and "poster" if sent, with no spaces, "<", ">" or quotes.', ['status' => 400]);
    }
    foreach ($poster === null ? [$new] : [$new, $poster] as $url) {
        if (preg_match('~^(/(?!/)|https?://)~i', $url) !== 1) {
            return new WP_Error('boblift_insert_video', 'The new "src" and "poster" must be root-relative (/wp-content/…) or absolute http(s) URLs.', ['status' => 400]);
        }
    }
    $found = 0;
    $done = false;
    $scan = new WP_HTML_Tag_Processor($content);
    while ($scan->next_tag('video')) {
        $src = $scan->get_attribute('src');
        if ($src === $old) {
            $found++;
        } elseif ($src === $new) {
            $done = true;
        }
    }
    if ($found === 0) {
        return $done ? boblift_content_insert_video_jsonld($content, $old, $new) : new WP_Error('boblift_insert_video', sprintf('No <video> has the src "%s".', $old), ['status' => 400]);
    }
    if ($found > 1) {
        return new WP_Error('boblift_insert_video', sprintf('%d <video> tags have the src "%s"; it must be exactly one.', $found, $old), ['status' => 400]);
    }
    // A one-off boolean attribute marks the swapped <video> so its offset can be found in the result, then is removed.
    $marker = 'data-boblift-swap-' . bin2hex(random_bytes(6));
    $edit = new WP_HTML_Tag_Processor($content);
    while ($edit->next_tag('video')) {
        if ($edit->get_attribute('src') !== $old) {
            continue;
        }
        $edit->set_attribute('src', $new);
        if ($poster !== null) {
            $edit->set_attribute('poster', $poster);
        }
        $edit->set_attribute($marker, true);
        break;
    }
    $content = $edit->get_updated_html();
    $at = strpos($content, ' ' . $marker);
    if ($at === false) {
        return new WP_Error('boblift_insert_video', 'The video could not be located after the swap.', ['status' => 500]);
    }
    $content = substr_replace($content, '', $at, strlen($marker) + 1);
    $block = boblift_content_insert_enclosing_block($content, $at);
    if ($block !== false && !in_array($block['name'], ['html', 'core/html'], true)) {
        return new WP_Error('boblift_insert_video', sprintf('This video is inside a "%s" block, whose own attributes keep the video; only classic HTML and HTML blocks can be swapped.', $block['name']), ['status' => 400]);
    }
    return boblift_content_insert_video_jsonld($content, $old, $new);
}

/**
 * The body's own JSON-LD (the <script type="application/ld+json"> blocks the theme prints in the head) describes the
 * same video, so a string value that decodes to exactly the old URL (a VideoObject contentUrl) is pointed at the new one
 * too, written with slashes escaped or not as the old one was. Every JSON string token is decoded for the comparison, so
 * \/ or \u escapes in the stored text still match; object keys, longer strings that merely contain the URL, and
 * anything outside those scripts (comments and other script types included) stay as they are.
 */
function boblift_content_insert_video_jsonld(string $content, string $old, string $new): string
{
    if (stripos($content, 'application/ld+json') === false) {
        return $content;
    }
    // The tag processor reads the real type attribute (not data-type) and never enters a comment.
    $scripts = new WP_HTML_Tag_Processor($content);
    $changed = false;
    while ($scripts->next_tag('script')) {
        if (strtolower(trim((string) $scripts->get_attribute('type'))) !== 'application/ld+json') {
            continue;
        }
        $json = $scripts->get_modifiable_text();
        $swapped = (string) preg_replace_callback(
            // Every string, keys included, is consumed in turn so the scan never starts inside one; a key (followed by
            // a colon) is left alone.
            '~"(?:[^"\\\\]++|\\\\.)*+"(\s*:)?~s',
            static function (array $token) use ($old, $new): string {
                if (isset($token[1]) || json_decode($token[0]) !== $old) {
                    return $token[0];
                }
                $flags = JSON_UNESCAPED_UNICODE | (str_contains($token[0], '\\/') ? 0 : JSON_UNESCAPED_SLASHES);
                return (string) json_encode($new, $flags);
            },
            $json
        );
        if ($swapped !== $json && $scripts->set_modifiable_text($swapped)) {
            $changed = true;
        }
    }
    return $changed ? $scripts->get_updated_html() : $content;
}

function boblift_content_insert_after(string $content, string $after, string $html): string|WP_Error
{
    $html = trim($html);
    if ($after === '' || $html === '') {
        return new WP_Error('boblift_insert_empty', 'Send both "after" and "html".', ['status' => 400]);
    }
    if (str_contains($content, $html)) {
        return $content;
    }
    $count = substr_count($content, $after);
    if ($count !== 1) {
        return new WP_Error('boblift_insert_anchor', sprintf('The "after" snippet occurs %d times; it must occur exactly once.', $count), ['status' => 400]);
    }
    // The snippet's position is its first text, so tags it opens count as its ancestors.
    preg_match('~^(?:\s*<[^>]+>)*~', $after, $lead);
    $end = boblift_content_insert_boundary($content, strpos($content, $after) + strlen($lead[0]));
    if ($end === null) {
        return new WP_Error('boblift_insert_element', 'The snippet is not inside a paragraph, heading, list or table whose end can be found.', ['status' => 400]);
    }
    // Keep block markup valid: step past the block's closing comment when one comes next.
    if (preg_match('~\G\s*<!-- /wp:[a-z0-9/-]+ -->~', $content, $comment, 0, $end)) {
        $end += strlen($comment[0]);
    }
    return substr($content, 0, $end) . "\n" . $html . substr($content, $end);
}

/**
 * Where new content can go for text at $pos: after the outermost list, table, blockquote or figure holding it (a
 * paragraph inside a list item, a cell, a quote or a block's figure wrapper is no place for it), else after the
 * innermost paragraph or heading holding it. Returns the offset just past that element's closing tag, or null when
 * there is no such element or it is never closed.
 */
function boblift_content_insert_boundary(string $content, int $pos): ?int
{
    $void = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];
    // Comments and script or style bodies hold no live tags: blank them out, keeping every offset.
    $scan = preg_replace_callback(
        '~<!--.*?-->|(?<=<script)\b[^>]*>.*?(?=</script>)|(?<=<style)\b[^>]*>.*?(?=</style>)~is',
        static fn(array $m): string => str_repeat(' ', strlen($m[0])),
        $content
    );
    preg_match_all('~<(/?)([a-z][a-z0-9]*)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*?(/?)>~i', $scan, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    $stack = [];
    $target = null;
    foreach ($tags as $tag) {
        $offset = $tag[0][1];
        $name = strtolower($tag[2][0]);
        $closing = $tag[1][0] === '/';
        if ($offset >= $pos && $target === null) {
            // The stack now holds the snippet's ancestors: pick the element to insert after.
            foreach ($stack as $depth => $open) {
                if (in_array($open, ['ul', 'ol', 'table', 'blockquote', 'figure'], true)) {
                    $target = $depth;
                    break;
                }
            }
            if ($target === null) {
                foreach (array_reverse($stack, true) as $depth => $open) {
                    if (preg_match('~^(p|h[1-6])$~', $open)) {
                        $target = $depth;
                        break;
                    }
                }
            }
            if ($target === null) {
                return null;
            }
        }
        if (in_array($name, $void, true) || $tag[3][0] === '/') {
            continue;
        }
        if (!$closing) {
            $stack[] = $name;
            continue;
        }
        // A close tag also ends anything left open inside it (an unclosed <p> or <li> in classic HTML).
        $at = array_search($name, array_reverse($stack, true), true);
        if ($at === false) {
            continue;
        }
        $stack = array_slice($stack, 0, $at);
        if ($target !== null && $at <= $target) {
            return $offset + strlen($tag[0][0]);
        }
    }
    return null;
}
