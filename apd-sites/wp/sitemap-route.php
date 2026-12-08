<?php
/**
 * APD sitemap route fix (WordPress 7.2).
 *
 * WordPress 7.2 splits a hyphenated sitemap provider name in its rewrite rule
 * (^wp-sitemap-([a-z]+?)-([a-z\d_-]+?)-(\d+?)\.xml$), so /wp-sitemap-apd-pricing-1.xml
 * arrives as sitemap=apd, sitemap-subtype=pricing and answers 404.
 * This maps /wp-sitemap-apd-designs-N.xml and /wp-sitemap-apd-pricing-N.xml (and the
 * Polylang /es/, /zh/, /ru/ copies where a site lists them) back onto the providers.
 *
 * Same logic as mu-plugins/zz-apd-sitemap-route.php (localusa.app fix, 9 Dec 2026).
 * If that file is also present, this file does nothing, so the hooks never run twice.
 * Safe on WordPress 7.1 sites: it only rewrites these two sitemap URLs.
 * Does not touch AdSense, robots or noindex settings.
 */
if (!defined('ABSPATH')) exit;
if (defined('AW_APD_SITEMAP_ROUTE_LOADED')) return;
define('AW_APD_SITEMAP_ROUTE_LOADED', true);

if (!function_exists('aw_apd_sitemap_route_match')) {
    function aw_apd_sitemap_route_match(): ?array {
        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        if (!preg_match('#^/(?:(es|zh|ru)/)?wp-sitemap-apd-(designs|pricing)-(\d+)\.xml$#', $path, $m)) {
            return null;
        }
        return array(
            'provider' => 'apd-' . $m[2],
            'paged'    => (int) $m[3],
        );
    }
}

add_action('init', function () {
    $hit = aw_apd_sitemap_route_match();
    if (!$hit) {
        return;
    }
    $_GET['sitemap'] = $hit['provider'];
    $_GET['paged'] = $hit['paged'];
    unset($_GET['sitemap-subtype']);
}, 1);

add_filter('request', function ($qv) {
    $hit = aw_apd_sitemap_route_match();
    if (!$hit || !is_array($qv)) {
        return $qv;
    }
    $qv['sitemap'] = $hit['provider'];
    $qv['paged'] = $hit['paged'];
    unset($qv['sitemap-subtype']);
    return $qv;
}, 99);
