<?php
/**
 * Custom-domain helpers for paid website-builder sites.
 *
 * Connecting a domain does not cost us money: the customer uses a domain
 * they already own (or buy from any registrar) and points it at us. SSL
 * is a free Let's Encrypt certificate. This file does not talk to nginx
 * or Cloudflare; the live hook-up stays a manual "on request" admin job
 * until APD_SITES_CUSTOM_DOMAIN is turned on and a hook-up script is ready.
 */

if (!function_exists('apd_sites_custom_domain_on')) {
    function apd_sites_custom_domain_on(): bool
    {
        return defined('APD_SITES_CUSTOM_DOMAIN') && APD_SITES_CUSTOM_DOMAIN;
    }
}

if (!function_exists('apd_sites_domain_normalise')) {
    /**
     * Strip a scheme, path and trailing dot. Lower-case host only.
     */
    function apd_sites_domain_normalise(string $raw): string
    {
        $raw = strtolower(trim($raw));
        $raw = preg_replace('/\s+/', '', $raw) ?? $raw;
        if ('' === $raw) {
            return '';
        }
        if (false !== strpos($raw, '://')) {
            $host = parse_url($raw, PHP_URL_HOST);
            return is_string($host) ? strtolower($host) : '';
        }
        $raw = preg_replace('#/.*$#', '', $raw) ?? $raw;
        $raw = preg_replace('/:\d+$/', '', $raw) ?? $raw;
        $raw = trim($raw, '.');
        return $raw;
    }
}

if (!function_exists('apd_sites_domain_validate')) {
    /**
     * @return string Normalised domain, or '' when invalid.
     */
    function apd_sites_domain_validate(string $raw): string
    {
        $host = apd_sites_domain_normalise($raw);
        if ('' === $host || strlen($host) > 253) {
            return '';
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return '';
        }
        if (in_array($host, array('localhost', 'local', 'invalid'), true)) {
            return '';
        }
        if (!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host)
            && !preg_match('/^xn--[a-z0-9-]+\./', $host)
        ) {
            // Allow punycode internationalised names that still look like hosts.
            if (!preg_match('/^(?:xn--[a-z0-9-]+|[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:xn--[a-z0-9-]+|[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))+[a-z]{2,63}$/', $host)) {
                return '';
            }
        }
        return $host;
    }
}

if (!function_exists('apd_sites_domain_is_ours')) {
    /**
     * True when the name is already one of our app hosts (or www).
     */
    function apd_sites_domain_is_ours(string $host, $cfg = null): bool
    {
        $host = apd_sites_domain_normalise($host);
        if ('' === $host) {
            return false;
        }
        $ours = array(
            'aussieplatform.app',
            'massagetherapy.place',
            'findacarer.app',
            'beautytherapy.app',
            'openchildcare.org',
            'ourfaith.app',
            'eatzap.app',
            'localaus.xyz',
            'localusa.app',
            'web-sites.cn',
            'australiaweb.net',
        );
        if (function_exists('home_url')) {
            $here = strtolower((string) (parse_url(home_url('/'), PHP_URL_HOST) ?: ''));
            if ('' !== $here) {
                $ours[] = $here;
            }
        }
        if (function_exists('apd_sites_pricing_config')) {
            $cfg = apd_sites_pricing_config($cfg);
            $brand = strtolower((string) ($cfg['brand'] ?? ''));
            if (false !== strpos($brand, '.')) {
                $ours[] = $brand;
            }
        }
        $bare = preg_replace('/^www\./', '', $host) ?? $host;
        foreach ($ours as $o) {
            $o = preg_replace('/^www\./', '', $o) ?? $o;
            if ($bare === $o || $host === $o || $host === 'www.' . $o) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('apd_sites_domain_status_allowed')) {
    /**
     * @return list<string>
     */
    function apd_sites_domain_status_allowed(): array
    {
        return array('', 'requested', 'pending', 'active', 'rejected');
    }
}

if (!function_exists('apd_sites_domain_status_ok')) {
    function apd_sites_domain_status_ok(string $status): bool
    {
        return in_array($status, apd_sites_domain_status_allowed(), true);
    }
}
