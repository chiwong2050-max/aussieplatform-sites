<?php
/**
 * WordPress handlers and sitemap hook for /website-designs/ landing pages.
 *
 * The sitemap provider only registers when APD_DESIGNS_PUBLIC_INDEX is on,
 * so nothing is added to sitemaps during the freeze.
 */

if (!function_exists('apd_designs_send_robots_header')) {
    function apd_designs_send_robots_header(string $robots): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Robots-Tag: ' . $robots);
        // While pages are noindex, do not let a cache hold an old copy.
        if (false !== strpos($robots, 'noindex')) {
            header('Cache-Control: private, no-store, no-cache, must-revalidate');
        }
    }
}

if (!function_exists('apd_designs_handle_hub')) {
    function apd_designs_handle_hub(array $route): void
    {
        $lang = isset($route['lang']) ? strtolower(trim((string) $route['lang'])) : '';
        if ('' !== $lang && 'en' !== $lang && !apd_designs_lang_allowed($lang)) {
            apd_sites_send_404();
            return;
        }
        $copy       = apd_designs_hub_copy($lang);
        $catalog    = apd_designs_catalog();
        $canonical  = apd_designs_url('', $lang, '');
        $hreflang   = apd_designs_hreflang_map('');
        $robots     = apd_designs_robots(false);
        apd_designs_send_robots_header($robots);
        $body = apd_designs_hub_body($catalog, $copy);
        echo apd_designs_document($body, $copy, $canonical, $hreflang, false, '', '');
    }
}

if (!function_exists('apd_designs_handle_item')) {
    function apd_designs_handle_item(array $route): void
    {
        $slug = apd_designs_slug((string) ($route['slug'] ?? ''));
        $lang = isset($route['lang']) ? strtolower(trim((string) $route['lang'])) : '';
        if ('' === $slug) {
            apd_sites_send_404();
            return;
        }
        if ('' !== $lang && 'en' !== $lang && !apd_designs_lang_allowed($lang)) {
            apd_sites_send_404();
            return;
        }
        $catalog = apd_designs_catalog();
        if (!isset($catalog[$slug]) || !is_array($catalog[$slug])) {
            apd_sites_send_404();
            return;
        }
        $meta       = $catalog[$slug];
        $copy       = apd_designs_item_copy($meta, $lang);
        $canonical  = apd_designs_url($slug, $lang, '');
        $hreflang   = apd_designs_hreflang_map($slug);
        $image      = apd_designs_thumb_url($meta);
        $alt        = apd_designs_image_alt($meta, $copy);
        $robots     = apd_designs_robots(false);
        apd_designs_send_robots_header($robots);
        $body = apd_designs_item_body($meta, $copy);
        echo apd_designs_document($body, $copy, $canonical, $hreflang, false, $image, $alt);
    }
}

if (!function_exists('apd_designs_handle_preview')) {
    /**
     * Public sample iframe. Always noindex. Clearly labelled as a sample,
     * with no real-looking contact details and no testimonials.
     */
    function apd_designs_handle_preview(array $route): void
    {
        $slug = apd_designs_slug((string) ($route['slug'] ?? ''));
        $catalog = apd_designs_catalog();
        if ('' === $slug || !isset($catalog[$slug]) || !is_array($catalog[$slug])) {
            apd_sites_send_404();
            return;
        }
        $meta = $catalog[$slug];
        $root = function_exists('apd_site_templates_root') ? apd_site_templates_root() : '';
        if (!function_exists('apd_site_render_document') || '' === $root) {
            apd_sites_send_404();
            return;
        }
        $data = apd_designs_sample_data($meta);
        apd_designs_send_robots_header('noindex,follow');
        $banner = '<div class="apd-sample-bar">Sample design — not a real business</div>';
        echo apd_site_render_document($root, $slug, $data, array(
            'indexing'   => false,
            'header_html'=> $banner,
            'credit'     => '',
        ));
    }
}

if (!function_exists('apd_designs_handle_route')) {
    function apd_designs_handle_route(array $route): void
    {
        $name = isset($route['route']) ? (string) $route['route'] : '';
        if ('designs_hub' === $name) {
            apd_designs_handle_hub($route);
            return;
        }
        if ('designs_item' === $name) {
            apd_designs_handle_item($route);
            return;
        }
        if ('designs_preview' === $name) {
            apd_designs_handle_preview($route);
            return;
        }
        apd_sites_send_404();
    }
}

if (!function_exists('apd_designs_register_sitemap_provider')) {
    /**
     * Register the designs sitemap only when the indexing switch is on.
     * The class is declared here because WP_Sitemaps_Provider is not
     * available when mu-plugins first load.
     */
    function apd_designs_register_sitemap_provider(): void
    {
        if (!function_exists('apd_designs_public_index') || !apd_designs_public_index()) {
            return;
        }
        if (!function_exists('wp_register_sitemap_provider') || !class_exists('WP_Sitemaps_Provider')) {
            return;
        }
        if (!class_exists('APD_Designs_Sitemaps_Provider')) {
            class APD_Designs_Sitemaps_Provider extends WP_Sitemaps_Provider
            {
                public function __construct()
                {
                    $this->name        = 'apd-designs';
                    $this->object_type = 'apd-designs';
                }

                public function get_url_list($page_num, $object_subtype = ''): array
                {
                    if (!function_exists('apd_designs_sitemap_paths') || !apd_designs_public_index()) {
                        return array();
                    }
                    $entries = array();
                    foreach (apd_designs_sitemap_paths() as $path) {
                        $entries[] = array('loc' => home_url($path));
                    }
                    return $entries;
                }

                public function get_max_num_pages($object_subtype = ''): int
                {
                    if (!function_exists('apd_designs_public_index') || !apd_designs_public_index()) {
                        return 0;
                    }
                    return 1;
                }
            }
        }
        wp_register_sitemap_provider('apd-designs', new APD_Designs_Sitemaps_Provider());
    }
}

if (function_exists('add_action')) {
    add_action('init', 'apd_designs_register_sitemap_provider', 20);
}
