<?php
if (!defined('ABSPATH')) {
    exit;
}

function boblift_seed_data(): array
{
    static $data = null;
    if ($data !== null) {
        return $data;
    }

    $file = get_template_directory() . '/inc/seed-data.json';
    $json = is_readable($file) ? file_get_contents($file) : '';
    $decoded = $json ? json_decode($json, true) : [];
    $data = is_array($decoded) ? $decoded : [];
    return $data;
}

function boblift_seed(string $key, mixed $default = []): mixed
{
    $data = boblift_seed_data();
    return $data[$key] ?? $default;
}

function boblift_default_options(): array
{
    return boblift_array_replace_recursive([
        'about_page' => boblift_about_page_defaults(),
        'public_welfare_page' => boblift_public_welfare_page_defaults(),
        'privacy_policy_page' => boblift_privacy_policy_page_defaults(),
        'terms_of_use_page' => boblift_terms_of_use_page_defaults(),
        'sitemap_page' => boblift_sitemap_page_defaults(),
        'product_archive' => boblift_product_archive_defaults(),
        'news_categories' => boblift_news_category_defaults(),
        'social_media_page' => boblift_social_media_page_defaults(),
        'site_ui' => function_exists('boblift_site_ui_defaults') ? boblift_site_ui_defaults() : [],
        'static_text' => function_exists('boblift_static_text_defaults') ? boblift_static_text_defaults() : [],
        'floating_contact_buttons' => boblift_floating_contact_button_defaults(),
        'form_security' => boblift_form_security_defaults(),
        // The main factory and office addresses (the registered one is contact.address, saved with the site's settings).
        'contact' => ['factory_address' => 'S324 Provincial Road, Zhangji Town, Tongshan District, Xuzhou, Jiangsu, China', 'office_address' => '13F, Building A, Yongjia New Town Center, Yunlong District, Xuzhou, Jiangsu, China'],
    ], boblift_seed('settings', []));
}

function boblift_image_option(string $path): array
{
    return [
        'id' => 0,
        'path' => $path,
    ];
}


function boblift_floating_contact_button_defaults(): array
{
    return [
        ['enabled' => '1', 'type' => 'quote', 'label' => 'Quote', 'href' => '', 'icon' => 'send', 'target' => ''],
        ['enabled' => '1', 'type' => 'whatsapp', 'label' => 'WhatsApp', 'href' => 'https://wa.me/{whatsapp}', 'icon' => 'whatsapp', 'target' => '_blank'],
        ['enabled' => '1', 'type' => 'email', 'label' => 'Email', 'href' => 'mailto:{email}', 'icon' => 'mail', 'target' => ''],
        ['enabled' => '1', 'type' => 'telegram', 'label' => 'Telegram', 'href' => '', 'icon' => 'telegram', 'target' => '_blank'],
        ['enabled' => '1', 'type' => 'phone', 'label' => 'Call', 'href' => '{phone_href}', 'icon' => 'phone-call', 'target' => ''],
        ['enabled' => '1', 'type' => 'wechat', 'label' => 'WeChat', 'href' => '', 'icon' => 'wechat', 'target' => ''],
    ];
}


function boblift_product_archive_defaults(): array
{
    return [
        'label' => 'BOB-LIFT Product Range',
        'title' => 'Cranes & Lifting Equipment',
        'text' => 'Explore BOB-LIFT truck mounted cranes, marine cranes and lifting equipment for global projects.',
        'image' => boblift_image_option('images/product-banners/default.jpg'),
        'image_alt' => 'BOB-LIFT knuckle boom crane in the factory yard',
    ];
}

function boblift_social_media_page_defaults(): array
{
    // Platform links stay empty until the real account URL is entered in admin; empty cards render without a link.
    $platform = static fn(string $label, string $icon, string $tone, string $text): array => ['enabled' => '1', 'label' => $label, 'icon' => $icon, 'href' => '', 'handle' => '', 'text' => $text, 'tone' => $tone];
    $post = static fn(string $file, string $title): array => ['enabled' => '1', 'title' => $title, 'image' => boblift_image_option('images/social-media/posts/' . $file . '.webp')];
    $video = static fn(string $key, string $title): array => ['title' => $title, 'video' => ['id' => 0, 'path' => 'videos/social/' . $key . '.mp4'], 'poster' => boblift_image_option('videos/social/' . $key . '.webp')];
    return [
        'hero' => [
            'label' => 'BOB-LIFT Social Media',
            'image' => boblift_image_option('images/social-media/social-media-hero-workshop.webp'),
            'image_alt' => 'A phone on a tripod filming BOB-LIFT knuckle boom cranes in the workshop',
        ],
        'labels' => [
            'main_platforms_title' => 'Follow BOB-LIFT on the platforms you already use.',
            'main_platforms_text' => 'Production, container loading and cranes working on customer sites, posted by our own team.',
            'main_platforms_label' => 'Official accounts',
            'overseas_title' => 'Global platforms',
            'china_title' => 'China platforms',
            'more_title' => 'More platforms',
            'visit_label' => 'Visit',
            'qr_label' => 'Scan to follow',
            'posts_label' => 'Recent posts',
            'posts_title' => 'What we have been posting.',
            'posts_text' => 'A selection of recent posts from our accounts. Tap a post to view it full size.',
            'videos_title' => 'Short videos',
            'image_posts_title' => 'Image posts',
            'play_label' => 'Play video',
        ],
        'featured_platforms' => [
            $platform('LinkedIn', 'linkedin', 'bg-[#0A66C2]', 'Company news and industry updates.'),
            $platform('YouTube', 'youtube', 'bg-[#FF0000]', 'Product videos and factory tours.'),
            $platform('Facebook', 'facebook', 'bg-[#1877F2]', 'Deliveries, visits and customer stories.'),
            $platform('TikTok', 'tiktok', 'bg-[#111827]', 'Short clips from the workshop.'),
            $platform('Instagram', 'instagram', 'bg-[linear-gradient(135deg,#833AB4,#FD1D1D,#FCAF45)]', 'Photos from the factory and job sites.'),
            $platform('X', 'x', 'bg-[#111827]', 'Quick updates and announcements.'),
        ],
        'major_platforms' => [
            $platform('Douyin', 'douyin', 'bg-[#111827]', 'Short videos in Chinese.'),
            $platform('WeChat Channels', 'wechat', 'bg-[#07C160]', 'Videos inside WeChat.'),
            $platform('Xiaohongshu', 'xiaohongshu', 'bg-[#FF2442]', 'Photo notes from the factory.'),
            $platform('Weibo', 'weibo', 'bg-[#E6162D]', 'Company news in Chinese.'),
            $platform('Bilibili', 'bilibili', 'bg-[#00A1D6]', 'Longer product videos.'),
            $platform('Kuaishou', 'kuaishou', 'bg-[#FF6600]', 'Short videos in Chinese.'),
        ],
        'secondary_platforms' => [],
        'content_cards' => [
            $post('2026-8-3', 'Production and global delivery'),
            $post('2026-8-2', 'Customer feedback from Argentina'),
            $post('2026-8-1', '8 t truck mounted crane'),
            $post('2026-7-13', 'Ready for shipment'),
            $post('2026-7-9', 'Turkish customers visit the factory'),
            $post('2026-7-8', 'Operator view'),
            $post('2026-7-6', 'Built by our workshop team'),
            $post('2026-7-5', '10 t crane delivered'),
            $post('2026-7-2', 'SQ10ZA4 knuckle boom crane'),
            $post('2026-6-9', '10 years apart, same reliability'),
            $post('2026-6-7', 'Global delivery'),
            $post('2026-6-1', 'Customer factory visit'),
        ],
        'videos' => [
            $video('telescopic-en', 'Telescopic boom crane'),
            $video('marine-en', 'Knuckle boom marine crane'),
        ],
        'cta' => [
            'label' => 'Talk to us directly',
            'title' => 'Rather message us than follow?',
            'text' => 'Send the load, working radius and truck or vessel details. The sales team replies on the channel you use.',
            'button_label' => 'Send an Inquiry',
            'button_href' => '/contact.html',
        ],
    ];
}

function boblift_social_media_page_options(): array
{
    $value = boblift_option('social_media_page', []);
    $value = is_array($value) ? $value : [];
    $defaults = boblift_social_media_page_defaults();
    // Customised hero copy of the old page now lives in labels.main_platforms_title / _text; carry it over while the new
    // field still holds its built-in default.
    foreach (['title' => 'main_platforms_title', 'text' => 'main_platforms_text'] as $legacy_key => $label_key) {
        $legacy_value = trim((string) ($value['hero'][$legacy_key] ?? ''));
        $default_label = (string) ($defaults['labels'][$label_key] ?? '');
        // Previously saved defaults of the old page count as "not customised" too.
        $old_defaults = [$default_label, ['main_platforms_title' => 'Connect with BOB-LIFT where you work.', 'main_platforms_text' => 'Current key channels are highlighted first. More domestic and international platforms are listed below with lighter visual weight.'][$label_key] ?? ''];
        if ($legacy_value !== '' && in_array((string) ($value['labels'][$label_key] ?? $default_label), $old_defaults, true)) {
            $value['labels'][$label_key] = $legacy_value;
        }
    }
    return boblift_array_replace_recursive($defaults, $value);
}

// The old social page had a "panel" card (title + selling points) that the redesign dropped. Content an editor customised
// there stays visible (and editable) until it is cleared; untouched copies of the old defaults are ignored.
function boblift_social_media_legacy_panel(array $social): array
{
    $panel = is_array($social['panel'] ?? null) ? $social['panel'] : [];
    $title = trim((string) ($panel['title'] ?? ''));
    $items = [];
    foreach (is_array($panel['items'] ?? null) ? $panel['items'] : [] as $row) {
        $text = is_array($row) ? trim((string) ($row['text'] ?? '')) : '';
        if ($text !== '') {
            $items[] = $text;
        }
    }
    $default_items = ['Real updates', 'Factory insights', 'Project communication', 'Global support'];
    $title_custom = $title !== '' && $title !== 'Official Channels';
    $items_custom = $items !== [] && $items !== $default_items;
    if (!$title_custom && !$items_custom) {
        return [];
    }
    return ['title' => $title, 'items' => $items];
}

function boblift_news_category_defaults(): array
{
    return [
        ['slug' => 'company-news'],
        ['slug' => 'industry-insight'],
    ];
}

/**
 * The newsroom filters by the old site's two groups. Posts (and saved filter links) for the two retired
 * categories go to the group they belong to; any other category is left as it is.
 */
function boblift_news_filter_category(string $slug, array $allowed): string
{
    if ($slug === '' || in_array($slug, $allowed, true)) {
        return $slug;
    }
    $language = function_exists('boblift_current_language_slug') ? boblift_current_language_slug() : '';
    $plain = static fn(string $value): string => function_exists('boblift_plain_term_slug') ? boblift_plain_term_slug($value, $language) : $value;
    // The translated term's own slug, so a translation an editor renamed is still recognised.
    $translated = static function (string $source): string {
        $term = function_exists('boblift_term_by_slug_for_current_language') ? boblift_term_by_slug_for_current_language($source, 'category') : null;
        return $term instanceof WP_Term ? $term->slug : '';
    };
    foreach (['product-news' => 'company-news', 'marine-solution' => 'industry-insight'] as $retired => $target) {
        if ($plain($slug) !== $retired && $translated($retired) !== $slug) {
            continue;
        }
        $target_translation = $translated($target);
        foreach ($allowed as $candidate) {
            if ($plain((string) $candidate) === $target || ($target_translation !== '' && $candidate === $target_translation)) {
                return (string) $candidate;
            }
        }
        break;
    }
    return $slug;
}

function boblift_news_category_options(): array
{
    $value = boblift_option('news_categories', boblift_news_category_defaults());
    if (!is_array($value)) {
        return boblift_news_category_defaults();
    }

    $items = [];
    foreach ($value as $item) {
        if (!is_array($item)) {
            continue;
        }
        $slug = sanitize_title((string) ($item['slug'] ?? ''));
        if ($slug !== '') {
            $items[] = ['slug' => $slug];
        }
    }

    // A list saved before the newsroom moved to two groups is the old four-category default, not an editor's choice.
    if (array_column($items, 'slug') === ['company-news', 'product-news', 'industry-insight', 'marine-solution']) {
        return boblift_news_category_defaults();
    }

    return $items !== [] ? $items : boblift_news_category_defaults();
}

function boblift_news_category_source_slugs(): array
{
    return array_values(array_unique(array_map(static fn(array $item): string => (string) $item['slug'], boblift_news_category_options())));
}

function boblift_form_security_defaults(): array
{
    return [
        'turnstile_enabled' => '1',
        'turnstile_local_mode' => '1',
        'turnstile_site_key' => '1x00000000000000000000AA',
        'turnstile_secret_key' => '1x0000000000000000000000000000000AA',
        // Site-wide tracking (inc/consent.php) is kept here too: like Turnstile it is one setting for every language.
        // Off until every language's saved privacy policy describes these cookies; then enter the old site's GA4 property
        // and Ads account (G-DDDFW7JT74, AW-16505129123) and its lead-form conversion (AW-16505129123/wV_TCKKezaIZEKORob49)
        // under 表单安全 → 统计与广告.
        'google_tag' => '',
        'google_conversion' => '',
        // The ad agency's Tag Manager container (GTM-…), loaded beside the Google tag by inc/consent.php.
        'gtm_container' => '',
        // Containers that replace it on one language's pages, as "es=GTM-…" pairs.
        'gtm_container_languages' => '',
        // Microsoft Clarity project ID (session recordings and heatmaps), loaded by inc/consent.php.
        'clarity_project' => '',
        // Inquiry senders to block (inc/inquiry-guard.php): emails, @domains, IPs or ranges, one per line.
        'inquiry_blocklist' => '',
        // Keep each inquiry's IP: turned on once every language's saved privacy policy says IPs are kept.
        'inquiry_store_ip' => '0',
    ];
}

function boblift_form_security_options(): array
{
    $value = boblift_option('form_security', []);
    return boblift_array_replace_recursive(boblift_form_security_defaults(), is_array($value) ? $value : []);
}

function boblift_product_archive_options(): array
{
    $value = boblift_option('product_archive', []);
    return boblift_array_replace_recursive(boblift_product_archive_defaults(), is_array($value) ? $value : []);
}

function boblift_public_welfare_page_defaults(): array
{
    return [
        'hero' => [
            'image' => boblift_image_option('images/public-welfare/public-welfare-hero-banner.webp'),
            'image_alt' => 'BOB-LIFT engineers reviewing work in the factory',
        ],
        'statement' => [
            'label' => 'Daily Responsibility',
            'title' => 'Responsibility is not a slogan. It is our daily operation.',
            'highlight' => 'daily operation',
            'text' => 'From design and build, to how we work and communicate, BOB-LIFT stays focused on doing the right thing every day.',
        ],
        'focus_items' => [
            [
                'icon' => 'building-2',
                'title' => 'Responsible manufacturing',
                'text' => 'We focus on quality, durable products and disciplined production. Each step is managed to support safer lifting equipment and long-term customer trust.',
                'image' => boblift_image_option('images/public-welfare/public-welfare-responsible-manufacturing.webp'),
                'alt' => 'BOB-LIFT crane manufacturing workshop',
            ],
            [
                'icon' => 'shield-check',
                'title' => 'Workplace safety',
                'text' => 'Factory order, safety awareness and practical operating standards help protect people while keeping production work clear and reliable.',
                'image' => boblift_image_option('images/public-welfare/public-welfare-workplace-safety.webp'),
                'alt' => 'BOB-LIFT workshop safety and production area',
            ],
            [
                'icon' => 'heart',
                'title' => 'Community care',
                'text' => 'BOB-LIFT values steady relationships with employees, partners and local communities, keeping responsibility in everyday communication and cooperation.',
                'image' => boblift_image_option('images/public-welfare/public-welfare-community-care.webp'),
                'alt' => 'BOB-LIFT team group photo',
            ],
            [
                'icon' => 'globe',
                'title' => 'Long-term cooperation',
                'text' => 'We keep communication practical and traceable, helping partners build stable cooperation from factory review to after-sales support.',
                'image' => boblift_image_option('images/public-welfare/public-welfare-crane-safety.webp'),
                'alt' => 'BOB-LIFT clean workshop and lifting equipment',
            ],
        ],
        'cta' => [
            'title' => 'Building a safer future, together.',
            'text' => 'We welcome partners who share practical values: safer work, responsible manufacturing and long-term cooperation.',
            'button_label' => 'Contact us',
            'button_href' => '/contact.html',
        ],
    ];
}

function boblift_public_welfare_page_options(): array
{
    $value = boblift_option('public_welfare_page', []);
    return boblift_array_replace_recursive(boblift_public_welfare_page_defaults(), is_array($value) ? $value : []);
}

/**
 * The Privacy Policy's English defaults. Every language's published copy is saved in its theme options and shown instead of
 * these, so a change here alters only a site that never saved one: the saved copies are changed one sentence at a time
 * through the boblift_legal_page REST field (inc/rest-legal-pages.php), in every language, before the change they describe goes
 * live. The IP sentence in 「Third-party services」 (sections.5) below already says the IP address is kept with an inquiry and
 * shown, with the country, in the sales team's email and work-chat notifications; every saved language was updated to match.
 */
function boblift_privacy_policy_page_defaults(): array
{
    return [
        'label' => 'BOB-LIFT Policy',
        'title' => 'Privacy Policy',
        'description' => 'This page explains how BOB-LIFT handles contact, inquiry and website usage information submitted through this website.',
        'updated_label' => 'Last updated:',
        'updated' => '2026-10-22',
        'side_title' => 'Scope',
        'side_text' => 'This policy applies to BOB-LIFT website forms, catalog requests, quote requests and direct business communication initiated through the site.',
        'sections' => [
            ['title' => 'Information we collect', 'text' => 'We may collect your name, company, email address, phone number, country, product interest, project requirements and messages submitted through website forms. Basic technical information such as browser type, pages visited and security verification status may also be processed for site reliability and anti-spam protection.'],
            ['title' => 'How we use information', 'text' => 'We use submitted information to respond to inquiries, prepare quotations, send requested catalog materials, provide product selection support, arrange after-sales communication and improve website service quality.'],
            ['title' => 'Sharing and disclosure', 'text' => 'BOB-LIFT does not sell personal information. We only share necessary information with internal sales, engineering, logistics or service teams when required to respond to your request. Information may also be processed by trusted website, email, analytics or security service providers.'],
            ['title' => 'Data retention', 'text' => 'Business inquiry records are kept only as long as needed for communication, quotation, project follow-up, legal compliance and legitimate business record keeping.'],
            ['title' => 'Cookies and browser storage', 'text' => 'This website uses Google Analytics to count visits and Google Ads cookies to measure our adverts. Visitors in the EEA, the UK and Switzerland are asked first, and these cookies stay off unless they agree; everywhere else they are on by default and can be turned off at any time with Cookie settings at the foot of each page. One cookie of our own remembers that choice for 12 months. When advertising cookies are allowed, how you first reached us is kept in your browser for 90 days and sent with any inquiry you submit, so we know which advert, search engine or website brought it: the ad click ID and campaign tags when you arrive from one of our adverts, otherwise the name of the website that linked to us (not the full address), together with the page you landed on and when. Whatever your cookie choice, an inquiry also tells us the name of the website that linked to the page you sent it from and the kind of device and browser you used (for example, phone, iPhone, Safari); nothing is kept in your browser for this. The spam check on our forms (Cloudflare Turnstile) may set cookies it needs to tell people from bots. Your quote list and display preferences, such as grid or list view on the news page, are kept in your own browser\'s local storage and are only sent to us when you submit a form. You can clear them at any time in your browser settings.'],
            ['title' => 'Third-party services', 'text' => 'Some features load content from other companies: visit statistics and advert measurement come from Google Analytics and Google Ads, the map on the contact page comes from Google Maps, videos are played through YouTube in its privacy-enhanced mode, and form protection is provided by Cloudflare Turnstile. When you use these features, those companies may receive your IP address and browser information under their own privacy policies. To pre-fill the country field in our forms, the website estimates your country from your IP address. When you send an inquiry, that IP address is kept with it and shown, with the country, in the notification our sales team receives (by email and in our internal work chat), to help them follow up and to block spam.'],
            ['title' => 'International transfers', 'text' => 'BOB-LIFT is based in Xuzhou, China. Information you submit is handled by our team in China and may be processed by the service providers named above in other countries. We only transfer what is needed to answer your request.'],
            ['title' => 'Your choices', 'text' => 'You may contact BOB-LIFT to request access, correction or deletion of your inquiry information, subject to applicable business, legal and technical limitations.' . "\n\n" . 'If you are in the European Union, the United Kingdom or another region with data protection laws, you may also object to or ask us to limit how we use your information. We aim to reply to every request within 30 days.'],
            ['title' => 'Changes to this policy', 'text' => 'We may update this policy when our website or services change. The date at the top of this page shows when it was last updated.'],
            ['title' => 'Contact', 'text' => 'For privacy questions, contact us at info@boblift.com or through the contact page on this website.'],
        ],
    ];
}

function boblift_privacy_policy_page_options(): array
{
    $value = boblift_option('privacy_policy_page', []);
    return boblift_array_replace_recursive(boblift_privacy_policy_page_defaults(), is_array($value) ? $value : []);
}

function boblift_terms_of_use_page_defaults(): array
{
    return [
        'label' => 'BOB-LIFT Website',
        'title' => 'Terms of Use',
        'description' => 'These terms explain the basic conditions for using BOB-LIFT website information, product materials and inquiry services.',
        'updated_label' => 'Last updated:',
        'updated' => '2026-09-30',
        'sections' => [
            ['title' => 'Website information', 'text' => 'Product images, technical descriptions, capacity references and application notes are provided for general business reference. Final specifications, configurations and quotations must be confirmed in writing by BOB-LIFT.'],
            ['title' => 'Product selection', 'text' => 'Crane model selection depends on load, working radius, chassis, installation conditions, local regulations and project requirements. Website information should not replace engineering confirmation.'],
            ['title' => 'Intellectual property', 'text' => 'BOB-LIFT names, product materials, photos, text, layout and other website content may not be copied, modified or reused for commercial purposes without written permission.'],
            ['title' => 'User submissions', 'text' => 'When submitting forms, you agree to provide accurate business contact and project information. Do not submit unlawful, misleading, abusive or unrelated content.'],
            ['title' => 'External links and services', 'text' => 'The website may link to external maps, social platforms, video platforms or service providers. Their content and policies are controlled by those third parties.'],
            ['title' => 'Prices, quotations and orders', 'text' => 'Prices, promotions, lead times and stock information shown on the website are for reference only and may change without notice. An order is binding only when BOB-LIFT confirms it in a written quotation, proforma invoice or contract, and those documents take precedence over the website.'],
            ['title' => 'Limitation of liability', 'text' => 'BOB-LIFT works to keep website information accurate, but does not guarantee uninterrupted availability or that all content is free from errors. Business decisions should rely on confirmed quotations and technical documents.'],
            ['title' => 'Governing law', 'text' => 'These terms are governed by the laws of the People\'s Republic of China. Any dispute about the use of this website should first be settled through friendly discussion.'],
            ['title' => 'Changes to these terms', 'text' => 'We may update these terms from time to time. The date at the top of this page shows the current version, and continued use of the website means you accept it.'],
        ],
    ];
}

function boblift_terms_of_use_page_options(): array
{
    $value = boblift_option('terms_of_use_page', []);
    return boblift_array_replace_recursive(boblift_terms_of_use_page_defaults(), is_array($value) ? $value : []);
}

function boblift_sitemap_page_defaults(): array
{
    return [
        'label' => 'HTML Sitemap',
        'title' => 'Find BOB-LIFT pages quickly.',
        'description' => 'Browse main pages, product ranges, news and customer cases from one structured index.',
        'links_label' => 'Links',
        'core_pages_title' => 'Core Pages',
        'product_range_label' => 'Product Range',
        'product_range_title' => 'Products and categories',
        'view_products_label' => 'View Products',
        'product_categories_title' => 'Product Categories',
        'products_title' => 'Products',
        'news_categories_title' => 'News Categories',
        'news_title' => 'News',
        'cases_title' => 'Cases',
    ];
}

function boblift_sitemap_page_options(): array
{
    $value = boblift_option('sitemap_page', []);
    return boblift_array_replace_recursive(boblift_sitemap_page_defaults(), is_array($value) ? $value : []);
}

function boblift_about_page_defaults(): array
{
    return [
        'secondary_nav' => [
            ['label' => 'About Us', 'href' => '/about.html', 'slug' => 'about'],
            ['label' => 'Why Choose BOB-LIFT', 'href' => '/why-choose-us.html', 'slug' => 'why-choose-us'],
            ['label' => 'Factory Tour', 'href' => '/factory-tour.html', 'slug' => 'factory-tour'],
            ['label' => 'Quality & Testing', 'href' => '/quality-testing.html', 'slug' => 'quality-testing'],
            ['label' => 'Global Customer Visits', 'href' => '/global-customer-visits.html', 'slug' => 'global-customer-visits'],
        ],
        'logo' => [
            'silhouette_image' => boblift_image_option('images/about/about-logo-1.png'),
            'silhouette_alt' => 'BOB-LIFT crane silhouette background',
            'aerial_start_image' => boblift_image_option('images/about/about-aerial-mid-start.webp'),
            'aerial_end_image' => boblift_image_option('images/about/about-aerial-mid-end.webp'),
            'aerial_video' => ['id' => 0, 'path' => 'videos/about/about-aerial-mid.mp4'],
            'aerial_start_alt' => 'BOB-LIFT factory aerial view opening frame',
            'aerial_end_alt' => 'BOB-LIFT factory aerial view ending frame',
        ],
        'strength' => [
            'label' => 'Company Profile',
            'title' => 'BOB-LIFT is a crane manufacturer based in Xuzhou, China.',
            'text' => 'Xuzhou BOB-LIFT Construction Machinery Co., Ltd. is a high-tech manufacturer of truck-mounted cranes in Xuzhou, Jiangsu, China. From a 37,000㎡ factory we design, build and export the SQ08–SQ55 series of knuckle boom and telescopic boom truck-mounted cranes, together with marine cranes, pickup cranes, aerial work platforms and spider cranes for overseas B2B projects.' . "\n\n" . 'Our engineering team develops every model on a 3D design system, backed by structural analysis and a modular design library, around four ideas: safe, intelligent, technology-driven and leading. Technical exchange with truck-mounted crane makers in Italy and Sweden has brought our designs to international standards.' . "\n\n" . 'BOB-LIFT was among the first Chinese makers to receive the national type-test manufacturing licence for truck-mounted cranes, holds ISO 9001 certification, and was in the first group of Chinese exporters to obtain CE certification for the EU. Quality requirements cover design, purchasing, manufacturing, testing and service, and customer satisfaction is how we judge every crane and every answer we give.',
        ],
        'certifications' => [
            'label' => 'Certificates & Patents',
            'title' => 'Certificates and patents',
            'text' => 'CE, EAC and ISO certificates and the patents registered to BOB-LIFT. Select a document to view it full size.',
            'items' => [
                ['image' => boblift_image_option('certifications/cert-ce-cranes.webp'), 'title' => 'CE Certificate · Cranes', 'text' => 'Machinery Directive 2006/42/EC · valid to 03/2031'],
                ['image' => boblift_image_option('certifications/cert-eac.webp'), 'title' => 'EAC Certificate of Conformity', 'text' => 'EAEU TR CU 010/2011 · valid to 10/2030'],
                ['image' => boblift_image_option('certifications/cert-iso-9001.webp'), 'title' => 'ISO 9001 Quality Management', 'text' => 'Truck-mounted crane production · valid to 04/2029'],
                ['image' => boblift_image_option('certifications/cert-iso-9001-marine.webp'), 'title' => 'ISO 9001 Quality Management · Marine', 'text' => 'Marine crane production · valid to 04/2029'],
                ['image' => boblift_image_option('certifications/cert-iso-14001.webp'), 'title' => 'ISO 14001 Environmental Management', 'text' => 'Truck-mounted crane production · valid to 07/2029'],
                ['image' => boblift_image_option('certifications/cert-trademark-china-boblift.webp'), 'title' => 'BOB-LIFT Trademark · China', 'text' => 'Registration No. 26579311 · valid to 04/2029'],
                ['image' => boblift_image_option('certifications/cert-trademark-china-babu.webp'), 'title' => '巴布 (BABU) Trademark · China', 'text' => 'Registration No. 27469741, cranes · valid to 12/2028'],
                ['image' => boblift_image_option('certifications/cert-trademark-russia.webp'), 'title' => 'BOB-LIFT Trademark · Russia', 'text' => 'Registration No. 1211725 · valid to 11/2034'],
                ['image' => boblift_image_option('certifications/patent-crane-support.webp'), 'title' => 'Support mechanism for truck-mounted cranes', 'text' => 'Utility model patent · ZL 2019 2 1991835.2'],
                ['image' => boblift_image_option('certifications/patent-pickup-crane.webp'), 'title' => 'Crane for pickup trucks', 'text' => 'Utility model patent · ZL 2020 2 0116421.1'],
                ['image' => boblift_image_option('certifications/patent-crane-aerial-platform.webp'), 'title' => 'Aerial work platform for truck-mounted cranes', 'text' => 'Utility model patent · ZL 2020 2 0005335.3'],
                ['image' => boblift_image_option('certifications/patent-brick-clamp-buffer.webp'), 'title' => 'Buffer device for truck-mounted brick clamps', 'text' => 'Utility model patent · ZL 2020 2 0118784.9'],
                ['image' => boblift_image_option('certifications/patent-forklift-timber-grab.webp'), 'title' => 'Timber grab for forklifts', 'text' => 'Utility model patent · ZL 2020 2 0118811.2'],
            ],
        ],
        // Company at a glance (inc/about-facts.php): label and value per row. A value may hold links (a[href]) and the
        // placeholders {factory_address}, {office_address}, {email}, {phone} and {profiles}, filled from the contact
        // settings and the company's public profiles, so those are kept in one place.
        'facts' => [
            'title' => 'Company at a glance',
            'items' => [
                ['label' => 'Registered name', 'value_html' => 'Xuzhou BOB-LIFT Construction Machinery Co., Ltd. (徐州巴布工程机械有限公司)'],
                ['label' => 'Brand', 'value_html' => 'BOB-LIFT'],
                ['label' => 'Founded', 'value_html' => '2003, Xuzhou, Jiangsu, China'],
                ['label' => 'Factory', 'value_html' => '{factory_address} · 37,000 m²'],
                ['label' => 'Sales office', 'value_html' => '{office_address}'],
                ['label' => 'Production', 'value_html' => 'About 2,400 cranes a year'],
                ['label' => 'Team', 'value_html' => '120 employees, including 10 engineers'],
                ['label' => 'Warranty', 'value_html' => '12 months on the whole crane'],
                ['label' => 'Products', 'value_html' => 'Knuckle boom truck mounted cranes 1.6–40 t, telescopic boom truck mounted cranes 2–20 t, marine cranes 0.8–25 t, pickup cranes, spider cranes, timber cranes, forklift fly jib cranes, tail lifts and truck mounted aerial work platforms (18–40 m)'],
                ['label' => 'Markets', 'value_html' => 'Exported to 120+ countries'],
                ['label' => 'Certificates', 'value_html' => '<a href="#about-certifications">CE (Machinery Directive 2006/42/EC), EAC (TR CU 010/2011), ISO 9001 (truck-mounted and marine crane production), ISO 14001</a>'],
                ['label' => 'Trademarks', 'value_html' => 'BOB-LIFT China No. 26579311 · 巴布 China No. 27469741 · BOB-LIFT Russia No. 1211725'],
                ['label' => 'Patents', 'value_html' => '<a href="#about-certifications">5 utility model patents</a>'],
                ['label' => 'Contact', 'value_html' => '{email} · {phone} (phone and WhatsApp) · Mon–Fri 8:30–18:00 Beijing time'],
                ['label' => 'Also find us on', 'value_html' => '{profiles}'],
            ],
        ],
        'global_footprint' => [
            'stats' => [
                ['number' => '120', 'suffix' => '+', 'label' => 'Countries Exported'],
                ['number' => '20', 'suffix' => '+', 'label' => 'Years Experience'],
                ['number' => '37,000', 'suffix' => '㎡', 'label' => 'Manufacturing Base'],
            ],
        ],
        'timeline' => [
            'label' => 'Development Timeline',
            'title' => 'Built step by step for global lifting projects.',
            'items' => [
                ['year' => '2003', 'title' => 'BOB-LIFT’s First Folding Boom Crane Takes Shape', 'text' => 'In the year BOB-LIFT was founded in Xuzhou, Jiangsu, we completed the development and field testing of our first folding boom crane.', 'image' => boblift_image_option('images/truck-mounted-crane.png')],
                ['year' => '2014', 'title' => 'BOB-LIFT Establishes Its Foreign Trade Department', 'text' => 'BOB-LIFT formally established its Foreign Trade Department, the start of our journey toward overseas markets and global customers.', 'image' => boblift_image_option('images/marine-scene.jpg')],
                ['year' => '2023', 'title' => 'BOB-LIFT Makes Its Canton Fair Debut', 'text' => 'BOB-LIFT took part in the Canton Fair for the first time and met customers and partners from around the world face to face.', 'image' => boblift_image_option('images/factory-workshop.jpg')],
                ['year' => '2026', 'title' => 'Advancing Manufacturing, Serving Global Markets', 'text' => 'BOB-LIFT keeps improving product development, production capability and quality management to support customers worldwide.', 'image' => boblift_image_option('images/aerial-platform.jpg')],
            ],
        ],
        'customer_visits' => [
            'label' => 'Global Customer Visits',
            'title' => 'Welcoming partners to see how BOB-LIFT builds.',
            'text' => 'Factory visits help customers review production details, discuss lifting requirements and align the right solution before cooperation moves forward.',
            'hero_image' => boblift_image_option('images/page-heroes/factory-campus.webp'),
            'hero_image_alt' => 'The BOB-LIFT factory campus from the air',
            'cta_label' => 'Plan a Visit',
            'cta_href' => '/contact.html',
            'home_title' => 'Customer Visit Gallery',
            'home_cta_label' => 'View More Photos',
            'visit_count_suffix' => 'Visit Photos',
            'country_count_suffix' => 'countries',
            'pagination_label' => 'Customer visit pages',
            'empty_text' => 'No customer visit photos have been added yet.',
            'countries_label' => 'Visitors from',
            'countries_title' => 'Customers from {count} countries have walked our workshop.',
            'countries_title_over' => 'Customers from over {count} countries have walked our workshop.',
            'steps_label' => 'What a visit covers',
            'steps_title' => 'A working day in the factory, not a showroom tour.',
            'steps' => [
                ['image' => boblift_image_option('images/customer-visits/step-production-line.webp'), 'title' => 'Walk the production line', 'text' => 'Follow a crane from welding and assembly to the test stand, and ask questions at every station.'],
                ['image' => boblift_image_option('images/customer-visits/step-your-model.webp'), 'title' => 'Look at the model you need', 'text' => 'Stand next to the crane you are considering and check the boom, hydraulics and finish for yourself.'],
                ['image' => boblift_image_option('images/customer-visits/step-parts-packing.webp'), 'title' => 'Check parts and packing', 'text' => 'Open the spare-part boxes and see how cranes are wrapped and secured for the sea journey.'],
                ['image' => boblift_image_option('images/customer-visits/step-customer-wall.webp'), 'title' => 'Join our customer wall', 'text' => 'Finish in the office in front of the customer wall, where visitors from around the world have left their photos.'],
            ],
            'wall_label' => 'Visit gallery',
            'wall_title' => 'Photos from recent visits',
            'wall_text' => 'Select a country to see the photos from that visit.',
            'more_visits_label' => 'More factory visits',
            'photo_count_suffix' => 'photos',
            'plan_label' => 'Plan your visit',
            'plan_title' => 'Come and see the crane before you order it.',
            'plan_text' => 'Tell us your travel dates and the models you are considering, and we will plan the day around them.',
            'plan_points' => [
                ['title' => 'Factory', 'text' => 'Xuzhou, Jiangsu, China'],
                ['title' => 'Nearest airport', 'text' => 'Xuzhou Guanyin International Airport'],
                ['title' => 'High-speed rail', 'text' => 'Xuzhou East Railway Station'],
            ],
            'plan_secondary_label' => 'Contact us',
            'items' => [
                ['image' => boblift_image_option('images/customer-visits/algeria-1.webp'), 'country' => 'Algeria', 'title' => 'Customers from Algeria visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/algeria-2.webp'), 'country' => 'Algeria', 'title' => 'Customers from Algeria visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/algeria-3.webp'), 'country' => 'Algeria', 'title' => 'Customers from Algeria visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/azerbaijan-1.webp'), 'country' => 'Azerbaijan', 'title' => 'Customers from Azerbaijan visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/germany-1.webp'), 'country' => 'Germany', 'title' => 'Customers from Germany visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/india-1.webp'), 'country' => 'India', 'title' => 'Customers from India visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/india-2.webp'), 'country' => 'India', 'title' => 'Customers from India visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/india-3.webp'), 'country' => 'India', 'title' => 'Customers from India visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/india-4.webp'), 'country' => 'India', 'title' => 'Customers from India visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/ireland-1.webp'), 'country' => 'Ireland', 'title' => 'Customers from Ireland visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/kazakhstan-1.webp'), 'country' => 'Kazakhstan', 'title' => 'Customers from Kazakhstan visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/kenya-1.webp'), 'country' => 'Kenya', 'title' => 'Customers from Kenya visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/kenya-2.webp'), 'country' => 'Kenya', 'title' => 'Customers from Kenya visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/kenya-3.webp'), 'country' => 'Kenya', 'title' => 'Customers from Kenya visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/new-zealand-1.webp'), 'country' => 'New Zealand', 'title' => 'Customers from New Zealand visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/nigeria-1.webp'), 'country' => 'Nigeria', 'title' => 'Customers from Nigeria visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/peru-1.webp'), 'country' => 'Peru', 'title' => 'Customers from Peru visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/peru-2.webp'), 'country' => 'Peru', 'title' => 'Customers from Peru visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/peru-3.webp'), 'country' => 'Peru', 'title' => 'Customers from Peru visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/russia-1.webp'), 'country' => 'Russia', 'title' => 'Customers from Russia visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/russia-2.webp'), 'country' => 'Russia', 'title' => 'Customers from Russia visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/south-africa-1.webp'), 'country' => 'South Africa', 'title' => 'Customers from South Africa visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/south-africa-2.webp'), 'country' => 'South Africa', 'title' => 'Customers from South Africa visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/turkey-1.webp'), 'country' => 'Turkey', 'title' => 'Customers from Turkey visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/turkey-2.webp'), 'country' => 'Turkey', 'title' => 'Customers from Turkey visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/usa-1.webp'), 'country' => 'United States', 'title' => 'Customers from United States visiting the BOB-LIFT factory'],
                ['image' => boblift_image_option('images/customer-visits/more-1.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-2.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-3.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-4.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-5.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-6.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-7.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-8.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-9.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-10.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-11.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-12.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-13.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-14.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-15.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-16.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-17.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-18.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-19.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-20.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-21.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-22.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-23.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-24.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-25.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-26.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-27.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-28.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-29.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-30.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-31.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-32.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-33.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-34.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-35.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-36.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-37.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-38.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-39.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-40.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-41.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-42.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-43.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-44.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
                ['image' => boblift_image_option('images/customer-visits/more-45.webp'), 'country' => '', 'title' => 'Customers touring the BOB-LIFT workshop'],
            ],
        ],
        'manufacturing_gallery' => [
            'label' => 'Modern Manufacturing Base',
            'title' => 'Intelligent Production.',
            'text' => 'Experience our state-of-the-art 37,000 sqm facility where precision engineering meets rigorous quality control.',
            'items' => [
                ['image' => boblift_image_option('images/about/mfg-1-boom-sections.webp'), 'title' => 'Boom sections', 'text' => 'Telescopic boom sections are finished and fitted before assembly.'],
                ['image' => boblift_image_option('images/about/mfg-2-assembly.webp'), 'title' => 'Assembly', 'text' => 'Columns, winches and control valves are assembled in our Xuzhou workshop.'],
                ['image' => boblift_image_option('images/about/mfg-3-hydraulics.webp'), 'title' => 'Hydraulics', 'text' => 'Hoses, valves and cylinders are fitted and checked on every crane.'],
                ['image' => boblift_image_option('images/about/mfg-4-final-check.webp'), 'title' => 'Final check', 'text' => 'Finished cranes are inspected and lined up for dispatch.'],
                ['image' => boblift_image_option('images/about/mfg-5-packing.webp'), 'title' => 'Packing', 'text' => 'Wrapped in film and strapped to protect paint and hydraulics in transit.'],
                ['image' => boblift_image_option('images/about/mfg-6-container-loading.webp'), 'title' => 'Container loading', 'text' => 'Loaded into containers at the factory and shipped to your port.'],
            ],
        ],
    ];
}

/**
 * The introduction an editor saved in the old About layout (headline, paragraph, proof chips) that the redesigned hero no
 * longer prints. Built-in default copy (both historical sets) is not returned. Returns only the customised parts.
 */
/** A saved legacy text that differs from its built-in default (English or translated), else ''. */
function boblift_customised_legacy_text($value, string $default): string
{
    $value = trim((string) $value);
    $forms = [$default, function_exists('boblift_localized_static_text') ? (string) boblift_localized_static_text($default) : $default];
    return $value !== '' && !in_array($value, $forms, true) ? $value : '';
}

/** Social page headings that replaced old ones: [new key, new default, old key, old default]. */
function boblift_social_legacy_heading_pairs(): array
{
    return [
        ['more_title', 'More platforms', 'more_channels_title', 'Additional platforms around the world.'],
        ['posts_title', 'What we have been posting.', 'content_cards_title', 'Real content from real work.'],
        ['posts_label', 'Recent posts', 'content_cards_label', 'What You Can Follow'],
    ];
}

/**
 * A heading an editor customised in the old field carries over while the new field is still empty or built-in. The
 * settings editor prefills the new field with this value and retires the old key on save, so later edits stick.
 */
function boblift_social_legacy_heading(array $labels, string $new_key, string $new_default, string $old_key, string $old_default): string
{
    $new = trim((string) ($labels[$new_key] ?? ''));
    $old = boblift_customised_legacy_text($labels[$old_key] ?? '', $old_default);
    if ($old !== '' && ($new === '' || boblift_customised_legacy_text($new, $new_default) === '')) {
        return $old;
    }
    return $new !== '' ? $new : $new_default;
}

function boblift_about_legacy_intro(array $logo): array
{
    // Built-in copy in English and the Japanese and Chinese seeds; the headline now shows over the hero instead.
    $default_headlines = ['Engineering Strength Behind Every Lift.', 'あらゆる吊り上げを支えるエンジニアリング力。', '每一次起重背后的工程实力。'];
    $default_paragraphs = ['BOB-LIFT integrates crane manufacturing, engineering expertise, quality control, and global service capability to deliver reliable lifting solutions for demanding projects worldwide.', 'BOB-LIFTは、クレーン製造、エンジニアリングの専門知識、品質管理、グローバルサービス能力を統合し、世界中の要求の厳しいプロジェクトに信頼性の高い吊り上げソリューションを提供します。', 'BOB-LIFT 集起重机制造、工程专业能力、质量控制和全球服务能力于一体，为全球高要求项目提供可靠的起重解决方案。'];
    $default_chip_labels = [['Advanced Crane Manufacturing', 'Global Export Capability', 'Strict Quality Control'], ['Safety-focused crane manufacturing', 'Technology-driven product development', 'Service support for global buyers'], ['安全重視のクレーン製造', '技術主導の製品開発', 'グローバルバイヤー向けサービスサポート'], ['以安全为核心的起重机制造', '以技术驱动的产品开发', '为全球买家提供服务支持']];
    $headline = trim((string) ($logo['headline'] ?? ''));
    $paragraph = trim((string) ($logo['paragraph'] ?? ''));
    $chips = array_values(array_filter((array) ($logo['proof_chips'] ?? []), static fn($chip): bool => is_array($chip) && (trim((string) ($chip['number'] ?? '')) !== '' || trim((string) ($chip['label'] ?? '')) !== '')));
    $chip_labels = array_map(static fn(array $chip): string => trim((string) ($chip['label'] ?? '')), $chips);
    // The built-in chips were numbered in order (01, 02, 03); changed numbers are the editor's own even with default labels.
    $chip_numbers = array_map(static fn(array $chip): string => trim((string) ($chip['number'] ?? '')), $chips);
    $default_numbers = array_map(static fn(int $i): array => [sprintf('%02d', $i + 1), (string) ($i + 1), ''], array_keys($chips));
    $numbers_untouched = true;
    foreach ($chip_numbers as $i => $number) {
        $numbers_untouched = $numbers_untouched && in_array($number, $default_numbers[$i], true);
    }
    return [
        'headline' => in_array($headline, $default_headlines, true) ? '' : $headline,
        'paragraph' => in_array($paragraph, $default_paragraphs, true) ? '' : $paragraph,
        'chips' => $numbers_untouched && in_array($chip_labels, $default_chip_labels, true) ? [] : $chips,
    ];
}

/**
 * Cards and call to action an editor wrote in the old About "Company Strength" section, which the redesigned page replaced
 * with the export statistics. Built-in copy (the historical default sets, English and the Japanese and Chinese seeds) is
 * not returned; only content that differs is, so it can stay visible and editable.
 */
function boblift_about_legacy_strength(array $strength): array
{
    // Complete [title, text] pairs of the historical default card sets (original, English seed, Japanese and Chinese seeds).
    $default_card_sets = [[['R&D and Engineering', 'Engineering teams support practical crane selection, structural design and project-specific configurations.'], ['Precision Manufacturing', 'Controlled welding, assembly and inspection workflows keep every lifting system stable and repeatable.'], ['Global Delivery', 'Export-ready documentation, packing and logistics support help projects move across international markets.'], ['After-Sales Support', 'Service guidance, spare parts coordination and technical response help customers keep equipment working.']], [['Who we are', 'A high-tech construction machinery enterprise headquartered in Xuzhou, China, focused on practical lifting equipment for global buyers.'], ['What we build', 'Truck-mounted cranes remain the core product line, supported by marine cranes, aerial work platforms, pickup cranes and spider cranes.'], ['How we develop', 'Our team keeps product development focused on safety, technology and reliable engineering while absorbing international crane design experience.'], ['How we support buyers', 'We support customers through selection, manufacturing, testing, spare parts, remote technical support, installation guidance and operator training.']], [['私たちについて', '中国・徐州に本社を置くハイテク建設機械企業で、グローバルバイヤー向けの実用的な吊り上げ機器に注力しています。'], ['私たちが製造するもの', 'トラック搭載型クレーンを中核製品ラインとし、これをマリンクレーン、高所作業車、ピックアップクレーン、スパイダークレーンが支えています。'], ['私たちの開発方法', '当社チームは、国際的なクレーン設計の経験を取り入れながら、安全性、技術、信頼できるエンジニアリングに重点を置いて製品開発を進めています。'], ['バイヤーへのサポート方法', '当社は、選定、製造、試験、スペアパーツ、リモート技術サポート、設置指導、オペレーター研修を通じてお客様を支援します。']], [['我们是谁', '一家总部位于中国徐州的高新技术工程机械企业，专注于为全球买家提供实用型起重设备。'], ['我们制造什么', '随车起重机仍是核心产品线，同时辅以船用起重机、高空作业平台、皮卡起重机和蜘蛛起重机。'], ['我们如何发展', '我们的团队始终专注于安全、技术和可靠工程，推进产品开发，同时吸收国际起重机设计经验。'], ['我们如何支持买家', '我们通过选型、制造、测试、备件、远程技术支持、安装指导和操作员培训来支持客户。']]];
    $default_ctas = [['Talk to Our Team', '/contact'], ['Talk to Our Team', '/contact.html'], ['当社チームにご相談ください', '/contact'], ['与我们的团队联系', '/contact']];
    $cards = array_values(array_filter((array) ($strength['cards'] ?? []), static fn($card): bool => is_array($card) && (trim((string) ($card['title'] ?? '')) !== '' || trim((string) ($card['text'] ?? '')) !== '')));
    $pairs = array_map(static fn(array $card): array => [trim((string) ($card['title'] ?? '')), trim((string) ($card['text'] ?? ''))], $cards);
    $cta = [trim((string) ($strength['cta_label'] ?? '')), trim((string) ($strength['cta_href'] ?? ''))];
    // An uploaded image, or a path other than the built-in prototype picture, is the editor's own.
    $image = $strength['image'] ?? null;
    $image_path = is_array($image) ? trim((string) ($image['path'] ?? '')) : trim((string) $image);
    $image_custom = (is_array($image) && (int) ($image['id'] ?? 0) > 0) || ($image_path !== '' && $image_path !== 'images/about/about-logo-prototype-crane-ai.png');
    return [
        'image' => $image_custom ? $image : null,
        'cards' => in_array($pairs, $default_card_sets, true) ? [] : $cards,
        'cta' => ($cta[0] === '' || in_array($cta, $default_ctas, true)) ? null : ['label' => $cta[0], 'href' => $cta[1] !== '' ? $cta[1] : '/contact.html'],
    ];
}

function boblift_about_page_options(): array
{
    $value = boblift_option('about_page', []);
    $value = is_array($value) ? $value : [];
    $options = boblift_array_replace_recursive(boblift_about_page_defaults(), $value);
    return boblift_about_apply_nav_migration($options, $value);
}

/**
 * The About menu as the front end shows it: retired pages dropped and, until an editor has saved the menu, untouched
 * entries for pages that moved to Services, News or the top-level Contact link dropped and newer default pages added.
 * $saved is what was stored (secondary_nav_version lives there). The About editor uses the same list, so saving it
 * keeps what visitors already see.
 */
function boblift_about_apply_nav_migration(array $options, array $saved): array
{
    if (!is_array($options['secondary_nav'] ?? null)) {
        return $options;
    }
    $retired = boblift_retired_page_slugs();
    // Once an editor has saved the menu (secondary_nav_version), the list is theirs: a moved page they added back
    // stays, and a removed default page is not added again.
    $reviewed_menu = (int) ($saved['secondary_nav_version'] ?? 0) >= 1;
    $moved = $reviewed_menu ? [] : boblift_about_nav_moved_defaults();
    $options['secondary_nav'] = array_values(array_filter($options['secondary_nav'], static function ($item) use ($retired, $moved): bool {
        if (!is_array($item)) {
            return false;
        }
        $path = (string) preg_replace('/\.html$/', '', trim((string) wp_parse_url((string) ($item['href'] ?? ''), PHP_URL_PATH), '/'));
        $slug = (string) ($item['slug'] ?? '');
        if (in_array($slug, $retired, true) || in_array($path, $retired, true)) {
            return false;
        }
        // A moved page's entry goes only while it is still the historical default (label and destination); one an
        // editor relabelled or pointed elsewhere stays in the menu as saved.
        $key = isset($moved[$slug]) ? $slug : (isset($moved[$path]) ? $path : '');
        if ($key === '') {
            return true;
        }
        $label = trim((string) ($item['label'] ?? ''));
        $default_label = $moved[$key];
        $untouched_label = $label === '' || boblift_customised_legacy_text($label, $default_label) === '';
        return !($untouched_label && ($path === '' || $path === $key));
    }));
    // Saved menus predate newer About pages; add any default child that is missing, after the one before it.
    $saved_slugs = array_map(static fn(array $item): string => (string) ($item['slug'] ?? ''), $options['secondary_nav']);
    $previous = '';
    foreach ($reviewed_menu ? [] : boblift_about_page_defaults()['secondary_nav'] as $default_child) {
        $slug = (string) $default_child['slug'];
        if (!in_array($slug, $saved_slugs, true)) {
            $at = $previous !== '' ? array_search($previous, $saved_slugs, true) : false;
            $position = $at === false ? count($options['secondary_nav']) : $at + 1;
            array_splice($options['secondary_nav'], $position, 0, [$default_child]);
            array_splice($saved_slugs, $position, 0, [$slug]);
        }
        $previous = $slug;
    }
    return $options;
}

// Pages taken off this site in every language; their URLs redirect to About. Public Welfare moves to the group site boblift.com.
function boblift_retired_page_slugs(): array
{
    return ['public-welfare'];
}

/** Pages that left the About menu: Services (mounting, service), News (videos, social media) and top-level Contact. */
function boblift_about_nav_moved_slugs(): array
{
    return array_keys(boblift_about_nav_moved_defaults());
}

/** The moved pages' historical About-menu labels, keyed by slug (their default link is /<slug>.html). */
function boblift_about_nav_moved_defaults(): array
{
    return [
        'mounting-shipping' => 'Truck Mounting & Export',
        'service' => 'Service & Operation',
        'videos' => 'Video Center',
        'social-media' => 'Social Media',
        'contact' => 'Contact Us',
    ];
}

function boblift_options(): array
{
    return boblift_add_new_default_hero_slides(boblift_migrate_legacy_hero_slides(boblift_merged_options()));
}

/**
 * A hero still saved as the original two slides (marine, then truck cranes, by their button links) gains the slides added
 * to the defaults since, and the truck slide's tab takes the shorter default label so three tabs fit one line. A hero
 * edited in any other way is left as saved. Applied on read, like the legacy migration above, so every language picks it
 * up. Saving the home settings (which show the added slides) stores the marker new_default_slides_seen, after which the
 * saved slides are final: a slide removed there stays removed.
 */
function boblift_add_new_default_hero_slides(array $options): array
{
    if (!empty($options['home']['hero']['new_default_slides_seen'])) {
        return $options;
    }
    $slides = $options['home']['hero']['slides'] ?? null;
    if (!is_array($slides) || !array_is_list($slides) || count($slides) !== 2) {
        return $options;
    }
    $href = static fn(mixed $slide): string => is_array($slide) ? rtrim((string) wp_parse_url((string) ($slide['primary_href'] ?? ''), PHP_URL_PATH), '/') : '';
    if ($href($slides[0]) !== '/marine-crane' || $href($slides[1]) !== '/truck-mounted-crane') {
        return $options;
    }
    $defaults = boblift_default_options()['home']['hero']['slides'] ?? [];
    if (!is_array($defaults) || count($defaults) <= 2) {
        return $options;
    }
    if (trim((string) ($slides[1]['tab'] ?? '')) === 'Truck Mounted Cranes') {
        $options['home']['hero']['slides'][1]['tab'] = (string) ($defaults[1]['tab'] ?? 'Truck Mounted Cranes');
    }
    foreach (array_slice($defaults, 2) as $slide) {
        $options['home']['hero']['slides'][] = $slide;
    }
    return $options;
}

function boblift_merged_options(): array
{
    if (function_exists('boblift_mls_theme_options')) {
        $options = boblift_mls_theme_options();
        if (is_array($options) && !empty($options)) {
            return $options;
        }
    }
    $saved = get_option('boblift_theme_options', []);
    return boblift_array_replace_recursive(boblift_default_options(), is_array($saved) ? $saved : []);
}

/**
 * Sites saved before the hero redesign keep their photos in home.hero_slides (one image per slide). Carry those over to
 * the new home.hero.slides by position, but only where the new slide still shows its built-in image, so photos chosen in
 * the new editor are never overwritten.
 */
function boblift_migrate_legacy_hero_slides(array $options): array
{
    if (!empty($options['home']['hero']['legacy_slides_migrated'])) {
        return $options;
    }
    // Applied on every read and never written from here: reads do not write the options record (a concurrent settings save
    // would be lost). The editor shows the migrated slides, and saving them stores the marker (boblift_cleanup_admin_options()).
    return boblift_apply_legacy_hero_slides($options) ?? $options;
}

/** The options with the legacy hero photos carried into home.hero.slides (marker set); null when there is nothing to migrate. */
function boblift_apply_legacy_hero_slides(array $options): ?array
{
    $legacy = $options['home']['hero_slides'] ?? null;
    $slides = $options['home']['hero']['slides'] ?? null;
    if (!is_array($legacy) || !is_array($slides)) {
        return null;
    }
    $defaults = boblift_default_options()['home']['hero']['slides'] ?? [];
    // The three photos the old seed saved for everyone are not customisations; only other photos are carried over.
    $seed_images = ['images/marine-scene.jpg', 'images/telescopic-banner.jpg', 'images/knuckle-banner.jpg'];
    $is_custom = static function (mixed $image) use ($seed_images): bool {
        $path = is_array($image) ? trim((string) ($image['path'] ?? '')) : trim((string) $image);
        return (is_array($image) && (int) ($image['id'] ?? 0) > 0) || ($path !== '' && !in_array($path, $seed_images, true));
    };
    foreach (array_values($legacy) as $index => $old) {
        if (!is_array($old)) {
            continue;
        }
        // Saved slides beyond the new list (the old editor allowed three) become new slides, so no custom photo is unreachable.
        if (!isset($slides[$index])) {
            if ($is_custom($old['image'] ?? '') || $is_custom($old['mobile_image'] ?? '')) {
                $extra = ['image' => $old['image'] ?? '', 'image_alt' => (string) ($old['image_alt'] ?? ''), 'title' => (string) (($old['title'] ?? '') ?: get_bloginfo('name')), 'tab' => (string) ($old['tab'] ?? $old['title'] ?? get_bloginfo('name'))];
                foreach (['mobile_image', 'text', 'primary_label', 'primary_href'] as $copy_key) {
                    if (!empty($old[$copy_key])) {
                        $extra[$copy_key] = $old[$copy_key];
                    }
                }
                $options['home']['hero']['slides'][$index] = $extra;
            }
            continue;
        }
        // A saved mobile-specific image is carried over unless the new slide already has one.
        if (!empty($old['mobile_image']) && empty($slides[$index]['mobile_image'])) {
            $options['home']['hero']['slides'][$index]['mobile_image'] = $old['mobile_image'];
        }
        if (empty($old['image']) || !$is_custom($old['image'])) {
            continue;
        }
        $default_image = $defaults[$index]['image'] ?? null;
        if ($default_image !== null && ($slides[$index]['image'] ?? $default_image) === $default_image) {
            $options['home']['hero']['slides'][$index]['image'] = $old['image'];
            if (!empty($old['image_alt'])) {
                $options['home']['hero']['slides'][$index]['image_alt'] = $old['image_alt'];
            }
        }
    }
    $options['home']['hero']['legacy_slides_migrated'] = true;
    return $options;
}

function boblift_option(string $path, mixed $default = null): mixed
{
    $value = boblift_options();
    foreach (explode('.', $path) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

/** The company's registered name, as on the loader site and in the footer copyright line. */
const BOBLIFT_COMPANY_LEGAL_NAME = 'Xuzhou BOB-LIFT Construction Machinery Co., Ltd.';

/**
 * The company's three addresses (registered address, main factory, office) with localized labels, as given on the
 * loader site. contact.address is the registered one; an address saved empty is left out.
 */
function boblift_company_addresses(): array
{
    $contact = boblift_option('contact', []);
    $contact = is_array($contact) ? $contact : [];
    $rows = [
        ['Registered address', $contact['address'] ?? 'No. 79, Zone B, Jinluotuo Industrial Park, Yunlong District, Xuzhou, Jiangsu, China'],
        ['Main factory', $contact['factory_address'] ?? ''],
        ['Office', $contact['office_address'] ?? ''],
    ];
    $addresses = [];
    foreach ($rows as [$label, $address]) {
        if (trim((string) $address) !== '') {
            // The built-in English addresses have official Chinese wording for /zh/ and /ja/ (inc/translations/footer-company.php).
            $addresses[] = ['label' => boblift_localized_static_text($label), 'address' => boblift_localized_static_text(trim((string) $address))];
        }
    }
    return $addresses;
}

function boblift_array_replace_recursive(array $base, array $replacements): array
{
    foreach ($replacements as $key => $value) {
        if (is_array($value) && isset($base[$key]) && is_array($base[$key]) && !array_is_list($value)) {
            $base[$key] = boblift_array_replace_recursive($base[$key], $value);
        } else {
            $base[$key] = $value;
        }
    }
    return $base;
}

function boblift_all_seed_categories(): array
{
    return boblift_seed('categories', []);
}

function boblift_legacy_landing_categories(): array
{
    return array_values(array_filter(boblift_all_seed_categories(), static function (array $category): bool {
        $slug = (string) ($category['slug'] ?? '');
        if (in_array($slug, ['truck-mounted-crane', 'marine-crane'], true)) {
            return false;
        }
        $description = (string) ($category['description'] ?? '');
        return str_starts_with($description, 'Legacy') || str_contains(strtolower($description), 'landing page');
    }));
}

function boblift_seed_product_categories(): array
{
    return array_values(array_filter(boblift_all_seed_categories(), static function (array $category): bool {
        $slug = (string) ($category['slug'] ?? '');
        if (in_array($slug, ['truck-mounted-crane', 'marine-crane'], true)) {
            return true;
        }
        $description = (string) ($category['description'] ?? '');
        return !str_starts_with($description, 'Legacy') && !str_contains(strtolower($description), 'landing page');
    }));
}

function boblift_current_language_for_data(): string
{
    if (function_exists('boblift_current_language_slug')) {
        return (string) boblift_current_language_slug();
    }
    if (function_exists('pll_current_language')) {
        return (string) pll_current_language('slug');
    }
    return '';
}

function boblift_term_matches_current_language(WP_Term $term): bool
{
    $language = boblift_current_language_for_data();
    if ($language === '' || !function_exists('pll_get_term_language')) {
        return true;
    }
    $term_language = (string) pll_get_term_language($term->term_id, 'slug');
    return $term_language === '' || $term_language === $language;
}

function boblift_source_term_slug(WP_Term $term): string
{
    if (!function_exists('pll_get_term_translations')) {
        return $term->slug;
    }

    $translations = pll_get_term_translations($term->term_id);
    if (!is_array($translations) || empty($translations)) {
        return $term->slug;
    }

    $source_id = (int) ($translations['en'] ?? 0);
    if ($source_id <= 0) {
        $source_id = (int) reset($translations);
    }
    $source = $source_id > 0 ? get_term($source_id, $term->taxonomy) : null;

    return $source instanceof WP_Term && !is_wp_error($source) ? $source->slug : $term->slug;
}

function boblift_source_term_sort(WP_Term $term): string
{
    $source_id = function_exists('pll_get_term') ? (int) pll_get_term($term->term_id, 'en') : 0;
    if ($source_id > 0 && $source_id !== (int) $term->term_id) {
        $source_sort = (string) get_term_meta($source_id, '_boblift_sort', true);
        if ($source_sort !== '') {
            return $source_sort;
        }
    }

    return (string) get_term_meta($term->term_id, '_boblift_sort', true);
}

function boblift_categories(): array
{
    $categories = boblift_seed_product_categories();
    if (!function_exists('taxonomy_exists') || !taxonomy_exists('product_category')) {
        return $categories;
    }

    $terms = get_terms([
        'taxonomy' => 'product_category',
        'hide_empty' => false,
    ]);
    if (is_wp_error($terms) || empty($terms)) {
        return $categories;
    }

    $legacy_slugs = array_fill_keys(array_map(static fn(array $category): string => (string) ($category['slug'] ?? ''), boblift_legacy_landing_categories()), true);
    $seed_map = [];
    foreach ($categories as $category) {
        $slug = (string) ($category['slug'] ?? '');
        if ($slug !== '') {
            $seed_map[$slug] = $category;
        }
    }

    $current_terms = array_values(array_filter($terms, static function ($term) use ($legacy_slugs): bool {
        return $term instanceof WP_Term
            && !isset($legacy_slugs[$term->slug])
            && !isset($legacy_slugs[boblift_source_term_slug($term)])
            && boblift_term_matches_current_language($term);
    }));

    $category_map = $current_terms ? [] : $seed_map;
    foreach ($current_terms ?: $terms as $term) {
        if (!$term instanceof WP_Term || isset($legacy_slugs[$term->slug]) || !boblift_term_matches_current_language($term)) {
            continue;
        }
        $source_slug = boblift_source_term_slug($term);
        if (isset($legacy_slugs[$source_slug])) {
            continue;
        }
        $fallback = $seed_map[$source_slug] ?? $seed_map[$term->slug] ?? ['slug' => $term->slug, 'sort' => 100];
        $image_id = (int) get_term_meta($term->term_id, '_boblift_image_id', true);
        $image = $image_id > 0 ? (string) wp_get_attachment_image_url($image_id, 'large') : '';
        if ($image === '') {
            $image = (string) get_term_meta($term->term_id, '_boblift_image', true);
        }
        $icon = (string) get_term_meta($term->term_id, '_boblift_icon', true);
        // Translations follow the English category's order, so every language lists the categories the same way.
        $sort = boblift_source_term_sort($term);
        $banner_label = (string) get_term_meta($term->term_id, '_boblift_banner_label', true);
        $banner_title = (string) get_term_meta($term->term_id, '_boblift_banner_title', true);
        $intro_title = trim((string) get_term_meta($term->term_id, '_boblift_intro_title', true));
        $intro_text = (string) get_term_meta($term->term_id, '_boblift_intro_text', true);
        $category_map[$term->slug] = array_merge($fallback, [
            'slug' => $term->slug,
            'source_slug' => $source_slug,
            'title' => $term->name,
            'description' => $term->description !== '' ? $term->description : (string) ($fallback['description'] ?? ''),
            'image' => $image !== '' ? $image : (string) ($fallback['image'] ?? ''),
            'icon' => $icon !== '' ? $icon : (string) ($fallback['icon'] ?? 'truck-crane'),
            'sort' => $sort !== '' ? (int) $sort : (int) ($fallback['sort'] ?? 100),
            'banner_label' => $banner_label !== '' ? $banner_label : (string) ($fallback['banner_label'] ?? 'BOB-LIFT Product Range'),
            'banner_title' => $banner_title !== '' ? $banner_title : $term->name,
            'intro_title' => $intro_title,
            'intro_paragraphs' => function_exists('boblift_product_category_intro_paragraphs') ? boblift_product_category_intro_paragraphs($intro_text) : [],
        ]);
    }

    usort($category_map, static fn(array $a, array $b): int => ((int) ($a['sort'] ?? 100)) <=> ((int) ($b['sort'] ?? 100)));
    return array_values($category_map);
}

function boblift_product_category_group_definitions(): array
{
    return [
        [
            'slug' => 'truck-mounted-crane',
            'title' => 'Truck Mounted Crane',
            'children' => ['telescopic-boom-truck-mounted-cranes', 'knuckle-boom-truck-mounted-cranes', 'pickup-cranes'],
        ],
        [
            'slug' => 'marine-crane',
            'title' => 'Marine Crane',
            'children' => ['knuckle-boom-marine-cranes', 'telescopic-boom-marine-cranes'],
        ],
        [
            'slug' => 'electric-mini-cranes',
            'title' => 'Electric Mini Cranes',
            'children' => [],
        ],
        [
            'slug' => 'aerial-work-platform',
            'title' => 'Aerial Work Platform',
            'children' => ['truck-mounted-aerial-work-platform'],
        ],
        [
            'slug' => 'other-cranes',
            'title' => 'Other Cranes',
            'children' => ['spider-cranes', 'timber-cranes'],
        ],
    ];
}

// Product list banner photos, built into assets/images/product-banners/ and named after a category's English slug. A
// category uses its own photo when there is one (tail-lift, electric-mini-cranes), else the nearest ancestor's, so a
// subcategory without a photo of its own shows its family's.
function boblift_product_banner_builtin_photo(?WP_Term $term = null): string
{
    $chain = $term instanceof WP_Term ? array_merge([$term->term_id], array_map('intval', get_ancestors($term->term_id, 'product_category', 'taxonomy'))) : [];
    foreach ($chain as $term_id) {
        $item = get_term($term_id, 'product_category');
        $path = $item instanceof WP_Term ? 'images/product-banners/' . sanitize_key(boblift_source_term_slug($item)) . '.jpg' : '';
        if ($path !== '' && is_readable(boblift_asset_path($path))) {
            return $path;
        }
    }
    return 'images/product-banners/default.jpg';
}

/** Card pictures the importer writes into _boblift_image for every category; they are not banners an editor chose. */
function boblift_seed_category_images(): array
{
    static $images = null;
    return $images ??= array_values(array_unique(array_filter(array_map('strval', array_merge(array_column(boblift_all_seed_categories(), 'image'), ['images/products/crane-accessories.png'])))));
}

// A photo uploaded in the category's "产品页 Banner 图片" field wins over the built-in one.
function boblift_product_banner_photo_url(?WP_Term $term = null): string
{
    // A subcategory without its own upload inherits the nearest ancestor's upload.
    $chain = $term instanceof WP_Term ? array_merge([$term->term_id], array_map('intval', get_ancestors($term->term_id, 'product_category', 'taxonomy'))) : [];
    foreach ($chain as $term_id) {
        $image_id = (int) get_term_meta($term_id, '_boblift_image_id', true);
        $url = $image_id > 0 ? (string) wp_get_attachment_image_url($image_id, 'full') : '';
        if ($url !== '') {
            return $url;
        }
        // A banner saved as a theme path or URL (no attachment) still counts; the importer's seed card images (images/products/…) do not.
        $legacy = trim((string) get_term_meta($term_id, '_boblift_image', true));
        if ($legacy !== '' && !in_array($legacy, boblift_seed_category_images(), true)) {
            return boblift_image_src($legacy);
        }
    }
    return boblift_asset(boblift_product_banner_builtin_photo($term));
}

// The Products mega menu, built from the live category tree so it always matches the catalog:
// every top-level family with its photo and model count, plus its subcategories, or its models
// when it has fewer than two subcategories with products.
function boblift_product_menu_families(): array
{
    // Built once per request and language: the header and the footer both need it.
    static $cache = [];
    $language = function_exists('boblift_current_language_slug') ? boblift_current_language_slug() : '';
    return $cache[$language] ??= (boblift_curated_product_menu_families() ?? boblift_cached_product_menu_families($language));
}

/**
 * The category-generated menu, kept in a transient per language and site address so ordinary requests do not walk the catalog.
 * It is rebuilt after any product, category, term meta or theme option change (the version option below is bumped).
 */
function boblift_cached_product_menu_families(string $language): array
{
    $key = 'boblift_pmenu3_' . md5($language . '|' . home_url() . '|' . (string) get_option('boblift_product_menu_version', '0'));
    $cached = get_transient($key);
    if (is_array($cached)) {
        return $cached;
    }
    $families = boblift_build_product_menu_families();
    set_transient($key, $families, DAY_IN_SECONDS);
    return $families;
}

function boblift_bump_product_menu_version(): void
{
    update_option('boblift_product_menu_version', (string) microtime(true), false);
}
foreach (['save_post_product', 'created_product_category', 'edited_product_category', 'delete_product_category', 'updated_term_meta', 'added_term_meta', 'deleted_term_meta'] as $boblift_menu_hook) {
    add_action($boblift_menu_hook, 'boblift_bump_product_menu_version');
}
// These fire for every kind of content, a picture being uploaded included (Polylang gives it a language term); a new
// picture no post uses yet cannot change the menu (boblift_is_new_unused_upload()).
foreach (['deleted_post', 'trashed_post', 'untrashed_post', 'set_object_terms'] as $boblift_menu_hook) {
    add_action($boblift_menu_hook, static function ($object_id): void {
        if (!(function_exists('boblift_is_new_unused_upload') && boblift_is_new_unused_upload((int) $object_id))) {
            boblift_bump_product_menu_version();
        }
    });
}
// Product meta feeds the menu (model, capacity), so changes made without saving the post invalidate it too.
foreach (['added_post_meta', 'updated_post_meta', 'deleted_post_meta'] as $boblift_menu_meta_hook) {
    add_action($boblift_menu_meta_hook, static function ($meta_id, $post_id, $meta_key): void {
        if (in_array((string) $meta_key, ['_model', '_capacity', '_capacity_value', '_specs', '_boom_type', '_thumbnail_id', '_boblift_lifecycle'], true) && get_post_type((int) $post_id) === 'product') {
            boblift_bump_product_menu_version();
        }
    }, 10, 3);
}
add_action('updated_option', static function (string $option): void {
    if (str_starts_with($option, 'boblift_theme_options') || $option === 'permalink_structure' || $option === 'rewrite_rules') {
        boblift_bump_product_menu_version();
    }
});

/**
 * Product menu groups an administrator curated in the saved "product_nav_groups" (anything different from the built-in
 * default) keep driving the menu; untouched sites get the menu generated from the category tree (null). A saved empty list
 * means the administrator deleted every group: that is honoured as an empty menu, and only the explicit reset action in the
 * settings (which saves the built-in default again) brings the generated menu back.
 */
function boblift_curated_product_menu_families(): ?array
{
    $options = boblift_options();
    $saved = $options['product_nav_groups'] ?? null;
    $default = boblift_default_options()['product_nav_groups'] ?? null;
    $slug_of = static function (string $href): string {
        $path = (string) wp_parse_url($href, PHP_URL_FRAGMENT);
        return $path !== '' ? sanitize_title($path) : sanitize_title(basename(trim((string) wp_parse_url($href, PHP_URL_PATH), '/'), '.html'));
    };
    // Destination identity for the comparison: the default stores /slug and saved options /products#slug, which are the same
    // destination; a custom host, a query string or any other path is kept so a changed link counts as customised.
    $site_host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    $dest_of = static function (string $href) use ($site_host): string {
        $parts = (array) wp_parse_url(trim($href));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = strtolower(trim((string) preg_replace('/\.html$/i', '', (string) ($parts['path'] ?? '')), '/'));
        $query = (string) ($parts['query'] ?? '');
        $fragment = strtolower((string) ($parts['fragment'] ?? ''));
        if ($host !== '' && $host !== $site_host) {
            return 'ext:' . $host . '|' . $path . '|' . $query . '|' . $fragment;
        }
        // The two historical spellings of a category link are the same destination: /products#slug and /slug.
        if ($query === '' && $path === 'products' && $fragment !== '') {
            return 'cat:' . $fragment;
        }
        if ($query === '' && $fragment === '' && $path !== '' && !str_contains($path, '/')) {
            return 'cat:' . $path;
        }
        return 'int:' . $path . '|' . $query . '|' . $fragment;
    };
    // Compare every editable field (title, description, icon, image, link labels, icons and destinations).
    // Texts: the saved menu of a translated site carries translated labels while the defaults are English. A text counts as
    // "untouched" when it equals the English default or the translated default saved for that language (by position); any
    // other text is an edit, so a menu whose only change is a label is still treated as customised.
    $source_language = function_exists('boblift_mls_source_language') ? (string) boblift_mls_source_language() : 'en';
    $current_language = function_exists('boblift_current_language_slug') ? (string) boblift_current_language_slug() : $source_language;
    $translated_defaults = [];
    if ($current_language !== '' && $current_language !== $source_language) {
        $translated_file = get_theme_file_path('inc/translations/product-nav-defaults.php');
        $all_translated = is_file($translated_file) ? include $translated_file : [];
        $translated_defaults = is_array($all_translated[$current_language] ?? null) ? $all_translated[$current_language] : [];
    }
    $default_groups = array_values(array_filter((array) $default, 'is_array'));
    $known_text = static function (int $group, ?int $link, string $field, array $values = []) use ($default_groups, $translated_defaults): array {
        $english = $link === null ? ($default_groups[$group][$field] ?? '') : ($default_groups[$group]['links'][$link]['label'] ?? '');
        $local = $link === null ? ($translated_defaults[$group][$field] ?? '') : ($translated_defaults[$group]['links'][$link] ?? '');
        return array_filter([trim((string) $english), trim((string) $local)], static fn($v): bool => $v !== '');
    };
    $signature = static function ($groups, bool $is_saved) use ($dest_of, $known_text): string {
        $rows = [];
        foreach (array_values(array_filter((array) $groups, 'is_array')) as $group_index => $g) {
            $token = static fn(string $value, array $known): string => $is_saved && !in_array(trim($value), $known, true) ? trim($value) : 'default';
            $links = [];
            foreach (array_values(array_filter((array) ($g['links'] ?? []), 'is_array')) as $link_index => $l) {
                $links[] = [$token((string) ($l['label'] ?? ''), $known_text($group_index, $link_index, 'label')), $dest_of((string) ($l['href'] ?? '')), sanitize_key((string) ($l['icon'] ?? ''))];
            }
            $rows[] = [
                $token((string) ($g['title'] ?? ''), $known_text($group_index, null, 'title')), $dest_of((string) ($g['href'] ?? '')),
                $token((string) ($g['description'] ?? ''), $known_text($group_index, null, 'description')), sanitize_key((string) ($g['icon'] ?? '')),
                is_array($g['image'] ?? null) ? ((int) ($g['image']['id'] ?? 0) > 0 ? 'id:' . (int) $g['image']['id'] : (string) ($g['image']['path'] ?? '')) : (string) ($g['image'] ?? ''),
                $links,
            ];
        }
        return (string) wp_json_encode($rows);
    };
    if (!is_array($saved)) {
        return null;
    }
    if ($saved === []) {
        return [];
    }
    if ($signature($saved, true) === $signature($default, false)) {
        return null;
    }
    $families = [];
    $used_slugs = [];
    foreach ($saved as $group) {
        if (!is_array($group) || trim((string) ($group['title'] ?? '')) === '') {
            continue;
        }
        // Panel identifier (data-mega-family / data-mega-panel): unique even when two groups share a title.
        $base_slug = sanitize_title((string) $group['title']) ?: 'group';
        $family_slug = $base_slug;
        for ($n = 2; isset($used_slugs[$family_slug]); $n++) {
            $family_slug = $base_slug . '-' . $n;
        }
        $used_slugs[$family_slug] = true;
        $children = [];
        $count = 0;
        foreach ((array) ($group['links'] ?? []) as $link) {
            if (!is_array($link) || trim((string) ($link['label'] ?? '')) === '') {
                continue;
            }
            $term = get_term_by('slug', $slug_of((string) ($link['href'] ?? '')), 'product_category');
            $link_count = $term instanceof WP_Term ? (int) $term->count : 0;
            $count += $link_count;
            $children[] = ['title' => (string) $link['label'], 'url' => boblift_product_nav_url((string) ($link['href'] ?? '/products')), 'count' => $link_count];
        }
        $group_term = get_term_by('slug', $slug_of((string) ($group['href'] ?? '')), 'product_category');
        $icon = sanitize_key((string) ($group['icon'] ?? ''));
        $families[] = [
            'slug' => $family_slug,
            'source_slug' => $group_term instanceof WP_Term ? boblift_source_term_slug($group_term) : sanitize_title((string) $group['title']),
            'title' => (string) $group['title'],
            'description' => (string) ($group['description'] ?? ''),
            'url' => boblift_product_nav_url((string) ($group['href'] ?? '/products')),
            'count' => $count,
            'icon' => $icon !== '' ? $icon : 'truck-crane',
            'photo' => boblift_image_setting_url($group['image'] ?? '', 'images/telescopic-banner.jpg'),
            'children' => $children,
            'models' => [],
            'featured' => [],
            'group' => 'crane',
        ];
    }
    return $families;
}

function boblift_build_product_menu_families(): array
{
    $term_link = static function (WP_Term $term): string {
        $url = get_term_link($term);
        return is_string($url) ? $url : boblift_url('/' . $term->slug);
    };
    // Max lifting capacity in tonnes, the measure the menu's capacity ruler is drawn on.
    $capacity_of = static fn(int $id): float => function_exists('boblift_product_filter_values') ? (float) (boblift_product_filter_values($id)['capacity'] ?? 0) : 0.0;
    $capacity_range = static function (array $ids) use ($capacity_of): array {
        $values = array_values(array_filter(array_map($capacity_of, $ids), static fn(float $v): bool => $v > 0));
        return $values ? [min($values), max($values)] : [0.0, 0.0];
    };
    $families = [];
    foreach (boblift_product_category_hierarchy() as $group) {
        $term = get_term_by('slug', (string) ($group['slug'] ?? ''), 'product_category');
        // A family without a term of its own (a synthetic group from the group definitions) is built from its child terms.
        $term_ids = $term instanceof WP_Term ? [(int) $term->term_id] : [];
        $first_child_term = null;
        if (!$term instanceof WP_Term) {
            foreach (($group['children'] ?? []) as $child) {
                $child_term = get_term_by('slug', (string) ($child['slug'] ?? ''), 'product_category');
                if ($child_term instanceof WP_Term) {
                    $term_ids[] = (int) $child_term->term_id;
                    $first_child_term ??= $child_term;
                }
            }
            if ($term_ids === []) {
                continue;
            }
        }
        // Distinct products in the whole family; a product filed under both a parent and a child counts once.
        $total = (int) (new WP_Query(boblift_without_legacy([
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'tax_query' => [['taxonomy' => 'product_category', 'terms' => $term_ids, 'include_children' => true]],
        ])))->found_posts;
        $children = [];
        foreach (($group['children'] ?? []) as $child) {
            $child_term = get_term_by('slug', (string) ($child['slug'] ?? ''), 'product_category');
            if (!$child_term instanceof WP_Term) {
                continue;
            }
            $child_count = (int) (new WP_Query(boblift_without_legacy([
                'post_type' => 'product',
                'post_status' => 'publish',
                'posts_per_page' => 1,
                'fields' => 'ids',
                'tax_query' => [['taxonomy' => 'product_category', 'terms' => $child_term->term_id, 'include_children' => true]],
            ])))->found_posts;
            if ($child_count === 0) {
                continue;
            }
            [$child_min, $child_max] = $capacity_range(get_posts(boblift_without_legacy([
                'post_type' => 'product',
                'post_status' => 'publish',
                'numberposts' => -1,
                'fields' => 'ids',
                'tax_query' => [['taxonomy' => 'product_category', 'terms' => $child_term->term_id, 'include_children' => true]],
            ])));
            $children[] = ['title' => $child_term->name, 'url' => $term_link($child_term), 'count' => $child_count, 'min' => $child_min, 'max' => $child_max];
        }
        if ($total === 0) {
            continue;
        }
        $models = [];
        if (count($children) < 2) {
            $children = [];
            $posts = get_posts(boblift_without_legacy([
                'post_type' => 'product',
                'post_status' => 'publish',
                'numberposts' => 12,
                'tax_query' => [['taxonomy' => 'product_category', 'terms' => $term_ids, 'include_children' => true]],
            ]));
            usort($posts, static fn(WP_Post $a, WP_Post $b): int => ((float) get_post_meta($a->ID, '_capacity_value', true) <=> (float) get_post_meta($b->ID, '_capacity_value', true)) ?: strnatcasecmp($a->post_title, $b->post_title));
            foreach (array_slice($posts, 0, 5) as $post) {
                $english_id = function_exists('boblift_product_english_id') ? boblift_product_english_id($post->ID) : $post->ID;
                $models[] = [
                    'title' => (string) boblift_localize_product_text_fragments(get_the_title($post)),
                    'url' => (string) get_permalink($post),
                    'id' => (int) $post->ID,
                    'model' => trim((string) get_post_meta($english_id, '_model', true)),
                    'capacity' => $capacity_of((int) $post->ID),
                    // Aerial work platforms are chosen by working height, which their English names carry ("28-Meter").
                    'height' => preg_match('/(\d+(?:\.\d+)?)\s*-?\s*(?:meter|metre|m)\b/i', (string) get_the_title($english_id), $height_match) ? (float) $height_match[1] : 0.0,
                ];
            }
        }
        // Families split into categories also show a few models across the capacity range.
        $featured = [];
        if ($children !== []) {
            // Only IDs are loaded; full posts are fetched for the four featured models below.
            $posts = get_posts(boblift_without_legacy([
                'post_type' => 'product',
                'post_status' => 'publish',
                'numberposts' => -1,
                'fields' => 'ids',
                'update_post_term_cache' => false,
                'tax_query' => [['taxonomy' => 'product_category', 'terms' => $term_ids, 'include_children' => true]],
            ]));
            _prime_post_caches($posts, false, true);
            usort($posts, static fn(int $a, int $b): int => ((float) get_post_meta($a, '_capacity_value', true) <=> (float) get_post_meta($b, '_capacity_value', true)) ?: strnatcasecmp(get_the_title($a), get_the_title($b)));
            $picked = [];
            $last = count($posts) - 1;
            for ($i = 0; $i < 4 && $last >= 0; $i++) {
                $picked[(int) round($i * $last / 3)] = true;
            }
            foreach (array_keys($picked) as $index) {
                $post = get_post($posts[$index]);
                $english_id = function_exists('boblift_product_english_id') ? boblift_product_english_id($post->ID) : $post->ID;
                $title = (string) boblift_localize_product_text_fragments(get_the_title($post));
                $model = trim((string) get_post_meta($english_id, '_model', true));
                $capacity = function_exists('boblift_product_filter_values') ? (float) (boblift_product_filter_values($post->ID)['capacity'] ?? 0) : 0.0;
                // Short label for the two-column list: model code and capacity, e.g. "SQ5ZA3 · 5 t".
                $short = $model !== '' && $capacity > 0 ? $model . ' · ' . rtrim(rtrim(number_format($capacity, 2, '.', ''), '0'), '.') . ' t' : $title;
                $featured[] = ['title' => $title, 'short' => $short, 'url' => (string) get_permalink($post), 'model' => $model, 'id' => (int) $post->ID, 'capacity' => $capacity];
            }
        }
        // The family's range across every model, and one cut-out crane to stand on the panel's stage:
        // the candidate nearest the middle of the range that has a cut-out photo.
        $family_ids = get_posts(boblift_without_legacy([
            'post_type' => 'product',
            'post_status' => 'publish',
            'numberposts' => -1,
            'fields' => 'ids',
            'tax_query' => [['taxonomy' => 'product_category', 'terms' => $term_ids, 'include_children' => true]],
        ]));
        [$family_min, $family_max] = $capacity_range($family_ids);
        $hero = null;
        $candidates = array_values(array_filter(array_merge($featured, $models), static fn(array $item): bool => !empty($item['id'])));
        $middle = $family_min > 0 ? sqrt($family_min * $family_max) : 0.0;
        usort($candidates, static fn(array $a, array $b): int => abs(log(max((float) $a['capacity'], 0.01)) - log(max($middle, 0.01))) <=> abs(log(max((float) $b['capacity'], 0.01)) - log(max($middle, 0.01))));
        $photo_hero = null;
        foreach ($candidates as $candidate) {
            $image = function_exists('boblift_post_thumbnail_url') ? (string) boblift_post_thumbnail_url(get_post($candidate['id']), '') : '';
            // Without a cut-out, the nearest model's own photo still stands in, captioned the same way.
            if ($image !== '' && $photo_hero === null) {
                $photo_hero = ['image' => $image, 'url' => $candidate['url'], 'model' => (string) ($candidate['model'] ?? ''), 'capacity' => (float) $candidate['capacity'], 'height' => (float) ($candidate['height'] ?? 0), 'title' => (string) $candidate['title'], 'cutout' => false];
            }
            if ($image !== '' && function_exists('boblift_image_fit') && boblift_image_fit($image) === 'cutout') {
                $hero = ['image' => $image, 'url' => $candidate['url'], 'model' => (string) ($candidate['model'] ?? ''), 'capacity' => (float) $candidate['capacity'], 'height' => (float) ($candidate['height'] ?? 0), 'title' => (string) $candidate['title'], 'cutout' => true];
                break;
            }
        }
        $icon = sanitize_key((string) ($group['category']['icon'] ?? ''));
        $family_slug = $term instanceof WP_Term ? $term->slug : (string) $group['slug'];
        $family_source_slug = $term instanceof WP_Term ? boblift_source_term_slug($term) : (string) $group['slug'];
        $family_title = $term instanceof WP_Term ? $term->name : (string) ($group['title'] ?? $family_slug);
        $families[] = [
            'slug' => $family_slug,
            'source_slug' => $family_source_slug,
            'title' => function_exists('boblift_localized_static_text') && !$term instanceof WP_Term ? boblift_localized_static_text($family_title) : $family_title,
            // A synthetic family opens the archive with its group filter ticked, which selects its child categories.
            'url' => $term instanceof WP_Term ? $term_link($term) : add_query_arg('category', rawurlencode((string) $group['slug']), boblift_product_archive_url()),
            'count' => $total,
            'icon' => $icon !== '' ? $icon : 'truck-crane',
            'photo' => boblift_product_banner_photo_url($term instanceof WP_Term ? $term : $first_child_term),
            'children' => $children,
            'models' => $models,
            'featured' => $featured,
            'min' => $family_min,
            'max' => $family_max,
            'hero' => $hero ?? $photo_hero,
            'group' => boblift_product_family_group($family_source_slug),
        ];
    }
    // Cranes first, then the labelled related-equipment groups (fly jibs, aerial work platforms).
    $order = ['crane' => 0, 'attachment' => 1, 'access' => 2];
    $position = array_flip(array_keys($families));
    uksort($families, static fn($a, $b): int => ($order[$families[$a]['group']] <=> $order[$families[$b]['group']]) ?: ($position[$a] <=> $position[$b]));
    return array_values($families);
}

/**
 * Log scale for the Products menu's capacity ruler: the nearest 1-2-5 stops around a family's range.
 * Returns ['lo' => t, 'hi' => t, 'ticks' => [t, ...]] or [] when there is nothing to draw.
 */
function boblift_capacity_scale(float $min, float $max): array
{
    if ($min <= 0 || $max <= 0) {
        return [];
    }
    $stops = [0.1, 0.2, 0.5, 1, 2, 5, 10, 20, 50, 100, 200];
    $lo = $stops[0];
    foreach ($stops as $stop) {
        if ($stop <= $min) {
            $lo = $stop;
        }
    }
    $hi = end($stops);
    foreach (array_reverse($stops) as $stop) {
        if ($stop >= $max) {
            $hi = $stop;
        }
    }
    if ($hi <= $lo) {
        $index = array_search($lo, $stops, true);
        $hi = $stops[min(count($stops) - 1, (int) $index + 1)];
    }
    return ['lo' => (float) $lo, 'hi' => (float) $hi, 'ticks' => array_values(array_filter($stops, static fn($stop): bool => $stop >= $lo && $stop <= $hi))];
}

/** Position of a capacity on a scale from boblift_capacity_scale(), in percent. */
function boblift_capacity_position(float $value, array $scale): float
{
    if (!$scale || $value <= 0) {
        return 0.0;
    }
    $span = log($scale['hi']) - log($scale['lo']);
    return $span > 0 ? max(0.0, min(100.0, (log($value) - log($scale['lo'])) / $span * 100)) : 0.0;
}

/** A Chinese mobile number shown in groups, "+86 158 5249 9415"; any other number is shown as saved. Links keep the digits. */
function boblift_phone_display(string $phone): string
{
    return preg_match('/^\+86\s?(\d{3})\s?(\d{4})\s?(\d{4})$/', trim($phone), $m) ? '+86 ' . $m[1] . ' ' . $m[2] . ' ' . $m[3] : $phone;
}

/** "0.8", "5", "12.5": a tonnage without trailing zeros. */
function boblift_tonnes_label(float $value): string
{
    return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
}

// Every crane family, the forklift fly jib included, lists in its category sort order (truck, marine, fly jib,
// electric mini, other). Aerial work platforms lift people (特种设备目录 / EN 280 / OSHA 1926.1400(c)(5) keep them
// apart from cranes) and tail lifts raise loads onto a truck bed, so either one, when it is a family of its own,
// sits after the cranes under its own "other lifting equipment" label.
function boblift_product_family_group(string $source_slug): string
{
    return ['aerial-work-platform' => 'access', 'tail-lift' => 'access'][$source_slug] ?? 'crane';
}

/**
 * The families (English slugs of top product categories) the product list puts first, in this order, whatever sort the
 * visitor picks: the main products. A model is in one when it is in the category or one of its sub-categories.
 */
function boblift_product_priority_families(): array
{
    return ['truck-mounted-crane', 'marine-crane'];
}

function boblift_product_family_group_label(string $group): string
{
    $label = ['attachment' => 'Crane attachments', 'access' => 'Other lifting equipment'][$group] ?? '';
    return $label !== '' && function_exists('boblift_localized_static_text') ? boblift_localized_static_text($label) : $label;
}

/** The name of the product category with this (English) slug in the current language; '' when there is none. */
function boblift_product_category_name_in_language(string $slug): string
{
    static $cache = [];
    $language = function_exists('boblift_current_language_slug') ? boblift_current_language_slug() : '';
    if (!isset($cache[$language][$slug])) {
        // The slug is the English term's; the lookup skips Polylang's language filter so it finds that term on every language's pages.
        $terms = get_terms(['taxonomy' => 'product_category', 'slug' => $slug, 'hide_empty' => false, 'number' => 1, 'lang' => '']);
        $term = !is_wp_error($terms) && $terms !== [] ? $terms[0] : null;
        $term_id = $term instanceof WP_Term && function_exists('pll_get_term') && $language !== '' ? (int) pll_get_term($term->term_id, $language) : ($term instanceof WP_Term ? $term->term_id : 0);
        $localized = $term_id ? get_term($term_id, 'product_category') : null;
        $cache[$language][$slug] = $localized instanceof WP_Term ? trim($localized->name) : '';
    }
    return $cache[$language][$slug];
}

/**
 * The footer's product column follows the product category tree, like the Products menu. It is the
 * link group saved with source "product_categories" or, in options saved before that existed, the group that still
 * holds the exact historical default product links.
 */
function boblift_footer_is_product_group(array $group): bool
{
    if (($group['source'] ?? '') === 'product_categories') {
        return true;
    }
    $links = is_array($group['links'] ?? null) ? $group['links'] : [];
    if ($links === []) {
        return false;
    }
    // Only the complete historical default counts: the original seven links with their original labels, in their original
    // order. A label is original when it is the English default, its static-text translation, the linked category's name
    // in the current language, or one of the labels each language saved with that default (listed below). A group an
    // administrator edited (relabelled, reordered, other links) is left as saved. Both historical URL forms count:
    // `/products#slug` and the root-relative `/slug` shipped in seed-data.json.
    $historical = [
        ['Telescopic Boom Truck Mounted Cranes', 'telescopic-boom-truck-mounted-cranes'],
        ['Knuckle Boom Truck Mounted Cranes', 'knuckle-boom-truck-mounted-cranes'],
        ['Pickup Cranes', 'pickup-cranes'],
        ['Marine Cranes', 'knuckle-boom-marine-cranes'],
        ['Forklift Fly Jib Cranes', 'forklift-fly-jib-cranes'],
        ['Aerial Work Platform', 'aerial-work-platform'],
        ['Tail Lift', 'tail-lift'],
    ];
    if (count($links) !== count($historical)) {
        return false;
    }
    // Default labels the translated languages saved that match neither the static text nor today's category names.
    $saved_default_labels = [
        'ja' => ['伸縮ブームトラック搭載クレーン'],
        'es' => ['Grúas marinas'],
        'ru' => ['Краны для пикапа', 'Судовые краны', 'Краны-удлинители (флай-джибы) для вилочных погрузчиков'],
        'fr' => ['Grues marines'],
        'ar' => ['رافعات مثبتة على شاحنة بذراع تلسكوبي', 'رافعات مثبتة على شاحنة بذراع مفصلي', 'رافعات لشاحنات البيك أب', 'رافعات بحرية'],
    ];
    $language = function_exists('boblift_current_language_slug') ? boblift_current_language_slug() : '';
    foreach (array_values($links) as $index => $link) {
        if (!is_array($link) || !preg_match('~^/?(?:products(?:\.html)?#)?([a-z0-9-]+)/?$~', trim((string) ($link['href'] ?? '')), $m)
            || $m[1] !== $historical[$index][1]) {
            return false;
        }
        $label = trim((string) ($link['label'] ?? ''));
        $default = $historical[$index][0];
        $original = $label === $default
            || (function_exists('boblift_localized_static_text') && $label === trim(boblift_localized_static_text($default)))
            || $label === boblift_product_category_name_in_language($m[1])
            || in_array($label, $saved_default_labels[$language] ?? [], true);
        if (!$original) {
            return false;
        }
    }
    return true;
}

function boblift_product_category_hierarchy(): array
{
    $categories = boblift_categories();
    $category_map = [];
    foreach ($categories as $category) {
        $slug = (string) ($category['slug'] ?? '');
        if ($slug !== '') {
            $category_map[$slug] = $category;
        }
    }

    $parent_children = [];
    $has_wp_terms = false;
    if (function_exists('taxonomy_exists') && taxonomy_exists('product_category')) {
        $terms = get_terms(['taxonomy' => 'product_category', 'hide_empty' => false]);
        if (!is_wp_error($terms) && !empty($terms)) {
            $terms = array_values(array_filter($terms, static fn($term): bool => $term instanceof WP_Term && boblift_term_matches_current_language($term)));
            $has_wp_terms = !empty($terms);
            $term_slug_by_id = [];
            foreach ($terms as $term) {
                if ($term instanceof WP_Term) {
                    $term_slug_by_id[(int) $term->term_id] = $term->slug;
                }
            }
            foreach ($terms as $term) {
                if (!$term instanceof WP_Term || (int) $term->parent <= 0) {
                    continue;
                }
                $parent_slug = $term_slug_by_id[(int) $term->parent] ?? '';
                if ($parent_slug !== '') {
                    $parent_children[$parent_slug][] = $term->slug;
                }
            }
        }
    }

    if (!$has_wp_terms) {
        foreach (boblift_product_category_group_definitions() as $group) {
            $parent_slug = (string) ($group['slug'] ?? '');
            foreach (($group['children'] ?? []) as $child_slug) {
                if ($parent_slug !== '' && !in_array($child_slug, $parent_children[$parent_slug] ?? [], true)) {
                    $parent_children[$parent_slug][] = $child_slug;
                }
            }
        }
    }

    $normalized_parent_children = [];
    $child_lookup = [];
    foreach ($parent_children as $parent_slug => $child_slugs) {
        if (!isset($category_map[$parent_slug])) {
            continue;
        }
        $child_slugs = array_values(array_unique(array_filter($child_slugs, static fn(string $child_slug): bool => isset($category_map[$child_slug]))));
        usort($child_slugs, static function (string $a, string $b) use ($category_map): int {
            $sort = ((int) ($category_map[$a]['sort'] ?? 100)) <=> ((int) ($category_map[$b]['sort'] ?? 100));
            return $sort !== 0 ? $sort : strcasecmp((string) ($category_map[$a]['title'] ?? $a), (string) ($category_map[$b]['title'] ?? $b));
        });
        $normalized_parent_children[$parent_slug] = $child_slugs;
        foreach ($child_slugs as $child_slug) {
            $child_lookup[$child_slug] = true;
        }
    }

    $result = [];
    foreach ($categories as $category) {
        $slug = (string) ($category['slug'] ?? '');
        if ($slug === '' || isset($child_lookup[$slug])) {
            continue;
        }
        $child_slugs = $normalized_parent_children[$slug] ?? [];
        $result[] = [
            'slug' => $slug,
            'title' => $category['title'] ?? $slug,
            'category' => $category,
            'children' => array_values(array_map(static fn(string $child_slug): array => $category_map[$child_slug], $child_slugs)),
        ];
    }

    return $result;
}

function boblift_product_parent_category_map(): array
{
    $map = [];
    foreach (boblift_product_category_hierarchy() as $group) {
        foreach (($group['children'] ?? []) as $child) {
            $child_slug = (string) ($child['slug'] ?? '');
            if ($child_slug !== '') {
                $map[$child_slug] = (string) ($group['slug'] ?? '');
            }
        }
    }
    return $map;
}

function boblift_products_seed(): array
{
    return boblift_seed('products', []);
}

function boblift_articles_seed(): array
{
    return boblift_seed('articles', []);
}

function boblift_cases_seed(): array
{
    return boblift_seed('cases', []);
}

function boblift_find_seed_item(string $group, string $slug): ?array
{
    foreach (boblift_seed($group, []) as $item) {
        if (($item['slug'] ?? '') === $slug) {
            return $item;
        }
    }
    return null;
}
