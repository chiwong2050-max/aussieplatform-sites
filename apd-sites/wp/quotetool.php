<?php
/**
 * Tradie quote tool — WordPress layer (module of the APD Sites plugin).
 *
 * Everything here is registered only when the owner turns the module on with
 * APD_QUOTETOOL_ON (off by default). While it is off, this file only defines
 * plain functions: no hooks, no tables, no screens.
 *
 * Ported from the reference plugin plan (apps/web/docs/PLUGIN-PORT.md). The
 * maths and validation helpers live in src/quotetool-*.php as pure PHP.
 */

if (!function_exists('apd_tqt_enabled')) {
    /**
     * True only when the owner has switched the module on.
     */
    function apd_tqt_enabled(): bool
    {
        return defined('APD_QUOTETOOL_ON') && (bool) APD_QUOTETOOL_ON;
    }
}

if (!function_exists('apd_tqt_version')) {
    function apd_tqt_version(): string
    {
        return '1.0.0';
    }
}

if (!function_exists('apd_tqt_rest_namespace')) {
    function apd_tqt_rest_namespace(): string
    {
        return 'tqt/v1';
    }
}

if (!function_exists('apd_tqt_default_settings')) {
    /**
     * Default settings. Option names are all prefixed tqt_.
     *
     * @return array<string,mixed>
     */
    function apd_tqt_default_settings(): array
    {
        return array(
            'tqt_site_url'              => '',
            'tqt_default_country'       => 'Australia',
            'tqt_default_hourly_rate'   => 80,
            'tqt_default_call_out_fee'  => 0,
            'tqt_default_markup_percent' => 15,
            'tqt_default_gst_percent'   => 10,
            'tqt_default_terms_note'    => 'Estimate only. Final price may change after inspection. Work is carried out during normal business hours unless agreed otherwise.',
            'tqt_rate_limit_per_day'    => 5,
            'tqt_profanity_filter'      => 1,
            'tqt_admin_email'           => '',
        );
    }
}

if (!function_exists('apd_tqt_settings')) {
    /**
     * The saved settings, with the defaults filled in.
     *
     * @return array<string,mixed>
     */
    function apd_tqt_settings(): array
    {
        $defaults = apd_tqt_default_settings();
        if (!function_exists('get_option')) {
            return $defaults;
        }
        $out = array();
        foreach ($defaults as $key => $default) {
            $out[$key] = get_option($key, $default);
        }
        return $out;
    }
}

if (!function_exists('apd_tqt_site_url')) {
    /**
     * Canonical base URL for share links. Uses the setting, else home_url().
     */
    function apd_tqt_site_url(): string
    {
        $settings = apd_tqt_settings();
        $url = trim((string) ($settings['tqt_site_url'] ?? ''));
        if ('' !== $url) {
            return rtrim($url, '/') . '/';
        }
        if (function_exists('home_url')) {
            return home_url('/');
        }
        return '/';
    }
}

if (!function_exists('apd_tqt_sanitise_settings')) {
    /**
     * Clean a posted settings array. Only ever returns known keys.
     *
     * @return array<string,mixed>
     */
    function apd_tqt_sanitise_settings(array $in): array
    {
        $d = apd_tqt_default_settings();

        $site_url = trim((string) ($in['tqt_site_url'] ?? ''));
        if ('' !== $site_url && function_exists('esc_url_raw')) {
            $site_url = esc_url_raw($site_url);
        }

        $email = trim((string) ($in['tqt_admin_email'] ?? ''));

        return array(
            'tqt_site_url'              => $site_url,
            'tqt_default_country'       => apd_tqt_clean_str($in['tqt_default_country'] ?? '', 60) ?: 'Australia',
            'tqt_default_hourly_rate'   => max(0, apd_tqt_clean_num($in['tqt_default_hourly_rate'] ?? $d['tqt_default_hourly_rate'], 80)),
            'tqt_default_call_out_fee'  => max(0, apd_tqt_clean_num($in['tqt_default_call_out_fee'] ?? $d['tqt_default_call_out_fee'], 0)),
            'tqt_default_markup_percent' => max(0, apd_tqt_clean_num($in['tqt_default_markup_percent'] ?? $d['tqt_default_markup_percent'], 15)),
            'tqt_default_gst_percent'   => max(0, apd_tqt_clean_num($in['tqt_default_gst_percent'] ?? $d['tqt_default_gst_percent'], 10)),
            'tqt_default_terms_note'    => apd_tqt_clean_str($in['tqt_default_terms_note'] ?? '', 1000) ?: $d['tqt_default_terms_note'],
            'tqt_rate_limit_per_day'    => max(1, (int) apd_tqt_clean_num($in['tqt_rate_limit_per_day'] ?? $d['tqt_rate_limit_per_day'], 5)),
            'tqt_profanity_filter'      => !empty($in['tqt_profanity_filter']) ? 1 : 0,
            'tqt_admin_email'           => apd_tqt_is_email($email) ? $email : '',
        );
    }
}

if (!function_exists('apd_tqt_honeypot_ok')) {
    /**
     * A hidden field bots tend to fill in. Empty means "a person wrote this".
     */
    function apd_tqt_honeypot_ok($value): bool
    {
        $s = is_scalar($value) ? (string) $value : '';
        return '' === trim($s);
    }
}

if (!function_exists('apd_tqt_table_names')) {
    /**
     * The module's custom tables, with the WordPress prefix.
     *
     * @return array<string,string>
     */
    function apd_tqt_table_names(): array
    {
        $prefix = 'tqt_';
        if (isset($GLOBALS['wpdb']) && is_object($GLOBALS['wpdb']) && !empty($GLOBALS['wpdb']->prefix)) {
            $prefix = $GLOBALS['wpdb']->prefix . 'tqt_';
        }
        return array(
            'tradies'      => $prefix . 'tradies',
            'rate_items'   => $prefix . 'rate_items',
            'quotes'       => $prefix . 'quotes',
            'job_requests' => $prefix . 'job_requests',
            'feedback'     => $prefix . 'feedback',
            'audit_log'    => $prefix . 'audit_log',
        );
    }
}

if (!function_exists('apd_tqt_schema_sql')) {
    /**
     * The CREATE TABLE statements for dbDelta(). Straight from PLUGIN-PORT.md.
     *
     * @return array<int,string>
     */
    function apd_tqt_schema_sql(string $p, string $charset): array
    {
        return array(
            "CREATE TABLE {$p}tqt_tradies (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                wp_user_id BIGINT UNSIGNED NOT NULL,
                business_name VARCHAR(191) NOT NULL,
                trade VARCHAR(40) NOT NULL DEFAULT 'handyman',
                trades TEXT NULL,
                service_area_text TEXT NULL,
                suburb VARCHAR(80) NULL,
                state_region VARCHAR(80) NULL,
                country VARCHAR(60) NOT NULL DEFAULT 'Australia',
                postcode VARCHAR(10) NULL,
                phone VARCHAR(30) NULL,
                email VARCHAR(200) NULL,
                show_phone TINYINT(1) NOT NULL DEFAULT 1,
                show_email TINYINT(1) NOT NULL DEFAULT 1,
                abn_text VARCHAR(40) NULL,
                logo_url TEXT NULL,
                hourly_rate DECIMAL(10,2) NOT NULL DEFAULT 80,
                call_out_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
                minimum_charge DECIMAL(10,2) NOT NULL DEFAULT 0,
                materials_markup_percent DECIMAL(5,2) NOT NULL DEFAULT 15,
                gst_registered TINYINT(1) NOT NULL DEFAULT 0,
                gst_percent DECIMAL(5,2) NOT NULL DEFAULT 10,
                terms_note TEXT NULL,
                page_slug VARCHAR(191) NULL,
                listing_url TEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY  (id),
                UNIQUE KEY page_slug (page_slug),
                KEY wp_user_id (wp_user_id)
            ) {$charset};",
            "CREATE TABLE {$p}tqt_rate_items (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                tradie_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(191) NOT NULL,
                unit VARCHAR(30) NOT NULL DEFAULT 'hour',
                unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
                trade VARCHAR(40) NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                PRIMARY KEY  (id),
                KEY tradie_id (tradie_id)
            ) {$charset};",
            "CREATE TABLE {$p}tqt_quotes (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                tradie_id BIGINT UNSIGNED NOT NULL,
                share_code VARCHAR(20) NOT NULL,
                customer_name VARCHAR(120) NULL,
                customer_email VARCHAR(200) NULL,
                customer_phone VARCHAR(30) NULL,
                job_title VARCHAR(200) NULL,
                job_address_suburb VARCHAR(120) NULL,
                notes TEXT NULL,
                line_items LONGTEXT NULL,
                subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
                gst_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
                total DECIMAL(12,2) NOT NULL DEFAULT 0,
                valid_until DATE NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'draft',
                archived TINYINT(1) NOT NULL DEFAULT 0,
                discount_type VARCHAR(10) NULL,
                discount_value DECIMAL(10,2) NOT NULL DEFAULT 0,
                responded_at DATETIME NULL,
                customer_response TEXT NULL,
                viewed_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY  (id),
                UNIQUE KEY share_code (share_code),
                KEY tradie_status (tradie_id, status),
                KEY tradie_created (tradie_id, created_at)
            ) {$charset};",
            "CREATE TABLE {$p}tqt_job_requests (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                tradie_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(200) NULL,
                phone VARCHAR(30) NULL,
                suburb VARCHAR(80) NULL,
                postcode VARCHAR(10) NULL,
                trade VARCHAR(40) NULL,
                description TEXT NULL,
                preferred_time VARCHAR(120) NULL,
                photos LONGTEXT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'new',
                notes TEXT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY  (id),
                KEY tradie_status (tradie_id, status)
            ) {$charset};",
            "CREATE TABLE {$p}tqt_feedback (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                page_url VARCHAR(255) NULL,
                type VARCHAR(10) NOT NULL DEFAULT 'problem',
                message TEXT NOT NULL,
                email VARCHAR(200) NULL,
                status VARCHAR(10) NOT NULL DEFAULT 'new',
                created_at DATETIME NOT NULL,
                PRIMARY KEY  (id),
                KEY status (status)
            ) {$charset};",
            "CREATE TABLE {$p}tqt_audit_log (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                actor BIGINT UNSIGNED NULL,
                action VARCHAR(40) NOT NULL,
                entity VARCHAR(30) NULL,
                entity_id VARCHAR(30) NULL,
                detail LONGTEXT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY  (id),
                KEY created_at (created_at)
            ) {$charset};",
        );
    }
}

if (!function_exists('apd_tqt_install')) {
    /**
     * Create the custom tables with dbDelta(). Safe to run more than once.
     */
    function apd_tqt_install(): void
    {
        if (!function_exists('dbDelta')) {
            $upgrade = (defined('ABSPATH') ? ABSPATH : '') . 'wp-admin/includes/upgrade.php';
            if (is_file($upgrade)) {
                require_once $upgrade;
            }
        }
        if (!function_exists('dbDelta') || !isset($GLOBALS['wpdb'])) {
            return;
        }
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        foreach (apd_tqt_schema_sql($wpdb->prefix, $charset) as $sql) {
            dbDelta($sql);
        }
        update_option('apd_tqt_db_version', apd_tqt_version());
    }
}

if (!function_exists('apd_tqt_maybe_install')) {
    /**
     * Run the installer only when the module is on and the version moved on.
     */
    function apd_tqt_maybe_install(): void
    {
        if (!apd_tqt_enabled()) {
            return;
        }
        if (!function_exists('get_option')) {
            return;
        }
        if (get_option('apd_tqt_db_version') !== apd_tqt_version()) {
            apd_tqt_install();
        }
    }
}

if (!function_exists('apd_tqt_audit_entry')) {
    /**
     * The shape of one audit-log row (kept separate so it can be tested).
     *
     * @return array<string,mixed>
     */
    function apd_tqt_audit_entry(string $action, string $entity, string $entity_id, array $detail, int $actor, string $now): array
    {
        return array(
            'actor'      => $actor,
            'action'     => substr($action, 0, 40),
            'entity'     => substr($entity, 0, 30),
            'entity_id'  => substr($entity_id, 0, 30),
            'detail'     => $detail ? (function_exists('wp_json_encode') ? wp_json_encode($detail) : json_encode($detail)) : null,
            'created_at' => $now,
        );
    }
}

if (!function_exists('apd_tqt_audit')) {
    /**
     * Write one audit-log row. Every admin action goes through here.
     */
    function apd_tqt_audit(string $action, string $entity = '', string $entity_id = '', array $detail = array()): void
    {
        if (!isset($GLOBALS['wpdb']) || !function_exists('current_user_can')) {
            return;
        }
        global $wpdb;
        $tables = apd_tqt_table_names();
        $actor = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
        $now = function_exists('current_time') ? (string) current_time('mysql') : gmdate('Y-m-d H:i:s');
        $wpdb->insert($tables['audit_log'], apd_tqt_audit_entry($action, $entity, $entity_id, $detail, $actor, $now));
    }
}

if (!function_exists('apd_tqt_sanitise_option')) {
    /**
     * Clean one posted option, using the same rules as the whole form. Used
     * by the Settings API so the options.php save path is sanitised too.
     */
    function apd_tqt_sanitise_option(string $key, $value)
    {
        $all = apd_tqt_sanitise_settings(array($key => $value));
        return array_key_exists($key, $all) ? $all[$key] : $value;
    }
}

if (!function_exists('apd_tqt_admin_noindex')) {
    /**
     * Keep this module's admin screen out of the search engines.
     */
    function apd_tqt_admin_noindex(): void
    {
        if (!function_exists('get_current_screen')) {
            return;
        }
        $screen = get_current_screen();
        if ($screen && isset($screen->id) && 'settings_page_apd-quotetool' === $screen->id) {
            echo '<meta name="robots" content="noindex,nofollow">' . "\n";
        }
    }
}

if (!function_exists('apd_tqt_perm_public')) {
    function apd_tqt_perm_public(): bool
    {
        return true;
    }
}

if (!function_exists('apd_tqt_perm_logged_in')) {
    function apd_tqt_perm_logged_in(): bool
    {
        return function_exists('is_user_logged_in') ? (bool) is_user_logged_in() : false;
    }
}

if (!function_exists('apd_tqt_perm_admin')) {
    function apd_tqt_perm_admin(): bool
    {
        return function_exists('current_user_can') ? (bool) current_user_can('manage_options') : false;
    }
}

if (!function_exists('apd_tqt_assets_dir')) {
    /**
     * Where the bundles live inside the plugin (never served from here).
     */
    function apd_tqt_assets_dir(): string
    {
        return dirname(__DIR__) . '/assets/quotetool';
    }
}

if (!function_exists('apd_tqt_public_assets_dir')) {
    /**
     * The web-readable copy of the bundles. MU-plugins is not web-readable on
     * this server (403), so front.js, front.css, block.js and admin.css are
     * published next to the template images under wp-content/apd-sites-assets/.
     */
    function apd_tqt_public_assets_dir(): string
    {
        if (defined('WP_CONTENT_DIR')) {
            return rtrim((string) WP_CONTENT_DIR, '/\\') . '/apd-sites-assets/quotetool';
        }
        return dirname(__DIR__, 2) . '/apd-sites-assets/quotetool';
    }
}

if (!function_exists('apd_tqt_public_assets_url')) {
    function apd_tqt_public_assets_url(): string
    {
        if (!function_exists('content_url')) {
            return '';
        }
        $url = rtrim((string) content_url('apd-sites-assets/quotetool'), '/');
        // The site is served on HTTPS (Cloudflare / force-SSL). content_url()
        // can still return http behind the proxy, which browsers then block.
        if (function_exists('set_url_scheme')) {
            $url = set_url_scheme($url, 'https');
        } elseif (0 === strpos($url, 'http://')) {
            $url = 'https://' . substr($url, 7);
        }
        return $url;
    }
}

if (!function_exists('apd_tqt_assets_url')) {
    /**
     * The public URL for one bundle. Never points at mu-plugins.
     */
    function apd_tqt_assets_url(string $file = ''): string
    {
        $base = apd_tqt_public_assets_url();
        return '' === $base ? '' : $base . '/' . ltrim($file, '/');
    }
}

if (!function_exists('apd_tqt_sync_public_assets')) {
    /**
     * Copy the bundles into the public assets folder. Safe to run often; only
     * changed files are re-copied. Missing folders are created when the
     * process can write.
     *
     * @return int Number of files copied or refreshed.
     */
    function apd_tqt_sync_public_assets(): int
    {
        $src = apd_tqt_assets_dir();
        $dest = apd_tqt_public_assets_dir();
        if (!is_dir($src)) {
            return 0;
        }
        if (!is_dir($dest) && !@mkdir($dest, 0755, true) && !is_dir($dest)) {
            return 0;
        }
        // Deny PHP execution if Apache serves this folder.
        $ht = $dest . '/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents(
                $ht,
                "Options -Indexes\n<FilesMatch \"\\.(?i:php|phtml|phar|pl|py|exe)$\">\nRequire all denied\n</FilesMatch>\n"
            );
        }
        $copied = 0;
        foreach (array('front.js', 'front.css', 'block.js', 'admin.css') as $file) {
            $from = $src . '/' . $file;
            $to   = $dest . '/' . $file;
            if (!is_file($from)) {
                continue;
            }
            if (is_file($to) && filemtime($to) >= filemtime($from) && filesize($to) === filesize($from)) {
                continue;
            }
            if (@copy($from, $to)) {
                @chmod($to, 0644);
                $copied++;
            }
        }
        return $copied;
    }
}

if (!function_exists('apd_tqt_register_assets')) {
    /**
     * Register (not enqueue) the small front and admin bundles, so nothing
     * loads on pages that do not use the tool.
     */
    function apd_tqt_register_assets(): void
    {
        if (!function_exists('wp_register_script')) {
            return;
        }
        $v = apd_tqt_version();
        wp_register_script('tqt-front', apd_tqt_assets_url('front.js'), array(), $v, true);
        wp_register_style('tqt-front', apd_tqt_assets_url('front.css'), array(), $v);
        wp_register_style('tqt-admin', apd_tqt_assets_url('admin.css'), array(), $v);
    }
}

if (!function_exists('apd_tqt_estimate_rate_limit')) {
    /**
     * The no-storage calculator is cheap and a visitor may use it several
     * times, so it gets its own higher cap than the public forms.
     */
    function apd_tqt_estimate_rate_limit(): int
    {
        return 120;
    }
}

if (!function_exists('apd_tqt_unique_page_slug')) {
    /**
     * A unique page_slug built from the business name (used for the public
     * job-request and tradie links). Numbers are added when the name is taken.
     * $ignore_id lets a tradie keep its own slug when re-saving.
     */
    function apd_tqt_unique_page_slug(string $business_name, int $ignore_id = 0): string
    {
        $base = apd_tqt_slugify($business_name);
        if ('' === $base) {
            $base = 'tradie-' . apd_tqt_random_code(6);
        }
        $base = substr($base, 0, 60);

        $db = (isset($GLOBALS['wpdb']) && is_object($GLOBALS['wpdb'])) ? $GLOBALS['wpdb'] : null;
        if (!$db) {
            return $base;
        }
        $t = apd_tqt_table_names();
        $slug = $base;
        $n = 2;
        while ($n < 200) {
            $sql = $ignore_id > 0
                ? $db->prepare("SELECT id FROM {$t['tradies']} WHERE page_slug = %s AND id <> %d LIMIT 1", $slug, $ignore_id)
                : $db->prepare("SELECT id FROM {$t['tradies']} WHERE page_slug = %s LIMIT 1", $slug);
            if (!$db->get_var($sql)) {
                return $slug;
            }
            $suffix = '-' . $n;
            $slug = substr($base, 0, 60 - strlen($suffix)) . $suffix;
            $n++;
        }
        return substr($base, 0, 52) . '-' . apd_tqt_random_code(6);
    }
}

if (!function_exists('apd_tqt_render_tool')) {
    /**
     * The shortcode/block output. Marks up one .tqt-embed div the front
     * bundle mounts onto, and a plain fallback for browsers without JS.
     *
     * @param array|string $atts Shortcode attributes.
     */
    function apd_tqt_render_tool($atts = array()): string
    {
        $atts = shortcode_atts(
            array('trade' => '', 'height' => '900'),
            is_array($atts) ? $atts : array(),
            'tradie_quote_tool'
        );

        $trade = apd_tqt_clean_str($atts['trade'], 40) ?? '';
        $trade = in_array($trade, array_column(apd_tqt_trades(), 'id'), true) ? $trade : '';
        $height = max(320, (int) apd_tqt_clean_num($atts['height'], 900));

        wp_enqueue_script('tqt-front');
        wp_enqueue_style('tqt-front');

        $api = function_exists('rest_url') ? rest_url(apd_tqt_rest_namespace()) : '';
        $nonce = function_exists('wp_create_nonce') ? wp_create_nonce('wp_rest') : '';

        ob_start();
        ?>
        <div class="tqt-embed"
             data-trade="<?php echo esc_attr($trade); ?>"
             data-api="<?php echo esc_url($api); ?>"
             data-nonce="<?php echo esc_attr($nonce); ?>"
             style="min-height:<?php echo (int) $height; ?>px">
          <noscript>
            <p>Please turn on JavaScript to use the estimate tool. You can still ask this business for a written quote below.</p>
          </noscript>
        </div>
        <?php
        return (string) ob_get_clean();
    }
}

if (!function_exists('apd_tqt_register_block')) {
    /**
     * A dynamic block that renders through the same function as the shortcode.
     */
    function apd_tqt_register_block(): void
    {
        if (!function_exists('register_block_type')) {
            return;
        }
        wp_register_script(
            'tqt-block',
            apd_tqt_assets_url('block.js'),
            array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n'),
            apd_tqt_version(),
            true
        );
        register_block_type('tradie-quotetool/quote-tool', array(
            'api_version'     => 2,
            'editor_script'   => 'tqt-block',
            'render_callback' => 'apd_tqt_render_block',
            'attributes'      => array(
                'trade'  => array('type' => 'string', 'default' => ''),
                'height' => array('type' => 'number', 'default' => 900),
            ),
        ));
    }
}

if (!function_exists('apd_tqt_render_block')) {
    /**
     * Server render for the block.
     *
     * @param array $attributes
     */
    function apd_tqt_render_block($attributes = array()): string
    {
        return apd_tqt_render_tool(array(
            'trade'  => isset($attributes['trade']) ? (string) $attributes['trade'] : '',
            'height' => isset($attributes['height']) ? (int) $attributes['height'] : 900,
        ));
    }
}

if (!function_exists('apd_tqt_settings_page_html')) {
    /**
     * The Settings screen. One clear Save button; wording stays plain.
     */
    function apd_tqt_settings_page_html(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $s = apd_tqt_settings();
        ?>
        <div class="wrap tqt-admin">
          <h1>Quote tool settings</h1>
          <p>These values are the starting point for every new quote. Tradies can change them for their own business.</p>
          <form method="post" action="options.php">
            <?php settings_fields('apd_tqt_settings'); ?>
            <table class="form-table" role="presentation">
              <tr>
                <th scope="row"><label for="tqt_site_url">Share-link base URL</label></th>
                <td><input name="tqt_site_url" id="tqt_site_url" type="url" class="regular-text"
                           value="<?php echo esc_attr((string) $s['tqt_site_url']); ?>"
                           placeholder="<?php echo esc_attr(function_exists('home_url') ? home_url('/') : ''); ?>">
                  <p class="description">Leave blank to use this site's address.</p></td>
              </tr>
              <tr>
                <th scope="row"><label for="tqt_default_country">Default country</label></th>
                <td><input name="tqt_default_country" id="tqt_default_country" type="text" class="regular-text"
                           value="<?php echo esc_attr((string) $s['tqt_default_country']); ?>"></td>
              </tr>
              <tr>
                <th scope="row"><label for="tqt_default_hourly_rate">Fallback hourly rate (A$)</label></th>
                <td><input name="tqt_default_hourly_rate" id="tqt_default_hourly_rate" type="number" min="0" step="1"
                           value="<?php echo esc_attr((string) $s['tqt_default_hourly_rate']); ?>"></td>
              </tr>
              <tr>
                <th scope="row"><label for="tqt_default_call_out_fee">Fallback call-out fee (A$)</label></th>
                <td><input name="tqt_default_call_out_fee" id="tqt_default_call_out_fee" type="number" min="0" step="1"
                           value="<?php echo esc_attr((string) $s['tqt_default_call_out_fee']); ?>"></td>
              </tr>
              <tr>
                <th scope="row"><label for="tqt_default_markup_percent">Fallback materials markup (%)</label></th>
                <td><input name="tqt_default_markup_percent" id="tqt_default_markup_percent" type="number" min="0" step="1"
                           value="<?php echo esc_attr((string) $s['tqt_default_markup_percent']); ?>"></td>
              </tr>
              <tr>
                <th scope="row"><label for="tqt_default_gst_percent">GST percent</label></th>
                <td><input name="tqt_default_gst_percent" id="tqt_default_gst_percent" type="number" min="0" step="1"
                           value="<?php echo esc_attr((string) $s['tqt_default_gst_percent']); ?>">
                  <p class="description">Used only when a tradie marks the business as registered for GST.</p></td>
              </tr>
              <tr>
                <th scope="row"><label for="tqt_default_terms_note">Default terms note</label></th>
                <td><textarea name="tqt_default_terms_note" id="tqt_default_terms_note" rows="3" class="large-text"><?php echo esc_textarea((string) $s['tqt_default_terms_note']); ?></textarea></td>
              </tr>
              <tr>
                <th scope="row"><label for="tqt_rate_limit_per_day">Public form submissions per IP per day</label></th>
                <td><input name="tqt_rate_limit_per_day" id="tqt_rate_limit_per_day" type="number" min="1" step="1"
                           value="<?php echo esc_attr((string) $s['tqt_rate_limit_per_day']); ?>"></td>
              </tr>
              <tr>
                <th scope="row">Rude-word filter</th>
                <td><input type="hidden" name="tqt_profanity_filter" value="0">
                  <label><input name="tqt_profanity_filter" id="tqt_profanity_filter" type="checkbox" value="1"
                           <?php checked(1, (int) $s['tqt_profanity_filter']); ?>>
                  Hide rude words from public pages and flag them for review</label></td>
              </tr>
              <tr>
                <th scope="row"><label for="tqt_admin_email">Email flagged content to</label></th>
                <td><input name="tqt_admin_email" id="tqt_admin_email" type="email" class="regular-text"
                           value="<?php echo esc_attr((string) $s['tqt_admin_email']); ?>"
                           placeholder="<?php echo esc_attr(function_exists('get_option') ? (string) get_option('admin_email') : ''); ?>"></td>
              </tr>
            </table>
            <?php submit_button('Save changes'); ?>
          </form>
        </div>
        <?php
    }
}

if (!function_exists('apd_tqt_register_settings')) {
    /**
     * Settings API wiring: one option group, one page under Settings.
     */
    function apd_tqt_register_settings(): void
    {
        foreach (apd_tqt_default_settings() as $key => $default) {
            register_setting('apd_tqt_settings', $key, array(
                'type'              => is_int($default) ? 'integer' : 'string',
                'default'           => $default,
                'sanitize_callback' => static function ($value) use ($key) {
                    return apd_tqt_sanitise_option($key, $value);
                },
            ));
        }
    }
}

if (!function_exists('apd_tqt_admin_menu')) {
    function apd_tqt_admin_menu(): void
    {
        add_options_page(
            'Quote tool',
            'Quote tool',
            'manage_options',
            'apd-quotetool',
            'apd_tqt_settings_page_html'
        );
    }
}

if (!function_exists('apd_tqt_boot')) {
    /**
     * Register everything. Runs only when the module is switched on.
     */
    function apd_tqt_boot(): void
    {
        add_action('init', 'apd_tqt_maybe_install');
        add_action('admin_init', 'apd_tqt_maybe_install');
        add_action('init', 'apd_tqt_sync_public_assets', 20);
        add_action('init', 'apd_tqt_register_assets');
        add_action('init', 'apd_tqt_register_block');
        add_action('admin_init', 'apd_tqt_register_settings');
        add_action('admin_menu', 'apd_tqt_admin_menu');
        add_action('admin_head', 'apd_tqt_admin_noindex');
        add_shortcode('tradie_quote_tool', 'apd_tqt_render_tool');
    }
}

if (function_exists('add_action')) {
    if (apd_tqt_enabled()) {
        apd_tqt_boot();
    }
}
