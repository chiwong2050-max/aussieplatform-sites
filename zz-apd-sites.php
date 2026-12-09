<?php
/**
 * Plugin Name: APD Sites
 * Description: Adds tradie mini-websites to the aussieplatform.app directory. Reuses the helpers from zz-apd-core.php and must load after it.
 * Version: 1.0.0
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
 *                           With billing on, a site with no paid flag drops to
 *                           the free basic page after its trial ends.
 * APD_SITES_INDEXING=false  marks every /site/ page noindex,follow and keeps it
 *                           out of sitemaps. robots.txt is never touched.
 * APD_SITES_EMAILS=false    sends nothing and logs nothing. When true the trial
 *                           emails are sent by the daily apd_sites_daily job
 *                           (and the CLI). No card details are ever involved.
 */
if (!defined('APD_SITES_ON')) {
    define('APD_SITES_ON', false);
}
if (!defined('APD_SITES_BILLING')) {
    define('APD_SITES_BILLING', false);
}
if (!defined('APD_SITES_INDEXING')) {
    define('APD_SITES_INDEXING', false);
}
if (!defined('APD_SITES_EMAILS')) {
    define('APD_SITES_EMAILS', false);
}

/*
 * Brand and plan settings. The defaults reproduce the aussieplatform.app
 * output exactly; a second brand (for example atradesites.com) only needs to
 * define these before the plugin loads. Payment is connected later by the
 * owner - there is no payment code here.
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
 * This loader must run after zz-apd-core.php. MU-plugins load in alphabetical
 * order, so zz-apd-core.php runs first. If the core helpers are missing we bail
 * out quietly and load nothing.
 */
if (!function_exists('apd_get')) {
    return;
}

$apd_sites_dir = __DIR__ . '/apd-sites';
if (!defined('APD_SITES_DIR')) {
    define('APD_SITES_DIR', $apd_sites_dir);
}

/*
 * Tiny timing check. Every filesystem check the plugin makes is counted here so
 * that, with WP_DEBUG on, the log shows how many file checks a request made and
 * the number can be seen dropping once the template scan is cached.
 */
if (!function_exists('apd_sites_fs_tick')) {
    function apd_sites_fs_tick(int $n = 1): void
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $GLOBALS['apd_sites_file_checks'] = (int) ($GLOBALS['apd_sites_file_checks'] ?? 0) + $n;
        }
    }
}

if (!function_exists('apd_sites_fs_log')) {
    function apd_sites_fs_log(): void
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $count = (int) ($GLOBALS['apd_sites_file_checks'] ?? 0);
            if (function_exists('error_log')) {
                error_log('apd-sites: ' . $count . ' file check(s) this request');
            }
        }
    }
}

/*
 * Glue that must exist on every request: routing helpers, the database table,
 * the router/admin/biz-link hook registrations. None of these touch the
 * templates folder on their own.
 */
$apd_sites_core_includes = array(
    '/src/trade-families.php',
    '/src/sanitise.php',
    '/src/routing.php',
    '/src/sitemap.php',
    '/src/indexnow.php',
    '/wp/table.php',
    '/wp/routes.php',
    '/wp/emails.php',
    '/wp/admin.php',
    '/wp/biz-link.php',
    '/wp/sitemap.php',
    '/wp/indexnow.php',
);

foreach ($apd_sites_core_includes as $apd_sites_include) {
    apd_sites_fs_tick();
    $apd_sites_path = $apd_sites_dir . $apd_sites_include;
    if (is_file($apd_sites_path)) {
        require_once $apd_sites_path;
    }
}
unset($apd_sites_include, $apd_sites_path);

/*
 * Template and builder code. It is only pulled in when a request actually needs
 * it: /site/<slug>/, /my-site/..., the admin "Tradie sites" screen and the
 * importer. Normal pages (home, find, area, listing, claim, list) never load it
 * and never scan the templates folder.
 */
if (!function_exists('apd_sites_require_templates')) {
    function apd_sites_require_templates(): void
    {
        static $loaded = false;
        if ($loaded) {
            return;
        }
        $loaded = true;

        $dir      = defined('APD_SITES_DIR') ? APD_SITES_DIR : dirname(__FILE__) . '/apd-sites';
        $includes = array(
            '/src/brand.php',
            '/src/emails.php',
            '/src/render.php',
            '/src/validate.php',
            '/src/writer.php',
            '/src/trial.php',
            '/src/clicksites.php',
            '/src/importer.php',
            '/wp/uploads.php',
        );
        foreach ($includes as $include) {
            apd_sites_fs_tick();
            $path = $dir . $include;
            if (is_file($path)) {
                require_once $path;
            }
        }
    }
}

if (function_exists('add_action')) {
    add_action('init', 'apd_sites_maybe_install');
    add_action('admin_init', 'apd_sites_maybe_install');
    add_action('shutdown', 'apd_sites_fs_log');
}
