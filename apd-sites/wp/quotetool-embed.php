<?php
/**
 * Show the estimate tool once on a tradie's own listing page.
 *
 * The directory core renders /biz/<id>-<slug>/ itself and offers no content
 * hook, so the tool is attached through the standard WordPress wp_footer
 * action (the same way wp/biz-link.php attaches its link). A small inline
 * script moves the section into the page content; without JavaScript it still
 * renders, simply at the end of the page.
 *
 * The tool shows on a listing only when the listing's WordPress owner has a
 * saved tradie profile (POST /tqt/v1/me), so nothing is added for ordinary
 * directory listings and no form is ever shown twice.
 *
 * Registered only when the module is switched on.
 */

if (!function_exists('apd_tqt_listing_id_from_path')) {
    /**
     * The listing id out of /biz/<id>-<slug>/. Zero when the request is not a
     * listing page.
     */
    function apd_tqt_listing_id_from_path(string $uri): int
    {
        $path = function_exists('apd_site_request_path')
            ? apd_site_request_path($uri)
            : (string) (parse_url($uri, PHP_URL_PATH) ?: '');
        if (preg_match('~^/biz/(\d+)(?:-[a-z0-9-]*)?/?$~i', $path, $m)) {
            return (int) $m[1];
        }
        return 0;
    }
}

if (!function_exists('apd_tqt_listing_tradie')) {
    /**
     * The tradie profile that belongs to a listing's WordPress owner, or null.
     */
    function apd_tqt_listing_tradie(int $listing_id): ?array
    {
        if ($listing_id <= 0 || !function_exists('apd_get')) {
            return null;
        }
        $listing = apd_get($listing_id);
        if (!is_object($listing)) {
            return null;
        }
        $owner_id = (int) ($listing->user_id ?? 0);
        if ($owner_id <= 0) {
            return null;
        }
        return apd_tqt_tradie_by_user($owner_id);
    }
}

if (!function_exists('apd_tqt_listing_tradie_for_request')) {
    /**
     * The tradie for the current request, worked out once.
     */
    function apd_tqt_listing_tradie_for_request(): ?array
    {
        static $done = false;
        static $tradie = null;
        if ($done) {
            return $tradie;
        }
        $done = true;
        $id = apd_tqt_listing_id_from_path((string) ($_SERVER['REQUEST_URI'] ?? ''));
        $tradie = $id > 0 ? apd_tqt_listing_tradie($id) : null;
        return $tradie;
    }
}

if (!function_exists('apd_tqt_enqueue_listing_assets')) {
    /**
     * Load the front bundle on a tradie listing page (so the styles land in
     * the head, before the page is printed). Runs before the core router.
     */
    function apd_tqt_enqueue_listing_assets(): void
    {
        if (!apd_tqt_listing_tradie_for_request()) {
            return;
        }
        if (function_exists('wp_enqueue_script')) {
            wp_enqueue_script('tqt-front');
        }
        if (function_exists('wp_enqueue_style')) {
            wp_enqueue_style('tqt-front');
        }
    }
}

if (!function_exists('apd_tqt_render_listing_embed')) {
    /**
     * The estimate section, once, on a tradie's own listing page.
     */
    function apd_tqt_render_listing_embed(): void
    {
        $tradie = apd_tqt_listing_tradie_for_request();
        if (!$tradie) {
            return;
        }
        $trade = (string) ($tradie['trade'] ?? '');

        echo '<section class="tqt-listing" id="tqt-listing">'
            . '<h2>Get an estimate</h2>'
            . apd_tqt_render_tool(array('trade' => $trade, 'height' => 720))
            . '</section>';

        // Move it into the page content, and never place it twice.
        echo '<script>(function(){var s=document.getElementById("tqt-listing"),'
            . 'm=document.querySelector("main.m")||document.querySelector("main");'
            . 'if(!s||!m||s.parentNode===m)return;m.appendChild(s);})();</script>';
    }
}

if (function_exists('add_action') && function_exists('apd_tqt_enabled') && apd_tqt_enabled()) {
    // Priority 4: after the quote page (3), before the core router (5).
    add_action('template_redirect', 'apd_tqt_enqueue_listing_assets', 4);
    add_action('wp_footer', 'apd_tqt_render_listing_embed');
}
