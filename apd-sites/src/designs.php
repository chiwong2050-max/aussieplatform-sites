<?php
/**
 * Public landing pages for website-builder designs.
 *
 * Routes:
 *   /website-designs/                      hub
 *   /website-designs/<lang>/               hub in a language version
 *   /website-designs/<template-slug>/      one design
 *   /website-designs/<template-slug>/<lang>/
 *   /website-designs/<template-slug>/preview/   sample iframe (always noindex)
 *
 * These pages are visible so they can be checked, but they stay noindex and
 * out of sitemaps until APD_DESIGNS_PUBLIC_INDEX is turned on (planned 2 Dec).
 * They are not gated by APD_SITES_ON. Demo /site/ pages are never linked here.
 * No prices are advertised while billing is off.
 */

if (!function_exists('apd_designs_public_index')) {
    function apd_designs_public_index(): bool
    {
        return defined('APD_DESIGNS_PUBLIC_INDEX') && APD_DESIGNS_PUBLIC_INDEX;
    }
}

if (!function_exists('apd_designs_home_url')) {
    function apd_designs_home_url(string $path = '/'): string
    {
        $parts = explode('?', $path, 2);
        $path  = '/' . ltrim($parts[0], '/');
        if ('/' !== $path && substr($path, -1) !== '/') {
            $path .= '/';
        }
        if (isset($parts[1]) && '' !== $parts[1]) {
            $path .= '?' . $parts[1];
        }
        if (function_exists('home_url')) {
            return home_url($path);
        }
        return 'https://example.test' . $path;
    }
}

if (!function_exists('apd_designs_url')) {
    /**
     * Public URL for the hub, a design page, or a preview.
     */
    function apd_designs_url(string $slug = '', string $lang = '', string $page = ''): string
    {
        $path = '/website-designs/';
        $slug = apd_designs_slug($slug);
        $lang = strtolower(trim($lang));
        if (function_exists('apd_sites_i18n_normalize')) {
            $norm = apd_sites_i18n_normalize($lang);
            $lang = ('' !== $lang && 'en' !== $norm) ? $norm : '';
        } elseif ('en' === $lang) {
            $lang = '';
        }
        if ('' !== $slug) {
            $path .= $slug . '/';
        }
        if ('preview' === $page) {
            $path .= 'preview/';
            return apd_designs_home_url($path);
        }
        if ('' !== $lang) {
            $path .= $lang . '/';
        }
        return apd_designs_home_url($path);
    }
}

if (!function_exists('apd_designs_slug')) {
    function apd_designs_slug(string $id): string
    {
        $id = strtolower(trim($id));
        $id = preg_replace('/[^a-z0-9-]/', '', $id) ?? '';
        return $id;
    }
}

if (!function_exists('apd_designs_langs')) {
    /**
     * Language codes offered on design landing pages, including English.
     *
     * @return list<string>
     */
    function apd_designs_langs(): array
    {
        $out = array('en');
        if (function_exists('apd_sites_content_langs')) {
            foreach (apd_sites_content_langs() as $code) {
                $code = strtolower(trim((string) $code));
                if ('' !== $code && 'en' !== $code && !in_array($code, $out, true)) {
                    $out[] = $code;
                }
            }
            return $out;
        }
        return array('en', 'zh', 'vi', 'ar', 'es', 'hi', 'it', 'el', 'ko', 'ja', 'fil', 'pa', 'ne', 'th', 'id', 'fr');
    }
}

if (!function_exists('apd_designs_lang_allowed')) {
    function apd_designs_lang_allowed(string $lang): bool
    {
        $lang = strtolower(trim($lang));
        if ('' === $lang || 'en' === $lang) {
            return true;
        }
        return in_array($lang, apd_designs_langs(), true);
    }
}

if (!function_exists('apd_designs_hreflang_map')) {
    /**
     * @return array<string,string>
     */
    function apd_designs_hreflang_map(string $slug): array
    {
        $en = apd_designs_url($slug, '', '');
        $locale = 'en-AU';
        if (function_exists('apd_sites_config_get')) {
            $override = trim((string) apd_sites_config_get('locale_en', ''));
            if ('' !== $override) {
                $locale = $override;
            }
        }
        $map = array(
            $locale     => $en,
            'x-default' => $en,
        );
        $langs = function_exists('apd_sites_i18n_languages') ? apd_sites_i18n_languages() : array();
        foreach (apd_designs_langs() as $code) {
            if ('en' === $code) {
                continue;
            }
            $loc = isset($langs[$code][1]) ? (string) $langs[$code][1] : $code;
            $map[$loc] = apd_designs_url($slug, $code, '');
        }
        return $map;
    }
}

if (!function_exists('apd_designs_switcher_urls')) {
    /**
     * @return array<string,string>
     */
    function apd_designs_switcher_urls(string $slug): array
    {
        $urls = array();
        foreach (apd_designs_langs() as $code) {
            $urls[$code] = apd_designs_url($slug, 'en' === $code ? '' : $code, '');
        }
        return $urls;
    }
}

if (!function_exists('apd_designs_profile')) {
    /**
     * Per-app wording and CTAs. Paths were checked on the origin (200/301).
     *
     * @return array<string,mixed>
     */
    function apd_designs_profile(): array
    {
        $brand = 'aussieplatform';
        $title = 'Aussie Platform';
        $fallback = 'tradie';
        $region = 'Australia';
        $spelling = 'en-AU';
        $locale = 'en-AU';
        if (function_exists('apd_sites_config_get')) {
            $brand    = (string) apd_sites_config_get('brand', $brand);
            $title    = (string) apd_sites_config_get('brand_title', $title);
            $fallback = (string) apd_sites_config_get('trade_fallback_label', $fallback);
            $spelling = (string) apd_sites_config_get('spelling', $spelling);
            $locale   = (string) apd_sites_config_get('locale_en', $locale);
        }
        if ('en-US' === $spelling || 'en-US' === $locale) {
            $region = 'the United States';
        }

        $defaults = array(
            'brand'             => $brand,
            'brand_title'       => $title,
            'type'              => $fallback !== '' ? $fallback : 'local business',
            'type_plural'       => '',
            'directory_path'    => '/',
            'directory_label'   => '',
            'list_path'         => '/',
            'list_label'        => '',
            'region'            => $region,
            'spelling'          => $spelling,
            'locale'            => $locale !== '' ? $locale : ('en-US' === $spelling ? 'en-US' : 'en-AU'),
            'color'             => function_exists('apd_sites_config_get') ? (string) apd_sites_config_get('color', '#0f766e') : '#0f766e',
        );

        $known = array(
            'aussieplatform'        => array('type' => 'trade business', 'type_plural' => 'trade businesses', 'directory_path' => '/', 'list_path' => '/login/'),
            'aussieplatform.app'    => array('type' => 'trade business', 'type_plural' => 'trade businesses', 'directory_path' => '/', 'list_path' => '/login/'),
            'massagetherapy.place'  => array('type' => 'massage therapist', 'type_plural' => 'massage therapists', 'directory_path' => '/find/', 'list_path' => '/list-your-service/'),
            'findacarer.app'        => array('type' => 'care service', 'type_plural' => 'care services', 'directory_path' => '/search/', 'list_path' => '/list-your-service/'),
            'beautytherapy.app'     => array('type' => 'beauty therapist', 'type_plural' => 'beauty therapists', 'directory_path' => '/', 'list_path' => '/list-your-service/'),
            'openchildcare.org'     => array('type' => 'childcare service', 'type_plural' => 'childcare services', 'directory_path' => '/', 'list_path' => '/'),
            'ourfaith.app'          => array('type' => 'church or place of worship', 'type_plural' => 'churches and places of worship', 'directory_path' => '/churches/', 'list_path' => '/'),
            'eatzap.app'            => array('type' => 'restaurant', 'type_plural' => 'restaurants', 'directory_path' => '/', 'list_path' => '/'),
            'localaus.xyz'          => array('type' => 'local business', 'type_plural' => 'local businesses', 'directory_path' => '/search/', 'list_path' => '/add-listing/'),
            'localusa.app'          => array('type' => 'local business', 'type_plural' => 'local businesses', 'directory_path' => '/', 'list_path' => '/add-listing/', 'region' => 'the United States'),
            'web-sites.cn'          => array('type' => 'local business', 'type_plural' => 'local businesses', 'directory_path' => '/', 'list_path' => '/'),
        );

        $over = isset($known[$brand]) ? $known[$brand] : array();
        $p    = array_merge($defaults, $over);
        if ('' === (string) $p['type_plural']) {
            $p['type_plural'] = (string) $p['type'] . 's';
        }
        if ('' === (string) $p['directory_label']) {
            $p['directory_label'] = 'Find ' . apd_designs_a_type((string) $p['type']) . ' near me';
        }
        if ('' === (string) $p['list_label']) {
            $p['list_label'] = apd_designs_list_phrase((string) $p['type']);
        }
        return $p;
    }
}

if (!function_exists('apd_designs_type_for_meta')) {
    /**
     * Business type for one template: a specific trade label, or the app default.
     */
    function apd_designs_type_for_meta(array $meta, array $profile): string
    {
        $trades = (isset($meta['trades']) && is_array($meta['trades'])) ? $meta['trades'] : array();
        foreach ($trades as $trade) {
            $trade = strtolower(trim((string) $trade));
            if ('' === $trade || '*' === $trade) {
                continue;
            }
            if (function_exists('apd_site_writer_trade_label')) {
                $label = apd_site_writer_trade_label($trade);
                if ('' !== $label) {
                    return $label;
                }
            }
            return str_replace(array('-', '_'), ' ', $trade);
        }
        return (string) $profile['type'];
    }
}

if (!function_exists('apd_designs_layout_hint')) {
    function apd_designs_layout_hint(array $meta): string
    {
        $id = (string) ($meta['id'] ?? '');
        if ('example-classic' === $id) {
            return 'It opens with a large photo at the top, then space for your words and contact details.';
        }
        if ('example-gallery' === $id) {
            return 'It leads with a photo gallery, so your pictures come first.';
        }
        if ('example-services' === $id) {
            return 'It leads with a list of your services, then photos and a short about section.';
        }
        return 'It has a clear photo at the top and space for your services, area and contact details.';
    }
}

if (!function_exists('apd_designs_lang_phrase')) {
    function apd_designs_lang_phrase(): string
    {
        $langs = apd_designs_langs();
        $n     = count($langs);
        if (2 === $n && in_array('zh', $langs, true)) {
            return 'English and Chinese';
        }
        if ($n <= 1) {
            return 'English';
        }
        return $n . ' languages, including English';
    }
}

if (!function_exists('apd_designs_price_text')) {
    /**
     * Billing is not live, and a launch special is not wired, so we do not
     * quote a yearly price on these public pages.
     */
    function apd_designs_price_text(): string
    {
        return 'Pricing coming soon.';
    }
}

if (!function_exists('apd_designs_i18n_dir')) {
    function apd_designs_i18n_dir(): string
    {
        return dirname(__DIR__) . '/i18n/designs';
    }
}

if (!function_exists('apd_designs_i18n_load')) {
    /**
     * @return array<string,string>
     */
    function apd_designs_i18n_load(string $lang): array
    {
        $lang = strtolower(trim($lang));
        if ('' === $lang || 'en' === $lang) {
            return array();
        }
        $file = apd_designs_i18n_dir() . '/' . $lang . '.json';
        if (!is_file($file)) {
            return array();
        }
        $raw = json_decode((string) file_get_contents($file), true);
        if (!is_array($raw)) {
            return array();
        }
        $out = array();
        foreach ($raw as $k => $v) {
            if (is_string($k) && is_string($v) && '' !== $v) {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}

if (!function_exists('apd_designs_tr')) {
    /**
     * Translate a catalog string, then fill {placeholders}.
     *
     * @param array<string,string> $vars
     * @param array<string,string> $pack
     */
    function apd_designs_tr(string $key, string $english, array $vars = array(), array $pack = array()): string
    {
        $text = (isset($pack[$key]) && '' !== trim((string) $pack[$key])) ? (string) $pack[$key] : $english;
        foreach ($vars as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }
        return $text;
    }
}

if (!function_exists('apd_designs_item_copy')) {
    /**
     * English (or translated) copy, keywords, FAQ and schema bits for one design.
     *
     * @return array<string,mixed>
     */
    function apd_designs_item_copy(array $meta, string $lang = ''): array
    {
        $profile = apd_designs_profile();
        $pack    = apd_designs_i18n_load($lang);
        $name    = trim((string) ($meta['name'] ?? $meta['id'] ?? 'Website design'));
        $id      = (string) ($meta['id'] ?? '');
        $type    = apd_designs_type_for_meta($meta, $profile);
        $vars    = array(
            'name'        => $name,
            'type'        => $type,
            'a_type'      => apd_designs_a_type($type),
            'type_plural' => (string) $profile['type_plural'],
            'brand'       => (string) $profile['brand_title'],
            'region'      => (string) $profile['region'],
            'langs'       => apd_designs_lang_phrase(),
            'price'       => apd_designs_price_text(),
            'list'        => apd_designs_list_phrase($type),
        );

        $title = apd_designs_tr(
            'item_title',
            '{name} — {type} website template | {brand}',
            $vars,
            $pack
        );
        $description = apd_designs_tr(
            'item_meta',
            'Look at the {name} website design for {type} businesses in {region}. You can use it on {brand}, and you can also find {a_type} near you.',
            $vars,
            $pack
        );
        $heading = apd_designs_tr(
            'item_h1',
            '{name} website template',
            $vars,
            $pack
        );
        $intro = apd_designs_tr(
            'item_intro',
            'This is a website design for {type} businesses in {region}. It is one of the designs you can use on {brand} after you list your business.',
            $vars,
            $pack
        );
        $layout = apd_designs_layout_hint($meta);
        if (isset($pack['hint_' . $id]) && '' !== trim((string) $pack['hint_' . $id])) {
            $layout = (string) $pack['hint_' . $id];
        } elseif ('example-classic' === $id && isset($pack['hint_classic'])) {
            $layout = apd_designs_tr('hint_classic', $layout, $vars, $pack);
        } elseif ('example-gallery' === $id && isset($pack['hint_gallery'])) {
            $layout = apd_designs_tr('hint_gallery', $layout, $vars, $pack);
        } elseif ('example-services' === $id && isset($pack['hint_services'])) {
            $layout = apd_designs_tr('hint_services', $layout, $vars, $pack);
        } else {
            $layout = apd_designs_tr('hint_default', $layout, $vars, $pack);
        }
        $suits = apd_designs_tr(
            'item_suits',
            'It suits a sole trader or a small {type} business that wants a straightforward website.',
            $vars,
            $pack
        );
        $included = array(
            apd_designs_tr('inc_mobile', 'Works on a phone and on a computer.', $vars, $pack),
            apd_designs_tr('inc_langs', 'Can be shown in {langs}.', $vars, $pack),
            apd_designs_tr('inc_faq', 'Includes a short FAQ built only from the details you enter.', $vars, $pack),
            apd_designs_tr('inc_seo', 'Includes a unique title and description for search, and a simple FAQ that assistants can read.', $vars, $pack),
            apd_designs_tr('inc_photos', 'You can use your own photos and logo.', $vars, $pack),
            apd_designs_tr('inc_price', '{price}', $vars, $pack),
        );

        $faq = array(
            array(
                'id' => 'list',
                'q'  => apd_designs_tr('faq_list_q', 'How do I list my {type} business and use this design?', $vars, $pack),
                'a'  => apd_designs_tr('faq_list_a', 'List your business on {brand}, then open the website builder and pick this design. Your own business name, photos and words replace the sample text.', $vars, $pack),
            ),
            array(
                'id' => 'cost',
                'q'  => apd_designs_tr('faq_cost_q', 'How much does a website cost?', $vars, $pack),
                'a'  => apd_designs_tr('faq_cost_a', '{price} You can look at the designs now and get your details ready. We will show the price here once billing is ready.', $vars, $pack),
            ),
            array(
                'id' => 'langs',
                'q'  => apd_designs_tr('faq_langs_q', 'What languages can the website use?', $vars, $pack),
                'a'  => apd_designs_tr('faq_langs_a', 'A site made with this design can be shown in {langs}. You type your details in English, and language versions are prepared on our own server at no extra charge.', $vars, $pack),
            ),
            array(
                'id' => 'photos',
                'q'  => apd_designs_tr('faq_photos_q', 'Can I use my own photos?', $vars, $pack),
                'a'  => apd_designs_tr('faq_photos_a', 'Yes. You can add your own photos and a logo. The pictures on this page are only a sample of how the design looks.', $vars, $pack),
            ),
            array(
                'id' => 'mobile',
                'q'  => apd_designs_tr('faq_mobile_q', 'Will the website work on a phone?', $vars, $pack),
                'a'  => apd_designs_tr('faq_mobile_a', 'Yes. Every design is laid out so it can be read on a phone as well as on a computer.', $vars, $pack),
            ),
            array(
                'id' => 'seo',
                'q'  => apd_designs_tr('faq_seo_q', 'Is the website set up for Google and AI assistants?', $vars, $pack),
                'a'  => apd_designs_tr('faq_seo_a', 'Yes. Each site gets a unique title and description, business details in a form search engines can read, and a short FAQ. We only use the facts you enter. We do not add made-up reviews or claims.', $vars, $pack),
            ),
            array(
                'id' => 'find',
                'q'  => apd_designs_tr('faq_find_q', 'How do I find {a_type} near me?', $vars, $pack),
                'a'  => apd_designs_tr('faq_find_a', 'You can browse the {brand} directory to find {a_type} near you, whether or not you want a website.', $vars, $pack),
            ),
        );

        $keywords = array(
            $type . ' website template',
            'website for ' . $type . ' in ' . $vars['region'],
            apd_designs_list_phrase($type),
            'find ' . $vars['a_type'] . ' near me',
        );

        return array(
            'id'          => $id,
            'name'        => $name,
            'type'        => $type,
            'profile'     => $profile,
            'title'       => $title,
            'description' => $description,
            'heading'     => $heading,
            'intro'       => $intro,
            'layout'      => $layout,
            'suits'       => $suits,
            'included'    => $included,
            'faq'         => $faq,
            'keywords'    => $keywords,
            'vars'        => $vars,
            'lang'        => ('' === $lang || 'en' === $lang) ? 'en' : $lang,
        );
    }
}

if (!function_exists('apd_designs_hub_copy')) {
    /**
     * @return array<string,mixed>
     */
    function apd_designs_hub_copy(string $lang = ''): array
    {
        $profile = apd_designs_profile();
        $pack    = apd_designs_i18n_load($lang);
        $vars    = array(
            'name'        => '',
            'type'        => (string) $profile['type'],
            'a_type'      => apd_designs_a_type((string) $profile['type']),
            'type_plural' => (string) $profile['type_plural'],
            'brand'       => (string) $profile['brand_title'],
            'region'      => (string) $profile['region'],
            'langs'       => apd_designs_lang_phrase(),
            'price'       => apd_designs_price_text(),
            'list'        => apd_designs_list_phrase((string) $profile['type']),
        );
        $title = apd_designs_tr(
            'hub_title',
            'Website designs for {type_plural} | {brand}',
            $vars,
            $pack
        );
        $description = apd_designs_tr(
            'hub_meta',
            'Browse website designs for {type_plural} in {region}. Use a design on {brand} after you list your business, or find {a_type} near you.',
            $vars,
            $pack
        );
        $heading = apd_designs_tr(
            'hub_h1',
            'Website designs for {type_plural}',
            $vars,
            $pack
        );
        $intro = apd_designs_tr(
            'hub_intro',
            'These are the website designs you can use on {brand}. Each one works on a phone, can be shown in {langs}, and includes a short FAQ. {price}',
            $vars,
            $pack
        );
        $faq = array(
            array(
                'id' => 'list',
                'q'  => apd_designs_tr('faq_list_q', 'How do I list my {type} business and use this design?', $vars, $pack),
                'a'  => apd_designs_tr('hub_faq_list_a', 'List your business on {brand}, then open the website builder and pick a design. Your own details replace the sample text.', $vars, $pack),
            ),
            array(
                'id' => 'cost',
                'q'  => apd_designs_tr('faq_cost_q', 'How much does a website cost?', $vars, $pack),
                'a'  => apd_designs_tr('faq_cost_a', '{price} You can look at the designs now and get your details ready. We will show the price here once billing is ready.', $vars, $pack),
            ),
            array(
                'id' => 'langs',
                'q'  => apd_designs_tr('faq_langs_q', 'What languages can the website use?', $vars, $pack),
                'a'  => apd_designs_tr('faq_langs_a', 'A site made with this design can be shown in {langs}. You type your details in English, and language versions are prepared on our own server at no extra charge.', $vars, $pack),
            ),
            array(
                'id' => 'photos',
                'q'  => apd_designs_tr('faq_photos_q', 'Can I use my own photos?', $vars, $pack),
                'a'  => apd_designs_tr('faq_photos_a', 'Yes. You can add your own photos and a logo. The pictures on this page are only a sample of how the design looks.', $vars, $pack),
            ),
            array(
                'id' => 'mobile',
                'q'  => apd_designs_tr('faq_mobile_q', 'Will the website work on a phone?', $vars, $pack),
                'a'  => apd_designs_tr('faq_mobile_a', 'Yes. Every design is laid out so it can be read on a phone as well as on a computer.', $vars, $pack),
            ),
            array(
                'id' => 'seo',
                'q'  => apd_designs_tr('faq_seo_q', 'Is the website set up for Google and AI assistants?', $vars, $pack),
                'a'  => apd_designs_tr('faq_seo_a', 'Yes. Each site gets a unique title and description, business details in a form search engines can read, and a short FAQ. We only use the facts you enter. We do not add made-up reviews or claims.', $vars, $pack),
            ),
            array(
                'id' => 'find',
                'q'  => apd_designs_tr('faq_find_q', 'How do I find {a_type} near me?', $vars, $pack),
                'a'  => apd_designs_tr('faq_find_a', 'You can browse the {brand} directory to find {a_type} near you, whether or not you want a website.', $vars, $pack),
            ),
        );
        $keywords = array(
            $vars['type'] . ' website template',
            'website for ' . $vars['type'] . ' in ' . $vars['region'],
            apd_designs_list_phrase($vars['type']),
            'find ' . $vars['a_type'] . ' near me',
        );
        return array(
            'profile'     => $profile,
            'title'       => $title,
            'description' => $description,
            'heading'     => $heading,
            'intro'       => $intro,
            'faq'         => $faq,
            'keywords'    => $keywords,
            'vars'        => $vars,
            'lang'        => ('' === $lang || 'en' === $lang) ? 'en' : $lang,
        );
    }
}

if (!function_exists('apd_designs_catalog')) {
    /**
     * Templates offered on this app, in stable order.
     *
     * @return array<string,array>
     */
    function apd_designs_catalog(string $root = ''): array
    {
        if ('' === $root) {
            $root = function_exists('apd_site_templates_root') ? apd_site_templates_root() : '';
        }
        if ('' === $root || !function_exists('apd_site_list_templates')) {
            return array();
        }
        $list = apd_site_list_templates($root);
        ksort($list);
        return $list;
    }
}

if (!function_exists('apd_designs_thumb_url')) {
    function apd_designs_thumb_url(array $meta): string
    {
        $id   = (string) ($meta['id'] ?? '');
        $rel  = trim((string) ($meta['thumbnail'] ?? ''));
        if ('' === $id || '' === $rel) {
            return '';
        }
        $rel = ltrim(str_replace('\\', '/', $rel), '/');
        if (false !== strpos($rel, '..')) {
            return '';
        }
        if (function_exists('apd_sites_template_url')) {
            $base = rtrim((string) apd_sites_template_url($id), '/');
            if ('' !== $base) {
                return $base . '/' . $rel;
            }
        }
        return '';
    }
}

if (!function_exists('apd_designs_article')) {
    function apd_designs_article(string $word): string
    {
        $word = trim($word);
        if ('' === $word) {
            return 'a';
        }
        $first = function_exists('mb_substr') ? mb_substr($word, 0, 1, 'UTF-8') : substr($word, 0, 1);
        return preg_match('/^[aeiou]/i', $first) ? 'an' : 'a';
    }
}

if (!function_exists('apd_designs_a_type')) {
    function apd_designs_a_type(string $type): string
    {
        $type = trim($type);
        return apd_designs_article($type) . ' ' . $type;
    }
}

if (!function_exists('apd_designs_list_phrase')) {
    function apd_designs_list_phrase(string $type): string
    {
        $type = trim($type);
        if ('' === $type) {
            return 'List my business';
        }
        if (preg_match('/\bbusiness$/i', $type)) {
            return 'List my ' . $type;
        }
        return 'List my ' . $type . ' business';
    }
}

if (!function_exists('apd_designs_image_alt')) {
    function apd_designs_image_alt(array $meta, array $copy): string
    {
        $name = (string) ($copy['name'] ?? $meta['name'] ?? 'Website');
        $type = (string) ($copy['type'] ?? 'business');
        return $name . ' website design for ' . apd_designs_article($type) . ' ' . $type;
    }
}

if (!function_exists('apd_designs_sample_data')) {
    /**
     * Clearly labelled sample data for the public preview. No real-looking
     * phone, email, suburb or reviews.
     *
     * @return array<string,mixed>
     */
    function apd_designs_sample_data(array $meta): array
    {
        $name = trim((string) ($meta['name'] ?? 'Website design'));
        $data = array(
            'business_name' => 'Sample design',
            'name'          => 'Sample design',
            'phone'         => '',
            'email'         => '',
            'suburb'        => '',
            'state'         => '',
            'service_area'  => '',
            'hours'         => '',
            'cta_text'      => 'Get in touch',
            'hero_heading'  => $name,
            'hero_sub'      => 'This is a sample of the design. Your own words and photos appear here.',
            'about'         => 'This page is a sample design, not a real business. When you use this design, your business name, photos and details appear in these sections.',
            'logo'          => '',
            'abn'           => '',
            'licence'       => '',
            'testimonials'  => array(),
            'why_us'        => array(),
        );

        $services = array();
        $stock    = (isset($meta['stock']) && is_array($meta['stock'])) ? $meta['stock'] : array();
        if (!empty($stock['services']) && is_array($stock['services'])) {
            foreach ($stock['services'] as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $title = trim((string) ($row['title'] ?? ''));
                if ('' === $title) {
                    continue;
                }
                $services[] = array(
                    'title' => $title,
                    'text'  => 'A short description of this service goes here.',
                    'image' => '',
                );
                if (count($services) >= 6) {
                    break;
                }
            }
        }
        if (!$services) {
            $services = array(
                array('title' => 'Your main service', 'text' => 'A short description of this service goes here.', 'image' => ''),
                array('title' => 'Another service', 'text' => 'A short description of this service goes here.', 'image' => ''),
            );
        }
        $data['services'] = $services;
        $id = (string) ($meta['id'] ?? '');
        if ('' !== $id && function_exists('apd_sites_template_url') && function_exists('apd_site_stock_merge')) {
            $stock_urls = (isset($meta['stock']) && is_array($meta['stock'])) ? $meta['stock'] : array();
            $data = apd_site_stock_merge($stock_urls, $data, rtrim((string) apd_sites_template_url($id), '/'));
            // stock_merge may copy promotional service text; put the placeholder back.
            if (isset($data['services']) && is_array($data['services'])) {
                foreach ($data['services'] as $i => $row) {
                    if (is_array($row)) {
                        $data['services'][$i]['text'] = 'A short description of this service goes here.';
                    }
                }
            }
            $data['testimonials'] = array();
            $data['why_us']       = array();
            $data['business_name'] = 'Sample design';
            $data['name']          = 'Sample design';
            $data['phone']         = '';
            $data['email']         = '';
            $data['hero_heading']  = $name;
            $data['hero_sub']      = 'This is a sample of the design. Your own words and photos appear here.';
            $data['about']         = 'This page is a sample design, not a real business. When you use this design, your business name, photos and details appear in these sections.';
        }
        return $data;
    }
}

if (!function_exists('apd_designs_robots')) {
    /**
     * Preview is always noindex. Landing pages stay noindex until the switch.
     */
    function apd_designs_robots(bool $is_preview, $index_on = null): string
    {
        $on = null === $index_on ? apd_designs_public_index() : (bool) $index_on;
        if ($is_preview || !$on) {
            return 'noindex,follow';
        }
        return 'index,follow';
    }
}

if (!function_exists('apd_designs_schema')) {
    /**
     * Organization + WebPage + FAQPage graph. No reviews or ratings.
     *
     * @param array<string,mixed> $copy
     * @return array<string,mixed>
     */
    function apd_designs_schema(array $copy, string $page_url, string $image = '', string $image_alt = ''): array
    {
        $profile = isset($copy['profile']) && is_array($copy['profile']) ? $copy['profile'] : apd_designs_profile();
        $home    = apd_designs_home_url('/');
        $locale  = (string) ($profile['locale'] ?? 'en-AU');
        $lang    = (string) ($copy['lang'] ?? 'en');
        if ('en' !== $lang && function_exists('apd_sites_i18n_languages')) {
            $langs = apd_sites_i18n_languages();
            if (isset($langs[$lang][1])) {
                $locale = (string) $langs[$lang][1];
            }
        }
        $org_id  = rtrim($home, '/') . '/#organization';
        $page_id = $page_url . '#webpage';
        $org     = array(
            '@type' => 'Organization',
            '@id'   => $org_id,
            'name'  => (string) $profile['brand_title'],
            'url'   => $home,
        );
        $page = array(
            '@type'       => 'WebPage',
            '@id'         => $page_id,
            'url'         => $page_url,
            'name'        => (string) $copy['title'],
            'description' => (string) $copy['description'],
            'inLanguage'  => $locale,
            'isPartOf'    => array('@id' => $org_id),
        );
        if ('' !== $image) {
            $img = array(
                '@type' => 'ImageObject',
                'url'   => $image,
            );
            if ('' !== $image_alt) {
                $img['name'] = $image_alt;
                $img['description'] = $image_alt;
            }
            $page['primaryImageOfPage'] = $img;
        }
        $graph = array($org, $page);
        $faq   = isset($copy['faq']) && is_array($copy['faq']) ? $copy['faq'] : array();
        if ($faq && function_exists('apd_sites_faq_schema')) {
            $node = apd_sites_faq_schema($faq, $page_url);
            if ($node) {
                $graph[] = $node;
            }
        }
        return array(
            '@context' => 'https://schema.org',
            '@graph'   => $graph,
        );
    }
}

if (!function_exists('apd_designs_head_html')) {
    /**
     * Title, meta, robots, canonical, hreflang, Open Graph and JSON-LD.
     *
     * @param array<string,mixed> $copy
     * @param array<string,string> $hreflang
     */
    function apd_designs_head_html(array $copy, string $canonical, array $hreflang, bool $is_preview, string $image = '', string $image_alt = ''): string
    {
        $esc   = function_exists('apd_site_escape') ? 'apd_site_escape' : 'htmlspecialchars';
        $title = (string) $copy['title'];
        $desc  = (string) $copy['description'];
        $robots = apd_designs_robots($is_preview);
        $profile = isset($copy['profile']) && is_array($copy['profile']) ? $copy['profile'] : apd_designs_profile();
        $locale  = (string) ($profile['locale'] ?? 'en-AU');
        $lang    = (string) ($copy['lang'] ?? 'en');
        if ('en' !== $lang && function_exists('apd_sites_i18n_languages')) {
            $langs = apd_sites_i18n_languages();
            if (isset($langs[$lang][1])) {
                $locale = (string) $langs[$lang][1];
            }
        }
        $html  = '<meta charset="utf-8">';
        $html .= '<meta name="viewport" content="width=device-width, initial-scale=1">';
        $html .= '<title>' . $esc($title) . '</title>';
        if ('' !== $desc) {
            $html .= '<meta name="description" content="' . $esc($desc) . '">';
        }
        $html .= '<meta name="robots" content="' . $esc($robots) . '">';
        $html .= '<link rel="canonical" href="' . $esc($canonical) . '">';
        $html .= '<meta property="og:title" content="' . $esc($title) . '">';
        $html .= '<meta property="og:type" content="website">';
        $html .= '<meta property="og:url" content="' . $esc($canonical) . '">';
        if ('' !== $desc) {
            $html .= '<meta property="og:description" content="' . $esc($desc) . '">';
        }
        if ('' !== $image) {
            $html .= '<meta property="og:image" content="' . $esc($image) . '">';
            if ('' !== $image_alt) {
                $html .= '<meta property="og:image:alt" content="' . $esc($image_alt) . '">';
            }
        }
        $html .= '<meta property="og:site_name" content="' . $esc((string) $profile['brand_title']) . '">';
        $html .= '<meta property="og:locale" content="' . $esc(str_replace('-', '_', $locale)) . '">';
        foreach ($hreflang as $code => $url) {
            $code = (string) $code;
            $url  = (string) $url;
            if ('' === $code || '' === $url) {
                continue;
            }
            $html .= '<link rel="alternate" hreflang="' . $esc($code) . '" href="' . $esc($url) . '">';
        }
        if (!$is_preview) {
            $schema = apd_designs_schema($copy, $canonical, $image, $image_alt);
            $flags  = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
            $json   = function_exists('wp_json_encode') ? wp_json_encode($schema, $flags) : json_encode($schema, $flags);
            if (is_string($json) && '' !== $json) {
                $html .= '<script type="application/ld+json">' . $json . '</script>';
            }
        }
        return $html;
    }
}

if (!function_exists('apd_designs_css')) {
    function apd_designs_css(string $color = '#0f766e'): string
    {
        $color = preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color) ? $color : '#0f766e';
        return 'body.apd-des{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#1f2937;background:#f8fafc;line-height:1.55}'
            . '.apd-des a{color:' . $color . '}'
            . '.apd-des-bar{background:' . $color . ';color:#fff;padding:.7rem 1.2rem;display:flex;flex-wrap:wrap;gap:.6rem 1.2rem;align-items:center;justify-content:space-between}'
            . '.apd-des-bar a{color:#fff;text-decoration:none}'
            . '.apd-des-bar a:hover{text-decoration:underline}'
            . '.apd-des-wrap{max-width:1040px;margin:0 auto;padding:1.4rem 1.2rem 3rem}'
            . '.apd-des-wrap h1{font-size:1.7rem;line-height:1.25;margin:0 0 .7rem}'
            . '.apd-des-lead{font-size:1.05rem;margin:0 0 1.2rem;color:#334155}'
            . '.apd-des-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:1rem;margin:1.4rem 0 2rem}'
            . '.apd-des-card{display:block;background:#fff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;text-decoration:none;color:inherit;box-shadow:0 1px 2px rgba(15,23,42,.04)}'
            . '.apd-des-card img,.apd-des-ph{width:100%;height:150px;object-fit:cover;background:#e2e8f0;display:block}'
            . '.apd-des-ph{display:flex;align-items:center;justify-content:center;color:#64748b;font-size:.9rem}'
            . '.apd-des-card h2{font-size:1.05rem;margin:0;padding:.75rem 1rem .2rem}'
            . '.apd-des-card p{margin:0;padding:0 1rem 1rem;color:#475569;font-size:.92rem}'
            . '.apd-des-preview{background:#fff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;margin:0 0 1.4rem}'
            . '.apd-des-preview iframe{width:100%;height:min(820px,85vh);border:0;background:#fff}'
            . '.apd-des h2{font-size:1.2rem;margin:1.6rem 0 .6rem}'
            . '.apd-des-inc{margin:0 0 1rem;padding:0 0 0 1.2rem}'
            . '.apd-des-inc li{margin:0 0 .35rem}'
            . '.apd-des-cta{display:flex;flex-wrap:wrap;gap:.7rem;margin:1.2rem 0 1.6rem}'
            . '.apd-des-btn{display:inline-block;background:' . $color . ';color:#fff;text-decoration:none;padding:.7rem 1.1rem;border-radius:8px;font-weight:600}'
            . '.apd-des-btn:hover{filter:brightness(.95)}'
            . '.apd-des-btn-sec{background:#fff;color:' . $color . ';border:2px solid ' . $color . '}'
            . '.apd-des-sw{margin:1rem 0}'
            . '.apd-sample-bar{background:#111827;color:#fff;text-align:center;padding:.55rem 1rem;font-size:.95rem}'
            . '@media (max-width:640px){.apd-des-wrap h1{font-size:1.4rem}.apd-des-preview iframe{height:70vh}}';
    }
}

if (!function_exists('apd_designs_document')) {
    /**
     * Full HTML document for a hub or item page.
     *
     * @param array<string,mixed> $copy
     * @param array<string,string> $hreflang
     */
    function apd_designs_document(string $body, array $copy, string $canonical, array $hreflang, bool $is_preview, string $image = '', string $image_alt = ''): string
    {
        $profile = isset($copy['profile']) && is_array($copy['profile']) ? $copy['profile'] : apd_designs_profile();
        $lang    = (string) ($copy['lang'] ?? 'en');
        $locale  = (string) ($profile['locale'] ?? 'en-AU');
        $rtl     = false;
        if (function_exists('apd_sites_i18n_languages')) {
            $langs = apd_sites_i18n_languages();
            if (isset($langs[$lang])) {
                $locale = (string) $langs[$lang][1];
                $rtl    = !empty($langs[$lang][2]);
            }
            if ('en' === $lang) {
                $locale = (string) ($profile['locale'] ?? 'en-AU');
            }
        }
        $esc  = function_exists('apd_site_escape') ? 'apd_site_escape' : 'htmlspecialchars';
        $dir  = $rtl ? 'rtl' : 'ltr';
        $head = apd_designs_head_html($copy, $canonical, $hreflang, $is_preview, $image, $image_alt);
        $css  = apd_designs_css((string) ($profile['color'] ?? '#0f766e'));
        if (function_exists('apd_sites_affiliate_hide_css')) {
            $css .= apd_sites_affiliate_hide_css();
        }
        $html  = '<!DOCTYPE html><html lang="' . $esc($locale) . '" dir="' . $esc($dir) . '"><head>';
        $html .= $head;
        $html .= '<style>' . $css . '</style>';
        $html .= '</head><body class="apd-des">';
        $html .= $body;
        $html .= '</body></html>';
        return $html;
    }
}

if (!function_exists('apd_designs_bar_html')) {
    /**
     * @param array<string,mixed> $copy
     * @param array<string,string> $switcher
     */
    function apd_designs_bar_html(array $copy, array $switcher, string $current_lang): string
    {
        $esc     = function_exists('apd_site_escape') ? 'apd_site_escape' : 'htmlspecialchars';
        $profile = isset($copy['profile']) && is_array($copy['profile']) ? $copy['profile'] : apd_designs_profile();
        $pack    = apd_designs_i18n_load($current_lang);
        $home_l  = apd_designs_tr('nav_home', '{brand}', array('brand' => (string) $profile['brand_title']), $pack);
        $hub_l   = apd_designs_tr('nav_designs', 'Website designs', array(), $pack);
        $html    = '<header class="apd-des-bar">';
        $html   .= '<div><a href="' . $esc(apd_designs_home_url('/')) . '">' . $esc($home_l) . '</a>';
        $html   .= ' · <a href="' . $esc(apd_designs_url('', $current_lang, '')) . '">' . $esc($hub_l) . '</a></div>';
        if (count($switcher) > 1 && function_exists('apd_sites_lang_switcher_html')) {
            $html .= apd_sites_lang_switcher_html($switcher, $current_lang, '', apd_designs_tr('nav_lang', 'Language', array(), $pack));
        }
        $html .= '</header>';
        return $html;
    }
}

if (!function_exists('apd_designs_cta_html')) {
    /**
     * @param array<string,mixed> $copy
     */
    function apd_designs_cta_html(array $copy, string $template_id = ''): string
    {
        $esc     = function_exists('apd_site_escape') ? 'apd_site_escape' : 'htmlspecialchars';
        $profile = isset($copy['profile']) && is_array($copy['profile']) ? $copy['profile'] : apd_designs_profile();
        $lang    = (string) ($copy['lang'] ?? 'en');
        $pack    = apd_designs_i18n_load($lang);
        $vars    = isset($copy['vars']) && is_array($copy['vars']) ? $copy['vars'] : array();
        $list    = (string) $profile['list_path'];
        if ('' !== $template_id) {
            $join = (false === strpos($list, '?')) ? '?' : '&';
            $list .= $join . 'design=' . rawurlencode($template_id);
        }
        $use  = apd_designs_tr('cta_use', 'Use this design', $vars, $pack);
        if ('' !== $template_id) {
            $find = apd_designs_tr('cta_find_type', 'Find {a_type} near me', $vars, $pack);
        } else {
            $find = apd_designs_tr('cta_find', (string) $profile['directory_label'], $vars, $pack);
        }
        $list_default = isset($vars['list']) ? (string) $vars['list'] : (string) $profile['list_label'];
        $list_l = apd_designs_tr('cta_list', $list_default, $vars, $pack);
        $html  = '<div class="apd-des-cta">';
        $html .= '<a class="apd-des-btn" href="' . $esc(apd_designs_home_url($list)) . '">' . $esc($list_l) . '</a>';
        $html .= '<a class="apd-des-btn apd-des-btn-sec" href="' . $esc(apd_designs_home_url((string) $profile['directory_path'])) . '">' . $esc($find) . '</a>';
        $html .= '</div>';
        unset($use);
        return $html;
    }
}

if (!function_exists('apd_designs_hub_body')) {
    /**
     * @param array<string,array> $catalog
     * @param array<string,mixed> $copy
     */
    function apd_designs_hub_body(array $catalog, array $copy): string
    {
        $esc  = function_exists('apd_site_escape') ? 'apd_site_escape' : 'htmlspecialchars';
        $lang = (string) ($copy['lang'] ?? 'en');
        $html = apd_designs_bar_html($copy, apd_designs_switcher_urls(''), $lang);
        $html .= '<main class="apd-des-wrap">';
        $html .= '<h1>' . $esc((string) $copy['heading']) . '</h1>';
        $html .= '<p class="apd-des-lead">' . $esc((string) $copy['intro']) . '</p>';
        $html .= apd_designs_cta_html($copy, '');
        $html .= '<div class="apd-des-grid">';
        foreach ($catalog as $id => $meta) {
            if (!is_array($meta)) {
                continue;
            }
            $item = apd_designs_item_copy($meta, $lang);
            $url  = apd_designs_url((string) $id, $lang, '');
            $alt  = apd_designs_image_alt($meta, $item);
            $img  = apd_designs_thumb_url($meta);
            $html .= '<a class="apd-des-card" href="' . $esc($url) . '">';
            if ('' !== $img) {
                $html .= '<img src="' . $esc($img) . '" alt="' . $esc($alt) . '" width="480" height="150" loading="lazy">';
            } else {
                $html .= '<div class="apd-des-ph">' . $esc((string) $item['name']) . '</div>';
            }
            $html .= '<h2>' . $esc((string) $item['name']) . '</h2>';
            $html .= '<p>' . $esc((string) $item['type']) . '</p>';
            $html .= '</a>';
        }
        $html .= '</div>';
        if (!empty($copy['faq']) && function_exists('apd_sites_faq_html')) {
            $html .= apd_sites_faq_html($copy['faq'], '', 'h2');
        }
        $html .= '</main>';
        return $html;
    }
}

if (!function_exists('apd_designs_item_body')) {
    /**
     * @param array<string,mixed> $copy
     * @param array<string,mixed> $meta
     */
    function apd_designs_item_body(array $meta, array $copy): string
    {
        $esc  = function_exists('apd_site_escape') ? 'apd_site_escape' : 'htmlspecialchars';
        $lang = (string) ($copy['lang'] ?? 'en');
        $id   = (string) ($meta['id'] ?? '');
        $pack = apd_designs_i18n_load($lang);
        $html = apd_designs_bar_html($copy, apd_designs_switcher_urls($id), $lang);
        $html .= '<main class="apd-des-wrap">';
        $html .= '<h1>' . $esc((string) $copy['heading']) . '</h1>';
        $html .= '<p class="apd-des-lead">' . $esc((string) $copy['intro']) . ' ' . $esc((string) $copy['layout']) . '</p>';
        $preview = apd_designs_url($id, '', 'preview');
        $iframe_title = apd_designs_tr('preview_title', 'Sample of the {name} design', array('name' => (string) $copy['name']), $pack);
        $html .= '<div class="apd-des-preview">';
        $html .= '<iframe src="' . $esc($preview) . '" title="' . $esc($iframe_title) . '" loading="lazy" referrerpolicy="no-referrer"></iframe>';
        $html .= '</div>';
        $html .= apd_designs_cta_html($copy, $id);
        $html .= '<h2>' . $esc(apd_designs_tr('who_h2', 'Who it suits', array(), $pack)) . '</h2>';
        $html .= '<p>' . $esc((string) $copy['suits']) . '</p>';
        $html .= '<h2>' . $esc(apd_designs_tr('inc_h2', 'What is included', array(), $pack)) . '</h2>';
        $html .= '<ul class="apd-des-inc">';
        foreach ((array) $copy['included'] as $line) {
            $html .= '<li>' . $esc((string) $line) . '</li>';
        }
        $html .= '</ul>';
        if (!empty($copy['faq']) && function_exists('apd_sites_faq_html')) {
            $html .= apd_sites_faq_html($copy['faq'], '', 'h2');
        }
        $html .= '</main>';
        return $html;
    }
}

if (!function_exists('apd_designs_english_catalog_strings')) {
    /**
     * Unique English strings for the MADLAD job (shared chrome and blurbs).
     *
     * @return array<string,string>
     */
    function apd_designs_english_catalog_strings(): array
    {
        return array(
            'item_title'      => '{name} — {type} website template | {brand}',
            'item_meta'       => 'Look at the {name} website design for {type} businesses in {region}. You can use it on {brand}, and you can also find {a_type} near you.',
            'item_h1'         => '{name} website template',
            'item_intro'      => 'This is a website design for {type} businesses in {region}. It is one of the designs you can use on {brand} after you list your business.',
            'hint_classic'    => 'It opens with a large photo at the top, then space for your words and contact details.',
            'hint_gallery'    => 'It leads with a photo gallery, so your pictures come first.',
            'hint_services'   => 'It leads with a list of your services, then photos and a short about section.',
            'hint_default'    => 'It has a clear photo at the top and space for your services, area and contact details.',
            'item_suits'      => 'It suits a sole trader or a small {type} business that wants a straightforward website.',
            'inc_mobile'      => 'Works on a phone and on a computer.',
            'inc_langs'       => 'Can be shown in {langs}.',
            'inc_faq'         => 'Includes a short FAQ built only from the details you enter.',
            'inc_seo'         => 'Includes a unique title and description for search, and a simple FAQ that assistants can read.',
            'inc_photos'      => 'You can use your own photos and logo.',
            'inc_price'       => '{price}',
            'faq_list_q'      => 'How do I list my {type} business and use this design?',
            'faq_list_a'      => 'List your business on {brand}, then open the website builder and pick this design. Your own business name, photos and words replace the sample text.',
            'faq_cost_q'      => 'How much does a website cost?',
            'faq_cost_a'      => '{price} You can look at the designs now and get your details ready. We will show the price here once billing is ready.',
            'faq_langs_q'     => 'What languages can the website use?',
            'faq_langs_a'     => 'A site made with this design can be shown in {langs}. You type your details in English, and language versions are prepared on our own server at no extra charge.',
            'faq_photos_q'    => 'Can I use my own photos?',
            'faq_photos_a'    => 'Yes. You can add your own photos and a logo. The pictures on this page are only a sample of how the design looks.',
            'faq_mobile_q'    => 'Will the website work on a phone?',
            'faq_mobile_a'    => 'Yes. Every design is laid out so it can be read on a phone as well as on a computer.',
            'faq_seo_q'       => 'Is the website set up for Google and AI assistants?',
            'faq_seo_a'       => 'Yes. Each site gets a unique title and description, business details in a form search engines can read, and a short FAQ. We only use the facts you enter. We do not add made-up reviews or claims.',
            'faq_find_q'      => 'How do I find {a_type} near me?',
            'faq_find_a'      => 'You can browse the {brand} directory to find {a_type} near you, whether or not you want a website.',
            'hub_title'       => 'Website designs for {type_plural} | {brand}',
            'hub_meta'        => 'Browse website designs for {type_plural} in {region}. Use a design on {brand} after you list your business, or find {a_type} near you.',
            'hub_h1'          => 'Website designs for {type_plural}',
            'hub_intro'       => 'These are the website designs you can use on {brand}. Each one works on a phone, can be shown in {langs}, and includes a short FAQ. {price}',
            'hub_faq_list_a'  => 'List your business on {brand}, then open the website builder and pick a design. Your own details replace the sample text.',
            'nav_home'        => '{brand}',
            'nav_designs'     => 'Website designs',
            'nav_lang'        => 'Language',
            'cta_use'         => 'Use this design',
            'cta_find_type'   => 'Find {a_type} near me',
            'cta_list'        => '{list}',
            'who_h2'          => 'Who it suits',
            'inc_h2'          => 'What is included',
            'preview_title'   => 'Sample of the {name} design',
            'price'           => 'Pricing coming soon.',
        );
    }
}

if (!function_exists('apd_designs_sitemap_paths')) {
    /**
     * Paths to include in the sitemap once indexing is on. Preview is excluded.
     *
     * @return list<string>
     */
    function apd_designs_sitemap_paths(string $root = ''): array
    {
        if (!apd_designs_public_index()) {
            return array();
        }
        $paths = array('/website-designs/');
        foreach (apd_designs_langs() as $code) {
            if ('en' !== $code) {
                $paths[] = '/website-designs/' . $code . '/';
            }
        }
        foreach (array_keys(apd_designs_catalog($root)) as $id) {
            $id = apd_designs_slug((string) $id);
            if ('' === $id) {
                continue;
            }
            $paths[] = '/website-designs/' . $id . '/';
            foreach (apd_designs_langs() as $code) {
                if ('en' === $code) {
                    continue;
                }
                $paths[] = '/website-designs/' . $id . '/' . $code . '/';
            }
        }
        return $paths;
    }
}
