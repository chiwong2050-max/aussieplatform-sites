<?php
/**
 * Shared IndexNow: tell the search engines (and the AI crawlers that read the
 * same feed) when a page is new or has changed.
 *
 * Rules kept here:
 *   - the key is read from the INDEXNOW_KEY environment variable, never stored
 *     in the repo; the key file is served by the server, this code never
 *     creates it;
 *   - URLs are batched, at most 100 per call and at most one call a minute;
 *   - nothing ever blocks a visitor: the post runs on shutdown, non-blocking;
 *   - failures are ignored (logged only);
 *   - noindex and thin pages are never pinged.
 *
 * The pure helpers live in src/indexnow.php and the queue lives in the WP
 * option apd_sites_indexnow_queue.
 */

if (!function_exists('apd_sites_indexnow_queue_key')) {
    function apd_sites_indexnow_queue_key(): string
    {
        return 'apd_sites_indexnow_queue';
    }
}

if (!function_exists('apd_sites_indexnow_active')) {
    /**
     * IndexNow may only run when indexing is switched on (so a noindex page is
     * never pinged) and a usable key exists. Cheap enough to call often.
     */
    function apd_sites_indexnow_active(): bool
    {
        if (!function_exists('apd_sites_indexing_on') || !apd_sites_indexing_on()) {
            return false;
        }
        return '' !== apd_sites_indexnow_key();
    }
}

if (!function_exists('apd_sites_indexnow_key')) {
    /**
     * The IndexNow key, from the environment only. Returns '' when there is no
     * usable key, in which case nothing is ever sent.
     *
     * Read order: INDEXNOW_KEY env var, $_SERVER, $_ENV, a constant, then the
     * apd_sites_indexnow_key filter. The value is never logged or stored.
     */
    function apd_sites_indexnow_key(): string
    {
        $key = '';
        if (function_exists('getenv')) {
            $value = getenv('INDEXNOW_KEY');
            if (is_string($value)) {
                $key = trim($value);
            }
        }
        if ('' === $key && isset($_SERVER['INDEXNOW_KEY']) && is_string($_SERVER['INDEXNOW_KEY'])) {
            $key = trim($_SERVER['INDEXNOW_KEY']);
        }
        if ('' === $key && isset($_ENV['INDEXNOW_KEY']) && is_string($_ENV['INDEXNOW_KEY'])) {
            $key = trim($_ENV['INDEXNOW_KEY']);
        }
        if ('' === $key && defined('INDEXNOW_KEY')) {
            $key = trim((string) INDEXNOW_KEY);
        }
        if (function_exists('apply_filters')) {
            $key = (string) apply_filters('apd_sites_indexnow_key', $key);
        }
        return apd_site_indexnow_key_ok($key) ? $key : '';
    }
}

if (!function_exists('apd_sites_indexnow_key_location')) {
    /**
     * Where the server already serves the key file, e.g.
     * https://aussieplatform.app/<key>.txt. This code never writes that file.
     */
    function apd_sites_indexnow_key_location(string $key): string
    {
        return rtrim((string) home_url('/'), '/') . '/' . $key . '.txt';
    }
}

if (!function_exists('apd_sites_indexnow_enqueue')) {
    /**
     * Add URLs to the queue. Fire-and-forget: a bad or missing key, or an
     * empty list, simply does nothing. The queue is capped so it can never
     * grow without bound.
     *
     * @param string[] $urls absolute URLs that are already known to be indexable.
     */
    function apd_sites_indexnow_enqueue(array $urls): void
    {
        if (!function_exists('get_option') || !function_exists('update_option')) {
            return;
        }
        if (!apd_sites_indexnow_active()) {
            return;
        }
        $batches = apd_site_indexnow_batch($urls, 1000);
        if (!$batches) {
            return;
        }
        $clean = array();
        foreach ($batches as $batch) {
            $clean = array_merge($clean, $batch);
        }

        $queue = get_option(apd_sites_indexnow_queue_key(), array());
        if (!is_array($queue)) {
            $queue = array();
        }
        $queue = array_values(array_unique(array_merge($queue, $clean)));
        if (count($queue) > 500) {
            $queue = array_slice($queue, 0, 500);
        }
        update_option(apd_sites_indexnow_queue_key(), $queue, false);
    }
}

if (!function_exists('apd_sites_indexnow_site_row')) {
    /**
     * Queue one mini-website from its stored row, but only when it is
     * indexable and not thin.
     *
     * @param array $row an apd_sites table row.
     */
    function apd_sites_indexnow_site_row(array $row): void
    {
        if (!function_exists('apd_sites_sitemap_site_indexable') || !apd_sites_sitemap_site_indexable($row)) {
            return;
        }
        $slug = (string) ($row['slug'] ?? '');
        if ('' === $slug) {
            return;
        }
        apd_sites_indexnow_enqueue(array(home_url('/site/' . $slug . '/')));
    }
}

if (!function_exists('apd_sites_indexnow_site')) {
    /**
     * Queue the mini-website for a listing. Called whenever a site is created
     * or its content changes.
     */
    function apd_sites_indexnow_site(int $listing_id): void
    {
        if (!function_exists('apd_sites_get_site_by_listing') || !apd_sites_indexnow_active()) {
            return;
        }
        $row = apd_sites_get_site_by_listing($listing_id);
        if (is_array($row)) {
            apd_sites_indexnow_site_row($row);
        }
    }
}

if (!function_exists('apd_sites_indexnow_site_by_id')) {
    /**
     * Queue the mini-website for a site id (used after an admin update, for
     * example approving a site or marking it paid).
     */
    function apd_sites_indexnow_site_by_id(int $site_id): void
    {
        global $wpdb;
        if (!isset($wpdb) || $site_id <= 0 || !function_exists('apd_sites_table') || !apd_sites_indexnow_active()) {
            return;
        }
        $row = $wpdb->get_row(
            $wpdb->prepare('SELECT * FROM ' . apd_sites_table() . ' WHERE id = %d LIMIT 1', $site_id),
            ARRAY_A
        );
        if (is_array($row)) {
            apd_sites_indexnow_site_row($row);
        }
    }
}

if (!function_exists('apd_sites_indexnow_flush')) {
    /**
     * Send at most 100 queued URLs, at most once a minute, without blocking.
     * Runs on shutdown, after the visitor's page has already been sent.
     */
    function apd_sites_indexnow_flush(): void
    {
        if (!function_exists('get_option') || !function_exists('wp_remote_post')) {
            return;
        }
        $key = apd_sites_indexnow_key();
        if ('' === $key) {
            return;
        }

        $queue = get_option(apd_sites_indexnow_queue_key(), array());
        if (!is_array($queue) || !$queue) {
            return;
        }

        $now  = time();
        $last = (int) get_transient('apd_sites_indexnow_last');
        if ($last > 0 && ($now - $last) < 60) {
            return; // at most one call per minute
        }

        $batches = apd_site_indexnow_batch($queue, apd_site_indexnow_max_urls());
        if (!$batches) {
            delete_option(apd_sites_indexnow_queue_key());
            return;
        }
        $urls = $batches[0];

        $host = apd_site_indexnow_host((string) home_url('/'));
        if ('' === $host) {
            return;
        }

        $payload = apd_site_indexnow_payload($host, $key, apd_sites_indexnow_key_location($key), $urls);
        $body    = function_exists('wp_json_encode') ? wp_json_encode($payload) : json_encode($payload);

        // Mark the attempt first so a slow endpoint cannot cause a burst.
        set_transient('apd_sites_indexnow_last', $now, 5 * MINUTE_IN_SECONDS);

        $response = wp_remote_post(apd_site_indexnow_endpoint(), array(
            'timeout'  => 5,
            'blocking' => false,
            'headers'  => array('Content-Type' => 'application/json; charset=utf-8'),
            'body'     => $body,
        ));
        if (function_exists('is_wp_error') && is_wp_error($response) && function_exists('error_log')) {
            // Ignore failures: log only, never surface to the visitor.
            error_log('apd-sites indexnow: ' . $response->get_error_message());
        }

        $remaining = array_values(array_diff($queue, $urls));
        if ($remaining) {
            update_option(apd_sites_indexnow_queue_key(), $remaining, false);
        } else {
            delete_option(apd_sites_indexnow_queue_key());
        }
    }
}

if (function_exists('add_action')) {
    add_action('shutdown', 'apd_sites_indexnow_flush', 20);
}
