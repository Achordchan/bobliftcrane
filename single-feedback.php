<?php
the_post();
if (post_password_required(get_post())) {
    // Show the standard WordPress password form instead of the entry.
    get_header();
    echo '<section class="page-shell py-16 md:py-24"><div class="mx-auto max-w-xl">' . get_the_password_form() . '</div></section>';
    get_footer();
    exit;
}
$feedback = boblift_feedback_item(get_post());
boblift_timing('fb:item');
if (!$feedback) {
    wp_safe_redirect(add_query_arg('tab', 'customer_feedback', boblift_case_archive_url()));
    exit;
}
boblift_timing('fb:header');
get_header();
$ui = boblift_site_ui('caseDetail');
$cases_ui = boblift_site_ui('casesPage');
$feedback_label = $cases_ui['customerFeedbackLabel'] ?? 'Customer Feedback';
$feedback_list_url = add_query_arg('tab', 'customer_feedback', boblift_case_archive_url());
$media = $feedback['media'];
$total = count($media);
$caption = implode(' · ', array_filter([$feedback['model'], $feedback['country']]));
$counts = boblift_feedback_counts_text($feedback);
// The crane by capacity and type leads, as on every feedback card; the model and the flag come with it.
$feedback_view = boblift_feedback_card_view($feedback);
boblift_timing('fb:card_view');
$feedback_flag = $feedback_view['flag'] !== '' ? '<img class="boblift-flag" src="' . esc_url($feedback_view['flag']) . '" width="18" height="13" alt="" loading="lazy" decoding="async">' : boblift_icon('map-pin', 'h-4 w-4 shrink-0 text-gold');
$model_label = boblift_series_text('Model');
$first = $media[0] ?? null;
$pad = static fn(int $n): string => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
// A written delivery record carries its own headline; plain entries keep the model as the heading.
boblift_timing('fb:before_title');
$record_title = boblift_feedback_record(get_the_ID()) !== '' ? (string) preg_replace('/\s*\|\s*BOB-LIFT$/', '', boblift_feedback_seo_text(get_the_ID(), 'title')) : '';

boblift_timing('fb:before_others');
// More feedback: same model first, then same country, then the rest in list order.
$others = array_values(array_filter(boblift_feedback_items(), static fn(array $item): bool => $item['id'] !== $feedback['id']));
usort($others, static function (array $a, array $b) use ($feedback): int {
    $rank = static fn(array $item): int => $item['model'] === $feedback['model'] ? 0 : ($item['country'] === $feedback['country'] ? 1 : 2);
    return $rank($a) <=> $rank($b);
});
$others = array_slice($others, 0, 4);
?>

<?php boblift_timing('fb:article'); ?>
<article class="boblift-feedback-detail page-shell pb-16 pt-6 md:pb-24 md:pt-10">
    <nav class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-bold text-slate-500" aria-label="<?php echo esc_attr($ui['breadcrumbLabel'] ?? 'Breadcrumb'); ?>">
        <a class="transition hover:text-blue-700" href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html($ui['home'] ?? 'Home'); ?></a>
        <span aria-hidden="true">/</span>
        <a class="transition hover:text-blue-700" href="<?php echo esc_url(boblift_case_archive_url()); ?>"><?php echo esc_html($ui['cases'] ?? 'Cases'); ?></a>
        <span aria-hidden="true">/</span>
        <a class="transition hover:text-blue-700" href="<?php echo esc_url($feedback_list_url); ?>"><?php echo esc_html($feedback_label); ?></a>
    </nav>

    <header class="mt-5 flex flex-col gap-5 border-b border-line pb-5 md:mt-6 md:flex-row md:items-end md:justify-between md:pb-6">
        <div class="min-w-0 md:flex-1">
            <?php if ($record_title !== '') : ?>
                <p class="boblift-kicker"><?php echo esc_html($feedback_label . ' · ' . $feedback_view['title']); ?></p>
                <h1 class="mt-3 text-3xl [text-wrap:balance] font-black leading-tight tracking-[-0.02em] text-ink md:text-[2.5rem]"><?php echo esc_html($record_title); ?></h1>
            <?php else : ?>
                <p class="boblift-kicker"><?php echo esc_html($feedback_label); ?></p>
                <h1 class="mt-3 text-4xl font-black leading-tight tracking-[-0.02em] text-ink md:text-[3.25rem]"><?php echo esc_html($feedback_view['title']); ?></h1>
            <?php endif; ?>
            <?php if ($feedback['note'] !== '') : ?><p class="mt-3 text-base font-normal text-slate-600 md:text-lg"><?php echo esc_html($feedback['note']); ?></p><?php endif; ?>
        </div>
        <dl class="grid shrink-0 grid-cols-2 gap-x-10 gap-y-4 text-sm md:text-right <?php echo $feedback_view['title'] !== $feedback['model'] && $feedback['model'] !== '' ? 'md:grid-cols-3' : ''; ?>">
            <?php if ($feedback_view['title'] !== $feedback['model'] && $feedback['model'] !== '') : ?>
                <div>
                    <dt class="text-[12px] font-black uppercase tracking-[0.16em] text-slate-500 rtl:tracking-normal"><?php echo esc_html($model_label); ?></dt>
                    <dd class="mt-1 font-black text-ink" dir="ltr"><?php echo esc_html($feedback['model']); ?></dd>
                </div>
            <?php endif; ?>
            <?php if ($feedback['country'] !== '') : ?>
                <div>
                    <dt class="text-[12px] font-black uppercase tracking-[0.16em] text-slate-500 rtl:tracking-normal"><?php echo esc_html($ui['countryLabel'] ?? 'Country'); ?></dt>
                    <dd class="mt-1 flex items-center gap-1.5 font-black text-ink md:justify-end"><?php echo $feedback_flag; ?><?php echo esc_html($feedback['country']); ?></dd>
                </div>
            <?php endif; ?>
            <?php if ($counts !== '') : ?>
                <div>
                    <dt class="text-[12px] font-black uppercase tracking-[0.16em] text-slate-500 rtl:tracking-normal"><?php echo esc_html($ui['mediaLabel'] ?? 'Media'); ?></dt>
                    <dd class="mt-1 font-black text-ink"><?php echo esc_html($counts); ?></dd>
                </div>
            <?php endif; ?>
        </dl>
    </header>

<?php boblift_timing('fb:before_gallery'); ?>
    <?php // An article without photos or videos goes straight to its body. ?>
    <?php if ($first) : ?>
    <?php $backdrop = $first['thumb'] !== '' ? $first['thumb'] : ($first['type'] === 'video' ? $first['poster'] : $first['src']); ?>
    <section class="boblift-feedback-gallery mt-5 md:mt-6<?php echo $total > 1 ? ' has-thumbs' : ''; ?>" data-feedback-gallery data-feedback-media="<?php echo esc_attr(wp_json_encode($media, JSON_UNESCAPED_SLASHES)); ?>" data-feedback-title="<?php echo esc_attr($caption); ?>" aria-label="<?php echo esc_attr($caption); ?>">
        <div class="boblift-feedback-stage relative aspect-[4/3] overflow-hidden rounded bg-[#0B1B33] md:aspect-auto" data-feedback-stage>
            <?php // The current photo, blurred, fills the space beside portrait and square shots. ?>
            <div class="boblift-feedback-backdrop" data-feedback-backdrop<?php echo $backdrop !== '' ? ' style="background-image:url(\'' . esc_url($backdrop) . '\')"' : ''; ?> aria-hidden="true"></div>
            <div class="absolute inset-0" data-feedback-stage-media>
                <?php if ($first['type'] === 'video') : ?>
                    <video class="h-full w-full object-contain" src="<?php echo esc_url($first['src']); ?>" poster="<?php echo esc_url($first['poster']); ?>" controls muted playsinline preload="metadata"></video>
                <?php else : ?>
                    <img class="h-full w-full object-contain" src="<?php echo esc_url($first['src']); ?>" alt="<?php echo esc_attr($caption); ?>" loading="eager" fetchpriority="high" decoding="async">
                <?php endif; ?>
            </div>
            <?php if ($total > 1) : ?>
                <button class="boblift-feedback-arrow left-3 md:left-5" type="button" data-feedback-prev aria-label="<?php echo esc_attr($cases_ui['previousLabel'] ?? 'Previous'); ?>"><?php echo boblift_icon('chevron-left', 'h-5 w-5'); ?></button>
                <button class="boblift-feedback-arrow right-3 md:right-5" type="button" data-feedback-next aria-label="<?php echo esc_attr($cases_ui['nextLabel'] ?? 'Next'); ?>"><?php echo boblift_icon('chevron-right', 'h-5 w-5'); ?></button>
                <p class="pointer-events-none absolute left-3 top-3 z-10 rounded-sm bg-[#071f42]/80 px-2.5 py-1 text-xs font-black tracking-[0.08em] text-white [font-variant-numeric:tabular-nums] md:left-5 md:top-5" aria-live="polite"><span data-feedback-index>01</span> / <?php echo esc_html($pad($total)); ?></p>
            <?php endif; ?>
        </div>

        <?php if ($total > 1) : ?>
            <div class="boblift-feedback-thumbs mt-3 flex gap-2 overflow-x-auto pb-1 lg:mt-0" data-feedback-thumbs>
                <?php foreach ($media as $index => $item) : ?>
                    <button class="boblift-feedback-thumb<?php echo $index === 0 ? ' is-active' : ''; ?>" type="button" data-feedback-thumb="<?php echo esc_attr((string) $index); ?>" aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr($pad($index + 1) . ' / ' . $pad($total)); ?>">
                        <?php if ($item['thumb'] !== '') : ?><img class="h-full w-full object-cover" src="<?php echo esc_url($item['thumb']); ?>" alt="<?php echo esc_attr($caption . ' · ' . $pad($index + 1)); ?>" loading="lazy" decoding="async"><?php endif; ?>
                        <?php if ($item['type'] === 'video') : ?><span class="absolute inset-0 grid place-items-center bg-[#071f42]/35 text-white"><?php echo boblift_icon('play', 'h-4 w-4'); ?></span><?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

<?php boblift_timing('fb:after_gallery'); ?>
    <?php // The delivery record in this language comes first (inc/feedback-record.php); then the editor body shared by every language; older entries keep their per-language plain-text body until it is moved into the editor. ?>
    <?php
    $record = boblift_feedback_record(get_the_ID());
    ob_start();
    if ($record !== '') {
        $timing_k = microtime(true); $record_kses = wp_kses_post($record); boblift_timing_add('fb:kses', $timing_k);
        $timing_k = microtime(true); $record_linked = boblift_series_content_links($record_kses); boblift_timing_add('fb:content_links', $timing_k);
        echo '<div class="boblift-story-prose boblift-feedback-record max-w-[760px] lg:max-w-none">' . $record_linked . '</div>';
    } elseif (trim((string) get_post_field('post_content', get_the_ID())) !== '') {
        echo '<div class="boblift-story-prose max-w-[760px]">';
        the_content();
        echo '</div>';
    } elseif ($feedback['legacy_body'] !== '') {
        echo '<div class="boblift-story-prose max-w-[760px]">' . wp_kses_post(wpautop(esc_html($feedback['legacy_body']))) . '</div>';
    }
    $body_html = (string) ob_get_clean();
    boblift_timing('fb:body_html');
    $feedback_products = boblift_item_related_products(get_the_ID());
    boblift_timing('fb:products');
    $quote_url = boblift_url('/contact.html?product=' . rawurlencode($feedback['model']) . '#inquiry');
    $quote_attrs = boblift_item_inquiry_attrs($feedback_products, (string) $feedback['model']);
    boblift_timing('fb:quote_attrs');
    $ask_model = str_replace('{model}', $feedback_view['title'], $ui['askModelTemplate'] ?? 'Interested in the {model}?');
    ?>

<?php boblift_timing('fb:before_main'); ?>
    <?php // The text starts on the page edge and fills the photo's width; the inquiry card is pinned under the thumbnail column on desktop. ?>
    <div class="mt-12 md:mt-16<?php echo $body_html !== '' ? ' boblift-case-body boblift-feedback-body' : ''; ?>">
        <?php if ($body_html !== '') : ?><div class="boblift-case-main min-w-0"><?php echo $body_html; ?></div><?php endif; ?>

        <?php if ($body_html !== '') : ?>
            <aside class="boblift-case-aside">
                <div class="boblift-case-aside-card rounded border border-line bg-white p-6 shadow-card">
                    <p class="boblift-kicker"><?php echo esc_html($feedback_label); ?></p>
                    <p class="mt-3 text-2xl font-black leading-tight text-ink"><?php echo esc_html($feedback_view['title']); ?></p>
                    <dl class="mt-4 grid gap-2 border-t border-line pt-4 text-sm">
                        <?php if ($feedback_view['title'] !== $feedback['model'] && $feedback['model'] !== '') : ?>
                            <div class="flex items-baseline justify-between gap-4"><dt class="text-slate-500"><?php echo esc_html($model_label); ?></dt><dd class="text-end font-black text-ink" dir="ltr"><?php echo esc_html($feedback['model']); ?></dd></div>
                        <?php endif; ?>
                        <?php if ($feedback['country'] !== '') : ?>
                            <div class="flex items-baseline justify-between gap-4"><dt class="text-slate-500"><?php echo esc_html($ui['countryLabel'] ?? 'Country'); ?></dt><dd class="flex items-center justify-end gap-1.5 text-end font-black text-ink"><?php echo $feedback_flag; ?><?php echo esc_html($feedback['country']); ?></dd></div>
                        <?php endif; ?>
                        <?php if ($counts !== '') : ?>
                            <div class="flex items-baseline justify-between gap-4"><dt class="text-slate-500"><?php echo esc_html($ui['mediaLabel'] ?? 'Media'); ?></dt><dd class="text-end font-black text-ink"><?php echo esc_html($counts); ?></dd></div>
                        <?php endif; ?>
                    </dl>
                    <div class="my-6 border-t border-line"></div>
                    <p class="text-lg font-black leading-snug text-ink"><?php echo esc_html($ask_model); ?></p>
                    <?php if ($feedback_products) : ?>
                        <ul class="mt-4 grid gap-2">
                            <?php foreach ($feedback_products as $feedback_product) :
                                $product_title = get_the_title($feedback_product);
                                $product_model = (string) get_post_meta(boblift_product_english_id($feedback_product->ID), '_model', true);
                                ?>
                                <li>
                                    <a class="group grid grid-cols-[4.5rem_minmax(0,1fr)] items-center gap-3 rounded-sm border border-line p-2 transition hover:border-blue-300" href="<?php echo esc_url(get_permalink($feedback_product)); ?>">
                                        <span class="block aspect-[4/3] overflow-hidden rounded-sm bg-mist"><img class="h-full w-full object-contain p-1" src="<?php echo esc_url(boblift_post_thumbnail_url($feedback_product, boblift_asset('images/products/crane-accessories.png'))); ?>" alt="<?php echo esc_attr($product_title); ?>" loading="lazy" decoding="async"></span>
                                        <span class="min-w-0">
                                            <?php $product_name = trim((string) boblift_series_card_view(boblift_product_from_post($feedback_product, false))['full_title']) ?: $product_title; ?>
                                            <span class="block text-sm font-black leading-tight text-ink transition group-hover:text-blue-700"><?php echo esc_html($product_name); ?></span>
                                            <?php if ($product_model !== '') : ?><span class="mt-0.5 line-clamp-1 block text-xs text-slate-500" dir="ltr"><?php echo esc_html($product_model); ?></span><?php endif; ?>
                                            <span class="mt-1 inline-flex items-center gap-1 text-xs font-black text-blue-700"><?php echo esc_html($ui['viewProductLabel'] ?? 'View product'); ?> <?php echo boblift_icon('arrow-right', 'h-3.5 w-3.5 rtl:-scale-x-100'); ?></span>
                                        </span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <a class="btn-primary mt-5 w-full justify-center rounded-sm" href="<?php echo esc_url($quote_url); ?>" data-inquiry-modal-open data-inquiry-source="客户反馈详情"<?php echo $quote_attrs; ?>><?php echo esc_html($ui['getQuoteLabel'] ?? 'Get a Quote'); ?> <?php echo boblift_icon('arrow-right', 'h-4 w-4 text-gold'); ?></a>
                    <a class="mt-4 inline-flex items-center gap-1.5 text-sm font-black text-blue-700 transition hover:text-ink" href="<?php echo esc_url($feedback_list_url); ?>"><?php echo boblift_icon('chevron-left', 'h-4 w-4 rtl:-scale-x-100'); ?><?php echo esc_html($ui['moreFeedbackLabel'] ?? 'More customer feedback'); ?></a>
                </div>
            </aside>
        <?php endif; ?>
    </div>

<?php boblift_timing('fb:after_aside'); ?>
    <?php // Phones (and entries without text) get the product and the inquiry as bands after the text. ?>
    <div class="<?php echo $body_html !== '' ? 'lg:hidden' : ''; ?>">
        <?php if ($feedback_products) : ?>
            <div class="<?php echo $body_html !== '' ? 'mt-12 md:mt-16' : ''; ?>"><?php boblift_render_item_products($feedback_products, (string) ($ui['feedbackProductsTitle'] ?? 'The crane in these photos')); ?></div>
        <?php endif; ?>

        <div class="mt-12 flex flex-col gap-4 rounded border border-line bg-mist p-5 sm:flex-row sm:items-center sm:justify-between md:mt-16 md:p-6">
            <p class="text-lg font-black leading-snug text-ink"><?php echo esc_html($ask_model); ?></p>
            <div class="flex flex-wrap gap-3">
                <a class="btn-primary rounded-sm" href="<?php echo esc_url($quote_url); ?>" data-inquiry-modal-open data-inquiry-source="客户反馈详情"<?php echo $quote_attrs; ?>><?php echo esc_html($ui['getQuoteLabel'] ?? 'Get a Quote'); ?> <?php echo boblift_icon('arrow-right', 'h-4 w-4 text-gold'); ?></a>
            </div>
        </div>
    </div>

<?php boblift_timing('fb:after_bands'); ?>
    <?php if ($others) : ?>
        <section class="mt-14 md:mt-20">
            <div class="mb-6 flex items-end justify-between gap-4">
                <h2 class="text-2xl font-black tracking-[-0.015em] text-ink md:text-3xl"><?php echo esc_html($ui['moreFeedbackLabel'] ?? 'More customer feedback'); ?></h2>
                <a class="inline-flex shrink-0 items-center gap-1.5 text-sm font-black text-blue-700 transition hover:text-ink" href="<?php echo esc_url($feedback_list_url); ?>"><?php echo esc_html($ui['viewAllLabel'] ?? 'View all'); ?> <?php echo boblift_icon('arrow-right', 'h-4 w-4'); ?></a>
            </div>
            <div class="grid grid-cols-2 gap-3 md:gap-5 lg:grid-cols-4">
                <?php foreach ($others as $other) : ?>
                    <a class="group block overflow-hidden rounded border border-line bg-white transition hover:border-blue-300" href="<?php echo esc_url($other['url']); ?>">
                        <span class="relative block aspect-[4/3] overflow-hidden bg-[#EDF1F5]">
                            <?php if ($other['cover'] !== '') : ?><img class="h-full w-full object-cover" src="<?php echo esc_url($other['cover']); ?>" alt="<?php echo esc_attr($other['model'] . ' · ' . $other['country']); ?>" loading="lazy" decoding="async"><?php endif; ?>
                        </span>
                        <span class="block p-3 md:p-4">
                            <?php $other_view = boblift_feedback_card_view($other); ?>
                            <span class="block text-base font-black leading-snug text-ink md:text-lg"><?php echo esc_html($other_view['title']); ?></span>
                            <?php echo boblift_feedback_country_html($other_view, 'mt-1.5 text-[13px] font-semibold text-slate-700'); ?>
                            <?php if ($other_view['meta'] !== '') : ?><span class="mt-1 block text-[13px] text-slate-500"><?php echo esc_html($other_view['meta']); ?></span><?php endif; ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</article>

<?php boblift_timing('fb:footer'); ?>
<?php get_footer(); ?>
