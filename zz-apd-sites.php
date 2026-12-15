<?php
/**
 * Plugin Name: APD Sites
 * Description: Shared mini-website builder. Uses zz-apd-core.php when present, or a per-site adapter from apd-sites-config.php.
 * Version: 1.1.0
 * Requires at least: 6.0
 * Requires PHP: 8.3
 * License: GPL-2.0-or-later
 */

/*
 * Switches. All off by default.
 *
 * APD_SITES_ON=false        hides every entry point and returns 404 for the routes.
 *                           Admins can still use the routes for testing.
 * APD_SITES_BILLING=false   shows no price, no payment step and no payment keys.
 * APD_SITES_INDEXING=false  marks every /site/ page noindex,follow and keeps it
 *                           out of sitemaps. robots.txt is never touched.
 * APD_SITES_SEO_ON=false    holds back indexing of SEO tags, hreflang and
 *                           FAQ/language URLs. Tags are still rendered for
 *                           admin testing. Do not turn this on before 2 Dec.
 * APD_DESIGNS_PUBLIC_INDEX=false  keeps /website-designs/ pages noindex and
 *                           out of sitemaps. Flip on 2 Dec with the go-live
 *                           script; do not turn this on before then.
 * APD_SITES_CUSTOM_DOMAIN=false  keeps automatic domain hook-up off. Plans
 *                           pages still describe "Connect your own domain"
 *                           as a request we set up by hand. Do not turn
 *                           this on before the hook-up process is ready.
 * APD_QUOTETOOL_ON=false    keeps the tradie quote tool (shortcode, block,
 *                           REST routes, tables, settings) completely off.
 *                           Nothing is registered and no table is created
 *                           until the owner turns it on.
 */
if (!defined('APD_SITES_ON')) {
    define('APD_SITES_ON', true);
}
if (!defined('APD_SITES_BILLING')) {
    define('APD_SITES_BILLING', false);
}
if (!defined('APD_SITES_INDEXING')) {
    define('APD_SITES_INDEXING', true);
}
if (!defined('APD_SITES_SEO_ON')) {
    define('APD_SITES_SEO_ON', true);
}
if (!defined('APD_DESIGNS_PUBLIC_INDEX')) {
    define('APD_DESIGNS_PUBLIC_INDEX', true);
}
if (!defined('APD_SITES_CUSTOM_DOMAIN')) {
    define('APD_SITES_CUSTOM_DOMAIN', false);
}
if (!defined('APD_SITES_EMAILS')) {
    define('APD_SITES_EMAILS', false);
}
if (!defined('APD_QUOTETOOL_ON')) {
    define('APD_QUOTETOOL_ON', false);
}

/*
 * Brand and plan settings (from aussieplatform-sites dcc431a). The defaults
 * reproduce the aussieplatform.app output; a second brand only needs to
 * define these before the plugin loads.
 */
if (!defined('APD_SITES_BRAND')) {
    define('APD_SITES_BRAND', 'aussieplatform');
}
if (!defined('APD_SITES_DOMAIN')) {
    define('APD_SITES_DOMAIN', 'aussieplatform.app');
}
if (!defined('APD_SITES_CURRENCY')) {
    define('APD_SITES_CURRENCY', 'A$');
}
if (!defined('APD_SITES_PRICE_MONTH')) {
    define('APD_SITES_PRICE_MONTH', 9);
}
if (!defined('APD_SITES_PRICE_YEAR')) {
    define('APD_SITES_PRICE_YEAR', 49);
}
if (!defined('APD_SITES_FROM_EMAIL')) {
    define('APD_SITES_FROM_EMAIL', '');
}

/*
 * WordPress 7.2 sitemap route fix for the apd-designs / apd-pricing sitemaps.
 * Loaded before the apd_get() check below so it works on every site with this plugin.
 */
if (is_file(__DIR__ . '/apd-sites/wp/sitemap-route.php')) {
    require_once __DIR__ . '/apd-sites/wp/sitemap-route.php';
}

/*
 * Optional per-site config (mu-plugins/apd-sites-config.php) plus adapters so
 * the same engine can run on a host that does not load zz-apd-core.php.
 * On aussieplatform.app the core helpers already exist and the adapters stay
 * idle. If no listing getter is available after that, we bail out quietly.
 */
$apd_sites_dir = __DIR__ . '/apd-sites';
if (is_file($apd_sites_dir . '/src/host-config.php')) {
    require_once $apd_sites_dir . '/src/host-config.php';
}
if (is_file($apd_sites_dir . '/src/compat.php')) {
    require_once $apd_sites_dir . '/src/compat.php';
}

if (!function_exists('apd_get')) {
    return;
}

$apd_sites_includes = array(
    '/src/trade-families.php',
    '/src/sanitise.php',
    '/src/i18n.php',
    '/src/validate.php',
    '/src/writer.php',
    '/src/affiliates.php',
    '/src/faq.php',
    '/src/seo.php',
    '/src/translate.php',
    '/src/render.php',
    '/src/thumbs.php',
    '/src/wizard-guide.php',
    '/src/routing.php',
    '/src/designs.php',
    '/src/pricing.php',
    '/src/featured.php',
    '/src/domain.php',
    '/src/brand.php',
    '/src/emails.php',
    '/src/trial.php',
    '/src/clicksites.php',
    '/src/importer.php',
    '/src/sitemap.php',
    '/src/indexnow.php',
    '/src/privacy.php',
    '/src/quotetool-pricing.php',
    '/src/quotetool-validate.php',
    '/wp/table.php',
    '/wp/uploads.php',
    '/wp/assets.php',
    '/wp/routes.php',
    '/wp/emails.php',
    '/wp/designs-pages.php',
    '/wp/pricing-page.php',
    '/wp/featured-dir.php',
    '/wp/admin.php',
    '/wp/biz-link.php',
    '/wp/sitemap.php',
    '/wp/indexnow.php',
    '/wp/privacy.php',
    '/wp/quotetool.php',
    '/wp/quotetool-rest.php',
    '/wp/quotetool-pages.php',
    '/wp/quotetool-embed.php',
);

foreach ($apd_sites_includes as $apd_sites_include) {
    $apd_sites_path = $apd_sites_dir . $apd_sites_include;
    if (is_file($apd_sites_path)) {
        require_once $apd_sites_path;
    }
}
unset($apd_sites_include, $apd_sites_path);

if (function_exists('add_action')) {
    add_action('init', 'apd_sites_maybe_install');
    add_action('admin_init', 'apd_sites_maybe_install');
}
