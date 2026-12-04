<?php
get_header();
the_post();

boblift_timing('ar:L5');
$ui = boblift_site_ui('newsDetail');
boblift_timing('ar:L6');
$article_ui = boblift_site_ui('newsArticle');
// Customised old sidebar copy (newsDetail.ctaTitle / ctaButton / sourceValue) is carried into the newsArticle fields by
// boblift_site_ui(); the old CTA label has no new field and is shown as it was.
// Read from what was stored (not the merged, localised defaults) so a translated default does not count as customised.
boblift_timing('ar:L10');
$stored_options = function_exists('boblift_mls_get_raw_options') ? boblift_mls_get_raw_options() : get_option('boblift_theme_options', []);
boblift_timing('ar:L11');
$legacy_cta_label = trim((string) ($stored_options['site_ui']['newsDetail']['ctaLabel'] ?? ''));
// The stored value only decides whether it was customised; the label shown is the localised one from boblift_site_ui().
boblift_timing('ar:L13');
$legacy_cta_label = in_array($legacy_cta_label, ['', 'Need help choosing a crane?', function_exists('boblift_localized_static_text') ? trim((string) boblift_localized_static_text('Need help choosing a crane?')) : ''], true) ? '' : trim((string) ($ui['ctaLabel'] ?? $legacy_cta_label));
boblift_timing('ar:L14');
$post_id = get_the_ID();
boblift_timing('ar:L15');
$localize = static fn(string $text): string => function_exists('boblift_localize_product_text_fragments') ? (string) boblift_localize_product_text_fragments($text) : $text;
boblift_timing('ar:L16');
$category_term = get_the_category($post_id)[0] ?? null;
boblift_timing('ar:L17');
$category = $category_term instanceof WP_Term ? $category_term->name : (string) ($ui['news'] ?? 'News');
boblift_timing('ar:L18');
$category = function_exists('boblift_localized_static_text') ? boblift_localized_static_text($category) : $category;
boblift_timing('ar:L19');
$title = $localize(get_the_title());
boblift_timing('ar:L20');
$excerpt = boblift_article_card_excerpt($localize(get_the_excerpt()), $title);
[$content, $toc] = boblift_news_article_toc($localize(boblift_cached_content(get_post(), static fn(): string => (string) apply_filters('the_content', get_the_content()))));
boblift_timing('ar:L22');
$show_toc = count($toc) >= 3;
boblift_timing('ar:L23');
$published = get_the_date('Y-m-d');
// Only a hand-set substantive update shows (inc/substantive-update.php); link inserts and small fixes do not move it.
boblift_timing('ar:L25');
$modified = boblift_substantive_update_date($post_id);
boblift_timing('ar:L26');
$minutes = boblift_news_reading_minutes($content);
boblift_timing('ar:L27');
$reading = str_replace('{minutes}', (string) $minutes, (string) ($article_ui['readingTemplate'] ?? '{minutes} min read'));
// The featured image leads the story unless the text already shows the same picture (most imported stories open with it).
boblift_timing('ar:L29');
$image_src = wp_get_attachment_image_src((int) get_post_thumbnail_id($post_id), 'full') ?: ['', 0, 0];
boblift_timing('ar:L30');
$image = (string) $image_src[0];
// Same picture = same upload path (year/month folder and file name), whatever the host, CDN query or size variant.
boblift_timing('ar:L32');
$image_stem = static function (string $url): string {
    $path = strtolower((string) wp_parse_url($url, PHP_URL_PATH));
    $uploads = strpos($path, '/uploads/');
    $path = $uploads !== false ? substr($path, $uploads) : $path;
    return (string) preg_replace('/(?:-scaled)?(?:-\d+x\d+)?\.[a-z0-9]+$/', '', $path);
};
preg_match_all('/<img\b[^>]*\bsrc=["\']([^"\']+)["\']/i', $content, $content_images);
boblift_timing('ar:L39');
$lead_image = $image !== '' && !in_array($image_stem($image), array_map($image_stem, $content_images[1]), true) ? $image : '';
// The featured image's caption (Media Library) shows under it, e.g. "AI-generated illustration"; translated through the static text dictionaries.
boblift_timing('ar:L41');
$lead_caption = $lead_image !== '' ? trim(wp_strip_all_tags((string) wp_get_attachment_caption((int) get_post_thumbnail_id($post_id)))) : '';
boblift_timing('ar:L42');
$lead_caption = $lead_caption !== '' && function_exists('boblift_localized_static_text') ? boblift_localized_static_text($lead_caption) : $lead_caption;
boblift_timing('ar:L43');
$news_url = boblift_url('/news');
boblift_timing('ar:L44');
$products = boblift_news_related_products($title, $content, 3, (int) $post_id);
boblift_timing('ar:L45');
$contact = boblift_contact_settings();

boblift_timing('ar:L47');
$related_count = max(0, min(3, (int) ($ui['relatedArticleCount'] ?? 3)));
boblift_timing('ar:L48');
$related_query_args = [
    'post_type' => 'post',
    'post_status' => 'publish',
    'posts_per_page' => $related_count,
    'post__not_in' => [$post_id],
    'orderby' => 'date',
    'order' => 'DESC',
    'ignore_sticky_posts' => true,
];
boblift_timing('ar:L57');
if ($category_term instanceof WP_Term) {
    $related_query_args['cat'] = (int) $category_term->term_id;
}
boblift_timing('ar:L60');
$related_query = $related_count > 0 ? new WP_Query($related_query_args) : null;
?>

<?php boblift_timing('ar:L63'); ?>
<article class="boblift-news-article page-shell pb-12 pt-5 md:pb-16 md:pt-8" aria-labelledby="news-article-title">
    <nav class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-bold text-slate-500" aria-label="<?php echo esc_attr((string) ($ui['breadcrumbLabel'] ?? 'Breadcrumb')); ?>">
        <a class="transition hover:text-blue-700" href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html((string) ($ui['home'] ?? 'Home')); ?></a>
        <span aria-hidden="true">/</span>
        <a class="transition hover:text-blue-700" href="<?php echo esc_url($news_url); ?>"><?php echo esc_html((string) ($ui['news'] ?? 'News')); ?></a>
    </nav>
    <?php
        $render_products = static function () use ($products, $localize, $article_ui): void { ?>
<?php if ($products !== []) : ?>
                <section class="rounded border border-line bg-white p-5">
                    <h2 class="text-xs font-black uppercase tracking-[0.14em] text-slate-500"><?php echo esc_html((string) ($article_ui['productsTitle'] ?? 'Products in this article')); ?></h2>
                    <ul class="mt-3 divide-y divide-line">
                        <?php foreach ($products as $product) :
                            $product_title = $localize(get_the_title($product));
                            $model = (string) get_post_meta(boblift_product_english_id($product->ID), '_model', true);
                            // Only real model codes (letters and digits, 4+ chars) not already in the title.
                            $model = strlen($model) >= 4 && preg_match('/\d/', $model) && preg_match('/[a-z]/i', $model) && stripos($product_title, $model) === false ? $model : '';
                            ?>
                            <li>
                                <a class="group flex items-center gap-3 py-3" href="<?php echo esc_url(get_permalink($product)); ?>">
                                    <span class="h-14 w-16 shrink-0 overflow-hidden rounded-sm border border-line bg-mist"><img class="h-full w-full object-contain p-1" src="<?php echo esc_url(boblift_post_thumbnail_url($product, boblift_asset('images/products/crane-accessories.png'))); ?>" alt="<?php echo esc_attr($product_title); ?>" loading="lazy" decoding="async"></span>
                                    <span class="min-w-0">
                                        <span class="line-clamp-2 text-sm font-black leading-snug text-ink transition group-hover:text-blue-700"><?php echo esc_html($product_title); ?></span>
                                        <?php if ($model !== '') : ?><span class="mt-0.5 block text-xs font-bold text-slate-500"><?php echo esc_html($model); ?></span><?php endif; ?>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <a class="mt-2 inline-flex items-center gap-2 text-sm font-bold text-navy transition hover:text-blue-700" href="<?php echo esc_url(boblift_url('/products.html')); ?>"><?php echo esc_html((string) ($article_ui['productsLink'] ?? 'View all products')); ?> <?php echo boblift_icon('arrow-right', 'h-4 w-4'); ?></a>
                </section>
            <?php endif; ?>
        <?php };
        $render_contact = static function () use ($contact, $article_ui, $legacy_cta_label): void { ?>
<?php boblift_timing('ar:L97'); ?>
<section class="rounded border border-navy bg-navy p-5 text-white">
                <?php if ($legacy_cta_label !== '') : ?><p class="mb-2 text-xs font-black uppercase tracking-[0.14em] text-white/70"><?php echo esc_html($legacy_cta_label); ?></p><?php endif; ?>
                <h2 class="text-lg font-black leading-snug"><?php echo esc_html((string) ($article_ui['contactTitle'] ?? '')); ?></h2>
                <p class="mt-2 text-sm font-normal leading-6 text-white/70"><?php echo esc_html((string) ($article_ui['contactText'] ?? '')); ?></p>
                <a class="btn-white mt-4 w-full justify-center rounded-sm" href="<?php echo esc_url(boblift_url('/contact.html#inquiry')); ?>" data-inquiry-modal-open data-inquiry-source="新闻详情"><?php echo esc_html((string) ($article_ui['contactButton'] ?? 'Get a Quote')); ?> <?php echo boblift_icon('arrow-right', 'h-4 w-4'); ?></a>
                <div class="mt-4 grid gap-2 border-t border-white/15 pt-4 text-sm font-bold">
                    <a class="inline-flex min-w-0 items-center gap-2 text-white/85 transition hover:text-white" href="<?php echo esc_url($contact['whatsappHref']); ?>" target="_blank" rel="noreferrer"><?php echo boblift_icon('whatsapp', 'h-4 w-4 shrink-0'); ?><span class="truncate"><?php echo esc_html((string) ($article_ui['whatsappLabel'] ?? 'WhatsApp')); ?> · <?php echo esc_html($contact['whatsapp']); ?></span></a>
                    <a class="inline-flex min-w-0 items-center gap-2 text-white/85 transition hover:text-white" href="mailto:<?php echo esc_attr($contact['email']); ?>"><?php echo boblift_icon('mail', 'h-4 w-4 shrink-0'); ?><span class="truncate"><?php echo esc_html($contact['email']); ?></span></a>
                </div>
            </section>
        <?php };
    ?>
    <?php /* As on the loader site: the headline opens the text column, so the side column starts level with it. */ ?>
    <div class="mt-6 grid gap-10 md:mt-8 lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-12 xl:grid-cols-[minmax(0,1fr)_20rem] xl:gap-16">
        <?php // The pictures in this column open in the photo viewer below when clicked or tapped (theme.js, data-article-photos). ?>
        <div class="min-w-0" data-article-photos>
            <header class="border-b border-line pb-6 md:pb-8">
                <?php if ($category_term instanceof WP_Term) : ?>
                    <a class="boblift-kicker transition hover:text-blue-700" href="<?php echo esc_url(add_query_arg('news_category', $category_term->slug, $news_url)); ?>"><?php echo esc_html($category); ?></a>
                <?php else : ?>
                    <p class="boblift-kicker"><?php echo esc_html($category); ?></p>
                <?php endif; ?>
                <h1 id="news-article-title" class="mt-3 text-[2rem] font-black leading-[1.1] tracking-[-0.02em] text-ink md:text-[2.625rem]"><?php echo esc_html($title); ?></h1>
                <?php if ($excerpt !== '') : ?>
                    <p class="mt-4 text-lg font-normal leading-8 text-slate-600"><?php echo esc_html($excerpt); ?></p>
                <?php endif; ?>
                <p class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm font-bold text-slate-500 lg:hidden">
                    <span><?php echo esc_html((string) ($article_ui['authorName'] ?? 'Achord Chan')); ?></span>
                    <time datetime="<?php echo esc_attr($published); ?>"><?php echo esc_html($published); ?></time>
                    <span><?php echo esc_html($reading); ?></span>
                </p>
            </header>

                <?php if ($show_toc) : ?>
                    <details class="boblift-news-toc-mobile mt-6 rounded border border-line bg-mist lg:hidden">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-black text-ink">
                            <span class="inline-flex items-center gap-2"><?php echo boblift_icon('list', 'h-4 w-4 text-slate-500'); ?><?php echo esc_html((string) ($article_ui['tocTitle'] ?? 'In this article')); ?></span>
                            <?php echo boblift_icon('chevron-down', 'boblift-news-toc-chevron h-4 w-4 text-slate-500 transition'); ?>
                        </summary>
                        <ol class="boblift-news-toc-list border-t border-line px-4 py-3">
                            <?php foreach ($toc as $item) : ?>
                                <li><a href="#<?php echo esc_attr(rawurlencode((string) $item['id'])); ?>"><?php echo esc_html($item['text']); ?></a></li>
                            <?php endforeach; ?>
                        </ol>
                    </details>
                <?php endif; ?>

            <?php if ($lead_image !== '') : ?>
                <figure class="mt-8 overflow-hidden rounded border border-line bg-mist">
                    <img class="mx-auto h-auto max-h-[min(80vh,calc(100vh-10rem))] w-auto max-w-full" <?php echo boblift_img_src($lead_image, '(min-width: 1024px) 67vw, 92vw', 1280); ?><?php if ((int) $image_src[1] > 0 && (int) $image_src[2] > 0) : ?> width="<?php echo (int) $image_src[1]; ?>" height="<?php echo (int) $image_src[2]; ?>"<?php endif; ?> alt="<?php echo esc_attr($localize(boblift_post_thumbnail_alt(get_post($post_id), $title))); ?>" data-article-photo-full="<?php echo esc_url($lead_image); ?>" fetchpriority="high" decoding="async">
                    <?php if ($lead_caption !== '') : ?>
                        <figcaption class="border-t border-line bg-white px-4 py-2 text-xs text-slate-500"><?php echo esc_html($lead_caption); ?></figcaption>
                    <?php endif; ?>
                </figure>
            <?php endif; ?>

            <div class="boblift-article-body mt-8">
                <?php echo boblift_add_article_photo_full(boblift_add_video_backdrops(wp_kses_post($content))); ?>
            </div>

            <div class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-line pt-6 text-sm font-bold text-slate-500">
                <?php if ($modified !== ''): ?>
                <span><?php echo esc_html((string) ($article_ui['updatedLabel'] ?? 'Updated')); ?> <time datetime="<?php echo esc_attr($modified); ?>"><?php echo esc_html($modified); ?></time></span>
                <?php else: ?>
                <span></span>
                <?php endif; ?>
                <a class="inline-flex items-center gap-2 text-navy transition hover:text-blue-700" href="<?php echo esc_url($news_url); ?>"><?php echo boblift_icon('chevron-left', 'h-4 w-4 rtl:rotate-180'); ?><?php echo esc_html((string) ($article_ui['backLabel'] ?? 'Back to News')); ?></a>
            </div>
        </div>

        <aside class="flex min-w-0 flex-col gap-4" aria-label="<?php echo esc_attr((string) ($ui['summary'] ?? 'Article Summary')); ?>">
                    <section class="rounded border border-line bg-white p-5">
                        <?php if (!empty($article_ui['authorHeading'])) : ?>
                            <p class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500"><?php echo esc_html((string) $article_ui['authorHeading']); ?></p>
                        <?php endif; ?>
                        <div class="flex items-center gap-3">
                            <img class="h-11 w-11 shrink-0 rounded-sm bg-mist object-cover" src="<?php echo esc_url(boblift_asset('images/authors/achord-chan.webp')); ?>" alt="<?php echo esc_attr((string) ($article_ui['authorName'] ?? 'Achord Chan')); ?>" width="44" height="44" loading="lazy" decoding="async">
                            <div class="min-w-0">
                                <p class="text-sm font-black leading-tight text-ink"><?php echo esc_html((string) ($article_ui['authorName'] ?? 'Achord Chan')); ?></p>
                                <p class="mt-1 text-xs font-normal leading-5 text-slate-500"><?php echo esc_html((string) ($article_ui['authorText'] ?? '')); ?></p>
                            </div>
                        </div>
                        <?php if (!empty($article_ui['authorBio'])) : ?>
                            <p class="mt-3 text-xs font-normal leading-5 text-slate-600"><?php echo esc_html((string) $article_ui['authorBio']); ?></p>
                        <?php endif; ?>
                        <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 border-t border-line pt-4 text-xs">
                            <div>
                                <dt class="font-bold text-slate-500"><?php echo esc_html((string) ($article_ui['publishedLabel'] ?? 'Published')); ?></dt>
                                <dd class="mt-1 font-black text-ink"><time datetime="<?php echo esc_attr($published); ?>"><?php echo esc_html($published); ?></time></dd>
                            </div>
                            <div>
                                <dt class="font-bold text-slate-500"><?php echo esc_html((string) ($ui['category'] ?? 'Category')); ?></dt>
                                <dd class="mt-1 font-black text-ink"><?php echo esc_html($category); ?></dd>
                            </div>
                            <div class="col-span-2 inline-flex items-center gap-2 font-bold text-slate-500"><?php echo boblift_icon('clock-3', 'h-4 w-4 text-slate-500'); ?><?php echo esc_html($reading); ?></div>
                        </dl>
                    </section>

                    <?php $render_products(); ?>
                    <?php // The contents and the quote card travel together below the navigation; when both do not fit the window, the contents list scrolls inside its card and the quote card stays whole; in a window too short even for that, the whole group scrolls. The bottom 5.5rem stays clear for the back-to-top button. ?>
                    <div class="flex min-w-0 flex-col gap-4 lg:sticky lg:top-[calc(var(--boblift-header-h)+1.5rem)] lg:max-h-[calc(100dvh-var(--boblift-header-h)-7rem)] lg:overflow-y-auto lg:overscroll-contain">
                        <?php if ($show_toc) : ?>
                            <nav class="boblift-news-toc hidden min-h-[8rem] rounded border border-line bg-white p-5 lg:flex lg:flex-col" aria-label="<?php echo esc_attr((string) ($article_ui['tocTitle'] ?? 'In this article')); ?>" data-news-toc>
                                <h2 class="shrink-0 text-xs font-black uppercase tracking-[0.14em] text-slate-500"><?php echo esc_html((string) ($article_ui['tocTitle'] ?? 'In this article')); ?></h2>
                                <ol class="boblift-news-toc-list relative mt-3 min-h-0 overflow-y-auto overscroll-contain" data-news-toc-list>
                                    <?php foreach ($toc as $item) : ?>
                                        <li><a href="#<?php echo esc_attr(rawurlencode((string) $item['id'])); ?>"><?php echo esc_html($item['text']); ?></a></li>
                                    <?php endforeach; ?>
                                </ol>
                            </nav>
                        <?php endif; ?>
                        <div class="shrink-0"><?php $render_contact(); ?></div>
                    </div>
        </aside>
    </div>
    <?php // The article's pictures full screen, in the product photos' zoom viewer: pinch, the mouse wheel, a double tap or the
    // buttons zoom, a drag moves the zoomed picture, and a swipe, the arrows or the arrow keys go through the pictures. Nothing
    // loads until a picture is opened; theme.js sets the picture, the count and the arrows (hidden for a single picture). ?>
    <dialog class="boblift-drawing-dialog boblift-photo-dialog m-0 max-h-none w-screen max-w-none overflow-hidden border-0 bg-white p-0" data-article-photo-viewer data-open-label="<?php echo esc_attr(boblift_localized_static_text('View full-size photo')); ?>" aria-label="<?php echo esc_attr($title); ?>">
        <div class="flex h-full flex-col">
            <div class="flex items-center justify-between gap-3 border-b border-[#DDE7F2] px-3 py-2.5 sm:px-4 sm:py-3 md:px-6">
                <p class="flex min-w-0 items-baseline gap-2 text-sm font-black text-[#071f42]" role="status" aria-live="polite" aria-atomic="true"><span class="hidden shrink-0 font-semibold text-slate-500 [font-variant-numeric:tabular-nums]" dir="ltr" data-photo-viewer-count></span><span class="truncate" data-photo-viewer-label></span></p>
                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2" dir="ltr">
                    <button class="boblift-drawing-tool grid size-9 place-items-center rounded-sm border border-[#DDE7F2] text-[#071f42] transition hover:border-blue-300" type="button" data-photo-viewer-zoom="out" aria-label="<?php echo esc_attr(boblift_localized_static_text('Zoom out')); ?>"><?php echo boblift_icon('zoom-out', 'h-4 w-4'); ?></button>
                    <span class="w-11 text-center text-xs font-semibold text-slate-600 [font-variant-numeric:tabular-nums]" data-photo-viewer-level aria-live="polite">100%</span>
                    <button class="boblift-drawing-tool grid size-9 place-items-center rounded-sm border border-[#DDE7F2] text-[#071f42] transition hover:border-blue-300" type="button" data-photo-viewer-zoom="in" aria-label="<?php echo esc_attr(boblift_localized_static_text('Zoom in')); ?>"><?php echo boblift_icon('zoom-in', 'h-4 w-4'); ?></button>
                    <button class="boblift-drawing-tool grid size-9 place-items-center rounded-sm border border-[#DDE7F2] text-[#071f42] transition hover:border-blue-300" type="button" data-photo-viewer-zoom="fit" aria-label="<?php echo esc_attr(boblift_localized_static_text('Fit to screen')); ?>"><?php echo boblift_icon('scan', 'h-4 w-4'); ?></button>
                    <button class="ms-1 grid size-9 place-items-center rounded-sm border border-[#DDE7F2] text-[#071f42] transition hover:border-blue-300" type="button" data-photo-viewer-close aria-label="<?php echo esc_attr(boblift_localized_static_text('Close')); ?>"><?php echo boblift_icon('x', 'h-4 w-4'); ?></button>
                </div>
            </div>
            <div class="boblift-drawing-stage relative min-h-0 flex-1 overflow-hidden bg-[#F4F7FB] focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-blue-500" tabindex="0" role="group" aria-label="<?php echo esc_attr($title); ?>" aria-keyshortcuts="+ - 0 ArrowUp ArrowDown ArrowLeft ArrowRight" data-photo-viewer-stage>
                <img class="boblift-drawing-image absolute left-0 top-0 max-w-none" alt="" draggable="false" decoding="async" data-photo-viewer-image>
                <span class="boblift-zoom-spinner pointer-events-none absolute left-1/2 top-1/2 size-8 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-[#C9D6E6] border-t-[#0B3F7D]" aria-hidden="true"></span>
                <p class="sr-only" role="status" aria-live="polite" data-photo-viewer-loading data-loading-text="<?php echo esc_attr(boblift_localized_static_text('Loading photo…')); ?>"></p>
                <p class="pointer-events-none absolute inset-x-4 top-1/2 hidden -translate-y-1/2 text-center text-sm font-semibold text-slate-600" role="alert" data-photo-viewer-error><?php echo esc_html(boblift_localized_static_text('This photo could not be loaded.')); ?></p>
                <?php foreach ([[-1, 'start-2 sm:start-3', 'chevron-left', 'Previous photo'], [1, 'end-2 sm:end-3', 'chevron-right', 'Next photo']] as [$step, $side, $icon, $label]) : ?>
                    <button class="absolute <?php echo esc_attr($side); ?> top-1/2 z-10 hidden size-10 -translate-y-1/2 place-items-center rounded-sm border border-[#D5DEE9] bg-white/90 text-[#071f42] shadow-card backdrop-blur transition hover:border-blue-300 hover:bg-white hover:text-blue-700 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-blue-100 md:size-11" type="button" data-photo-viewer-step="<?php echo esc_attr((string) $step); ?>" data-zoom-hide aria-label="<?php echo esc_attr(boblift_localized_static_text($label)); ?>"><?php echo boblift_icon($icon, 'h-5 w-5 rtl:-scale-x-100'); ?></button>
                <?php endforeach; ?>
                <p class="boblift-drawing-tip pointer-events-none absolute inset-x-0 bottom-3 z-10 mx-auto w-max max-w-[calc(100%-2rem)] rounded-full bg-[#071f42]/80 px-3 py-1.5 text-center text-xs font-semibold text-white" data-photo-viewer-tip data-tip-swipe="<?php echo esc_attr(boblift_localized_static_text('Zoom with two fingers. Swipe for the next photo.')); ?>"><?php echo esc_html(boblift_localized_static_text('Pinch or use the mouse wheel to zoom. Drag to move.')); ?></p>
            </div>
        </div>
    </dialog>
</article>

    <?php if ($related_query instanceof WP_Query && $related_query->have_posts()) : ?>
        <section class="border-t border-line bg-mist py-10 md:py-14">
            <div class="page-shell">
                <div class="mb-6 flex items-end justify-between gap-4">
                    <h2 class="text-[clamp(1.5rem,2.2vw,2.25rem)] font-black leading-tight tracking-[-0.015em] text-ink"><?php echo esc_html((string) ($article_ui['relatedTitle'] ?? 'More news')); ?></h2>
                    <a class="inline-flex shrink-0 items-center gap-2 text-sm font-bold text-navy transition hover:text-blue-700" href="<?php echo esc_url($news_url); ?>"><?php echo esc_html((string) ($article_ui['relatedLink'] ?? 'All news')); ?> <?php echo boblift_icon('arrow-right', 'h-4 w-4'); ?></a>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5">
                    <?php while ($related_query->have_posts()) : $related_query->the_post();
                        $related_title = $localize(get_the_title());
                        $related_category = get_the_category()[0]->name ?? ($ui['news'] ?? 'News');
                        $related_category = function_exists('boblift_localized_static_text') ? boblift_localized_static_text((string) $related_category) : (string) $related_category;
                        ?>
                        <article class="group overflow-hidden rounded border border-line bg-white">
                            <a class="block aspect-[16/9] overflow-hidden bg-mist" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
                                <img class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]" <?php echo boblift_img_src(boblift_post_thumbnail_url(get_post(), boblift_asset('images/page-heroes/factory-floor.webp')), '(min-width: 768px) 33vw, 92vw'); ?> alt="<?php echo esc_attr($localize(boblift_post_thumbnail_alt(get_post(), $related_title))); ?>" loading="lazy" decoding="async">
                            </a>
                            <div class="p-5">
                                <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-bold text-slate-500"><span class="font-black uppercase tracking-[0.12em] text-blue-700"><?php echo esc_html($related_category); ?></span><time datetime="<?php echo esc_attr(get_the_date('Y-m-d')); ?>"><?php echo esc_html(get_the_date('Y-m-d')); ?></time></p>
                                <h3 class="mt-2 line-clamp-2 text-lg font-black leading-snug text-ink"><a class="transition hover:text-blue-700" href="<?php the_permalink(); ?>"><?php echo esc_html($related_title); ?></a></h3>
                            </div>
                        </article>
                    <?php endwhile; wp_reset_postdata(); ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

<?php boblift_timing('ar:footer'); ?>
<?php get_footer(); ?>
