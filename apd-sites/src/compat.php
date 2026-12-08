<?php
/**
 * Host adapters so the shared engine can run on a WordPress directory
 * that does not load zz-apd-core.php (for example massagetherapy.place).
 *
 * Every helper is defined only when it is missing, so aussieplatform.app
 * keeps using its existing core unchanged.
 */

if (!defined('APD_BRAND')) {
    define('APD_BRAND', (string) apd_sites_config_get('brand', 'aussieplatform'));
}
if (!defined('APD_COLOR')) {
    define('APD_COLOR', (string) apd_sites_config_get('color', '#0f766e'));
}
if (!defined('APD_DEV_NOINDEX')) {
    define('APD_DEV_NOINDEX', false);
}

if (!function_exists('apd_tb')) {
    function apd_tb($n)
    {
        global $wpdb;
        return $wpdb->prefix . 'apd_' . $n;
    }
}

if (!function_exists('apd_e')) {
    function apd_e($s)
    {
        return function_exists('esc_html') ? esc_html((string) $s) : htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('apd_now')) {
    function apd_now()
    {
        return function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
    }
}

if (!function_exists('apd_me')) {
    function apd_me()
    {
        return function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
    }
}

if (!function_exists('apd_go')) {
    function apd_go($u)
    {
        if (function_exists('wp_safe_redirect')) {
            wp_safe_redirect($u);
        } else {
            header('Location: ' . $u);
        }
        exit;
    }
}

if (!function_exists('apd_flash')) {
    function apd_flash($m = null)
    {
        $k = 'apd_fl_' . (apd_me() ?: md5((string) ($_SERVER['REMOTE_ADDR'] ?? '')));
        if ($m !== null) {
            if (function_exists('set_transient')) {
                set_transient($k, $m, 120);
            }
            return '';
        }
        if (!function_exists('get_transient')) {
            return '';
        }
        $v = get_transient($k);
        if ($v) {
            delete_transient($k);
            return '<div class="flash">' . apd_e($v) . '</div>';
        }
        return '';
    }
}

if (!function_exists('apd_nonce')) {
    function apd_nonce()
    {
        $t = time();
        $salt = function_exists('wp_salt') ? wp_salt() : 'apd-sites';
        $field = function_exists('wp_nonce_field') ? wp_nonce_field('apd_act', '_apdn', true, false) : '';
        return $field
            . '<input type="hidden" name="_apdt" value="' . $t . '.' . substr(hash_hmac('sha256', (string) $t, $salt), 0, 12) . '">'
            . '<div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty<input type="text" name="apd_hp" tabindex="-1" autocomplete="off"></label></div>';
    }
}

if (!function_exists('apd_check')) {
    function apd_check()
    {
        $salt = function_exists('wp_salt') ? wp_salt() : 'apd-sites';
        $bad  = empty($_POST['_apdn']) || (function_exists('wp_verify_nonce') && !wp_verify_nonce($_POST['_apdn'], 'apd_act'));
        $p    = explode('.', (string) ($_POST['_apdt'] ?? ''));
        if (!$bad) {
            $bad = !empty($_POST['apd_hp']) || count($p) !== 2
                || !hash_equals(substr(hash_hmac('sha256', $p[0], $salt), 0, 12), $p[1])
                || time() - (int) $p[0] < 3 || time() - (int) $p[0] > 86400;
        }
        if ($bad) {
            apd_flash('Your form expired or was sent too quickly. Please try again.');
            apd_go($_SERVER['REQUEST_URI'] ?? '/');
        }
    }
}

if (!function_exists('apd_need_login')) {
    function apd_need_login()
    {
        if (apd_me()) {
            return;
        }
        apd_flash('Please sign in or create a free account first.');
        $here = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) apd_sites_config_get('login_path', '/wp-login.php');
        if (function_exists('wp_login_url') && ($path === '' || $path === '/wp-login.php')) {
            apd_go(wp_login_url($here));
        }
        if ($path === '/login/' && function_exists('get_page_by_path') && !get_page_by_path('login') && function_exists('wp_login_url')) {
            apd_go(wp_login_url($here));
        }
        $url = function_exists('home_url') ? home_url($path) : $path;
        $sep = (false === strpos($url, '?')) ? '?' : '&';
        apd_go($url . $sep . 'redirect_to=' . rawurlencode($here));
    }
}

if (!function_exists('apd_family_ok')) {
    function apd_family_ok($s)
    {
        $s = (string) $s;
        if (function_exists('mt_is_bad') && mt_is_bad($s)) {
            return false;
        }
        if (function_exists('aw_mli_unsafe') && aw_mli_unsafe($s)) {
            return false;
        }
        $l = ' ' . strtolower(preg_replace('/[^a-z0-9 ]+/i', ' ', $s)) . ' ';
        $bad = array(
            'erotic', 'sensual', 'nude', 'naked', 'escort', 'sexual', 'xxx',
            'porn', 'happy ending', 'nuru', 'onlyfans', 'brothel',
        );
        foreach ($bad as $w) {
            if (false !== strpos($l, ' ' . $w) || false !== strpos($l, $w)) {
                // Require word-ish match; the space-padded haystack covers phrases.
                if (false !== strpos($l, ' ' . $w . ' ') || false !== strpos($l, ' ' . $w)) {
                    return false;
                }
            }
        }
        return true;
    }
}

if (!function_exists('apd_sites_slugify_term')) {
    function apd_sites_slugify_term(string $name): string
    {
        $name = strtolower(trim($name));
        $name = str_replace(array('&', '/'), array(' and ', ' '), $name);
        $name = preg_replace('/[^a-z0-9]+/', '-', $name);
        return trim((string) $name, '-');
    }
}

if (!function_exists('apd_get')) {
    /**
     * Listing getter. On hosts with zz-apd-core.php the real apd_get() wins.
     * On wp_post hosts this maps a directory listing post to the object the
     * builder expects: id, user_id, name, trades, suburb_id, phone, website,
     * email, abn, licence, descr, hours, plus suburb and state strings.
     */
    function apd_get($id)
    {
        $id  = (int) $id;
        $cfg = apd_sites_config();
        $driver = (string) ($cfg['listing_driver'] ?? 'apd');
        if ($id <= 0) {
            return null;
        }
        if ('custom_table' === $driver && function_exists('apd_sites_get_table_listing')) {
            return apd_sites_get_table_listing($id, $cfg);
        }
        if ($driver !== 'wp_post' || !function_exists('get_post')) {
            return null;
        }
        $post = get_post($id);
        $type = (string) ($cfg['post_type'] ?? '');
        if (!$post || ($type && $post->post_type !== $type)) {
            return null;
        }

        $map = is_array($cfg['meta_map'] ?? null) ? $cfg['meta_map'] : array();
        $meta = static function (string $key) use ($id, $map) {
            $meta_key = isset($map[$key]) ? (string) $map[$key] : '';
            if ('' === $meta_key) {
                return '';
            }
            if (function_exists('mt_m') && 0 === strpos($meta_key, '_mt_')) {
                return (string) mt_m($id, substr($meta_key, 4));
            }
            return function_exists('get_post_meta') ? (string) get_post_meta($id, $meta_key, true) : '';
        };

        $trades = array();
        $tax    = (string) ($cfg['service_taxonomy'] ?? '');
        if ($tax && function_exists('wp_get_object_terms')) {
            $terms = wp_get_object_terms($id, $tax, array('fields' => 'all'));
            if (!is_wp_error($terms)) {
                foreach ($terms as $term) {
                    $slug = isset($term->slug) ? (string) $term->slug : apd_sites_slugify_term((string) ($term->name ?? ''));
                    if ('' !== $slug) {
                        $trades[] = $slug;
                    }
                }
            }
        }

        $o             = new stdClass();
        $o->id         = $id;
        $o->user_id    = (int) $post->post_author;
        $o->name       = (string) $post->post_title;
        $o->trades     = implode(',', $trades);
        $o->suburb_id  = 0;
        $o->phone      = $meta('phone');
        $o->website    = $meta('website');
        $o->email      = $meta('email');
        $o->abn        = $meta('abn');
        $o->licence    = $meta('licence');
        $o->descr      = trim(wp_strip_all_tags((string) $post->post_content));
        $o->hours      = $meta('hours');
        $o->suburb     = $meta('suburb') !== '' ? $meta('suburb') : $meta('city');
        $o->state      = $meta('state');
        $o->logo_id    = function_exists('get_post_thumbnail_id') ? (int) get_post_thumbnail_id($id) : 0;
        return $o;
    }
}

if (!function_exists('apd_layout')) {
    /**
     * Simple branded layout used when zz-apd-core.php is not present.
     * Builder pages always pass $index=false, so they stay noindex.
     */
    function apd_layout($title, $body, $back = '/', $desc = '', $index = true)
    {
        $code = $GLOBALS['apd_code'] ?? 200;
        if (function_exists('status_header')) {
            status_header($code);
        }
        if (!$index || APD_DEV_NOINDEX) {
            if (function_exists('nocache_headers')) {
                nocache_headers();
            }
            header('X-Robots-Tag: noindex, nofollow', true);
        }
        $brand = (string) apd_sites_config_get('brand_title', APD_BRAND);
        $color = (string) apd_sites_config_get('color', APD_COLOR);
        $home  = function_exists('home_url') ? home_url('/') : '/';
        $back  = $back ?: $home;
        $robots = (!$index || APD_DEV_NOINDEX) ? 'noindex,nofollow' : 'index,follow';
        ?><!doctype html>
<html lang="<?php echo function_exists('apd_sites_i18n_locale') ? apd_e(apd_sites_i18n_locale()) : 'en-AU'; ?>" dir="<?php echo function_exists('apd_sites_i18n_dir') ? apd_e(apd_sites_i18n_dir()) : 'ltr'; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="<?php echo apd_e($robots); ?>">
<title><?php echo apd_e($title . ' · ' . $brand); ?></title>
<?php if ($desc) { ?>
<meta name="description" content="<?php echo function_exists('esc_attr') ? esc_attr($desc) : apd_e($desc); ?>">
<?php } ?>
<?php if (function_exists('wp_head')) { wp_head(); } ?>
<style>
:root{--c:<?php echo apd_e($color); ?>;--bg:#f6f7f9;--ink:#1f2937;--mut:#6b7280;--ln:#e5e7eb}
*{box-sizing:border-box}html,body{margin:0}body.apd{background:var(--bg);color:var(--ink);font:16px/1.45 system-ui,-apple-system,Segoe UI,Roboto,sans-serif}
#apd-top{position:sticky;top:0;z-index:50;display:flex;align-items:center;gap:10px;padding:calc(6px + env(safe-area-inset-top)) 10px 6px;background:#fff;border-bottom:1px solid var(--ln);min-height:56px}
#apd-top a.bk{display:inline-flex;align-items:center;min-height:40px;padding:4px 12px;border-radius:999px;color:var(--ink);border:1px solid var(--ln);font-weight:700;text-decoration:none}
#apd-top b{font-size:17px;color:var(--c)}
main.apd-main{max-width:980px;margin:0 auto;padding:20px 16px 48px}
.flash{background:#fffbeb;border:1px solid #fcd34d;border-radius:10px;padding:.7rem 1rem;margin:0 0 1rem}
a{color:var(--c)}
</style>
</head>
<body class="apd">
<header id="apd-top">
  <a class="bk" href="<?php echo function_exists('esc_url') ? esc_url($back) : apd_e($back); ?>">Back</a>
  <b><?php echo apd_e($brand); ?></b>
</header>
<main class="apd-main">
<?php echo apd_flash(); ?>
<?php echo $body; ?>
</main>
<?php if (function_exists('wp_footer')) { wp_footer(); } ?>
</body>
</html><?php
    }
}


if (!function_exists('apd_sites_get_table_listing')) {
    /**
     * Map a row from a directory custom table to the listing object
     * the builder expects. Table and column names come from host config.
     *
     * @param array $cfg
     * @return object|null
     */
    function apd_sites_get_table_listing(int $id, array $cfg)
    {
        global $wpdb;
        if (!isset($wpdb) || $id <= 0) {
            return null;
        }
        $table = apd_sites_listing_table_name($cfg);
        if ('' === $table) {
            return null;
        }
        $id_col = preg_replace('/[^A-Za-z0-9_]/', '', (string) ($cfg['table_id_column'] ?? 'id')) ?: 'id';
        $row    = $wpdb->get_row($wpdb->prepare("SELECT * FROM `{$table}` WHERE `{$id_col}`=%d LIMIT 1", $id), ARRAY_A);
        if (!is_array($row)) {
            return null;
        }
        $map = is_array($cfg['column_map'] ?? null) ? $cfg['column_map'] : array();
        $col = static function (string $key) use ($row, $map): string {
            $field = isset($map[$key]) ? (string) $map[$key] : $key;
            if ('' === $field || !array_key_exists($field, $row)) {
                return '';
            }
            return trim((string) $row[$field]);
        };

        $o             = new stdClass();
        $o->id         = $id;
        $o->user_id    = (int) $col('user_id');
        $o->name       = $col('name') !== '' ? $col('name') : $col('title');
        $o->trades     = $col('trades');
        $o->suburb_id  = 0;
        $o->phone      = $col('phone');
        $o->website    = $col('website');
        $o->email      = $col('email');
        $o->abn        = $col('abn');
        $o->licence    = $col('licence');
        $o->descr      = $col('descr');
        $o->hours      = $col('hours');
        $suburb        = $col('suburb');
        $o->suburb     = '' !== $suburb ? $suburb : $col('city');
        $o->state      = $col('state');
        $o->logo_id    = 0;
        return $o;
    }
}

if (!function_exists('apd_sites_listing_table_name')) {
    /**
     * Qualified, validated table name from host config.
     */
    function apd_sites_listing_table_name(array $cfg = array()): string
    {
        global $wpdb;
        if (!isset($wpdb)) {
            return '';
        }
        $raw = (string) ($cfg['table'] ?? '');
        if ('' === $raw) {
            return '';
        }
        if (false === strpos($raw, $wpdb->prefix)) {
            $raw = $wpdb->prefix . $raw;
        }
        if (!preg_match('/^[A-Za-z0-9_]+$/', $raw)) {
            return '';
        }
        return $raw;
    }
}
