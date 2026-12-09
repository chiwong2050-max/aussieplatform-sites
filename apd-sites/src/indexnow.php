<?php
/**
 * Shared IndexNow helpers. Pure PHP, no WordPress dependency.
 *
 * IndexNow tells the search engines (Bing, Yandex, Seznam, Naver and the AI
 * crawlers that read the same feed) that a page is new or has changed. The
 * WordPress side (wp/indexnow.php) reads the key from the INDEXNOW_KEY
 * environment variable, keeps a small queue, and posts at most 100 URLs once a
 * minute without blocking a visitor.
 *
 * No key is ever stored here: the key lives only in the server environment.
 */

if (!function_exists('apd_site_indexnow_endpoint')) {
    function apd_site_indexnow_endpoint(): string
    {
        return 'https://api.indexnow.org/indexnow';
    }
}

if (!function_exists('apd_site_indexnow_max_urls')) {
    /**
     * IndexNow accepts at most 10,000 URLs per call. The plugin stays well
     * under that and sends at most 100 per call, as asked.
     */
    function apd_site_indexnow_max_urls(): int
    {
        return 100;
    }
}

if (!function_exists('apd_site_indexnow_eligible')) {
    /**
     * Only absolute http(s) URLs for indexable pages may be pinged. A page
     * that is noindex or thin must never be sent.
     *
     * @param mixed $url
     */
    function apd_site_indexnow_eligible($url, bool $indexable): bool
    {
        if (!$indexable) {
            return false;
        }
        $url = trim((string) $url);
        return (bool) preg_match('#^https?://#i', $url);
    }
}

if (!function_exists('apd_site_indexnow_batch')) {
    /**
     * Clean a URL list (absolute, unique, indexable already filtered by the
     * caller) and split it into batches of at most $max URLs.
     *
     * @return array[] a list of batches, each a list of absolute URLs.
     */
    function apd_site_indexnow_batch(array $urls, int $max = 0): array
    {
        $max = $max > 0 ? $max : apd_site_indexnow_max_urls();
        $clean = array();
        $seen  = array();
        foreach ($urls as $url) {
            $url = trim((string) $url);
            if ('' === $url || !preg_match('#^https?://#i', $url)) {
                continue;
            }
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $clean[]    = $url;
        }
        if (!$clean) {
            return array();
        }
        return array_chunk($clean, $max);
    }
}

if (!function_exists('apd_site_indexnow_host')) {
    /**
     * The host (no scheme, no path) that the JSON payload must carry.
     */
    function apd_site_indexnow_host(string $url): string
    {
        $parts = parse_url($url);
        $host  = is_array($parts) && isset($parts['host']) ? (string) $parts['host'] : '';
        return preg_replace('#^www\.#i', '', $host);
    }
}

if (!function_exists('apd_site_indexnow_payload')) {
    /**
     * The JSON body IndexNow expects:
     *   { host, key, keyLocation, urlList }
     *
     * @param string[] $urls
     */
    function apd_site_indexnow_payload(string $host, string $key, string $key_location, array $urls): array
    {
        return array(
            'host'        => (string) $host,
            'key'         => (string) $key,
            'keyLocation' => (string) $key_location,
            'urlList'     => array_values($urls),
        );
    }
}

if (!function_exists('apd_site_indexnow_key_ok')) {
    /**
     * IndexNow keys are 8 to 128 characters of a-z, 0-9 and dashes.
     */
    function apd_site_indexnow_key_ok(string $key): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9-]{8,128}$/', $key);
    }
}
