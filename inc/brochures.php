<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Downloadable brochures. The PDFs live in assets/downloads/ and are built from the print brochures
 * (contact block already carries the public phone number). Copy comes from inc/site-ui-sections/brochures.php.
 * "pages" is the PDF page count (each PDF page is a two-page spread, except the spider leaflet).
 * A brochure with "attachment" lives in the media library instead: the value is the attachment's slug, and the card
 * only shows once that PDF has been uploaded (so the theme can ship before the file).
 */
function boblift_brochure_files(): array
{
    return [
        'truck' => ['file' => 'bob-lift-truck-mounted-cranes-2026.pdf', 'cover' => 'images/brochures/bob-lift-truck-mounted-cranes-2026-cover.webp', 'pages' => 22],
        'marine' => ['file' => 'bob-lift-marine-cranes-2026.pdf', 'cover' => 'images/brochures/bob-lift-marine-cranes-2026-cover.webp', 'pages' => 12],
        'spider' => ['file' => 'bob-lift-spider-cranes-2026.pdf', 'cover' => 'images/brochures/bob-lift-spider-cranes-2026-cover.webp', 'pages' => 2],
        'electric' => [
            'attachment' => 'bob-lift-electric-mini-cranes-2026', 'file' => 'bob-lift-electric-mini-cranes-2026.pdf', 'cover' => 'images/brochures/bob-lift-electric-mini-cranes-2026-cover.webp', 'pages' => 8,
            'languages' => boblift_brochure_language_editions('bob-lift-electric-mini-cranes-2026', 'images/brochures/bob-lift-electric-mini-cranes-2026-cover', ['zh', 'ja', 'es', 'fr', 'ru', 'ar']),
        ],
        'forklift' => [
            'attachment' => 'bob-lift-forklift-fly-jib-cranes-2026-12-04', 'file' => 'bob-lift-forklift-fly-jib-cranes-2026-12-04.pdf', 'cover' => 'images/brochures/bob-lift-forklift-fly-jib-cranes-2026-cover.webp', 'pages' => 10,
            'languages' => boblift_brochure_language_editions('bob-lift-forklift-fly-jib-cranes-2026-12-04', 'images/brochures/bob-lift-forklift-fly-jib-cranes-2026-cover', ['zh', 'ja', 'es', 'fr', 'ru', 'ar']),
        ],
    ];
}

/**
 * Translated editions of one brochure: media-library slug and file "<base>-<lang>", cover "<cover>-<lang>.webp".
 * A language page shows its own edition once that PDF is in the media library, and the English one until then.
 */
function boblift_brochure_language_editions(string $base, string $cover, array $languages): array
{
    $editions = [];
    foreach ($languages as $language) {
        $editions[$language] = ['attachment' => $base . '-' . $language, 'file' => $base . '-' . $language . '.pdf', 'cover' => $cover . '-' . $language . '.webp'];
    }
    return $editions;
}

/** Language of a brochure edition as its card chip shows it, in that language. */
function boblift_brochure_language_label(string $language): string
{
    $labels = ['zh' => '中文', 'ja' => '日本語', 'es' => 'Español', 'fr' => 'Français', 'ru' => 'Русский', 'ar' => 'العربية'];
    return $labels[$language] ?? '';
}

/**
 * The edition of a brochure for the page's language: the definition with that language's attachment, file and cover,
 * plus "language" (the chip label). Falls back to the English definition when there is no edition or its PDF is missing.
 */
function boblift_brochure_definition_for_language(array $definition): array
{
    $language = function_exists('boblift_current_language_slug') ? boblift_current_language_slug() : '';
    $edition = $language !== '' && $language !== 'en' ? ($definition['languages'][$language] ?? null) : null;
    unset($definition['languages']);
    if (is_array($edition) && boblift_brochure_source(array_replace($definition, $edition))) {
        $definition = array_replace($definition, $edition);
        $definition['language'] = boblift_brochure_language_label($language);
    }
    return $definition;
}

/** Brochure family for one category slug (any language), or '' when no brochure covers it. */
function boblift_brochure_family_of_slug(string $slug): string
{
    if ($slug === '') {
        return '';
    }
    $term = function_exists('get_term_by') ? get_term_by('slug', $slug, 'product_category') : false;
    $family = boblift_brochure_family_of_source_slug($term instanceof WP_Term && function_exists('boblift_source_term_slug') ? boblift_source_term_slug($term) : $slug);
    // A subcategory an editor added under a covered category (e.g. heavy-duty under truck cranes) takes its ancestor's brochure.
    if ($family === '' && $term instanceof WP_Term && function_exists('get_ancestors')) {
        foreach (get_ancestors($term->term_id, 'product_category', 'taxonomy') as $ancestor_id) {
            $ancestor = get_term($ancestor_id, 'product_category');
            if ($ancestor instanceof WP_Term) {
                $family = boblift_brochure_family_of_source_slug(function_exists('boblift_source_term_slug') ? boblift_source_term_slug($ancestor) : $ancestor->slug);
                if ($family !== '') {
                    break;
                }
            }
        }
    }
    return $family;
}

function boblift_brochure_family_of_source_slug(string $source): string
{
    if ($source === 'marine-crane' || str_ends_with($source, 'marine-cranes')) {
        return 'marine';
    }
    if ($source === 'spider-cranes') {
        return 'spider';
    }
    if ($source === 'electric-mini-cranes') {
        return 'electric';
    }
    if ($source === 'forklift-fly-jib-cranes') {
        return 'forklift';
    }
    if ($source === 'truck-mounted-crane' || str_ends_with($source, 'truck-mounted-cranes') || in_array($source, ['pickup-cranes', 'timber-cranes'], true)) {
        return 'truck';
    }
    return '';
}

/** Brochure families that apply to a product, from its categories. */
function boblift_brochure_families_for_product(array $product): array
{
    $slugs = array_values(array_unique(array_filter(array_map('strval', (array) ($product['categories'] ?? [($product['category'] ?? '')])))));
    $families = [];
    foreach ($slugs as $slug) {
        $family = boblift_brochure_family_of_slug($slug);
        if ($family !== '') {
            $families[$family] = true;
        }
    }
    return array_keys($families);
}

function boblift_brochure_items(array $families = []): array
{
    $ui = boblift_site_ui('brochures');
    $copy = is_array($ui['items'] ?? null) ? $ui['items'] : [];
    $items = [];
    foreach (boblift_brochure_files() as $key => $definition) {
        if ($families && !in_array($key, $families, true)) {
            continue;
        }
        $definition = boblift_brochure_definition_for_language($definition);
        $source = boblift_brochure_source($definition);
        if (!$source) {
            continue;
        }
        $items[$key] = [
            'key' => $key,
            'title' => (string) ($copy[$key]['title'] ?? $key),
            'text' => (string) ($copy[$key]['text'] ?? ''),
            'url' => $source['url'],
            'file' => $definition['file'],
            'cover' => boblift_asset($definition['cover']),
            'pages' => (int) $definition['pages'],
            'size' => $source['size'],
            'language' => (string) ($definition['language'] ?? ''),
        ];
    }
    return $items;
}

/** Where a brochure's PDF is: url and formatted size, or null when the file is not there (yet). */
function boblift_brochure_source(array $definition): ?array
{
    $slug = (string) ($definition['attachment'] ?? '');
    if ($slug === '') {
        $path = get_template_directory() . '/assets/downloads/' . $definition['file'];
        return is_readable($path) ? ['url' => boblift_asset('downloads/' . $definition['file']), 'size' => size_format((int) filesize($path), 1)] : null;
    }
    static $found = [];
    if (!array_key_exists($slug, $found)) {
        $found[$slug] = null;
        $ids = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'name' => $slug, 'post_mime_type' => 'application/pdf', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => true, 'suppress_filters' => true]);
        $id = (int) ($ids[0] ?? 0);
        $url = $id ? (string) wp_get_attachment_url($id) : '';
        if ($url !== '') {
            $meta = wp_get_attachment_metadata($id);
            $bytes = (int) (is_array($meta) ? ($meta['filesize'] ?? 0) : 0);
            if (!$bytes) {
                $file = get_attached_file($id);
                $bytes = $file && is_readable($file) ? (int) filesize($file) : 0;
            }
            $found[$slug] = ['url' => $url, 'size' => $bytes ? size_format($bytes, 1) : ''];
        }
    }
    return $found[$slug];
}

/**
 * "Get a quote for this range": opens the inquiry modal with the brochure (or, on a product page, the product) already
 * picked, its cover as the thumbnail. The PDF itself stays a free download with no form in front of it.
 */
function boblift_brochure_quote_button(array $item, array $args, string $class): string
{
    $ui = boblift_site_ui('brochures');
    $title = (string) (($args['product'] ?? '') !== '' ? $args['product'] : $item['title']);
    $slug = (string) ($args['product_slug'] ?? '');
    $products = [[
        'title' => $title,
        'slug' => $slug,
        'image' => (string) ($item['cover'] ?? ''),
        'category' => (string) $item['title'],
    ]];
    return sprintf(
        '<button class="%s" type="button" data-inquiry-modal-open data-inquiry-source="%s" data-inquiry-product="%s" data-inquiry-product-slug="%s" data-inquiry-products="%s">%s</button>',
        esc_attr($class),
        esc_attr('产品手册询价'),
        esc_attr($title),
        esc_attr($slug),
        esc_attr((string) wp_json_encode($products, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
        esc_html((string) ($ui['quoteLabel'] ?? 'Get a quote for this range'))
    );
}

/**
 * Renders the brochure cards. Args: context ('archive' | 'product'), families (keys to show, empty = all),
 * product and product_slug (on a product page, the product the quote button asks about; elsewhere it asks about the brochure itself).
 * On the archive the block follows the category filter: data-brochure-map maps every category slug to its family.
 */
function boblift_render_brochures(array $args = []): void
{
    $context = (string) ($args['context'] ?? 'archive');
    $families = array_values(array_filter(array_map('strval', (array) ($args['families'] ?? []))));
    if ($context !== 'archive' && !$families) {
        return;
    }
    $items = boblift_brochure_items($context === 'archive' ? [] : $families);
    if (!$items) {
        return;
    }
    $ui = boblift_site_ui('brochures');
    $is_archive = $context === 'archive';
    $title = (string) ($is_archive ? ($ui['archiveTitle'] ?? 'Download the BOB-LIFT brochures') : ($ui['productTitle'] ?? 'Download the brochure for this range'));
    $map = [];
    if ($is_archive) {
        foreach (boblift_categories() as $category) {
            $slug = (string) ($category['slug'] ?? '');
            $family = boblift_brochure_family_of_slug($slug);
            if ($slug !== '') {
                $map[$slug] = $family;
            }
        }
        foreach (boblift_product_category_hierarchy() as $group) {
            $parent = (string) ($group['slug'] ?? '');
            if ($parent !== '' && !isset($map[$parent])) {
                $map[$parent] = boblift_brochure_family_of_slug($parent);
            }
        }
    }
    $initial_family = $is_archive && !empty($args['initial_category']) ? ($map[(string) $args['initial_category']] ?? '') : '';
    $hide_all = $is_archive && !empty($args['initial_category']) && $initial_family === '';
    $wrapper = ($is_archive ? 'mt-10 scroll-mt-24 lg:mt-14' : 'scroll-mt-24 rounded border border-[#DDE7F2] bg-white p-6 shadow-card md:p-8') . ($hide_all ? ' hidden' : '');
    $card_bg = $is_archive ? 'bg-white' : 'bg-[#F8FAFC]';
    $single = !$is_archive && count($items) === 1;
    ?>
    <section id="brochures" class="<?php echo esc_attr($wrapper); ?>" data-brochures<?php echo $is_archive ? ' data-brochure-map="' . esc_attr(wp_json_encode($map, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '"' : ''; ?><?php echo $initial_family !== '' ? ' data-brochure-single' : ''; ?> aria-labelledby="brochures-title">
        <?php if ($single) :
            $item = current($items);
            $download_title = str_replace('{title}', $item['title'], (string) ($ui['downloadTitleTemplate'] ?? 'Download {title} as PDF'));
            $meta = [
                (string) ($ui['pdfLabel'] ?? 'PDF'),
                (string) (($item['language'] ?? '') !== '' ? $item['language'] : ($ui['languageLabel'] ?? 'EN')),
                str_replace('{count}', (string) $item['pages'], (string) ($ui['pagesLabel'] ?? '{count} pages')),
                (string) $item['size'],
            ];
            $meta = array_values(array_filter($meta, 'strlen'));
            ?>
            <?php // On a product page the one brochure is the whole block: its cover beside its title, no card inside the card. ?>
            <div class="grid grid-cols-[88px_minmax(0,1fr)] items-start gap-5 sm:grid-cols-[140px_minmax(0,1fr)] sm:items-center sm:gap-8 lg:grid-cols-[170px_minmax(0,1fr)] lg:gap-12" data-brochure-card data-brochure-family="<?php echo esc_attr($item['key']); ?>">
                <a class="block" href="<?php echo esc_url($item['url']); ?>" download="<?php echo esc_attr($item['file']); ?>" tabindex="-1" aria-hidden="true">
                    <img class="aspect-[520/711] w-full rounded-sm border border-line bg-white object-cover shadow-card" src="<?php echo esc_url($item['cover']); ?>" width="520" height="711" alt="" loading="lazy" decoding="async">
                </a>
                <div class="min-w-0">
                    <p class="boblift-kicker"><?php echo esc_html((string) ($ui['label'] ?? 'Brochures')); ?></p>
                    <h2 id="brochures-title" class="mt-2 text-[clamp(1.25rem,2vw,2rem)] font-black leading-[1.12] tracking-[-0.015em] text-[#071f42]"><?php echo esc_html($item['title']); ?></h2>
                    <p class="mt-3 max-w-2xl text-sm font-normal leading-7 text-slate-600 md:text-base"><?php echo esc_html($item['text']); ?></p>
                    <p class="mt-3 text-[11px] font-black uppercase tracking-[0.1em] text-slate-500"><?php echo esc_html(implode(' · ', $meta)); ?></p>
                    <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2">
                        <a class="inline-flex h-11 items-center justify-center gap-2 rounded-sm bg-navy px-5 text-sm font-black text-white transition hover:bg-[#0b2d5b]" href="<?php echo esc_url($item['url']); ?>" download="<?php echo esc_attr($item['file']); ?>" title="<?php echo esc_attr($download_title); ?>"><?php echo boblift_icon('download', 'h-4 w-4'); ?><?php echo esc_html((string) ($ui['downloadLabel'] ?? 'Download PDF')); ?></a>
                        <?php echo boblift_brochure_quote_button($item, $args, 'inline-flex h-11 items-center text-sm font-black text-blue-700 transition hover:text-navy'); ?>
                    </div>
                </div>
            </div>
        <?php else : ?>
        <div class="max-w-3xl">
            <p class="section-label"><?php echo esc_html((string) ($ui['label'] ?? 'Brochures')); ?></p>
            <h2 id="brochures-title" class="<?php echo $is_archive ? 'mt-2 text-2xl font-black leading-tight tracking-[-0.015em] text-ink md:text-3xl' : 'mt-3 text-[clamp(1.6rem,2.4vw,2.5rem)] font-black leading-[1.08] tracking-[-0.015em] text-[#071f42]'; ?>"><?php echo esc_html($title); ?></h2>
            <p class="mt-3 text-sm font-normal leading-7 text-slate-600 md:text-base"><?php echo esc_html((string) ($ui['text'] ?? '')); ?></p>
        </div>
        <div class="mt-6 grid gap-4 <?php echo $is_archive ? 'md:grid-cols-2 min-[1700px]:grid-cols-3' : 'md:grid-cols-2 xl:grid-cols-3'; ?>" data-brochure-grid>
            <?php
            // Equal columns on every row: a short last row keeps its cards at column width instead of stretching one across, so buttons and covers line up with the row above.
            foreach ($items as $item) :
                $hidden = $is_archive && $initial_family !== '' && $initial_family !== $item['key'];
                $download_title = str_replace('{title}', $item['title'], (string) ($ui['downloadTitleTemplate'] ?? 'Download {title} as PDF'));
                $meta = [
                    (string) ($ui['pdfLabel'] ?? 'PDF'),
                    (string) (($item['language'] ?? '') !== '' ? $item['language'] : ($ui['languageLabel'] ?? 'EN')),
                    str_replace('{count}', (string) $item['pages'], (string) ($ui['pagesLabel'] ?? '{count} pages')),
                    (string) $item['size'],
                ];
                $meta = array_values(array_filter($meta, 'strlen'));
                ?>
                <?php // Phones: the cover beside the chips and title, then the text and the two actions across the full card width. From 640px the cover takes its own column. ?>
                <article class="boblift-brochure-card <?php echo $hidden ? 'hidden' : 'flex'; ?> rounded border border-line <?php echo esc_attr($card_bg); ?> p-4 shadow-card" data-brochure-card data-brochure-family="<?php echo esc_attr($item['key']); ?>">
                    <a class="boblift-brochure-card-cover block" data-brochure-cover href="<?php echo esc_url($item['url']); ?>" download="<?php echo esc_attr($item['file']); ?>" tabindex="-1" aria-hidden="true">
                        <img class="aspect-[520/711] w-full rounded-sm border border-line bg-white object-cover" src="<?php echo esc_url($item['cover']); ?>" width="520" height="711" alt="" loading="lazy" decoding="async">
                    </a>
                    <div class="boblift-brochure-card-head min-w-0">
                        <ul class="flex flex-wrap gap-1.5" aria-label="<?php echo esc_attr($item['title']); ?>">
                            <?php foreach ($meta as $chip) : ?>
                                <li class="rounded-sm border border-line bg-white px-2 py-0.5 text-[11px] font-black uppercase tracking-[0.08em] text-slate-500"><?php echo esc_html($chip); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <h3 class="mt-3 text-lg font-black leading-snug text-ink"><?php echo esc_html($item['title']); ?></h3>
                    </div>
                    <p class="boblift-brochure-card-text min-w-0 text-sm font-normal leading-6 text-slate-600"><?php echo esc_html($item['text']); ?></p>
                    <div class="boblift-brochure-card-actions flex min-w-0 flex-wrap items-center gap-x-4 gap-y-2">
                        <a class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-sm bg-navy px-5 text-sm font-black text-white transition hover:bg-[#0b2d5b] sm:flex-none" href="<?php echo esc_url($item['url']); ?>" download="<?php echo esc_attr($item['file']); ?>" title="<?php echo esc_attr($download_title); ?>"><?php echo boblift_icon('download', 'h-4 w-4'); ?><?php echo esc_html((string) ($ui['downloadLabel'] ?? 'Download PDF')); ?></a>
                        <?php echo boblift_brochure_quote_button($item, $args, 'inline-flex h-11 shrink-0 items-center text-sm font-black text-blue-700 transition hover:text-navy'); ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php
}
