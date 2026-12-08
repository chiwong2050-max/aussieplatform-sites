<?php
/**
 * Brand, domain and plan settings. Pure PHP, no WordPress dependency.
 *
 * Every value can be overridden with a constant so the same plugin can run a
 * second brand (for example atradesites.com). The defaults reproduce the
 * aussieplatform.app output byte for byte, so nothing changes until the owner
 * sets a constant.
 */

if (!function_exists('apd_sites_brand')) {
    /**
     * Short brand name used in email signatures, e.g. "aussieplatform".
     */
    function apd_sites_brand(): string
    {
        return (defined('APD_SITES_BRAND') && '' !== (string) APD_SITES_BRAND)
            ? (string) APD_SITES_BRAND
            : 'aussieplatform';
    }
}

if (!function_exists('apd_sites_domain')) {
    /**
     * Public domain used in the footer and the emails, e.g. "aussieplatform.app".
     */
    function apd_sites_domain(): string
    {
        return (defined('APD_SITES_DOMAIN') && '' !== (string) APD_SITES_DOMAIN)
            ? (string) APD_SITES_DOMAIN
            : 'aussieplatform.app';
    }
}

if (!function_exists('apd_sites_currency')) {
    function apd_sites_currency(): string
    {
        return (defined('APD_SITES_CURRENCY') && '' !== (string) APD_SITES_CURRENCY)
            ? (string) APD_SITES_CURRENCY
            : 'A$';
    }
}

if (!function_exists('apd_sites_price_month')) {
    function apd_sites_price_month(): int
    {
        return defined('APD_SITES_PRICE_MONTH') ? (int) APD_SITES_PRICE_MONTH : 9;
    }
}

if (!function_exists('apd_sites_price_year')) {
    function apd_sites_price_year(): int
    {
        return defined('APD_SITES_PRICE_YEAR') ? (int) APD_SITES_PRICE_YEAR : 49;
    }
}

if (!function_exists('apd_sites_from_email')) {
    /**
     * The From address used by wp_mail(). Empty means "let WordPress decide".
     */
    function apd_sites_from_email(): string
    {
        $from = defined('APD_SITES_FROM_EMAIL') ? trim((string) APD_SITES_FROM_EMAIL) : '';
        return function_exists('apd_site_clean_email') ? apd_site_clean_email($from) : $from;
    }
}

if (!function_exists('apd_sites_footer_text')) {
    /**
     * The "Website by <domain>" line shown on every site footer.
     */
    function apd_sites_footer_text(): string
    {
        return 'Website by ' . apd_sites_domain();
    }
}
