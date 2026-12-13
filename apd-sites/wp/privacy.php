<?php
/**
 * The shared privacy policy page, including the advertising and cookie parts.
 *
 * Route: /privacy/. Served from this plugin so every site that loads it shows
 * the same, complete policy. The directory core (zz-apd-core.php) also has a
 * /privacy/ page; this handler runs first (template_redirect priority 2, before
 * the core's priority 5) and takes over. The text itself lives in
 * src/privacy.php as plain data so it can be unit tested.
 *
 * Keep every true existing statement (accounts, hashed passwords, Google
 * sign-in, listings, reports, analytics and the Australian Privacy Principles)
 * and add the advertising, cookie, EEA/UK/Switzerland and contact sections.
 * Nothing here touches ad code, ad slots, ads.txt, analytics or cookies.
 */

if (!function_exists('apd_sites_privacy_body')) {
    /**
     * Build the policy body: heading, last-updated line, intro and the
     * sections from src/privacy.php. Headings are escaped; section bodies
     * only ever hold our own fixed links plus the escaped support address.
     */
    function apd_sites_privacy_body(): string
    {
        $email   = function_exists('apd_site_privacy_support_email')
            ? apd_site_privacy_support_email()
            : 'support@aussieplatform.app';
        $contact = function_exists('home_url') ? home_url('/contact/') : '/contact/';
        $date    = function_exists('apd_site_privacy_last_updated')
            ? apd_site_privacy_last_updated()
            : '';

        $sections = function_exists('apd_site_privacy_sections')
            ? apd_site_privacy_sections($email, $contact)
            : array();

        $html = '<h1>Privacy policy</h1>';
        if ('' !== $date) {
            $html .= '<p class="mut">Last updated ' . htmlspecialchars($date, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '.</p>';
        }
        if (function_exists('apd_site_privacy_intro')) {
            $html .= '<p>' . htmlspecialchars(apd_site_privacy_intro(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
        }
        foreach ($sections as $section) {
            $heading = isset($section['heading']) ? (string) $section['heading'] : '';
            $body    = isset($section['html']) ? (string) $section['html'] : '';
            if ('' !== $heading) {
                $html .= '<h2>' . htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h2>';
            }
            $html .= $body;
        }

        return $html;
    }
}

if (!function_exists('apd_sites_privacy_is_request')) {
    /**
     * True for /privacy and /privacy/ (no other path).
     */
    function apd_sites_privacy_is_request(string $uri): bool
    {
        $path = function_exists('apd_site_request_path')
            ? apd_site_request_path($uri)
            : (string) (parse_url($uri, PHP_URL_PATH) ?: '');
        return '/privacy/' === rtrim('/' . ltrim($path, '/'), '/') . '/';
    }
}

if (!function_exists('apd_sites_privacy_handle')) {
    /**
     * Serve /privacy/ through the directory's apd_layout() so the page is
     * server-rendered (readable without JavaScript) and indexable.
     */
    function apd_sites_privacy_handle(): void
    {
        if (!apd_sites_privacy_is_request((string) ($_SERVER['REQUEST_URI'] ?? ''))) {
            return;
        }
        if (!function_exists('apd_layout')) {
            return;
        }
        $desc = 'How we handle personal information, cookies and advertising.';
        apd_layout('Privacy policy', apd_sites_privacy_body(), '/', $desc, true);
    }
}

if (function_exists('add_action')) {
    // Priority 2: after the plugin router (1), before the core router (5).
    add_action('template_redirect', 'apd_sites_privacy_handle', 2);
}
