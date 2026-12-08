<?php
/**
 * Keep affiliate injectors off builder, wizard, preview and generated /site/ pages.
 * Does not edit the Amazon plugin; it drops output buffers and leftover markup.
 */

if (!function_exists('apd_sites_suppress_affiliates')) {
    function apd_sites_suppress_affiliates(): void
    {
        // Affiliate injectors start a buffer when mu-plugins load, usually
        // under later buffers. These routes never render the theme; drop
        // every buffer and exit with our own document.
        if (function_exists('ob_get_level') && function_exists('ob_end_clean')) {
            $guard = 0;
            while (ob_get_level() > 0 && $guard < 30) {
                ob_end_clean();
                $guard++;
            }
        }
        if (function_exists('ob_start')) {
            ob_start('apd_sites_strip_affiliates');
        }
    }
}

if (!function_exists('apd_sites_strip_affiliates')) {
    /**
     * @param mixed $html
     * @return mixed
     */
    function apd_sites_strip_affiliates($html)
    {
        if (!is_string($html) || '' === $html) {
            return $html;
        }
        $html = preg_replace('#<(div|li|aside|section|article)[^>]*(?:class="[^"]*(?:zz-amz|zz-aff-slot)[^"]*"|id="zz-amz[^"]*")[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $html = preg_replace('#<style[^>]*id="zz-amz[^"]*"[^>]*>.*?</style>#is', '', $html) ?? $html;
        $html = preg_replace('#<script[^>]*id="zz-amz[^"]*"[^>]*>.*?</script>#is', '', $html) ?? $html;
        return $html;
    }
}

if (!function_exists('apd_sites_affiliate_hide_css')) {
    function apd_sites_affiliate_hide_css(): string
    {
        return '.zz-amz-help,.zz-amz-help-wrap,.zz-aff-slot,.zz-aff-pane,#zz-amz-help,[class*="zz-amz"],#zz-amz,[data-zz-place],[data-zz-aff-slot]{display:none!important}';
    }
}
