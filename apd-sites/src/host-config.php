<?php
/**
 * Per-site configuration for the shared website-builder engine.
 *
 * Defaults match aussieplatform.app. A drop-in mu-plugins/apd-sites-config.php
 * that returns an array overrides these values. A WordPress filter
 * `apd_sites_host_config` can adjust them further.
 */

if (!function_exists('apd_sites_config_defaults')) {
    function apd_sites_config_defaults(): array
    {
        return array(
            'brand'                    => 'aussieplatform',
            'brand_title'              => 'Aussie Platform',
            'color'                    => '#0f766e',
            'credit'                   => 'Website by aussieplatform.app',
            'login_path'               => '/login/',
            'listing_driver'           => 'apd', // 'apd' or 'wp_post'
            'post_type'                => '',
            'service_taxonomy'         => '',
            'templates_root'           => '',
            'template_pool'            => null, // null = every template in the root
            'filter_by_listing_trades' => true,
            'default_writer_family'    => 'build',
            'trade_fallback_label'     => 'tradie',
            'review_reason'            => 'A tradie mini-website was submitted for review.',
            'meta_map'                 => array(),
            'schema_type'              => '',
            'schema_fallback'          => 'LocalBusiness',
            'locale_en'                => 'en-AU',
            'currency'                 => 'A$',
            'suburb_label'             => 'Suburb',
            'content_langs'            => null, // null = all 15 builder languages
            'spelling'                 => 'en-AU', // 'en-US' for US wording
        );
    }
}

if (!function_exists('apd_sites_config')) {
    /**
     * Merged host config. Cached for the request.
     *
     * @return array
     */
    function apd_sites_config(): array
    {
        static $cfg = null;
        if (is_array($cfg)) {
            return $cfg;
        }
        $cfg = apd_sites_config_defaults();

        $dropin = dirname(__DIR__, 2) . '/apd-sites-config.php';
        if (is_file($dropin)) {
            $over = include $dropin;
            if (is_array($over)) {
                $cfg = array_merge($cfg, $over);
            }
        }

        if (function_exists('apply_filters')) {
            $filtered = apply_filters('apd_sites_host_config', $cfg);
            if (is_array($filtered)) {
                $cfg = array_merge($cfg, $filtered);
            }
        }

        return $cfg;
    }
}

if (!function_exists('apd_sites_config_get')) {
    /**
     * @param mixed $default
     * @return mixed
     */
    function apd_sites_config_get(string $key, $default = '')
    {
        $cfg = apd_sites_config();
        return array_key_exists($key, $cfg) ? $cfg[$key] : $default;
    }
}
