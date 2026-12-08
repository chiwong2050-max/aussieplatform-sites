<?php
/**
 * Featured directory listing: launch-special perk and standalone add-on.
 *
 * Nothing is applied to live listings, and no prices are shown, unless
 * APD_SITES_BILLING is on. Near me / distance results are never reordered.
 */

if (!function_exists('apd_sites_featured_billing_on')) {
    function apd_sites_featured_billing_on($billing_on = null): bool
    {
        if (null !== $billing_on) {
            return (bool) $billing_on;
        }
        return function_exists('apd_sites_billing_on') && apd_sites_billing_on();
    }
}

if (!function_exists('apd_sites_featured_has_us_prices')) {
    /**
     * US add-on amounts are only used when they already exist in config.
     */
    function apd_sites_featured_has_us_prices($cfg = null): bool
    {
        $cfg = function_exists('apd_sites_pricing_config') ? apd_sites_pricing_config($cfg) : (array) $cfg;
        $y   = trim((string) ($cfg['featured_price_us'] ?? ($cfg['prices']['featured'] ?? '')));
        $l   = trim((string) ($cfg['featured_launch_price_us'] ?? ($cfg['prices']['featured_launch'] ?? '')));
        return '' !== $y && '' !== $l && ctype_digit($y) && ctype_digit($l);
    }
}

if (!function_exists('apd_sites_featured_copy')) {
    /**
     * English catalog strings for the launch perk and the standalone add-on.
     *
     * @return array<string,string>
     */
    function apd_sites_featured_copy($cfg = null, $billing_on = null): array
    {
        $cfg      = function_exists('apd_sites_pricing_config') ? apd_sites_pricing_config($cfg) : (array) $cfg;
        $is_us    = function_exists('apd_sites_pricing_is_us') && apd_sites_pricing_is_us($cfg);
        $currency = function_exists('apd_sites_pricing_currency') ? apd_sites_pricing_currency($cfg) : 'A$';
        $yearly  = 'A$19 a year (GST included)';
        $launch  = 'Launch special: A$9 for the first year, then A$19 a year after that.';
        if ($is_us && apd_sites_featured_has_us_prices($cfg)) {
            $y = (string) ($cfg['featured_price_us'] ?? ($cfg['prices']['featured'] ?? '15'));
            $l = (string) ($cfg['featured_launch_price_us'] ?? ($cfg['prices']['featured_launch'] ?? '7'));
            $yearly = $currency . $y . ' a year';
            $launch = 'Launch special: ' . $currency . $l . ' for the first year, then ' . $currency . $y . ' a year after that.';
        }

        return array(
            'launch_featured' => 'Launch special: featured listing in the {brand} directory for your first 12 months',
            'addon_title'     => 'Featured listing',
            'addon_intro'     => 'You can get a Featured listing in the {brand} directory without building a website. Featured listings appear first in area and category results, with a Featured badge. Near me results stay sorted by distance.',
            'addon_yearly'    => $yearly,
            'addon_launch'    => $launch,
            'addon_bundle'    => 'It is also included free for your first 12 months when you take the yearly website launch special.',
            'badge'           => 'Featured',
        );
    }
}

if (!function_exists('apd_sites_featured_until_from')) {
    /**
     * 12 months from a paid timestamp (MySQL datetime or unix time).
     */
    function apd_sites_featured_until_from($paid_at): string
    {
        if (is_numeric($paid_at)) {
            $ts = (int) $paid_at;
        } else {
            $ts = strtotime((string) $paid_at);
        }
        if (!$ts) {
            $ts = time();
        }
        return gmdate('Y-m-d H:i:s', strtotime('+12 months', $ts));
    }
}

if (!function_exists('apd_sites_featured_is_current')) {
    /**
     * Whether a grant is still in date at $now (unix time).
     */
    function apd_sites_featured_is_current(string $until, $now = null): bool
    {
        $end = strtotime($until);
        if (!$end) {
            return false;
        }
        $now = null === $now ? time() : (int) $now;
        return $end > $now;
    }
}

if (!function_exists('apd_sites_featured_sources')) {
    /** @return list<string> */
    function apd_sites_featured_sources(): array
    {
        return array('launch_special', 'addon');
    }
}

if (!function_exists('apd_sites_featured_is_near_me_request')) {
    /**
     * Near me / distance sorts keep pure distance order. Featured is ignored there.
     */
    function apd_sites_featured_is_near_me_request($query = null): bool
    {
        if (function_exists('cxn_active') && cxn_active()) {
            return true;
        }
        $sort = '';
        if (isset($_GET['sort'])) {
            $sort = function_exists('wp_unslash') ? (string) wp_unslash($_GET['sort']) : (string) $_GET['sort'];
        }
        if ('near' === $sort || 'distance' === $sort || 'nearest' === $sort) {
            return true;
        }
        if (isset($_GET['cx_lat'], $_GET['cx_lng'])) {
            return true;
        }
        return false;
    }
}

if (!function_exists('apd_sites_listing_is_featured')) {
    /**
     * Live featured state: billing must be on, and a grant must still be in date.
     */
    function apd_sites_listing_is_featured(int $listing_id, $billing_on = null, $now = null): bool
    {
        if ($listing_id <= 0 || !apd_sites_featured_billing_on($billing_on)) {
            return false;
        }
        if (function_exists('apd_sites_featured_until')) {
            return '' !== apd_sites_featured_until($listing_id, $now);
        }
        return false;
    }
}
