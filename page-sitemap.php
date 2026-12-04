<?php
/**
 * Template Name: HTML Sitemap
 *
 * Pages grouped by purpose, products grouped like the Products menu (family > category > product),
 * then news and customer cases. Empty categories are left out.
 */
get_header();
// The sitemap lists every page, product, article and case, about 1 s to build; it changes only with content, which
// retires the products cache, so the built markup is kept with it.
echo boblift_cached_html('page-sitemap', [], static function (): void { // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
    get_template_part('template-parts/sitemap-body');
});
?>
<?php boblift_timing('sm:footer'); ?>
<?php get_footer(); ?>
