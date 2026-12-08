<?php
/**
 * Stored translations for generated sites.
 *
 * Customer text is translated once on publish or edit, then read back from
 * the site row. There are no runtime translation API calls on page views.
 */

if (!function_exists('apd_sites_content_langs')) {
    /**
     * The 15 non-English languages used by the builder UI.
     *
     * @return list<string>
     */
    function apd_sites_content_langs(): array
    {
        $allowed = null;
        if (function_exists('apd_sites_config_get')) {
            $cfg = apd_sites_config_get('content_langs', null);
            if (is_array($cfg) && $cfg) {
                $allowed = array();
                foreach ($cfg as $code) {
                    $code = strtolower(trim((string) $code));
                    if ('' !== $code && 'en' !== $code) {
                        $allowed[] = $code;
                    }
                }
            }
        }
        $langs = function_exists('apd_sites_i18n_languages') ? apd_sites_i18n_languages() : array();
        $out   = array();
        foreach (array_keys($langs) as $code) {
            if ('en' === $code) {
                continue;
            }
            if (is_array($allowed) && !in_array($code, $allowed, true)) {
                continue;
            }
            $out[] = $code;
        }
        return $out;
    }
}

if (!function_exists('apd_sites_site_multilang')) {
    function apd_sites_site_multilang($row): bool
    {
        if (!is_array($row)) {
            return false;
        }
        if (array_key_exists('multilang', $row)) {
            return (int) $row['multilang'] === 1;
        }
        return false;
    }
}

if (!function_exists('apd_sites_site_translations')) {
    /**
     * @return array<string,array<string,string>> lang => key => text
     */
    function apd_sites_site_translations($row): array
    {
        if (!is_array($row) || empty($row['translations'])) {
            return array();
        }
        $raw = json_decode((string) $row['translations'], true);
        if (!is_array($raw)) {
            return array();
        }
        unset($raw['_meta']);
        $out = array();
        foreach ($raw as $lang => $pack) {
            if (!is_array($pack)) {
                continue;
            }
            $lang = (string) $lang;
            $out[$lang] = array();
            foreach ($pack as $k => $v) {
                if (is_string($k) && is_string($v) && '' !== $v) {
                    $out[$lang][$k] = $v;
                }
            }
        }
        return $out;
    }
}

if (!function_exists('apd_sites_translation_strings')) {
    /**
     * Flat English catalog of customer and chrome strings to translate.
     * Proper names, phones, emails, images and IDs are not included.
     *
     * @param list<array{id:string,q:string,a:string}> $faq
     * @return array<string,string> key => english
     */
    function apd_sites_translation_strings(array $data, array $faq = array()): array
    {
        $out = array();
        $add = static function (string $key, string $text) use (&$out): void {
            $text = trim($text);
            if ('' !== $text) {
                $out[$key] = $text;
            }
        };

        $add('hero_heading', (string) ($data['hero_heading'] ?? ''));
        $add('hero_sub', (string) ($data['hero_sub'] ?? ''));
        $add('about', (string) ($data['about'] ?? ''));
        $add('cta_text', (string) ($data['cta_text'] ?? ''));
        $add('service_area', (string) ($data['service_area'] ?? ''));
        $add('hours', (string) ($data['hours'] ?? ''));
        $add('faq_heading', function_exists('apd_sites_faq_heading') ? apd_sites_faq_heading() : 'Frequently asked questions');
        $add('lang_label', 'Language');

        if (!empty($data['services']) && is_array($data['services'])) {
            foreach (array_values($data['services']) as $i => $row) {
                if (!is_array($row)) {
                    $add('services.' . $i . '.title', (string) $row);
                    continue;
                }
                $add('services.' . $i . '.title', (string) ($row['title'] ?? ''));
                $add('services.' . $i . '.text', (string) ($row['text'] ?? ''));
            }
        }
        if (!empty($data['why_us']) && is_array($data['why_us'])) {
            foreach (array_values($data['why_us']) as $i => $row) {
                if (!is_array($row)) {
                    continue;
                }
                $add('why_us.' . $i . '.title', (string) ($row['title'] ?? ''));
                $add('why_us.' . $i . '.text', (string) ($row['text'] ?? ''));
            }
        }
        if (!empty($data['gallery']) && is_array($data['gallery'])) {
            foreach (array_values($data['gallery']) as $i => $row) {
                if (is_array($row)) {
                    $add('gallery.' . $i . '.caption', (string) ($row['caption'] ?? ''));
                }
            }
        }
        foreach ($faq as $item) {
            $id = preg_replace('/[^a-z0-9-]+/i', '', (string) ($item['id'] ?? '')) ?: 'item';
            $add('faq.' . $id . '.q', (string) ($item['q'] ?? ''));
            $add('faq.' . $id . '.a', (string) ($item['a'] ?? ''));
        }
        return $out;
    }
}

if (!function_exists('apd_sites_apply_translations')) {
    /**
     * Overlay a language pack onto owner data and FAQ items. Missing keys
     * stay in English. Business name, phone, email, suburb, state, ABN,
     * licence and image URLs are never replaced.
     *
     * @param array<string,string> $pack
     * @param list<array{id:string,q:string,a:string}> $faq
     * @return array{data:array,faq:array,faq_heading:string}
     */
    function apd_sites_apply_translations(array $data, array $faq, array $pack): array
    {
        $swap = static function (string $key, string $fallback) use ($pack): string {
            if (isset($pack[$key]) && '' !== trim((string) $pack[$key])) {
                return (string) $pack[$key];
            }
            return $fallback;
        };

        foreach (array('hero_heading', 'hero_sub', 'about', 'cta_text', 'service_area', 'hours') as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = $swap($field, $data[$field]);
            }
        }
        foreach (array('services', 'why_us') as $group) {
            if (empty($data[$group]) || !is_array($data[$group])) {
                continue;
            }
            foreach ($data[$group] as $i => $row) {
                if (!is_array($row)) {
                    continue;
                }
                if (isset($row['title'])) {
                    $data[$group][$i]['title'] = $swap($group . '.' . $i . '.title', (string) $row['title']);
                }
                if (isset($row['text'])) {
                    $data[$group][$i]['text'] = $swap($group . '.' . $i . '.text', (string) $row['text']);
                }
            }
        }
        if (!empty($data['gallery']) && is_array($data['gallery'])) {
            foreach ($data['gallery'] as $i => $row) {
                if (is_array($row) && isset($row['caption'])) {
                    $data['gallery'][$i]['caption'] = $swap('gallery.' . $i . '.caption', (string) $row['caption']);
                }
            }
        }

        $faq_out = array();
        foreach ($faq as $item) {
            $id = preg_replace('/[^a-z0-9-]+/i', '', (string) ($item['id'] ?? '')) ?: 'item';
            $faq_out[] = array(
                'id' => (string) ($item['id'] ?? $id),
                'q'  => $swap('faq.' . $id . '.q', (string) ($item['q'] ?? '')),
                'a'  => $swap('faq.' . $id . '.a', (string) ($item['a'] ?? '')),
            );
        }

        return array(
            'data'        => $data,
            'faq'         => $faq_out,
            'faq_heading' => $swap('faq_heading', function_exists('apd_sites_faq_heading') ? apd_sites_faq_heading() : 'Frequently asked questions'),
            'lang_label'  => $swap('lang_label', 'Language'),
        );
    }
}

if (!function_exists('apd_sites_translation_queue_dir')) {
    function apd_sites_translation_queue_dir(): string
    {
        if (function_exists('apd_sites_config_get')) {
            $custom = trim((string) apd_sites_config_get('translate_queue_dir', ''));
            if ('' !== $custom) {
                return rtrim($custom, '/');
            }
        }
        if (defined('WP_CONTENT_DIR')) {
            return WP_CONTENT_DIR . '/apd-sites-i18n';
        }
        return sys_get_temp_dir() . '/apd-sites-i18n';
    }
}

if (!function_exists('apd_sites_queue_translations')) {
    /**
     * Write a translation job for this site. A separate one-shot on the
     * translator host fills the results; page views never call a model.
     *
     * @param array<string,string> $strings
     */
    function apd_sites_queue_translations(int $site_id, string $slug, array $strings, string $protect = '', int $listing_id = 0): string
    {
        if (!$strings) {
            return '';
        }
        $dir = apd_sites_translation_queue_dir();
        if (!is_dir($dir)) {
            if (function_exists('wp_mkdir_p')) {
                wp_mkdir_p($dir);
            } else {
                @mkdir($dir, 0750, true);
            }
        }
        $deny = $dir . '/.htaccess';
        if (is_dir($dir) && !is_file($deny)) {
            @file_put_contents($deny, "Require all denied\nDeny from all\n");
        }
        $host = '';
        if (function_exists('home_url')) {
            $host = (string) (parse_url(home_url('/'), PHP_URL_HOST) ?: '');
        }
        $job = array(
            'site_id'       => $site_id,
            'listing_id'    => $listing_id,
            'host'          => $host,
            'slug'          => $slug,
            'protect'       => $protect,
            'target_langs'  => apd_sites_content_langs(),
            'strings'       => $strings,
            'queued'        => function_exists('gmdate') ? gmdate('c') : date('c'),
        );
        $path = $dir . '/job-' . $site_id . '-' . preg_replace('/[^a-z0-9-]+/i', '', $slug) . '.json';
        $json = function_exists('wp_json_encode')
            ? wp_json_encode($job, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
            : json_encode($job, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (!is_string($json) || '' === $json) {
            return '';
        }
        @file_put_contents($path, $json . "\n");
        return is_file($path) ? $path : '';
    }
}

if (!function_exists('apd_sites_refresh_translations')) {
    /**
     * Rebuild the English catalog and queue a translation job after publish
     * or an edit. Existing stored translations are kept until new results
     * are imported. Returns the job path or empty string.
     */
    function apd_sites_refresh_translations(int $listing_id): string
    {
        if (!function_exists('apd_sites_get_site_by_listing')) {
            return '';
        }
        $row = apd_sites_get_site_by_listing($listing_id);
        if (!$row || !apd_sites_site_multilang($row)) {
            return '';
        }
        $data = json_decode((string) $row['data'], true);
        if (!is_array($data)) {
            $data = array();
        }
        $faq     = function_exists('apd_sites_faq_items') ? apd_sites_faq_items($data) : array();
        $strings = apd_sites_translation_strings($data, $faq);
        $protect = trim((string) ($data['business_name'] ?? $data['name'] ?? ''));
        $job     = apd_sites_queue_translations((int) $row['id'], (string) ($row['slug'] ?? ''), $strings, $protect, $listing_id);
        return $job;
    }
}

if (!function_exists('apd_sites_import_translations')) {
    /**
     * Merge a lang => key => text map into the site row.
     *
     * @param array<string,array<string,string>> $by_lang
     */
    function apd_sites_import_translations(int $listing_id, array $by_lang): bool
    {
        if (!function_exists('apd_sites_get_site_by_listing') || !function_exists('apd_sites_save_site')) {
            return false;
        }
        $row = apd_sites_get_site_by_listing($listing_id);
        if (!$row) {
            return false;
        }
        $existing = apd_sites_site_translations($row);
        foreach ($by_lang as $lang => $pack) {
            if (!is_array($pack)) {
                continue;
            }
            $lang = (string) $lang;
            if (!isset($existing[$lang]) || !is_array($existing[$lang])) {
                $existing[$lang] = array();
            }
            foreach ($pack as $k => $v) {
                if (is_string($k) && is_string($v) && '' !== trim($v)) {
                    $existing[$lang][$k] = $v;
                }
            }
        }
        $json = function_exists('wp_json_encode')
            ? wp_json_encode($existing, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : json_encode($existing, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            return false;
        }
        $data = json_decode((string) $row['data'], true);
        if (!is_array($data)) {
            $data = array();
        }
        apd_sites_save_site(
            (int) $row['listing_id'],
            (int) $row['user_id'],
            (string) $row['template'],
            $data,
            (string) $row['status'],
            array(
                'slug'         => (string) $row['slug'],
                'note'         => (string) ($row['note'] ?? ''),
                'trial_start'  => (string) ($row['trial_start'] ?? ''),
                'multilang'    => (int) ($row['multilang'] ?? 0),
                'translations' => $json,
            )
        );
        return true;
    }
}
