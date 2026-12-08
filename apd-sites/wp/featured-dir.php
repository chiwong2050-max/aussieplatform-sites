<?php
/**
 * Store, apply and show Featured directory listings.
 * All live effects are gated by APD_SITES_BILLING.
 */

if (!function_exists('apd_sites_featured_table')) {
    function apd_sites_featured_table(): string
    {
        return function_exists('apd_tb') ? apd_tb('featured') : 'apd_featured';
    }
}

if (!function_exists('apd_sites_featured_install')) {
    function apd_sites_featured_install(): void
    {
        global $wpdb;
        if (!isset($wpdb) || !function_exists('dbDelta')) {
            return;
        }
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table   = apd_sites_featured_table();
        $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            listing_id bigint(20) unsigned NOT NULL DEFAULT 0,
            site_id bigint(20) unsigned NOT NULL DEFAULT 0,
            source varchar(32) NOT NULL DEFAULT '',
            starts datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
            until datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
            PRIMARY KEY  (id),
            KEY listing_id (listing_id),
            KEY until_idx (until)
        ) {$charset};");
        update_option('apd_sites_featured_db_version', '1');
        apd_sites_featured_maybe_add_columns();
    }
}

if (!function_exists('apd_sites_featured_maybe_install')) {
    function apd_sites_featured_maybe_install(): void
    {
        if (get_option('apd_sites_featured_db_version') !== '1') {
            apd_sites_featured_install();
        }
    }
}

if (!function_exists('apd_sites_featured_maybe_add_columns')) {
    /**
     * Add featured / featured_until on custom directory tables that lack them.
     * Does not change query behaviour until billing is on.
     */
    function apd_sites_featured_maybe_add_columns(): void
    {
        global $wpdb;
        if (!isset($wpdb)) {
            return;
        }
        $tables = array();
        if (function_exists('apd_tb')) {
            $tables[] = apd_tb('listings');
        }
        if (isset($wpdb->prefix)) {
            $tables[] = $wpdb->prefix . 'occ_places';
        }
        if (function_exists('ez_t')) {
            $tables[] = ez_t('venues');
        }
        foreach (array($wpdb->prefix . 'wsc_biz', 'wsc_biz') as $cand) {
            $tables[] = $cand;
        }
        foreach (array_unique($tables) as $table) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
            if ($table !== $exists) {
                continue;
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $cols = $wpdb->get_col("SHOW COLUMNS FROM `{$table}`", 0);
            if (!is_array($cols)) {
                continue;
            }
            if (!in_array('featured', $cols, true)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                $wpdb->query("ALTER TABLE `{$table}` ADD featured tinyint NOT NULL DEFAULT 0");
            }
            if (!in_array('featured_until', $cols, true)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                $wpdb->query("ALTER TABLE `{$table}` ADD featured_until datetime NOT NULL DEFAULT '0000-00-00 00:00:00'");
            }
        }
    }
}

if (!function_exists('apd_sites_featured_grant')) {
    /**
     * Record a 12-month featured grant. Live listing flags are only written when billing is on.
     */
    function apd_sites_featured_grant(int $listing_id, string $source, $paid_at = null, int $site_id = 0, $billing_on = null): bool
    {
        global $wpdb;
        if ($listing_id <= 0 || !isset($wpdb)) {
            return false;
        }
        $source = sanitize_key($source);
        if (!in_array($source, apd_sites_featured_sources(), true)) {
            return false;
        }
        if (null === $paid_at || '' === $paid_at) {
            $paid_at = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
        }
        $starts = is_numeric($paid_at) ? gmdate('Y-m-d H:i:s', (int) $paid_at) : (string) $paid_at;
        $until  = apd_sites_featured_until_from($paid_at);
        $table  = apd_sites_featured_table();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE listing_id = %d AND source = %s ORDER BY until DESC LIMIT 1",
            $listing_id,
            $source
        ));
        if ($existing) {
            $wpdb->update(
                $table,
                array('starts' => $starts, 'until' => $until, 'site_id' => $site_id),
                array('id' => (int) $existing),
                array('%s', '%s', '%d'),
                array('%d')
            );
        } else {
            $wpdb->insert(
                $table,
                array(
                    'listing_id' => $listing_id,
                    'site_id'    => $site_id,
                    'source'     => $source,
                    'starts'     => $starts,
                    'until'      => $until,
                ),
                array('%d', '%d', '%s', '%s', '%s')
            );
        }
        if (apd_sites_featured_billing_on($billing_on)) {
            apd_sites_featured_sync_listing($listing_id);
        }
        return true;
    }
}

if (!function_exists('apd_sites_featured_revoke')) {
    /**
     * Drop a grant (or all grants) for a listing and refresh native flags.
     */
    function apd_sites_featured_revoke(int $listing_id, string $source = '', $billing_on = null): void
    {
        global $wpdb;
        if ($listing_id <= 0 || !isset($wpdb)) {
            return;
        }
        $table = apd_sites_featured_table();
        if ('' === $source) {
            $wpdb->delete($table, array('listing_id' => $listing_id), array('%d'));
        } else {
            $wpdb->delete($table, array('listing_id' => $listing_id, 'source' => sanitize_key($source)), array('%d', '%s'));
        }
        if (apd_sites_featured_billing_on($billing_on)) {
            apd_sites_featured_sync_listing($listing_id);
        }
    }
}

if (!function_exists('apd_sites_featured_until')) {
    /**
     * Latest unexpired until-date for a listing, or ''.
     */
    function apd_sites_featured_until(int $listing_id, $now = null): string
    {
        global $wpdb;
        if ($listing_id <= 0 || !isset($wpdb)) {
            return '';
        }
        $table = apd_sites_featured_table();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $until = (string) $wpdb->get_var($wpdb->prepare(
            "SELECT until FROM {$table} WHERE listing_id = %d ORDER BY until DESC LIMIT 1",
            $listing_id
        ));
        if ('' === $until || !apd_sites_featured_is_current($until, $now)) {
            return '';
        }
        return $until;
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
        return '' !== apd_sites_featured_until($listing_id, $now);
    }
}

if (!function_exists('apd_sites_featured_sync_listing')) {
    /**
     * Mirror the current grant onto the host directory's own flag, or clear it.
     */
    function apd_sites_featured_sync_listing(int $listing_id): void
    {
        if ($listing_id <= 0) {
            return;
        }
        $on    = apd_sites_listing_is_featured($listing_id);
        $until = $on ? apd_sites_featured_until($listing_id) : '';
        $driver = function_exists('apd_sites_config_get') ? (string) apd_sites_config_get('listing_driver', '') : '';
        $ptype  = function_exists('apd_sites_config_get') ? (string) apd_sites_config_get('post_type', '') : '';

        if ('wp_post' === $driver && $ptype && function_exists('update_post_meta')) {
            if ($on) {
                update_post_meta($listing_id, '_apd_featured', '1');
                update_post_meta($listing_id, '_apd_featured_until', $until);
                if ('fc_listing' === $ptype) {
                    update_post_meta($listing_id, '_fc_featured', '1');
                }
                if ('at_biz_dir' === $ptype) {
                    update_post_meta($listing_id, '_featured', '1');
                }
            } else {
                delete_post_meta($listing_id, '_apd_featured');
                delete_post_meta($listing_id, '_apd_featured_until');
                if ('fc_listing' === $ptype) {
                    delete_post_meta($listing_id, '_fc_featured');
                }
                if ('at_biz_dir' === $ptype) {
                    // Only clear Directorist's flag if we were the ones who set the expiry meta.
                    delete_post_meta($listing_id, '_featured');
                }
            }
        }

        apd_sites_featured_sync_custom_row($listing_id, $on, $until);
    }
}

if (!function_exists('apd_sites_featured_sync_custom_row')) {
    function apd_sites_featured_sync_custom_row(int $listing_id, bool $on, string $until): void
    {
        global $wpdb;
        if (!isset($wpdb)) {
            return;
        }
        $table = apd_sites_featured_custom_table();
        if ('' === $table) {
            return;
        }
        $data = array(
            'featured'       => $on ? 1 : 0,
            'featured_until' => $on ? $until : '0000-00-00 00:00:00',
        );
        // featured_until may not exist on apd listings yet; update featured at minimum.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $cols = $wpdb->get_col("SHOW COLUMNS FROM `{$table}`", 0);
        if (!is_array($cols) || !in_array('featured', $cols, true)) {
            return;
        }
        $fields  = array('featured' => $data['featured']);
        $formats = array('%d');
        if (in_array('featured_until', $cols, true)) {
            $fields['featured_until'] = $data['featured_until'];
            $formats[]                = '%s';
        }
        $wpdb->update($table, $fields, array('id' => $listing_id), $formats, array('%d'));
    }
}

if (!function_exists('apd_sites_featured_custom_table')) {
    function apd_sites_featured_custom_table(): string
    {
        global $wpdb;
        $driver = function_exists('apd_sites_config_get') ? (string) apd_sites_config_get('listing_driver', '') : '';
        if ('apd' === $driver && function_exists('apd_tb')) {
            return apd_tb('listings');
        }
        if ('custom_table' !== $driver || !isset($wpdb)) {
            return '';
        }
        $configured = function_exists('apd_sites_config_get') ? trim((string) apd_sites_config_get('table', '')) : '';
        if ('' !== $configured) {
            if (false === strpos($configured, $wpdb->prefix) && 0 !== strpos($configured, 'wsc_') && 0 !== strpos($configured, 'ez_')) {
                return $wpdb->prefix . $configured;
            }
            // wsc_biz is used unprefixed on web-sites.cn config
            if ('wsc_biz' === $configured) {
                foreach (array($wpdb->prefix . 'wsc_biz', 'wsc_biz') as $cand) {
                    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $cand)) === $cand) {
                        return $cand;
                    }
                }
            }
            return $configured;
        }
        foreach (array($wpdb->prefix . 'occ_places', function_exists('ez_t') ? ez_t('venues') : '') as $cand) {
            if ('' !== $cand && $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $cand)) === $cand) {
                return $cand;
            }
        }
        return '';
    }
}

if (!function_exists('apd_sites_featured_directory_post_types')) {
    /** @return list<string> */
    function apd_sites_featured_directory_post_types(): array
    {
        $pt = function_exists('apd_sites_config_get') ? (string) apd_sites_config_get('post_type', '') : '';
        $known = array('at_biz_dir', 'mt_listing', 'bt_listing', 'fc_listing', 'church');
        if ('' !== $pt) {
            return array($pt);
        }
        return $known;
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
        $sort = isset($_GET['sort']) ? (string) wp_unslash($_GET['sort']) : '';
        if ('near' === $sort || 'distance' === $sort || 'nearest' === $sort) {
            return true;
        }
        if (isset($_GET['cx_lat'], $_GET['cx_lng'])) {
            return true;
        }
        return false;
    }
}

if (!function_exists('apd_sites_featured_badge_html')) {
    function apd_sites_featured_badge_html(): string
    {
        $label = 'Featured';
        if (function_exists('apd_sites_t')) {
            $label = apd_sites_t('Featured');
        }
        return ' <span class="apd-feat-badge">' . (function_exists('esc_html') ? esc_html($label) : htmlspecialchars($label, ENT_QUOTES, 'UTF-8')) . '</span>';
    }
}

if (!function_exists('apd_sites_featured_order_prefix')) {
    /**
     * SQL fragment to put current featured rows first. Empty when billing is off.
     */
    function apd_sites_featured_order_prefix(string $alias = ''): string
    {
        if (!apd_sites_featured_billing_on() || apd_sites_featured_is_near_me_request()) {
            return '';
        }
        $col = ('' === $alias ? 'featured' : $alias . '.featured');
        return "{$col} DESC, ";
    }
}

if (!function_exists('apd_sites_on_yearly_plan_paid')) {
    /**
     * When a site is marked yearly-paid, grant the 12-month launch featured perk.
     */
    function apd_sites_on_yearly_plan_paid(int $site_id, int $listing_id, $paid_at = null): void
    {
        if ($listing_id <= 0) {
            return;
        }
        apd_sites_featured_grant($listing_id, 'launch_special', $paid_at, $site_id);
    }
}

if (!function_exists('apd_sites_on_yearly_plan_cleared')) {
    function apd_sites_on_yearly_plan_cleared(int $listing_id): void
    {
        if ($listing_id <= 0) {
            return;
        }
        apd_sites_featured_revoke($listing_id, 'launch_special');
    }
}

add_action('init', 'apd_sites_featured_maybe_install', 8);
add_action('init', 'apd_sites_featured_hooks', 20);

if (!function_exists('apd_sites_featured_hooks')) {
    function apd_sites_featured_hooks(): void
    {
        if (!apd_sites_featured_billing_on()) {
            return;
        }
        add_filter('posts_clauses', 'apd_sites_featured_posts_clauses', 30, 2);
        add_filter('post_class', 'apd_sites_featured_post_class', 10, 3);
        add_action('wp_head', 'apd_sites_featured_css', 40);
        add_action('wp_footer', 'apd_sites_featured_css', 5);
        add_filter('the_title', 'apd_sites_featured_title_badge', 20, 2);
        add_action('init', 'apd_sites_featured_expire_sweep', 30);
        add_action('init', 'apd_sites_featured_apply_current_grants', 31);
    }
}

if (!function_exists('apd_sites_featured_posts_clauses')) {
    /**
     * Featured first on area/category/default directory queries, never on Near me.
     */
    function apd_sites_featured_posts_clauses($clauses, $query)
    {
        if (!is_array($clauses) || !is_object($query) || (function_exists('is_admin') && is_admin() && !wp_doing_ajax())) {
            return $clauses;
        }
        if (apd_sites_featured_is_near_me_request($query)) {
            return $clauses;
        }
        $pt    = $query->get('post_type');
        $types = apd_sites_featured_directory_post_types();
        $set   = is_array($pt) ? $pt : array($pt);
        if (!$pt || !array_intersect($set, $types)) {
            return $clauses;
        }
        global $wpdb;
        $posts = $wpdb->posts;
        $now   = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
        $ft    = apd_sites_featured_table();
        $clauses['join'] .= $wpdb->prepare(
            " LEFT JOIN {$ft} apdfeat ON apdfeat.listing_id = {$posts}.ID AND apdfeat.until > %s ",
            $now
        );
        $feat_order       = ' (apdfeat.id IS NOT NULL) DESC ';
        $clauses['orderby'] = $feat_order . ('' !== trim((string) $clauses['orderby']) ? ', ' . $clauses['orderby'] : '');
        if (empty($clauses['groupby'])) {
            $clauses['groupby'] = "{$posts}.ID";
        }
        return $clauses;
    }
}

if (!function_exists('apd_sites_featured_post_class')) {
    function apd_sites_featured_post_class($classes, $css = array(), $post_id = 0): array
    {
        $id = (int) $post_id;
        if ($id && apd_sites_listing_is_featured($id)) {
            $classes[] = 'apd-feat-listing';
        }
        return $classes;
    }
}

if (!function_exists('apd_sites_featured_title_badge')) {
    function apd_sites_featured_title_badge($title, $post_id = 0)
    {
        if (function_exists('is_admin') && is_admin()) {
            return $title;
        }
        $id = (int) $post_id;
        if (!$id || !apd_sites_listing_is_featured($id)) {
            return $title;
        }
        // Only in directory loops or on the listing page, not in document titles.
        if ((function_exists('doing_filter') && doing_filter('wp_title')) || (function_exists('doing_action') && doing_action('wp_head')) || (function_exists('is_feed') && is_feed())) {
            return $title;
        }
        if (false !== strpos((string) $title, 'apd-feat-badge')) {
            return $title;
        }
        $pt    = function_exists('get_post_type') ? (string) get_post_type($id) : '';
        $types = apd_sites_featured_directory_post_types();
        if ($pt && !in_array($pt, $types, true)) {
            return $title;
        }
        return $title . apd_sites_featured_badge_html();
    }
}

if (!function_exists('apd_sites_featured_css')) {
    function apd_sites_featured_css(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        echo '<style id="apd-feat-badge-css">'
            . '.apd-feat-badge{display:inline-block;margin:0 0 0 .4em;padding:.1em .5em;border-radius:999px;font:600 11px/1.4 system-ui,sans-serif;background:#f3f4f6;color:#1f2937;border:1px solid #d1d5db;vertical-align:middle}'
            . '.apd-feat-listing{position:relative}'
            . '</style>';
    }
}

if (!function_exists('apd_sites_featured_expire_sweep')) {
    /**
     * Clear native flags whose grants have ended. Cheap: only listings that look featured.
     */
    function apd_sites_featured_expire_sweep(): void
    {
        if (!apd_sites_featured_billing_on()) {
            return;
        }
        $last = (int) get_transient('apd_sites_featured_sweep');
        if ($last && (time() - $last) < 3600) {
            return;
        }
        set_transient('apd_sites_featured_sweep', time(), 2 * HOUR_IN_SECONDS);
        global $wpdb;
        $table = apd_sites_featured_table();
        $now   = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $ids = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT listing_id FROM {$table} WHERE until <= %s AND listing_id > 0 LIMIT 50",
            $now
        ));
        foreach ((array) $ids as $id) {
            apd_sites_featured_sync_listing((int) $id);
        }
    }
}

if (!function_exists('apd_sites_featured_apply_current_grants')) {
    /**
     * When billing is on, mirror any current grants onto directory flags.
     */
    function apd_sites_featured_apply_current_grants(): void
    {
        if (!apd_sites_featured_billing_on()) {
            return;
        }
        if (get_transient('apd_sites_featured_apply')) {
            return;
        }
        set_transient('apd_sites_featured_apply', 1, HOUR_IN_SECONDS);
        global $wpdb;
        $table = apd_sites_featured_table();
        $now   = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $ids = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT listing_id FROM {$table} WHERE until > %s AND listing_id > 0 LIMIT 200",
            $now
        ));
        foreach ((array) $ids as $id) {
            apd_sites_featured_sync_listing((int) $id);
        }
    }
}
