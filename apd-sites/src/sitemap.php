<?php
/**
 * Shared sitemap helpers. Pure PHP, no WordPress dependency.
 *
 * Every site that uses this plugin gets the same sitemap behaviour: one <loc>
 * per page, a real <lastmod> for each page taken from the date that page last
 * changed, an index when a single file would hold more than 50,000 URLs, and
 * only indexable pages.
 *
 * The WordPress side (wp/sitemap.php) collects the rows and calls these
 * helpers, so the fiddly parts can be unit tested without a running WordPress.
 */

if (!function_exists('apd_site_sitemap_max_urls')) {
    /**
     * The sitemaps.org limit: 50,000 URLs per file.
     */
    function apd_site_sitemap_max_urls(): int
    {
        return 50000;
    }
}

if (!function_exists('apd_site_sitemap_norm_date')) {
    /**
     * Normalise a stored date to the YYYY-MM-DD the sitemap expects.
     *
     * Accepts a MySQL datetime ('2026-01-02 09:00:00'), a plain date
     * ('2026-01-02') or a unix timestamp. Returns '' when the value is
     * missing or unusable, so a page with no real date simply has no
     * <lastmod> (never today's date for everything).
     *
     * @param mixed $value
     */
    function apd_site_sitemap_norm_date($value): string
    {
        if (null === $value || '' === $value) {
            return '';
        }
        if (is_int($value) || (is_string($value) && ctype_digit($value) && strlen($value) >= 9)) {
            $ts = (int) $value;
            return $ts > 0 ? gmdate('Y-m-d', $ts) : '';
        }
        $s = trim((string) $value);
        if ('' === $s) {
            return '';
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $s, $m)) {
            if ('0000' === $m[1]) {
                return '';
            }
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }
        $ts = strtotime($s);
        return $ts ? gmdate('Y-m-d', $ts) : '';
    }
}

if (!function_exists('apd_site_sitemap_latest')) {
    /**
     * The latest real date from a list. Used to date the aggregator pages
     * (home, trade, area) from the pages they actually list. '' when none.
     *
     * @param array $dates
     */
    function apd_site_sitemap_latest(array $dates): string
    {
        $max = '';
        foreach ($dates as $d) {
            $d = apd_site_sitemap_norm_date($d);
            if ('' !== $d && $d > $max) {
                $max = $d;
            }
        }
        return $max;
    }
}

if (!function_exists('apd_site_sitemap_chunk')) {
    /**
     * Split a list into chunks of at most $max URLs (50,000 by default).
     *
     * @return array[] a list of chunks, each a list of entries.
     */
    function apd_site_sitemap_chunk(array $urls, int $max = 0): array
    {
        $max = $max > 0 ? $max : apd_site_sitemap_max_urls();
        $urls = array_values($urls);
        if (!$urls) {
            return array();
        }
        return array_chunk($urls, $max);
    }
}

if (!function_exists('apd_site_sitemap_entry')) {
    /**
     * Build one <url> entry. lastmod is only added when a real date exists.
     *
     * @param mixed $priority
     */
    function apd_site_sitemap_entry(string $loc, string $lastmod = '', string $changefreq = '', $priority = null): array
    {
        $entry = array('loc' => trim($loc));
        $date  = apd_site_sitemap_norm_date($lastmod);
        if ('' !== $date) {
            $entry['lastmod'] = $date;
        }
        if ('' !== $changefreq) {
            $entry['changefreq'] = $changefreq;
        }
        if (null !== $priority && '' !== $priority) {
            $entry['priority'] = (string) $priority;
        }
        return $entry;
    }
}

if (!function_exists('apd_site_sitemap_xml_escape')) {
    function apd_site_sitemap_xml_escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('apd_site_sitemap_plan')) {
    /**
     * Group entries into sitemap files of at most $max URLs each.
     *
     * $index_urls holds the public URL of each file, in order. Each file
     * carries its own lastmod: the latest lastmod of the URLs it holds, which
     * is what the sitemap index must report.
     *
     * @param array $entries    The <url> entries.
     * @param array $index_urls The child sitemap URLs.
     * @return array[] a list of array( url, lastmod, entries ).
     */
    function apd_site_sitemap_plan(array $entries, array $index_urls, int $max = 0): array
    {
        $chunks = apd_site_sitemap_chunk($entries, $max);
        $index_urls = array_values($index_urls);
        $files = array();
        foreach ($chunks as $i => $chunk) {
            $lastmod = '';
            foreach ($chunk as $entry) {
                $d = isset($entry['lastmod']) ? (string) $entry['lastmod'] : '';
                if ('' !== $d && $d > $lastmod) {
                    $lastmod = $d;
                }
            }
            $files[] = array(
                'url'     => (string) ($index_urls[$i] ?? ''),
                'lastmod' => $lastmod,
                'entries' => $chunk,
            );
        }
        return $files;
    }
}

if (!function_exists('apd_site_sitemap_urlset_xml')) {
    /**
     * One sitemap file (a valid <urlset>).
     *
     * @param array $entries a list of apd_site_sitemap_entry() rows.
     */
    function apd_site_sitemap_urlset_xml(array $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($entries as $entry) {
            if (!isset($entry['loc']) || '' === (string) $entry['loc']) {
                continue;
            }
            $xml .= '  <url><loc>' . apd_site_sitemap_xml_escape((string) $entry['loc']) . '</loc>';
            if (!empty($entry['lastmod'])) {
                $xml .= '<lastmod>' . apd_site_sitemap_xml_escape((string) $entry['lastmod']) . '</lastmod>';
            }
            if (!empty($entry['changefreq'])) {
                $xml .= '<changefreq>' . apd_site_sitemap_xml_escape((string) $entry['changefreq']) . '</changefreq>';
            }
            if (isset($entry['priority']) && '' !== (string) $entry['priority']) {
                $xml .= '<priority>' . apd_site_sitemap_xml_escape((string) $entry['priority']) . '</priority>';
            }
            $xml .= '</url>' . "\n";
        }
        return $xml . '</urlset>';
    }
}

if (!function_exists('apd_site_sitemap_index_xml')) {
    /**
     * The sitemap index that points at every child file.
     *
     * @param array $entries a list of array( loc, lastmod ).
     */
    function apd_site_sitemap_index_xml(array $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($entries as $entry) {
            if (!isset($entry['loc']) || '' === (string) $entry['loc']) {
                continue;
            }
            $xml .= '  <sitemap><loc>' . apd_site_sitemap_xml_escape((string) $entry['loc']) . '</loc>';
            if (!empty($entry['lastmod'])) {
                $xml .= '<lastmod>' . apd_site_sitemap_xml_escape((string) $entry['lastmod']) . '</lastmod>';
            }
            $xml .= '</sitemap>' . "\n";
        }
        return $xml . '</sitemapindex>';
    }
}
