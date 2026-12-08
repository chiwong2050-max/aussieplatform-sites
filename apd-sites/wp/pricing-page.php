<?php
/**
 * Public (after go-live) / admin-only (until 2 Dec) plans page and
 * the shared plan card used on the publish step.
 *
 * Route: /website-builder/pricing/ and /website-builder/pricing/<lang>/
 * Gated by APD_SITES_ON (admins may still open it while the switch is off).
 * Stays noindex and out of sitemaps until APD_SITES_INDEXING and
 * APD_SITES_SEO_ON are both on. No nav changes and no IndexNow.
 */

if (!function_exists('apd_sites_pricing_indexable')) {
    function apd_sites_pricing_indexable(): bool
    {
        $indexing = function_exists('apd_sites_indexing_on') && apd_sites_indexing_on();
        $seo      = defined('APD_SITES_SEO_ON') && APD_SITES_SEO_ON;
        return $indexing && $seo;
    }
}

if (!function_exists('apd_sites_pricing_url')) {
    function apd_sites_pricing_url(string $lang = ''): string
    {
        $path = '/website-builder/pricing/';
        $lang = function_exists('apd_sites_i18n_normalize') ? apd_sites_i18n_normalize($lang) : strtolower(trim($lang));
        if ('' !== $lang && 'en' !== $lang) {
            $path .= $lang . '/';
        }
        return function_exists('home_url') ? home_url($path) : $path;
    }
}

if (!function_exists('apd_sites_pricing_lang_allowed')) {
    function apd_sites_pricing_lang_allowed(string $lang): bool
    {
        $lang = strtolower(trim($lang));
        if ('' === $lang || 'en' === $lang) {
            return true;
        }
        $allowed = function_exists('apd_sites_content_langs') ? apd_sites_content_langs() : array();
        return in_array($lang, $allowed, true);
    }
}

if (!function_exists('apd_sites_pricing_css')) {
    function apd_sites_pricing_css(): string
    {
        $wizard = function_exists('apd_sites_wizard_css') ? apd_sites_wizard_css() : '';
        return $wizard . '<style>'
            . '.apd-pricing{max-width:780px;margin:0 auto;padding:8px 0 32px}'
            . '.apd-price-grid{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));margin:0 0 20px}'
            . '.apd-price-card{border:1px solid #e5e7eb;border-radius:12px;padding:16px;background:#fff}'
            . '.apd-price-card.lead{border-left:4px solid var(--c,#0f766e)}'
            . '.apd-price-card h2{margin:0 0 6px;font-size:18px}'
            . '.apd-price-card .amt{font-size:22px;font-weight:700;margin:0 0 8px}'
            . '.apd-price-card p{margin:0;color:#4b5563;line-height:1.5}'
            . '.apd-pricing h2{font-size:20px;margin:24px 0 8px}'
            . '.apd-pricing p{line-height:1.55}'
            . '.apd-pricing .apd-actions{margin-top:24px}'
            . '.apd-feat-wrap{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));margin:20px 0}'
            . '.apd-feat{border:1px solid #e5e7eb;border-radius:12px;padding:16px;background:#fff}'
            . '.apd-feat h2{font-size:17px;margin:0 0 8px}'
            . '.apd-feat ul{margin:0;padding:0 0 0 1.15em;line-height:1.5}'
            . '.apd-feat li{margin:0 0 6px}'
            . '.apd-addon{border:1px solid #e5e7eb;border-radius:12px;padding:16px;background:#fff;margin:20px 0}'
            . '.apd-addon h2{font-size:17px;margin:0 0 8px}'
            . '</style>';
    }
}



if (!function_exists('apd_sites_featured_offer_html')) {
    /**
     * Launch-special featured line and standalone add-on box.
     * Hidden until billing is on, like the first-year special.
     */
    function apd_sites_featured_offer_html(array $offer): string
    {
        if (empty($offer['billing_on'])) {
            return '';
        }
        $tx = static function (string $english) use ($offer): string {
            $translated = function_exists('apd_sites_t') ? apd_sites_t($english) : $english;
            return function_exists('apd_sites_pricing_fill')
                ? apd_sites_pricing_fill($translated, $offer)
                : $translated;
        };
        $html = '';
        if (!empty($offer['launch_featured'])) {
            $html .= '<p>' . esc_html($tx((string) $offer['launch_featured'])) . '</p>';
        }
        $html .= '<div class="apd-addon">';
        $html .= '<h2>' . esc_html($tx((string) ($offer['addon_title'] ?? 'Featured listing'))) . '</h2>';
        $html .= '<p>' . esc_html($tx((string) ($offer['addon_intro'] ?? ''))) . '</p>';
        if (!empty($offer['show_amounts'])) {
            $html .= '<p class="amt"><strong>' . esc_html($tx((string) ($offer['addon_yearly'] ?? ''))) . '</strong></p>';
            $html .= '<p>' . esc_html($tx((string) ($offer['addon_launch'] ?? ''))) . '</p>';
        }
        $html .= '<p>' . esc_html($tx((string) ($offer['addon_bundle'] ?? ''))) . '</p>';
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('apd_sites_features_html')) {
    /**
     * The three "what you get" lists, with host words filled in.
     */
    function apd_sites_features_html(array $offer): string
    {
        $tx = static function (string $english) use ($offer): string {
            $translated = function_exists('apd_sites_t') ? apd_sites_t($english) : $english;
            return function_exists('apd_sites_pricing_fill')
                ? apd_sites_pricing_fill($translated, $offer)
                : $translated;
        };
        $groups = array(
            'feat_paid'  => isset($offer['features']['paid']) ? $offer['features']['paid'] : array(),
            'feat_trial' => isset($offer['features']['trial']) ? $offer['features']['trial'] : array(),
            'feat_basic' => isset($offer['features']['basic']) ? $offer['features']['basic'] : array(),
        );
        $html = '<div class="apd-feat-wrap">';
        foreach ($groups as $heading_key => $items) {
            $heading = (string) ($offer[$heading_key] ?? '');
            $html   .= '<div class="apd-feat"><h2>' . esc_html($tx($heading)) . '</h2><ul>';
            foreach ($items as $item) {
                $html .= '<li>' . esc_html($tx((string) $item)) . '</li>';
            }
            $html .= '</ul></div>';
        }
        return $html . '</div>';
    }
}

if (!function_exists('apd_sites_plan_card_html')) {
    /**
     * The plan block shown on the publish step and reused on the plans page.
     */
    function apd_sites_plan_card_html(array $offer, bool $with_link = true): string
    {
        $t = function_exists('apd_sites_t') ? 'apd_sites_t' : static function ($s, $vars = array()) {
            return apd_sites_pricing_fill($s, array_merge($vars, array(
                'brand'    => $vars['brand'] ?? '',
                'audience' => $vars['trade'] ?? '',
                'example'  => $vars['example'] ?? '',
            )));
        };
        // Translate the catalog string first, then fill host-specific words.
        $tx = static function (string $english) use ($offer): string {
            $translated = function_exists('apd_sites_t') ? apd_sites_t($english) : $english;
            return function_exists('apd_sites_pricing_fill')
                ? apd_sites_pricing_fill($translated, $offer)
                : $translated;
        };

        $html  = '<div class="apd-plan">';
        $html .= '<p><strong>' . esc_html($tx($offer['plan_text'])) . '</strong></p>';
        $html .= '<p>' . esc_html($tx($offer['trial'])) . '</p>';
        if (!empty($offer['show_amounts']) && !empty($offer['billing_on'])) {
            $html .= '<p>' . esc_html($tx($offer['launch_note'])) . '</p>';
            if (function_exists('apd_sites_featured_offer_html')) {
                $html .= apd_sites_featured_offer_html($offer);
            }
        }
        if (!empty($offer['tax_note'])) {
            $html .= '<p>' . esc_html($tx($offer['tax_note'])) . '</p>';
        }
        $html .= '<p>' . esc_html($tx($offer['reminders'])) . '</p>';
        $html .= '<p><strong>' . esc_html($tx($offer['domain_title'])) . '</strong> '
            . esc_html($tx($offer['domain'])) . '</p>';
        if (function_exists('apd_sites_features_html')) {
            $html .= apd_sites_features_html($offer);
        }
        if ($with_link && function_exists('apd_sites_pricing_url')) {
            $html .= '<p><a href="' . esc_url(apd_sites_pricing_url()) . '">'
                . esc_html(function_exists('apd_sites_t') ? apd_sites_t('See plans') : 'See plans')
                . '</a></p>';
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('apd_sites_pricing_page_body')) {
    function apd_sites_pricing_page_body(array $offer): string
    {
        $tx = static function (string $english) use ($offer): string {
            $translated = function_exists('apd_sites_t') ? apd_sites_t($english) : $english;
            return function_exists('apd_sites_pricing_fill')
                ? apd_sites_pricing_fill($translated, $offer)
                : $translated;
        };

        $body  = '<div class="apd-pricing">';
        $body .= '<h1>' . esc_html($tx($offer['title'])) . '</h1>';
        $body .= '<p class="sub">' . esc_html($tx($offer['intro'])) . '</p>';

        if (!empty($offer['show_amounts'])) {
            $body .= '<div class="apd-price-grid">';
            $body .= '<div class="apd-price-card lead"><h2>' . esc_html($tx($offer['yearly_label'])) . '</h2>'
                . '<p class="amt">' . esc_html($tx($offer['yearly'])) . '</p></div>';
            $body .= '<div class="apd-price-card"><h2>' . esc_html($tx($offer['monthly_label'])) . '</h2>'
                . '<p class="amt">' . esc_html($tx($offer['monthly'])) . '</p></div>';
            $body .= '</div>';
            if (!empty($offer['billing_on'])) {
                $body .= '<p>' . esc_html($tx($offer['launch_note'])) . '</p>';
                if (function_exists('apd_sites_featured_offer_html')) {
                    $body .= apd_sites_featured_offer_html($offer);
                }
            }
            if (!empty($offer['tax_note'])) {
                $body .= '<p>' . esc_html($tx($offer['tax_note'])) . '</p>';
            }
        } else {
            $body .= '<div class="apd-plan"><p><strong>' . esc_html($tx($offer['coming_soon'])) . '</strong></p></div>';
        }

        $body .= '<h2>' . esc_html($tx($offer['trial_title'])) . '</h2>';
        $body .= '<p>' . esc_html($tx($offer['trial'])) . '</p>';
        $body .= '<p>' . esc_html($tx($offer['reminders'])) . '</p>';

        $body .= '<h2>' . esc_html($tx($offer['domain_title'])) . '</h2>';
        $body .= '<p>' . esc_html($tx($offer['domain'])) . '</p>';

        if (function_exists('apd_sites_features_html')) {
            $body .= apd_sites_features_html($offer);
        }

        $login = '/login/';
        if (function_exists('apd_sites_config_get')) {
            $login = (string) apd_sites_config_get('login_path', $login);
        }
        if (function_exists('home_url') && 0 === strpos($login, '/')) {
            $login = home_url($login);
        }
        $body .= '<div class="apd-actions"><a class="btn apd-primary" href="' . esc_url($login) . '">'
            . esc_html(function_exists('apd_sites_t') ? apd_sites_t('Start a website') : 'Start a website')
            . '</a></div>';
        $body .= '</div>';
        return $body;
    }
}

if (!function_exists('apd_sites_handle_pricing')) {
    function apd_sites_handle_pricing(array $route): void
    {
        $lang = isset($route['lang']) ? strtolower(trim((string) $route['lang'])) : '';
        if ('' !== $lang && 'en' !== $lang && !apd_sites_pricing_lang_allowed($lang)) {
            apd_sites_send_404();
            return;
        }
        if ('' !== $lang && 'en' !== $lang) {
            // Honour the URL language for this request (cookie still wins in
            // apd_sites_lang() when set; the path is a fallback).
            if (empty($_COOKIE['catx_lang']) && function_exists('apd_sites_i18n_normalize')) {
                // Temporarily expose the path language through the existing helper
                // by setting a request-local cookie value only if none exists.
                $_COOKIE['catx_lang'] = $lang;
            }
        }

        $offer = function_exists('apd_sites_pricing_offer')
            ? apd_sites_pricing_offer()
            : array();
        $title = function_exists('apd_sites_pricing_fill')
            ? apd_sites_pricing_fill(
                function_exists('apd_sites_t') ? apd_sites_t((string) ($offer['title'] ?? 'Website plans')) : (string) ($offer['title'] ?? 'Website plans'),
                $offer
            )
            : 'Website plans';
        $desc = function_exists('apd_sites_pricing_fill')
            ? apd_sites_pricing_fill(
                function_exists('apd_sites_t') ? apd_sites_t((string) ($offer['intro'] ?? '')) : (string) ($offer['intro'] ?? ''),
                $offer
            )
            : '';

        $index = apd_sites_pricing_indexable();
        if (!$index && function_exists('header') && !headers_sent()) {
            header('X-Robots-Tag: noindex, follow');
        }

        $html = apd_sites_pricing_css();
        if (function_exists('apd_sites_i18n_boot_script')) {
            $html .= apd_sites_i18n_boot_script();
        }
        $html .= apd_sites_pricing_page_body($offer);

        if (function_exists('apd_layout')) {
            apd_layout($title, $html, function_exists('home_url') ? home_url('/') : '/', $desc, $index);
            return;
        }
        echo $html;
    }
}

if (!function_exists('apd_sites_render_basic_page')) {
    /**
     * Free basic page shown after an unpaid trial ends (billing on).
     *
     * @param array<string,mixed> $data
     * @param array<string,mixed> $row
     */
    function apd_sites_render_basic_page(object $listing, array $data, array $row, string $banner = ''): void
    {
        $name  = trim((string) ($data['name'] ?? ($listing->name ?? 'Business')));
        $phone = trim((string) ($data['phone'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $area  = trim((string) ($data['suburb'] ?? ($data['city'] ?? '')));
        $hours = trim((string) ($data['hours'] ?? ''));
        $about = trim((string) ($data['about'] ?? ($data['bio'] ?? '')));
        if (function_exists('mb_strlen') && mb_strlen($about) > 400) {
            $about = mb_substr($about, 0, 400) . '…';
        } elseif (strlen($about) > 400) {
            $about = substr($about, 0, 400) . '...';
        }
        $credit = 'Website by aussieplatform.app';
        if (function_exists('apd_sites_config_get')) {
            $credit = (string) apd_sites_config_get('credit', $credit);
        }
        $title = $name !== '' ? $name : 'Business';
        if (function_exists('header') && !headers_sent()) {
            header('X-Robots-Tag: noindex, follow');
        }
        $esc = static function ($v): string {
            return function_exists('esc_html') ? esc_html((string) $v) : htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $url = static function ($v): string {
            return function_exists('esc_url') ? esc_url((string) $v) : htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        };

        echo '<!DOCTYPE html><html lang="' . $esc(function_exists('apd_sites_i18n_locale') ? apd_sites_i18n_locale() : 'en-AU') . '"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<meta name="robots" content="noindex,follow">'
            . '<title>' . $esc($title) . '</title>'
            . '<style>body{font:16px/1.5 system-ui,sans-serif;margin:0;color:#1f2937;background:#f8fafc}'
            . '.wrap{max-width:640px;margin:0 auto;padding:32px 16px}'
            . 'h1{margin:0 0 8px;font-size:28px}'
            . 'p{margin:0 0 10px}'
            . '.credit{margin-top:28px;color:#6b7280;font-size:13px}'
            . '.apd-site-banner{background:#fff7ed;border:1px solid #fdba74;border-radius:10px;padding:10px 12px;margin:0 0 16px}'
            . '</style></head><body><div class="wrap">';
        if ('' !== $banner) {
            echo $banner;
        }
        echo '<h1>' . $esc($name) . '</h1>';
        if ('' !== $area) {
            echo '<p>' . $esc($area) . '</p>';
        }
        if ('' !== $phone) {
            echo '<p><a href="tel:' . $url($phone) . '">' . $esc($phone) . '</a></p>';
        }
        if ('' !== $email) {
            echo '<p><a href="mailto:' . $url($email) . '">' . $esc($email) . '</a></p>';
        }
        if ('' !== $hours) {
            echo '<p>' . $esc($hours) . '</p>';
        }
        if ('' !== $about) {
            echo '<p>' . $esc($about) . '</p>';
        }
        echo '<p class="credit">' . $esc($credit) . '</p>';
        echo '</div></body></html>';
    }
}

if (!function_exists('apd_sites_register_pricing_sitemap_provider')) {
    /**
     * Register the plans-page sitemap only when indexing and SEO are on.
     */
    function apd_sites_register_pricing_sitemap_provider(): void
    {
        if (!function_exists('apd_sites_pricing_indexable') || !apd_sites_pricing_indexable()) {
            return;
        }
        if (!function_exists('wp_register_sitemap_provider') || !class_exists('WP_Sitemaps_Provider')) {
            return;
        }
        if (!class_exists('APD_Pricing_Sitemaps_Provider')) {
            class APD_Pricing_Sitemaps_Provider extends WP_Sitemaps_Provider
            {
                public function __construct()
                {
                    $this->name        = 'apd-pricing';
                    $this->object_type = 'apd-pricing';
                }

                public function get_url_list($page_num, $object_subtype = ''): array
                {
                    if (!function_exists('apd_sites_pricing_indexable') || !apd_sites_pricing_indexable()) {
                        return array();
                    }
                    $entries = array(
                        array('loc' => home_url('/website-builder/pricing/')),
                    );
                    if (function_exists('apd_sites_content_langs')) {
                        foreach (apd_sites_content_langs() as $code) {
                            $entries[] = array('loc' => home_url('/website-builder/pricing/' . $code . '/'));
                        }
                    }
                    return $entries;
                }

                public function get_max_num_pages($object_subtype = ''): int
                {
                    if (!function_exists('apd_sites_pricing_indexable') || !apd_sites_pricing_indexable()) {
                        return 0;
                    }
                    return 1;
                }
            }
        }
        wp_register_sitemap_provider('apd-pricing', new APD_Pricing_Sitemaps_Provider());
    }
}

if (function_exists('add_action')) {
    add_action('init', 'apd_sites_register_pricing_sitemap_provider', 21);
}
