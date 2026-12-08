<?php
/**
 * Builder UI translations. Runtime is dictionary-only (no API calls).
 *
 * Language follows the site picker: cookie catx_lang (and localStorage
 * catx_vl_lang, which the picker also writes as this cookie). An optional
 * locale prefix /{lang}/... is honoured when it is a known picker language.
 * Missing strings fall back to English.
 */

if (!function_exists('apd_sites_i18n_languages')) {
    /**
     * Languages offered by the aussieplatform language picker (catx-lang-btn.js).
     * code => [label, html lang, rtl].
     */
    function apd_sites_i18n_languages(): array
    {
        return array(
            'en'  => array('English', 'en-AU', false),
            'zh'  => array('中文', 'zh-CN', false),
            'vi'  => array('Tiếng Việt', 'vi-VN', false),
            'ar'  => array('العربية', 'ar-SA', true),
            'es'  => array('Español', 'es-ES', false),
            'hi'  => array('हिन्दी', 'hi-IN', false),
            'it'  => array('Italiano', 'it-IT', false),
            'el'  => array('Ελληνικά', 'el-GR', false),
            'ko'  => array('한국어', 'ko-KR', false),
            'ja'  => array('日本語', 'ja-JP', false),
            'fil' => array('Filipino', 'fil-PH', false),
            'pa'  => array('ਪੰਜਾਬੀ', 'pa-IN', false),
            'ne'  => array('नेपाली', 'ne-NP', false),
            'th'  => array('ไทย', 'th-TH', false),
            'id'  => array('Bahasa Indonesia', 'id-ID', false),
            'fr'  => array('Français', 'fr-FR', false),
        );
    }
}

if (!function_exists('apd_sites_i18n_dir')) {
    function apd_sites_i18n_dir(): string
    {
        $langs = apd_sites_i18n_languages();
        $code  = apd_sites_lang();
        return !empty($langs[$code][2]) ? 'rtl' : 'ltr';
    }
}

if (!function_exists('apd_sites_i18n_locale')) {
    function apd_sites_i18n_locale(): string
    {
        $langs = apd_sites_i18n_languages();
        $code  = apd_sites_lang();
        if (('en' === $code || !isset($langs[$code])) && function_exists('apd_sites_config_get')) {
            $override = trim((string) apd_sites_config_get('locale_en', ''));
            if ('' !== $override) {
                return $override;
            }
        }
        return isset($langs[$code][1]) ? (string) $langs[$code][1] : 'en-AU';
    }
}

if (!function_exists('apd_sites_i18n_normalize')) {
    /**
     * Map a picker / cookie / prefix / hreflang value to a catalog code.
     */
    function apd_sites_i18n_normalize(string $raw): string
    {
        $raw = strtolower(trim($raw));
        if ('' === $raw) {
            return 'en';
        }
        if (preg_match('/^zh-(hant|tw|hk|mo)/', $raw)) {
            // The picker offers Simplified 中文 (zh). Fall back to that pack.
            return 'zh';
        }
        $raw = explode('-', $raw, 2)[0];
        if ('tl' === $raw) {
            $raw = 'fil';
        }
        $langs = apd_sites_i18n_languages();
        return isset($langs[$raw]) ? $raw : 'en';
    }
}

if (!function_exists('apd_sites_lang')) {
    /**
     * Current builder UI language. Cookie first (the picker), then a known
     * locale prefix. Defaults to English. Not based on Accept-Language, so a
     * first visit stays English until the visitor picks a language.
     */
    function apd_sites_lang(): string
    {
        static $cached = null;
        if (null !== $cached) {
            return $cached;
        }

        $raw = '';
        if (isset($_COOKIE['catx_lang']) && is_string($_COOKIE['catx_lang'])) {
            $raw = (string) $_COOKIE['catx_lang'];
        }
        if ('' === $raw && isset($_SERVER['REQUEST_URI'])) {
            $path = (string) (parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '');
            if (preg_match('#^/(zh-hant|[a-z]{2,3})/(my-site|site)(/|$)#', $path, $m)) {
                $raw = $m[1];
            }
        }

        $cached = apd_sites_i18n_normalize($raw);
        return $cached;
    }
}

if (!function_exists('apd_sites_i18n_load')) {
    /**
     * @return array<string,string>
     */
    function apd_sites_i18n_load(string $lang): array
    {
        static $cache = array();
        $lang = apd_sites_i18n_normalize($lang);
        if ('en' === $lang) {
            return array();
        }
        if (isset($cache[$lang])) {
            return $cache[$lang];
        }
        $file = dirname(__DIR__) . '/i18n/' . $lang . '.php';
        $data = array();
        if (is_file($file)) {
            $loaded = include $file;
            if (is_array($loaded)) {
                foreach ($loaded as $k => $v) {
                    if (is_string($k) && is_string($v) && '' !== $v) {
                        $data[$k] = $v;
                    }
                }
            }
        }
        $cache[$lang] = $data;
        return $data;
    }
}

if (!function_exists('apd_sites_t')) {
    /**
     * Translate a builder UI string. $english is the catalog key.
     * Placeholders: {n}, {name}. Unknown keys and missing translations
     * fall back to English.
     *
     * @param array<string,scalar> $vars
     */
    function apd_sites_t(string $english, array $vars = array()): string
    {
        $lang = apd_sites_lang();
        $out  = $english;
        if ('en' !== $lang) {
            $dict = apd_sites_i18n_load($lang);
            if (isset($dict[$english]) && '' !== $dict[$english]) {
                $out = $dict[$english];
            } else {
                // Already-formatted English (e.g. "Please use 80 characters or fewer.").
                $mapped = apd_sites_i18n_match_formatted($english, $dict);
                if (null !== $mapped) {
                    $out = $mapped;
                }
            }
        }
        if ($vars) {
            $repl = array();
            foreach ($vars as $k => $v) {
                $repl['{' . $k . '}'] = (string) $v;
            }
            $out = strtr($out, $repl);
        }
        return $out;
    }
}

if (!function_exists('apd_sites_i18n_match_formatted')) {
    /**
     * Map an English string that already has a number filled in.
     *
     * @param array<string,string> $dict
     */
    function apd_sites_i18n_match_formatted(string $english, array $dict): ?string
    {
        static $patterns = array(
            'Please use {n} characters or fewer.',
            'Add up to {n} photos of your work. Leave this empty to keep the design\'s stock images.',
            'Only the first {n} photos were kept.',
            '{n} days left in your free trial.',
            'Your free trial is active — {n} days left.',
            'You can upload up to {n} photos.',
        );
        foreach ($patterns as $key) {
            $rx = '/^' . str_replace('\\{n\\}', '(\d+)', preg_quote($key, '/')) . '$/u';
            if (preg_match($rx, $english, $m)) {
                $tpl = $dict[$key] ?? $key;
                return str_replace('{n}', $m[1], $tpl);
            }
        }
        return null;
    }
}

if (!function_exists('apd_sites_i18n_boot_script')) {
    /**
     * Point the document language at the picker choice so the header button
     * and dir=rtl stay in sync with the builder UI.
     */
    function apd_sites_i18n_boot_script(): string
    {
        $locale = apd_sites_i18n_locale();
        $dir    = apd_sites_i18n_dir();
        return '<script>(function(){var e=document.documentElement;e.lang='
            . json_encode($locale)
            . ';e.dir='
            . json_encode($dir)
            . ';})();</script>';
    }
}
