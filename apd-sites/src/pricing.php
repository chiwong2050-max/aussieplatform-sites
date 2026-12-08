<?php
/**
 * Plans, prices and trial wording for the website builder.
 *
 * Pure PHP, no WordPress dependency, so the copy can be unit tested.
 * Approved offer: lead with A$49 a year, or A$9 a month, with a 14-day
 * full trial. After the trial an unpaid site becomes a free basic page
 * with the host brand on it. A first-year launch special of A$39 is
 * shown only when payments are live. US prices are shown only when they
 * already exist in the host config.
 */

if (!function_exists('apd_sites_pricing_config')) {
    /**
     * @param array|null $cfg Optional host config override (tests).
     */
    function apd_sites_pricing_config($cfg = null): array
    {
        if (!is_array($cfg)) {
            $cfg = function_exists('apd_sites_config') ? apd_sites_config() : array();
        }
        if (!is_array($cfg)) {
            $cfg = array();
        }
        return $cfg;
    }
}

if (!function_exists('apd_sites_pricing_currency')) {
    function apd_sites_pricing_currency($cfg = null): string
    {
        $cfg = apd_sites_pricing_config($cfg);
        $cur = trim((string) ($cfg['currency'] ?? 'A$'));
        return '' !== $cur ? $cur : 'A$';
    }
}

if (!function_exists('apd_sites_pricing_is_us')) {
    function apd_sites_pricing_is_us($cfg = null): bool
    {
        $cfg = apd_sites_pricing_config($cfg);
        $spelling = strtolower((string) ($cfg['spelling'] ?? 'en-AU'));
        $locale   = strtolower((string) ($cfg['locale_en'] ?? 'en-AU'));
        $currency = apd_sites_pricing_currency($cfg);
        if ('en-us' === $spelling || 'en-us' === $locale) {
            return true;
        }
        if (0 === strpos($currency, 'US$')) {
            return true;
        }
        $brand = strtolower((string) ($cfg['brand'] ?? ''));
        return false !== strpos($brand, 'localusa') || false !== strpos($brand, 'usa.app');
    }
}

if (!function_exists('apd_sites_pricing_has_us_prices')) {
    /**
     * True only when the host config already names US prices.
     */
    function apd_sites_pricing_has_us_prices($cfg = null): bool
    {
        $cfg = apd_sites_pricing_config($cfg);
        foreach (array('yearly_price_us', 'monthly_price_us', 'launch_year_price_us', 'prices') as $key) {
            if (!isset($cfg[$key])) {
                continue;
            }
            $val = $cfg[$key];
            if (is_array($val) && $val) {
                return true;
            }
            if (is_numeric($val) && (float) $val > 0) {
                return true;
            }
            if (is_string($val) && '' !== trim($val)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('apd_sites_pricing_show_amounts')) {
    /**
     * Whether this host may show dollar amounts.
     * Local USA must not invent a US price.
     */
    function apd_sites_pricing_show_amounts($cfg = null): bool
    {
        $cfg = apd_sites_pricing_config($cfg);
        if (apd_sites_pricing_is_us($cfg)) {
            return apd_sites_pricing_has_us_prices($cfg);
        }
        return true;
    }
}

if (!function_exists('apd_sites_pricing_brand')) {
    function apd_sites_pricing_brand($cfg = null): string
    {
        $cfg = apd_sites_pricing_config($cfg);
        $title = trim((string) ($cfg['brand_title'] ?? ''));
        if ('' !== $title) {
            return $title;
        }
        $brand = trim((string) ($cfg['brand'] ?? 'Aussie Platform'));
        return '' !== $brand ? $brand : 'Aussie Platform';
    }
}

if (!function_exists('apd_sites_pricing_audience')) {
    /**
     * Plural business-type wording for this host.
     */
    function apd_sites_pricing_audience($cfg = null): string
    {
        $cfg = apd_sites_pricing_config($cfg);
        if (!empty($cfg['pricing_audience'])) {
            return trim((string) $cfg['pricing_audience']);
        }
        $family = strtolower(trim((string) ($cfg['default_writer_family'] ?? '')));
        $map    = array(
            'massage'    => 'massage therapists',
            'care'       => 'care services',
            'beauty'     => 'beauty therapists',
            'childcare'  => 'childcare services',
            'church'     => 'churches and places of worship',
            'restaurant' => 'restaurants and cafes',
            'pro'        => 'local businesses',
            'build'      => 'tradies and local businesses',
        );
        if (isset($map[$family])) {
            return $map[$family];
        }
        $fallback = trim((string) ($cfg['trade_fallback_label'] ?? 'local business'));
        if ('' === $fallback) {
            return 'local businesses';
        }
        if (preg_match('/(s|ses|ches|ches)$/i', $fallback)) {
            return $fallback;
        }
        return $fallback . 's';
    }
}

if (!function_exists('apd_sites_pricing_example_path')) {
    /**
     * Example address used by trial and free sites, e.g. massagetherapy.place/site/your-name/.
     */
    function apd_sites_pricing_example_path($cfg = null): string
    {
        $cfg  = apd_sites_pricing_config($cfg);
        $host = '';
        if (function_exists('home_url')) {
            $host = (string) (parse_url(home_url('/'), PHP_URL_HOST) ?: '');
        }
        if ('' === $host) {
            $brand = strtolower(trim((string) ($cfg['brand'] ?? '')));
            $known = array(
                'aussieplatform'       => 'aussieplatform.app',
                'aussieplatform.app'   => 'aussieplatform.app',
                'massagetherapy.place' => 'massagetherapy.place',
                'findacarer.app'       => 'findacarer.app',
                'beautytherapy.app'    => 'beautytherapy.app',
                'openchildcare.org'    => 'openchildcare.org',
                'ourfaith.app'         => 'ourfaith.app',
                'eatzap.app'           => 'eatzap.app',
                'localaus.xyz'         => 'localaus.xyz',
                'localusa.app'         => 'localusa.app',
                'web-sites.cn'         => 'web-sites.cn',
            );
            $host = $known[$brand] ?? ($brand !== '' ? $brand : 'aussieplatform.app');
        }
        $host = strtolower($host);
        return $host . '/site/your-name/';
    }
}


if (!function_exists('apd_sites_pricing_lang_feature')) {
    /**
     * Honest language-feature line for this host.
     */
    function apd_sites_pricing_lang_feature($cfg = null): string
    {
        $cfg = apd_sites_pricing_config($cfg);
        $langs = $cfg['content_langs'] ?? null;
        if (is_array($langs) && $langs) {
            $codes = array();
            foreach ($langs as $code) {
                $code = strtolower(trim((string) $code));
                if ('' !== $code && 'en' !== $code) {
                    $codes[] = $code;
                }
            }
            if (array('zh') === $codes) {
                return 'Other language versions, if you turn them on (English and Chinese)';
            }
        }
        return 'Other language versions, if you turn them on (English plus 15 other languages)';
    }
}

if (!function_exists('apd_sites_pricing_features')) {
    /**
     * Three feature lists, only for things the builder actually has today.
     * There is no map on generated sites, so maps are not listed.
     *
     * @return array{paid:list<string>,trial:list<string>,basic:list<string>}
     */
    function apd_sites_pricing_features($cfg = null): array
    {
        $langs = apd_sites_pricing_lang_feature($cfg);
        $paid = array(
            'Your own website at an address like {example}',
            'The design you choose',
            'Your photos, services, hours and contact details',
            'A short FAQ, written from what you enter',
            $langs,
            'Works on phones',
            'Served over HTTPS',
            'Google-ready titles and business markup',
            'You can edit it any time',
            'Connect your own domain on request, at no extra charge, with a free SSL certificate',
        );
        $trial = array(
            'The full website above, for 14 days',
            'No card is needed',
            'The site stays on this site\'s address (for example {example})',
            'Connecting your own domain is not included during the trial',
        );
        $basic = array(
            'If you do not continue with a paid plan, the site becomes a simple page at the same address',
            'It shows your business name, area, phone, email, hours and a short about, with {brand} branding that we keep',
            'You can still edit your details and upgrade later to restore the full website',
            'The chosen design, photos, services list, FAQ, other languages and a custom domain are not included on the basic page',
        );
        return array(
            'paid'  => $paid,
            'trial' => $trial,
            'basic' => $basic,
        );
    }
}

if (!function_exists('apd_sites_pricing_offer')) {
    /**
     * Structured offer used by the plans page and the publish step.
     *
     * @return array{
     *   show_amounts:bool,
     *   billing_on:bool,
     *   is_us:bool,
     *   currency:string,
     *   brand:string,
     *   audience:string,
     *   example:string,
     *   yearly:string,
     *   monthly:string,
     *   launch:string,
     *   plan_text:string,
     *   intro:string,
     *   title:string,
     *   trial:string,
     *   trial_title:string,
     *   reminders:string,
     *   domain_title:string,
     *   domain:string,
     *   yearly_label:string,
     *   monthly_label:string,
     *   coming_soon:string,
     *   launch_note:string
     * }
     */
    function apd_sites_pricing_offer($cfg = null, $billing_on = null): array
    {
        $cfg      = apd_sites_pricing_config($cfg);
        $brand    = apd_sites_pricing_brand($cfg);
        $audience = apd_sites_pricing_audience($cfg);
        $example  = apd_sites_pricing_example_path($cfg);
        $currency = apd_sites_pricing_currency($cfg);
        $is_us    = apd_sites_pricing_is_us($cfg);
        $show     = apd_sites_pricing_show_amounts($cfg);
        if (null === $billing_on) {
            $billing_on = function_exists('apd_sites_billing_on') && apd_sites_billing_on();
        }
        $billing_on = (bool) $billing_on;

        $yearly  = 'A$49 a year (GST included)';
        $monthly = 'A$9 a month (GST included)';
        $launch  = 'Early sign-ups pay A$39 for the first year, then A$49 a year after that.';
        $plan    = '14-day free trial, then A$49 a year or A$9 a month (GST included)';
        if ($show && $is_us && apd_sites_pricing_has_us_prices($cfg)) {
            // Only reached when config already has US figures.
            $y = $cfg['yearly_price_us'] ?? ($cfg['prices']['yearly'] ?? '');
            $m = $cfg['monthly_price_us'] ?? ($cfg['prices']['monthly'] ?? '');
            $l = $cfg['launch_year_price_us'] ?? ($cfg['prices']['launch_year'] ?? '');
            if ('' !== (string) $y && '' !== (string) $m) {
                $yearly  = $currency . $y . ' a year';
                $monthly = $currency . $m . ' a month';
                $plan    = '14-day free trial, then ' . $currency . $y . ' a year or ' . $currency . $m . ' a month';
            }
            if ('' !== (string) $l && '' !== (string) $y) {
                $launch = 'Early sign-ups pay ' . $currency . $l . ' for the first year, then ' . $currency . $y . ' a year after that.';
            }
        }

        $coming = 'US pricing coming soon.';
        $plan_text = $show ? $plan : '14-day free trial. US pricing coming soon.';

        $feat_copy = function_exists('apd_sites_featured_copy') ? apd_sites_featured_copy($cfg, $billing_on) : array();

        return array(
            'show_amounts'  => $show,
            'billing_on'    => $billing_on,
            'is_us'         => $is_us,
            'currency'      => $currency,
            'brand'         => $brand,
            'audience'      => $audience,
            'example'       => $example,
            'yearly'        => $yearly,
            'monthly'       => $monthly,
            'launch'        => $launch,
            'plan_text'     => $plan_text,
            'intro'         => 'Build a website for your {trade} on {brand}. Start with a 14-day free trial. No card is needed.',
            'title'         => 'Plans for your {trade} website',
            'trial_title'   => '14-day free trial',
            'trial'         => 'You get 14 days of the full website. After the trial, if you do not continue with a paid plan, the site becomes a free basic page with {brand} branding that we keep. You can still edit your details any time and upgrade later.',
            'reminders'     => 'If you signed up yourself, we will email you near the end of the trial. We do not send those reminders for sites we set up for you.',
            'domain_title'  => 'Connect your own domain',
            'domain'        => 'If you already have a domain, or you buy one from any registrar, you can point it at your paid website at no extra charge. We issue a free SSL certificate. Trial and free sites stay on this site\'s address, for example {example}. Domain connection is set up on request: tell us the domain and we will send you the DNS records to add (a CNAME or A record). We do not register or sell domains.',
            'yearly_label'  => 'Yearly plan',
            'monthly_label' => 'Monthly plan',
            'coming_soon'   => $coming,
            'launch_note'   => $launch,
            'tax_note'      => ($show && $is_us) ? 'Prices are in US dollars, plus any applicable sales tax.' : '',
            'features'      => function_exists('apd_sites_pricing_features') ? apd_sites_pricing_features($cfg) : array('paid' => array(), 'trial' => array(), 'basic' => array()),
            'feat_paid'     => 'Paid plan includes',
            'feat_trial'    => 'Free trial (14 days) includes',
            'feat_basic'    => 'Free basic page after the trial',
            'launch_featured' => $feat_copy['launch_featured'] ?? 'Launch special: featured listing in the {brand} directory for your first 12 months',
            'addon_title'     => $feat_copy['addon_title'] ?? 'Featured listing',
            'addon_intro'     => $feat_copy['addon_intro'] ?? 'You can get a Featured listing in the {brand} directory without building a website. Featured listings appear first in area and category results, with a Featured badge. Near me results stay sorted by distance.',
            'addon_yearly'    => $feat_copy['addon_yearly'] ?? 'A$19 a year (GST included)',
            'addon_launch'    => $feat_copy['addon_launch'] ?? 'Launch special: A$9 for the first year, then A$19 a year after that.',
            'addon_bundle'    => $feat_copy['addon_bundle'] ?? 'It is also included free for your first 12 months when you take the yearly website launch special.',
        );
    }
}

if (!function_exists('apd_sites_pricing_fill')) {
    /**
     * Fill {brand}, {trade} and {example} in a copy string.
     */
    function apd_sites_pricing_fill(string $text, array $offer): string
    {
        return strtr($text, array(
            '{brand}'   => (string) ($offer['brand'] ?? ''),
            '{trade}'   => (string) ($offer['audience'] ?? ''),
            '{example}' => (string) ($offer['example'] ?? ''),
        ));
    }
}

if (!function_exists('apd_site_trial_reminder_allowed')) {
    /**
     * Reminder emails may only go to people who signed up themselves,
     * never to sites we created for them (demos, imports, admin-made).
     */
    function apd_site_trial_reminder_allowed(bool $is_self_signup): bool
    {
        return $is_self_signup;
    }
}

if (!function_exists('apd_site_plan_is_paid')) {
    function apd_site_plan_is_paid(string $plan): bool
    {
        $plan = strtolower(trim($plan));
        return in_array($plan, array('paid', 'yearly', 'monthly'), true);
    }
}

if (!function_exists('apd_site_shows_basic_page')) {
    /**
     * After the trial, an unpaid live site becomes a free basic page
     * once billing is on. While billing is off the full site stays up
     * so demos and reviews are not cut short before payments exist.
     */
    function apd_site_shows_basic_page(string $status, string $trial_start, string $plan, int $now, bool $billing): bool
    {
        if (!$billing) {
            return false;
        }
        if (apd_site_plan_is_paid($plan)) {
            return false;
        }
        $state = apd_site_trial_state($status, $trial_start, $now, $billing);
        return 'expired' === $state;
    }
}
