<?php
/**
 * SEO pack for generated /site/ pages. Tags are emitted for admin testing
 * even while APD_SITES_SEO_ON is false; indexing stays off until that
 * switch and APD_SITES_INDEXING are both on and the site is live.
 * Nothing here writes to sitemaps, robots.txt or IndexNow.
 */

if (!function_exists('apd_sites_seo_on')) {
    function apd_sites_seo_on(): bool
    {
        return defined('APD_SITES_SEO_ON') && APD_SITES_SEO_ON;
    }
}

if (!function_exists('apd_sites_public_indexing')) {
    /**
     * May this public page be indexed? All three must be true: the site is
     * live, indexing is on, and the SEO switch is on.
     */
    function apd_sites_public_indexing(string $status): bool
    {
        return 'live' === $status
            && function_exists('apd_sites_indexing_on')
            && apd_sites_indexing_on()
            && apd_sites_seo_on();
    }
}

if (!function_exists('apd_sites_seo_main_service')) {
    function apd_sites_seo_main_service(array $data): string
    {
        if (!empty($data['services']) && is_array($data['services'])) {
            foreach ($data['services'] as $row) {
                $title = is_array($row) ? trim((string) ($row['title'] ?? '')) : trim((string) $row);
                if ('' !== $title) {
                    return $title;
                }
            }
        }
        return '';
    }
}

if (!function_exists('apd_sites_seo_title')) {
    /**
     * Unique title: business + main service + suburb.
     */
    function apd_sites_seo_title(array $data, string $page = ''): string
    {
        $name    = trim((string) ($data['business_name'] ?? $data['name'] ?? ''));
        $service = apd_sites_seo_main_service($data);
        $suburb  = trim((string) ($data['suburb'] ?? ''));
        $parts   = array();
        if ('' !== $name) {
            $parts[] = $name;
        }
        if ('' !== $service && strcasecmp($service, $name) !== 0) {
            $parts[] = $service;
        }
        if ('' !== $suburb && strcasecmp($suburb, $name) !== 0) {
            $parts[] = $suburb;
        }
        $title = implode(' | ', $parts);
        if ('faq' === $page) {
            $faq = function_exists('apd_sites_faq_heading') ? apd_sites_faq_heading() : 'Frequently asked questions';
            $title = '' !== $title ? $faq . ' | ' . $title : $faq;
        }
        return '' !== $title ? $title : 'Website';
    }
}

if (!function_exists('apd_sites_seo_description')) {
    /**
     * Meta description from real owner wording only, trimmed to a sensible length.
     */
    function apd_sites_seo_description(array $data, string $page = ''): string
    {
        $text = trim((string) ($data['hero_sub'] ?? ''));
        if ('' === $text) {
            $text = trim((string) ($data['about'] ?? $data['description'] ?? ''));
        }
        if ('faq' === $page) {
            $name = trim((string) ($data['business_name'] ?? $data['name'] ?? 'this business'));
            $faq  = function_exists('apd_sites_faq_heading') ? apd_sites_faq_heading() : 'Frequently asked questions';
            $text = $faq . ' about ' . $name . '. ' . $text;
        }
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        if (function_exists('mb_strlen') && mb_strlen($text) > 160) {
            $cut = mb_substr($text, 0, 157);
            $sp  = function_exists('mb_strrpos') ? mb_strrpos($cut, ' ') : strrpos($cut, ' ');
            if (is_int($sp) && $sp > 80) {
                $cut = function_exists('mb_substr') ? mb_substr($cut, 0, $sp) : substr($cut, 0, $sp);
            }
            $text = rtrim($cut, ' ,.;:') . '…';
        } elseif (strlen($text) > 160) {
            $cut = substr($text, 0, 157);
            $sp  = strrpos($cut, ' ');
            if (is_int($sp) && $sp > 80) {
                $cut = substr($cut, 0, $sp);
            }
            $text = rtrim($cut, ' ,.;:') . '…';
        }
        return $text;
    }
}

if (!function_exists('apd_sites_seo_og_image')) {
    function apd_sites_seo_og_image(array $data): string
    {
        foreach (array('logo', 'hero_image', 'about_image') as $key) {
            $url = trim((string) ($data[$key] ?? ''));
            if ('' !== $url && preg_match('#^https?://#i', $url)) {
                return $url;
            }
        }
        if (!empty($data['gallery']) && is_array($data['gallery'])) {
            foreach ($data['gallery'] as $g) {
                $url = is_array($g) ? trim((string) ($g['image'] ?? '')) : trim((string) $g);
                if ('' !== $url && preg_match('#^https?://#i', $url)) {
                    return $url;
                }
            }
        }
        return '';
    }
}

if (!function_exists('apd_sites_schema_type')) {
    /**
     * schema.org type from host config or the listing's trade. Never invents
     * a more specific type than the data supports.
     */
    function apd_sites_schema_type(array $data = array(), array $trades = array()): string
    {
        $forced = '';
        if (function_exists('apd_sites_config_get')) {
            $forced = trim((string) apd_sites_config_get('schema_type', ''));
        }
        if ('' !== $forced) {
            return $forced;
        }

        $slug = '';
        if ($trades) {
            $slug = strtolower((string) $trades[0]);
        }

        $map = array(
            'electrician'        => 'Electrician',
            'air-conditioning'   => 'HVACBusiness',
            'solar'              => 'Electrician',
            'plumber'            => 'Plumber',
            'gasfitter'          => 'Plumber',
            'painter'            => 'HousePainter',
            'house-painter'      => 'HousePainter',
            'roofer'             => 'RoofingContractor',
            'roofing'            => 'RoofingContractor',
            'builder'            => 'GeneralContractor',
            'carpenter'          => 'GeneralContractor',
            'handyman'           => 'GeneralContractor',
            'locksmith'          => 'Locksmith',
            'cleaner'            => 'HouseCleaner',
            'carpet-cleaning'    => 'HouseCleaner',
            'window-cleaning'    => 'HouseCleaner',
            'landscaper'         => 'LocalBusiness',
            'gardener'           => 'LocalBusiness',
            'mechanic'           => 'AutoRepair',
            'auto-electrician'   => 'AutoRepair',
            'moving'             => 'MovingCompany',
            'removals'           => 'MovingCompany',
        );

        if ('' !== $slug && isset($map[$slug])) {
            return $map[$slug];
        }

        $family = '';
        if ('' !== $slug && function_exists('apd_site_trade_family')) {
            $family = (string) apd_site_trade_family($slug);
        }
        if ('massage' === $family || (function_exists('apd_sites_config_get') && 'massage' === (string) apd_sites_config_get('default_writer_family', ''))) {
            return 'MassageTherapist';
        }
        if ('beauty' === $family) {
            return 'HealthAndBeautyBusiness';
        }
        if ('care' === $family) {
            return 'HomeHealthCareService';
        }
        if ('childcare' === $family) {
            return 'ChildCare';
        }
        if ('church' === $family || 'faith' === $family) {
            return 'Church';
        }
        if ('restaurant' === $family || 'food' === $family) {
            return 'Restaurant';
        }
        if ('electrical' === $family) {
            return 'Electrician';
        }
        if ('plumbing' === $family) {
            return 'Plumber';
        }
        if ('cleaning' === $family) {
            return 'HouseCleaner';
        }

        $fallback = 'LocalBusiness';
        if (function_exists('apd_sites_config_get')) {
            $fb = trim((string) apd_sites_config_get('schema_fallback', 'LocalBusiness'));
            if ('' !== $fb) {
                $fallback = $fb;
            }
        }
        return $fallback;
    }
}

if (!function_exists('apd_sites_schema_business')) {
    /**
     * LocalBusiness (or a more specific subtype) from real owner fields only.
     * No aggregateRating, review, or invented priceRange.
     */
    function apd_sites_schema_business(array $data, string $page_url, array $trades = array()): array
    {
        $type = apd_sites_schema_type($data, $trades);
        $name = trim((string) ($data['business_name'] ?? $data['name'] ?? ''));
        $node = array(
            '@type' => $type,
            '@id'   => $page_url . '#business',
            'url'   => $page_url,
        );
        if ('' !== $name) {
            $node['name'] = $name;
        }
        $phone = trim((string) ($data['phone'] ?? ''));
        if ('' !== $phone) {
            $node['telephone'] = $phone;
        }
        $email = trim((string) ($data['email'] ?? ''));
        if ('' !== $email) {
            $node['email'] = $email;
        }
        $image = apd_sites_seo_og_image($data);
        if ('' !== $image) {
            $node['image'] = $image;
            if (!empty($data['logo'])) {
                $node['logo'] = (string) $data['logo'];
            }
        }
        $suburb = trim((string) ($data['suburb'] ?? ''));
        $state  = trim((string) ($data['state'] ?? ''));
        if ('' !== $suburb || '' !== $state) {
            $addr = array('@type' => 'PostalAddress', 'addressCountry' => 'AU');
            if ('' !== $suburb) {
                $addr['addressLocality'] = $suburb;
            }
            if ('' !== $state) {
                $addr['addressRegion'] = $state;
            }
            $node['address'] = $addr;
        }
        $area = trim((string) ($data['service_area'] ?? $suburb));
        if ('' !== $area) {
            $node['areaServed'] = $area;
        }
        $services = array();
        if (!empty($data['services']) && is_array($data['services'])) {
            foreach ($data['services'] as $row) {
                $title = is_array($row) ? trim((string) ($row['title'] ?? '')) : trim((string) $row);
                if ('' !== $title) {
                    $services[] = array('@type' => 'Service', 'name' => $title);
                }
            }
        }
        if ($services) {
            $node['hasOfferCatalog'] = array(
                '@type'           => 'OfferCatalog',
                'name'            => 'Services',
                'itemListElement' => $services,
            );
        }
        return $node;
    }
}

if (!function_exists('apd_sites_seo_head_tags')) {
    /**
     * Canonical, Open Graph, hreflang and JSON-LD tags. Robots stays with
     * the document renderer so the noindex switch cannot be missed.
     *
     * @param array $opts slug, lang, page, canonical, data, faq_items, trades, locales, site_name, indexing
     * @return list<string>
     */
    function apd_sites_seo_head_tags(array $opts): array
    {
        $data       = isset($opts['data']) && is_array($opts['data']) ? $opts['data'] : array();
        $page       = (string) ($opts['page'] ?? '');
        $canonical  = trim((string) ($opts['canonical'] ?? ''));
        $title      = apd_sites_seo_title($data, $page);
        $desc       = apd_sites_seo_description($data, $page);
        $image      = apd_sites_seo_og_image($data);
        $site_name  = trim((string) ($opts['site_name'] ?? ''));
        $locale     = (string) ($opts['locale'] ?? 'en-AU');
        $esc        = function_exists('apd_site_escape') ? 'apd_site_escape' : 'htmlspecialchars';
        $tags       = array();

        if ('' !== $canonical) {
            $tags[] = '<link rel="canonical" href="' . $esc($canonical) . '">';
        }
        if ('' !== $desc) {
            $tags[] = '<meta property="og:description" content="' . $esc($desc) . '">';
        }
        $tags[] = '<meta property="og:title" content="' . $esc($title) . '">';
        $tags[] = '<meta property="og:type" content="website">';
        if ('' !== $canonical) {
            $tags[] = '<meta property="og:url" content="' . $esc($canonical) . '">';
        }
        if ('' !== $image) {
            $tags[] = '<meta property="og:image" content="' . $esc($image) . '">';
        }
        if ('' !== $site_name) {
            $tags[] = '<meta property="og:site_name" content="' . $esc($site_name) . '">';
        }
        $tags[] = '<meta property="og:locale" content="' . $esc(str_replace('-', '_', $locale)) . '">';

        $alternates = isset($opts['hreflang']) && is_array($opts['hreflang']) ? $opts['hreflang'] : array();
        foreach ($alternates as $code => $url) {
            $code = (string) $code;
            $url  = (string) $url;
            if ('' === $code || '' === $url) {
                continue;
            }
            $tags[] = '<link rel="alternate" hreflang="' . $esc($code) . '" href="' . $esc($url) . '">';
            if ('x-default' !== $code && 'en' !== $code && 'en-AU' !== $code) {
                $tags[] = '<meta property="og:locale:alternate" content="' . $esc(str_replace('-', '_', $code)) . '">';
            }
        }

        $graph = array();
        $home  = (string) ($opts['home_url'] ?? $canonical);
        if ('' === $home) {
            $home = $canonical;
        }
        $trades = isset($opts['trades']) && is_array($opts['trades']) ? $opts['trades'] : array();
        if ('' !== $home) {
            $graph[] = apd_sites_schema_business($data, $home, $trades);
        }
        $faq_items = isset($opts['faq_items']) && is_array($opts['faq_items']) ? $opts['faq_items'] : array();
        if ($faq_items && function_exists('apd_sites_faq_schema')) {
            $faq_url = (string) ($opts['faq_url'] ?? $canonical);
            $faq     = apd_sites_faq_schema($faq_items, $faq_url);
            if ($faq) {
                $graph[] = $faq;
            }
        }
        if ($graph) {
            $payload = array(
                '@context' => 'https://schema.org',
                '@graph'   => $graph,
            );
            $json = wp_json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if (is_string($json) && '' !== $json) {
                $tags[] = '<script type="application/ld+json">' . $json . '</script>';
            }
        }
        return $tags;
    }
}

if (!function_exists('apd_sites_fill_image_alts')) {
    /**
     * Fill empty alt attributes from real owner data. Leaves existing alts alone.
     */
    function apd_sites_fill_image_alts(string $html, array $data): string
    {
        if ('' === $html || false === stripos($html, '<img')) {
            return $html;
        }
        $name   = trim((string) ($data['business_name'] ?? $data['name'] ?? ''));
        $suburb = trim((string) ($data['suburb'] ?? ''));
        $hero   = $name;
        if ('' !== $name && '' !== $suburb) {
            $hero = $name . ' in ' . $suburb;
        } elseif ('' === $hero) {
            $hero = 'Business photo';
        }
        $logo = '' !== $name ? $name . ' logo' : 'Business logo';

        return (string) preg_replace_callback(
            '/<img\\b([^>]*?)>/i',
            static function ($m) use ($hero, $logo, $name) {
                $attrs = $m[1];
                $existing = null;
                if (preg_match('/\balt\s*=\s*"([^"]*)"/i', $attrs, $am)) {
                    $existing = html_entity_decode((string) $am[1], ENT_QUOTES, 'UTF-8');
                    if ('' !== trim($existing)) {
                        return $m[0];
                    }
                    $attrs = preg_replace('/\s*alt\s*=\s*"[^"]*"/i', '', $attrs) ?? $attrs;
                }
                $alt = $hero;
                if (preg_match('/class="[^"]*apd-logo[^"]*"/i', $attrs)) {
                    $alt = $logo;
                } elseif (preg_match('/class="[^"]*apd-about[^"]*"/i', $attrs)) {
                    $alt = '' !== $name ? $name : $hero;
                }
                return '<img' . $attrs . ' alt="' . (function_exists('apd_site_escape') ? apd_site_escape($alt) : htmlspecialchars($alt, ENT_QUOTES, 'UTF-8')) . '">';
            },
            $html
        );
    }
}

if (!function_exists('apd_sites_lang_switcher_html')) {
    /**
     * Language switcher for a generated site. Pure links, no runtime API.
     *
     * @param array<string,string> $urls code => url (must include en)
     */
    function apd_sites_lang_switcher_html(array $urls, string $current, string $page = '', string $label = 'Language'): string
    {
        if (count($urls) < 2 || !function_exists('apd_sites_i18n_languages')) {
            return '';
        }
        $langs   = apd_sites_i18n_languages();
        $current = $current !== '' ? $current : 'en';
        $esc     = function_exists('apd_site_escape') ? 'apd_site_escape' : 'htmlspecialchars';
        $label   = '' !== $label ? $label : 'Language';
        $html    = '<nav class="apd-langs" aria-label="' . $esc($label) . '"><span class="apd-langs-label">' . $esc($label) . '</span> ';
        $parts   = array();
        foreach ($urls as $code => $url) {
            $code  = (string) $code;
            $label = isset($langs[$code][0]) ? (string) $langs[$code][0] : $code;
            $attr  = 'href="' . $esc($url) . '" hreflang="' . $esc($code) . '" lang="' . $esc($code) . '"';
            if ($code === $current) {
                $parts[] = '<a ' . $attr . ' aria-current="page">' . $esc($label) . '</a>';
            } else {
                $parts[] = '<a ' . $attr . '>' . $esc($label) . '</a>';
            }
        }
        $html .= implode(' <span aria-hidden="true">·</span> ', $parts);
        $html .= '</nav>';
        $html .= '<style>'
            . '.apd-langs{max-width:1100px;margin:0 auto;padding:.85rem 1.25rem 1.4rem;font:13px/1.5 system-ui,sans-serif;color:#4b5563}'
            . '.apd-langs a{color:#1f4b73;text-decoration:none}'
            . '.apd-langs a[aria-current="page"]{font-weight:700;color:#111827;text-decoration:underline}'
            . '.apd-langs-label{font-weight:700;margin-right:.35rem;color:#111827}'
            . '</style>';
        return $html;
    }
}

if (!function_exists('apd_sites_preferred_lang')) {
    /**
     * Visitor language from the catx_lang cookie, then Accept-Language.
     * Returns a catalog code, or "en" when nothing matches.
     */
    function apd_sites_preferred_lang(): string
    {
        if (!function_exists('apd_sites_i18n_normalize') || !function_exists('apd_sites_i18n_languages')) {
            return 'en';
        }
        if (isset($_COOKIE['catx_lang']) && is_string($_COOKIE['catx_lang']) && '' !== $_COOKIE['catx_lang']) {
            $from = apd_sites_i18n_normalize((string) $_COOKIE['catx_lang']);
            if ('en' !== $from) {
                return $from;
            }
        }
        $header = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? (string) $_SERVER['HTTP_ACCEPT_LANGUAGE'] : '';
        if ('' === $header) {
            return 'en';
        }
        $langs = apd_sites_i18n_languages();
        foreach (explode(',', $header) as $part) {
            $code = strtolower(trim(explode(';', $part, 2)[0]));
            $norm = apd_sites_i18n_normalize($code);
            if ('en' !== $norm && isset($langs[$norm])) {
                return $norm;
            }
        }
        return 'en';
    }
}

if (!function_exists('apd_sites_is_crawler')) {
    function apd_sites_is_crawler(): bool
    {
        $ua = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if ('' === $ua) {
            return false;
        }
        return (bool) preg_match('/googlebot|bingbot|slurp|duckduckbot|baiduspider|yandex|applebot|facebookexternalhit|facebot|linkedinbot|twitterbot|whatsapp|telegram|gptbot|chatgpt|claudebot|anthropic|perplexity|bytespider|ccbot|amazonbot|ia_archiver/i', $ua);
    }
}
