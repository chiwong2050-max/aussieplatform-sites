<?php
/**
 * Shared sitemap for every site that uses this plugin.
 *
 * Serves:
 *   /sitemap.xml          the sitemap index (always)
 *   /sitemap-<n>.xml      one file per 50,000 URLs
 *
 * Every <loc> carries the real date that page last changed (the database
 * updated date, never one shared "today"). Only indexable pages are listed.
 * The URL list is cached in a transient and the files are cached on disk, so
 * ordinary page requests never pay for this and the sitemap itself is cheap.
 *
 * The pure helpers live in src/sitemap.php.
 */

if (!function_exists('apd_sites_sitemap_index_file')) {
    function apd_sites_sitemap_index_file(): string
    {
        return 'sitemap.xml';
    }
}

if (!function_exists('apd_sites_sitemap_ttl')) {
    function apd_sites_sitemap_ttl(): int
    {
        return 21600; // 6 hours, same as the previous sitemap.
    }
}

if (!function_exists('apd_sites_sitemap_trade_state_url')) {
    function apd_sites_sitemap_trade_state_url(string $slug, string $state): string
    {
        return '/trade/' . $slug . '/' . strtolower($state) . '/';
    }
}

if (!function_exists('apd_sites_sitemap_trade_area_url')) {
    function apd_sites_sitemap_trade_area_url(string $slug, string $state, string $name, $postcode): string
    {
        return '/trade/' . $slug . '/' . strtolower($state) . '/' . apd_slug($name) . '-' . preg_replace('/[^0-9A-Za-z]/', '', (string) $postcode) . '/';
    }
}

if (!function_exists('apd_sites_sitemap_listing_indexable')) {
    /**
     * A listing page is indexable only when it has a contact and an address,
     * exactly as the directory always decided. Thin rows stay out.
     *
     * @param array $row a listings row (phone, website, address).
     */
    function apd_sites_sitemap_listing_indexable(array $row): bool
    {
        $contact = '' !== trim((string) ($row['phone'] ?? '')) || '' !== trim((string) ($row['website'] ?? ''));
        return $contact && '' !== trim((string) ($row['address'] ?? ''));
    }
}

if (!function_exists('apd_sites_sitemap_site_indexable')) {
    /**
     * A mini-website page is indexable only when indexing is switched on, the
     * site is live, it has a slug and it is not a thin page (no business name).
     *
     * @param array $row an apd_sites table row.
     */
    function apd_sites_sitemap_site_indexable(array $row): bool
    {
        if (!function_exists('apd_sites_indexing_on') || !apd_sites_indexing_on()) {
            return false;
        }
        if ('live' !== (string) ($row['status'] ?? '') || '' === trim((string) ($row['slug'] ?? ''))) {
            return false;
        }
        $data = json_decode((string) ($row['data'] ?? ''), true);
        if (!is_array($data)) {
            return false;
        }
        return '' !== trim((string) ($data['business_name'] ?? ''));
    }
}

if (!function_exists('apd_sites_sitemap_supported')) {
    /**
     * The shared sitemap is built from the aussieplatform directory core
     * (listings + suburbs tables, trades). Sites whose directory is a
     * different engine do not have these helpers; there the plugin leaves
     * /sitemap.xml alone so the site's own sitemap keeps working.
     * A site can force it off with define('APD_SITES_SITEMAP', false).
     */
    function apd_sites_sitemap_supported(): bool
    {
        if (defined('APD_SITES_SITEMAP') && !APD_SITES_SITEMAP) {
            return false;
        }
        foreach (array('apd_tb', 'apd_subt', 'apd_live_sql', 'apd_trades', 'apd_slug', 'apd_url', 'apd_area_url') as $fn) {
            if (!function_exists($fn)) {
                return false;
            }
        }
        global $wpdb;
        if (!isset($wpdb)) {
            return false;
        }
        static $tables_ok = null;
        if (null === $tables_ok) {
            $prev = $wpdb->suppress_errors(true);
            $l    = (string) apd_tb('listings');
            $s    = (string) apd_subt();
            $tables_ok = ('' !== $l && '' !== $s
                && $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $l)) === $l
                && $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $s)) === $s);
            $wpdb->suppress_errors($prev);
        }
        return (bool) $tables_ok;
    }
}

if (!function_exists('apd_sites_sitemap_collect')) {
    /**
     * Build every indexable URL with its real last-changed date.
     *
     * One query over the live listings plus one over the live sites. The rows
     * are grouped in PHP, so the whole sitemap costs two queries no matter how
     * many pages there are.
     *
     * @return array a list of apd_site_sitemap_entry() rows.
     */
    function apd_sites_sitemap_collect(): array
    {
        global $wpdb;
        if (!isset($wpdb) || !function_exists('home_url') || !apd_sites_sitemap_supported()) {
            return array();
        }

        $L    = apd_tb('listings');
        $S    = apd_subt();
        $live = apd_live_sql('l');

        $rows = $wpdb->get_results(
            "SELECT l.id, l.name, l.trades, l.suburb_id, l.updated, l.phone, l.website, l.address,
                    s.state AS st, s.name AS suburb_name, s.postcode AS postcode
             FROM $L l LEFT JOIN $S s ON s.id = l.suburb_id
             WHERE $live",
            ARRAY_A
        );
        if (!is_array($rows)) {
            $rows = array();
        }

        $min = function_exists('apd_min_list_index') ? (int) apd_min_list_index() : 3;
        if ($min < 1) {
            $min = 1;
        }

        $tradeCount = array();
        $tradeMax   = array();
        $tsCount    = array();
        $tsMax      = array();
        $taCount    = array();
        $taMax      = array();
        $taInfo     = array();
        $areaCount  = array();
        $areaMax    = array();
        $areaInfo   = array();
        $allDates   = array();
        $entries    = array();

        foreach ($rows as $r) {
            $updated = apd_site_sitemap_norm_date($r['updated'] ?? '');
            if ('' !== $updated) {
                $allDates[] = $updated;
            }
            $sid = (int) ($r['suburb_id'] ?? 0);
            $st  = strtoupper(trim((string) ($r['st'] ?? '')));

            if ($sid > 0) {
                $areaCount[$sid] = ($areaCount[$sid] ?? 0) + 1;
                if ('' !== $updated && $updated > ($areaMax[$sid] ?? '')) {
                    $areaMax[$sid] = $updated;
                }
                if (!isset($areaInfo[$sid])) {
                    $areaInfo[$sid] = array(
                        'name'     => (string) ($r['suburb_name'] ?? ''),
                        'state'    => $st,
                        'postcode' => (string) ($r['postcode'] ?? ''),
                    );
                }
            }

            foreach (apd_sites_listing_trades((object) $r) as $slug) {
                $tradeCount[$slug] = ($tradeCount[$slug] ?? 0) + 1;
                if ('' !== $updated && $updated > ($tradeMax[$slug] ?? '')) {
                    $tradeMax[$slug] = $updated;
                }
                if ('' !== $st) {
                    $tsCount[$slug][$st] = ($tsCount[$slug][$st] ?? 0) + 1;
                    if ('' !== $updated && $updated > ($tsMax[$slug][$st] ?? '')) {
                        $tsMax[$slug][$st] = $updated;
                    }
                }
                if ($sid > 0) {
                    $key = $slug . '|' . $sid;
                    $taCount[$key] = ($taCount[$key] ?? 0) + 1;
                    if ('' !== $updated && $updated > ($taMax[$key] ?? '')) {
                        $taMax[$key] = $updated;
                    }
                    if (!isset($taInfo[$key])) {
                        $taInfo[$key] = array(
                            'slug'     => $slug,
                            'state'    => $st,
                            'name'     => (string) ($r['suburb_name'] ?? ''),
                            'postcode' => (string) ($r['postcode'] ?? ''),
                        );
                    }
                }
            }

            if (apd_sites_sitemap_listing_indexable($r)) {
                $entries[] = apd_site_sitemap_entry(
                    home_url(apd_url((object) $r)),
                    $updated,
                    'weekly',
                    '0.6'
                );
            }
        }

        // The home and the fixed pages follow the newest listing change.
        $siteLatest = apd_site_sitemap_latest($allDates);
        $entries[]  = apd_site_sitemap_entry(home_url('/'), $siteLatest, 'daily', '1.0');
        foreach (array('/trades/', '/about/', '/contact/', '/privacy/', '/terms/', '/rules/', '/faq/') as $path) {
            $entries[] = apd_site_sitemap_entry(home_url($path), $siteLatest, 'monthly', '0.5');
        }

        // Trade pages.
        foreach (apd_trades() as $slug => $label) {
            if (($tradeCount[$slug] ?? 0) >= $min) {
                $entries[] = apd_site_sitemap_entry(
                    home_url('/trade/' . apd_slug((string) $slug) . '/'),
                    $tradeMax[$slug] ?? '',
                    'daily',
                    '0.7'
                );
            }
        }

        // Trade + state pages.
        foreach ($tsCount as $slug => $states) {
            foreach ($states as $st => $count) {
                if ($count >= $min) {
                    $entries[] = apd_site_sitemap_entry(
                        home_url(apd_sites_sitemap_trade_state_url((string) $slug, (string) $st)),
                        $tsMax[$slug][$st] ?? '',
                        'daily',
                        '0.7'
                    );
                }
            }
        }

        // Trade + suburb pages.
        foreach ($taCount as $key => $count) {
            if ($count < $min || empty($taInfo[$key])) {
                continue;
            }
            $info = $taInfo[$key];
            $entries[] = apd_site_sitemap_entry(
                home_url(apd_sites_sitemap_trade_area_url($info['slug'], $info['state'], $info['name'], $info['postcode'])),
                $taMax[$key] ?? '',
                'daily',
                '0.8'
            );
        }

        // Suburb (area) pages.
        foreach ($areaCount as $sid => $count) {
            if ($count < $min || empty($areaInfo[$sid])) {
                continue;
            }
            $info = $areaInfo[$sid];
            $entries[] = apd_site_sitemap_entry(
                home_url(apd_area_url((object) array('state' => $info['state'], 'name' => $info['name'], 'postcode' => $info['postcode']))),
                $areaMax[$sid] ?? '',
                'weekly',
                '0.5'
            );
        }

        // Mini-websites, only when they are indexable and not thin.
        if (function_exists('apd_sites_table') && function_exists('apd_sites_indexing_on') && apd_sites_indexing_on()) {
            $sites = $wpdb->get_results("SELECT slug, data, updated, status FROM " . apd_sites_table() . " WHERE status = 'live'", ARRAY_A);
            foreach ((array) $sites as $site) {
                if (!apd_sites_sitemap_site_indexable($site)) {
                    continue;
                }
                $entries[] = apd_site_sitemap_entry(
                    home_url('/site/' . (string) $site['slug'] . '/'),
                    apd_site_sitemap_norm_date($site['updated'] ?? ''),
                    'weekly',
                    '0.6'
                );
            }
        }

        // De-duplicate by loc, keeping the first (highest priority) row.
        $seen = array();
        $out  = array();
        foreach ($entries as $entry) {
            $loc = (string) ($entry['loc'] ?? '');
            if ('' === $loc || isset($seen[$loc])) {
                continue;
            }
            $seen[$loc] = true;
            $out[]      = $entry;
        }
        return $out;
    }
}

if (!function_exists('apd_sites_sitemap_entries')) {
    /**
     * The collected URL list, cached for six hours so no page request pays for
     * the two queries.
     */
    function apd_sites_sitemap_entries(): array
    {
        if (!function_exists('get_transient')) {
            return apd_sites_sitemap_collect();
        }
        $cached = get_transient('apd_sites_sitemap_entries');
        if (is_array($cached)) {
            return $cached;
        }
        $entries = apd_sites_sitemap_collect();
        if ($entries) {
            set_transient('apd_sites_sitemap_entries', $entries, apd_sites_sitemap_ttl());
        }
        return $entries;
    }
}

if (!function_exists('apd_sites_sitemap_invalidate')) {
    /**
     * Drop the cached URL list so the next sitemap request rebuilds it. Called
     * whenever a page is created or changes.
     */
    function apd_sites_sitemap_invalidate(): void
    {
        if (function_exists('delete_transient')) {
            delete_transient('apd_sites_sitemap_entries');
        }
    }
}

if (!function_exists('apd_sites_page_changed')) {
    /**
     * One call for every place a page is created or its content or state
     * changes: refresh the cached sitemap and queue the page for IndexNow.
     *
     * IndexNow only ever queues here; it is sent later on shutdown, so a
     * visitor is never made to wait. Noindex or thin pages are skipped by the
     * indexability check inside the IndexNow helpers.
     *
     * @param int $listing_id The listing this site belongs to (create/content).
     * @param int $site_id    The site row id, when already known.
     */
    function apd_sites_page_changed(int $listing_id = 0, int $site_id = 0): void
    {
        if (function_exists('apd_sites_sitemap_invalidate')) {
            apd_sites_sitemap_invalidate();
        }
        if ($site_id > 0 && function_exists('apd_sites_indexnow_site_by_id')) {
            apd_sites_indexnow_site_by_id($site_id);
            return;
        }
        if ($listing_id > 0 && function_exists('apd_sites_indexnow_site')) {
            apd_sites_indexnow_site($listing_id);
        }
    }
}

if (!function_exists('apd_sites_sitemap_build')) {
    /**
     * Write the index and its child files under the web root.
     *
     * @return int the number of URLs written (0 on failure).
     */
    function apd_sites_sitemap_build(): int
    {
        if (!defined('ABSPATH') || !function_exists('home_url') || !apd_sites_sitemap_supported()) {
            return 0;
        }
        $entries = apd_sites_sitemap_entries();
        if (!$entries) {
            return 0;
        }

        $max  = apd_site_sitemap_max_urls();
        $base = rtrim((string) home_url('/'), '/') . '/';
        $chunks = apd_site_sitemap_chunk($entries, $max);
        $index_urls = array();
        foreach ($chunks as $i => $unused) {
            $index_urls[] = $base . 'sitemap-' . ($i + 1) . '.xml';
        }
        $files = apd_site_sitemap_plan($entries, $index_urls, $max);

        $dir  = rtrim(ABSPATH, '/') . '/';
        $ok   = true;
        $index = array();
        foreach ($files as $file) {
            $name = basename((string) parse_url($file['url'], PHP_URL_PATH));
            if ('' === $name) {
                $ok = false;
                continue;
            }
            $ok = (false !== @file_put_contents($dir . $name, apd_site_sitemap_urlset_xml($file['entries']))) && $ok;
            $index[] = array('loc' => $file['url'], 'lastmod' => $file['lastmod']);
        }

        $index_file = apd_sites_sitemap_index_file();
        $ok = (false !== @file_put_contents($dir . $index_file, apd_site_sitemap_index_xml($index))) && $ok;

        return $ok ? count($entries) : 0;
    }
}

if (!function_exists('apd_sites_sitemap_serve')) {
    /**
     * Serve /sitemap.xml and /sitemap-<n>.xml, refreshing the files when they
     * are older than the TTL. Runs before any older sitemap handler so this
     * fixed version wins. Falls through quietly when it cannot serve, so a
     * site that has another sitemap handler still gets one.
     */
    function apd_sites_sitemap_serve(): void
    {
        if (!defined('ABSPATH') || !function_exists('home_url')) {
            return;
        }
        if (function_exists('is_admin') && is_admin()) {
            return;
        }
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            return;
        }

        $path = function_exists('apd_site_request_path')
            ? apd_site_request_path((string) ($_SERVER['REQUEST_URI'] ?? ''))
            : (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);

        if (!apd_sites_sitemap_supported()) {
            return; // site has its own sitemap: leave it alone.
        }

        $file = '';
        if (preg_match('#^/sitemap\.xml/?$#', $path)) {
            $file = apd_sites_sitemap_index_file();
        } elseif (preg_match('#^/sitemap-(\d+)\.xml$#', $path, $m)) {
            $file = 'sitemap-' . (int) $m[1] . '.xml';
        } else {
            return;
        }

        $full = rtrim(ABSPATH, '/') . '/' . $file;
        if (!is_readable($full) || (time() - (int) filemtime($full)) > apd_sites_sitemap_ttl()) {
            apd_sites_sitemap_build();
        }
        if (!is_readable($full)) {
            return;
        }

        if (function_exists('header')) {
            header('Content-Type: application/xml; charset=UTF-8');
            header('Cache-Control: public, max-age=3600');
        }
        readfile($full);
        exit;
    }
}

if (function_exists('add_action')) {
    // Priority 3: before the older /sitemap.xml handler (priority 4).
    add_action('template_redirect', 'apd_sites_sitemap_serve', 3);
}
