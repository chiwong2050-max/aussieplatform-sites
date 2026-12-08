<?php
/**
 * Template renderer. Pure PHP, no WordPress dependency.
 *
 * Templates use {{field}} placeholders and {{#each services}}...{{/each}}
 * blocks. Every value is HTML escaped when rendered, so owner supplied text
 * can never inject markup.
 */

if (!function_exists('apd_site_templates_root')) {
    /**
     * Default templates directory (this file lives in <plugin>/src).
     */
    function apd_site_templates_root(): string
    {
        return dirname(__DIR__) . '/templates';
    }
}

if (!function_exists('apd_sites_fs_tick')) {
    /**
     * File-check counter. The plugin loader normally defines this; the fallback
     * keeps the pure-PHP tests (which load this file on its own) working. It
     * only does anything when WP_DEBUG is on.
     */
    function apd_sites_fs_tick(int $n = 1): void
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $GLOBALS['apd_sites_file_checks'] = (int) ($GLOBALS['apd_sites_file_checks'] ?? 0) + $n;
        }
    }
}

if (!function_exists('apd_site_templates_cache_key')) {
    /**
     * Cache key for a templates root. One key per root directory.
     */
    function apd_site_templates_cache_key(string $root): string
    {
        return 'apd_sites_tpl_' . md5($root);
    }
}

if (!function_exists('apd_site_templates_cache_ttl')) {
    /**
     * How long the cached template list lives. Cleared earlier on import.
     */
    function apd_site_templates_cache_ttl(): int
    {
        return defined('HOUR_IN_SECONDS') ? 12 * HOUR_IN_SECONDS : 43200;
    }
}

if (!function_exists('apd_site_clear_templates_cache')) {
    /**
     * Drop the cached template list. Called when a template is imported or
     * added so the next scan picks it up. Also bumps a generation counter so
     * the per-request static memo is discarded even without WordPress.
     */
    function apd_site_clear_templates_cache(string $root = ''): void
    {
        $GLOBALS['apd_sites_tpl_gen'] = (int) ($GLOBALS['apd_sites_tpl_gen'] ?? 0) + 1;

        if (!function_exists('delete_transient')) {
            return;
        }
        $roots = array();
        if ('' !== $root) {
            $roots[] = $root;
        }
        if (function_exists('apd_site_templates_root')) {
            $roots[] = apd_site_templates_root();
        }
        foreach (array_unique($roots) as $r) {
            delete_transient(apd_site_templates_cache_key($r));
        }
    }
}

if (!function_exists('apd_site_escape')) {
    function apd_site_escape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('apd_site_load_meta')) {
    /**
     * Read and decode templates/<id>/meta.json.
     *
     * @return array|null
     */
    function apd_site_load_meta(string $root, string $id)
    {
        $id = basename($id);
        $file = rtrim($root, '/\\') . '/' . $id . '/meta.json';
        apd_sites_fs_tick();
        if (!is_file($file)) {
            return null;
        }
        $json = file_get_contents($file);
        if (false === $json) {
            return null;
        }
        $meta = json_decode($json, true);
        return is_array($meta) ? $meta : null;
    }
}

if (!function_exists('apd_site_template_file')) {
    function apd_site_template_file(string $root, string $id, string $file): ?string
    {
        $id = basename($id);
        $path = rtrim($root, '/\\') . '/' . $id . '/' . $file;
        apd_sites_fs_tick();
        if (!is_file($path)) {
            return null;
        }
        $content = file_get_contents($path);
        return false === $content ? null : $content;
    }
}

if (!function_exists('apd_site_template_html')) {
    function apd_site_template_html(string $root, string $id): ?string
    {
        return apd_site_template_file($root, $id, 'template.html');
    }
}

if (!function_exists('apd_site_template_css')) {
    function apd_site_template_css(string $root, string $id): ?string
    {
        return apd_site_template_file($root, $id, 'style.css');
    }
}

if (!function_exists('apd_site_truthy')) {
    /**
     * Truthiness for {{#if}} blocks: empty strings and empty arrays are false.
     *
     * @param mixed $value
     */
    function apd_site_truthy($value): bool
    {
        if (is_array($value)) {
            return count($value) > 0;
        }
        if (is_bool($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return (float) $value != 0.0;
        }
        return '' !== trim((string) $value);
    }
}

if (!function_exists('apd_site_render_blocks')) {
    /**
     * Expand {{#each}} and {{#if}} blocks, then replace {{field}} tokens.
     *
     * Blocks are expanded outermost first and each row recurses with its own
     * context, so a {{#if}} nested inside a {{#each}} still sees the row values.
     */
    function apd_site_render_blocks(string $html, array $data): string
    {
        $html = (string) preg_replace_callback(
            '/\{\{#each\s+([A-Za-z0-9_]+)\s*\}\}(.*?)\{\{\/each\}\}/s',
            static function ($m) use ($data) {
                $key   = $m[1];
                $inner = $m[2];
                $items = (isset($data[$key]) && is_array($data[$key])) ? $data[$key] : array();
                $out   = '';
                foreach ($items as $item) {
                    $row = is_array($item) ? $item : array('this' => $item);
                    $out .= apd_site_render_blocks($inner, $row);
                }
                return $out;
            },
            $html
        );

        $html = (string) preg_replace_callback(
            '/\{\{#if\s+([A-Za-z0-9_]+)\s*\}\}(.*?)\{\{\/if\}\}/s',
            static function ($m) use ($data) {
                $key   = $m[1];
                $value = array_key_exists($key, $data) ? $data[$key] : null;
                return apd_site_truthy($value) ? apd_site_render_blocks($m[2], $data) : '';
            },
            $html
        );

        return apd_site_render_fields($html, $data);
    }
}

if (!function_exists('apd_site_render_fields')) {
    /**
     * Replace {{field}} tokens with escaped values. Unknown keys become empty.
     */
    function apd_site_render_fields(string $html, array $data): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/',
            static function ($m) use ($data) {
                $key = $m[1];
                if (!array_key_exists($key, $data)) {
                    return '';
                }
                $value = $data[$key];
                if (is_array($value)) {
                    return '';
                }
                return apd_site_escape($value);
            },
            $html
        );
    }
}

if (!function_exists('apd_site_render')) {
    /**
     * Render the template body with escaping.
     */
    function apd_site_render(string $root, string $id, array $data): string
    {
        $html = apd_site_template_html($root, $id);
        if (null === $html) {
            return '';
        }
        return trim(apd_site_render_blocks($html, $data));
    }
}

if (!function_exists('apd_site_robots')) {
    function apd_site_robots(bool $indexing): string
    {
        return $indexing ? 'index,follow' : 'noindex,follow';
    }
}

if (!function_exists('apd_site_render_document')) {
    /**
     * Render a full HTML document around the template body.
     *
     * Options: title, description, indexing (bool), footer (html), lang.
     */
    function apd_site_render_document(string $root, string $id, array $data, array $opts = array()): string
    {
        $meta = apd_site_load_meta($root, $id);
        $meta = is_array($meta) ? $meta : array();

        $body = apd_site_render($root, $id, $data);
        $css  = apd_site_template_css($root, $id);
        $css  = null === $css ? '' : $css;

        $title    = isset($opts['title']) ? (string) $opts['title'] : (isset($meta['name']) ? (string) $meta['name'] : 'Website');
        $desc     = isset($opts['description']) ? (string) $opts['description'] : '';
        $lang     = isset($opts['lang']) ? (string) $opts['lang'] : 'en-AU';
        $footer   = isset($opts['footer']) ? (string) $opts['footer'] : '';
        $indexing = array_key_exists('indexing', $opts) ? (bool) $opts['indexing'] : true;
        $fonts    = isset($opts['fonts']) && is_array($opts['fonts'])
            ? $opts['fonts']
            : (isset($meta['fonts']) && is_array($meta['fonts']) ? $meta['fonts'] : array());

        $head   = array();
        $head[] = '<meta charset="utf-8">';
        $head[] = '<meta name="viewport" content="width=device-width, initial-scale=1">';
        $head[] = '<meta name="robots" content="' . apd_site_escape(apd_site_robots($indexing)) . '">';
        $head[] = '<title>' . apd_site_escape($title) . '</title>';
        if ('' !== $desc) {
            $head[] = '<meta name="description" content="' . apd_site_escape($desc) . '">';
        }
        if ($fonts) {
            // Google Fonts are the only external font source kept.
            $head[] = '<link rel="preconnect" href="https://fonts.googleapis.com">';
            $head[] = '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
            $head[] = '<link rel="stylesheet" href="' . apd_site_escape('https://fonts.googleapis.com/css2?' . implode('&', array_map(static function ($f) {
                return 'family=' . rawurlencode((string) $f);
            }, $fonts)) . '&display=swap') . '">';
        }
        if ('' !== $css) {
            $head[] = '<style>' . $css . '</style>';
        }

        return "<!DOCTYPE html>\n<html lang=\"" . apd_site_escape($lang) . "\">\n<head>\n"
            . implode("\n", $head) . "\n</head>\n<body>\n" . $body . "\n" . $footer . "\n</body>\n</html>\n";
    }
}

if (!function_exists('apd_site_list_templates_raw')) {
    /**
     * Scan a root directory once and return id => meta. This is the only place
     * that walks the templates folder (scandir + is_dir + reading each
     * meta.json); callers should go through apd_site_list_templates() so the
     * result is cached.
     */
    function apd_site_list_templates_raw(string $root): array
    {
        $out = array();
        apd_sites_fs_tick();
        if (!is_dir($root)) {
            return $out;
        }
        apd_sites_fs_tick();
        $entries = scandir($root);
        if (false === $entries) {
            return $out;
        }
        foreach ($entries as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }
            apd_sites_fs_tick();
            if (!is_dir(rtrim($root, '/\\') . '/' . $entry)) {
                continue;
            }
            $meta = apd_site_load_meta($root, $entry);
            if (is_array($meta) && isset($meta['id'])) {
                $out[$entry] = $meta;
            }
        }
        return $out;
    }
}

if (!function_exists('apd_site_list_templates')) {
    /**
     * Cached template list: id => meta.
     *
     * The scan is done once and then kept in a WordPress transient (12 hours)
     * plus a static memo for the rest of the request, so a page never walks the
     * templates folder more than once. An import clears the cache.
     *
     * @return array
     */
    function apd_site_list_templates(string $root): array
    {
        static $memo = array();

        $gen = (int) ($GLOBALS['apd_sites_tpl_gen'] ?? 0);
        if (isset($memo[$root]) && $memo[$root]['gen'] === $gen) {
            return $memo[$root]['data'];
        }

        $key    = apd_site_templates_cache_key($root);
        $cached = null;
        if (function_exists('get_transient')) {
            $hit = get_transient($key);
            if (is_array($hit)) {
                $cached = $hit;
            }
        }

        if (null === $cached) {
            $cached = apd_site_list_templates_raw($root);
            if (function_exists('set_transient')) {
                set_transient($key, $cached, apd_site_templates_cache_ttl());
            }
        }

        $memo[$root] = array('gen' => $gen, 'data' => $cached);
        return $cached;
    }
}

if (!function_exists('apd_site_template_matches')) {
    /**
     * Does a template serve any of the listing's trades? '*' matches anything.
     */
    function apd_site_template_matches(array $meta, array $trades): bool
    {
        $template_trades = (isset($meta['trades']) && is_array($meta['trades'])) ? $meta['trades'] : array();
        if (in_array('*', $template_trades, true)) {
            return true;
        }
        foreach ($template_trades as $trade) {
            if (in_array($trade, $trades, true)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('apd_site_gallery')) {
    /**
     * Templates available to a listing, trade specific ones first, then '*'.
     */
    function apd_site_gallery(string $root, array $trades): array
    {
        $templates = apd_site_list_templates($root);
        $matched   = array();
        $wildcard  = array();
        foreach ($templates as $id => $meta) {
            if (!apd_site_template_matches($meta, $trades)) {
                continue;
            }
            $template_trades = (isset($meta['trades']) && is_array($meta['trades'])) ? $meta['trades'] : array();
            if (in_array('*', $template_trades, true)) {
                $wildcard[$id] = $meta;
            } else {
                $matched[$id] = $meta;
            }
        }
        ksort($matched);
        ksort($wildcard);
        return array_merge($matched, $wildcard);
    }
}

if (!function_exists('apd_site_templates_ranked')) {
    /**
     * Every template in a root, trade specific matches first, then the rest.
     * Used by the builder so the owner sees a design for their trade at the top.
     */
    function apd_site_templates_ranked(string $root, array $trades): array
    {
        $templates = apd_site_list_templates($root);
        $first     = array();
        $rest      = array();
        foreach ($templates as $id => $meta) {
            $template_trades = (isset($meta['trades']) && is_array($meta['trades'])) ? $meta['trades'] : array();
            $exact = !in_array('*', $template_trades, true) && apd_site_template_matches($meta, $trades);
            if ($exact) {
                $first[$id] = $meta;
            } else {
                $rest[$id] = $meta;
            }
        }
        ksort($first);
        ksort($rest);
        return array_merge($first, $rest);
    }
}

if (!function_exists('apd_site_stock_merge')) {
    /**
     * Fill empty image slots from a template's stock set.
     *
     * @param array  $stock Template stock: hero_image, about_image, gallery[],
     *                      services[].image, why_us[].image (paths relative to the
     *                      template folder).
     * @param array  $data  Owner data.
     * @param string $base  Absolute URL prefix for the template folder.
     * @return array Owner data with the gaps filled.
     */
    function apd_site_stock_merge(array $stock, array $data, string $base = ''): array
    {
        $url = static function ($path) use ($base) {
            $path = (string) $path;
            if ('' === $path || preg_match('#^(?:https?:)?//#i', $path)) {
                return $path;
            }
            return rtrim($base, '/') . '/' . ltrim($path, '/');
        };

        if (empty($data['hero_image']) && !empty($stock['hero_image'])) {
            $data['hero_image'] = $url($stock['hero_image']);
        }
        if (empty($data['about_image']) && !empty($stock['about_image'])) {
            $data['about_image'] = $url($stock['about_image']);
        }
        if (empty($data['gallery']) && !empty($stock['gallery']) && is_array($stock['gallery'])) {
            $data['gallery'] = array_values(array_filter(array_map(static function ($g) use ($url) {
                if (!is_array($g) || empty($g['image'])) {
                    return null;
                }
                return array('image' => $url($g['image']), 'caption' => (string) ($g['caption'] ?? ''));
            }, $stock['gallery'])));
        }

        foreach (array('services', 'why_us') as $field) {
            if (empty($data[$field]) || !is_array($data[$field]) || empty($stock[$field]) || !is_array($stock[$field])) {
                continue;
            }
            $images = array();
            foreach ($stock[$field] as $slot) {
                if (is_array($slot) && !empty($slot['image'])) {
                    $images[] = $url($slot['image']);
                }
            }
            if (!$images) {
                continue;
            }
            $i = 0;
            foreach ($data[$field] as $idx => $item) {
                if (!is_array($item)) {
                    continue;
                }
                if (empty($item['image'])) {
                    $data[$field][$idx]['image'] = $images[$i % count($images)];
                }
                $i++;
            }
        }

        return $data;
    }
}

if (!function_exists('apd_site_basic_view')) {
    /**
     * The reduced field set shown on the free basic page after a trial ends:
     * business name, phone, suburb, up to 3 services, the about text and one
     * photo. Nothing is deleted - the full site stays stored and comes back
     * the moment the site is paid for (or put back on a trial).
     *
     * @param array $data          Stored owner data.
     * @param int   $service_limit Max services to show.
     * @return array name, phone, suburb, services[], about, photo
     */
    function apd_site_basic_view(array $data, int $service_limit = 3): array
    {
        $name = trim((string) ($data['business_name'] ?? ($data['name'] ?? '')));

        $services = array();
        foreach ((array) ($data['services'] ?? array()) as $item) {
            if (is_array($item)) {
                $title = trim((string) ($item['title'] ?? ''));
            } else {
                $title = trim((string) $item);
            }
            if ('' === $title) {
                continue;
            }
            $services[] = $title;
            if (count($services) >= max(1, $service_limit)) {
                break;
            }
        }

        $photos = isset($data['photos']) && is_array($data['photos'])
            ? array_values(array_filter($data['photos'], static function ($p) {
                return '' !== trim((string) $p);
            }))
            : array();

        $suburb = trim((string) ($data['suburb'] ?? ''));
        if ('' === $suburb) {
            $suburb = trim((string) ($data['service_area'] ?? ''));
        }
        $about = trim((string) ($data['about'] ?? ''));
        if ('' === $about) {
            $about = trim((string) ($data['description'] ?? ''));
        }

        return array(
            'name'     => $name,
            'phone'    => trim((string) ($data['phone'] ?? '')),
            'suburb'   => $suburb,
            'services' => $services,
            'about'    => $about,
            'photo'    => $photos ? (string) $photos[0] : '',
        );
    }
}

if (!function_exists('apd_site_basic_html')) {
    /**
     * The body of the free basic page. Deliberately simple: no gallery, no
     * quote form, no custom domain. The branding link is always shown; the
     * "Upgrade" link is only added when the caller passes an upgrade_url
     * (which the router only does for the site's own owner).
     *
     * @param array $view  Output of apd_site_basic_view().
     * @param array $links footer_url, footer_text, upgrade_url.
     */
    function apd_site_basic_html(array $view, array $links = array()): string
    {
        $e           = static function ($value): string {
            return apd_site_escape($value);
        };
        $footer_url  = (string) ($links['footer_url'] ?? '');
        $footer_text = (string) ($links['footer_text'] ?? '');
        if ('' === $footer_text && function_exists('apd_sites_footer_text')) {
            $footer_text = apd_sites_footer_text();
        }
        $upgrade_url = (string) ($links['upgrade_url'] ?? '');

        $name     = (string) ($view['name'] ?? '');
        $phone    = (string) ($view['phone'] ?? '');
        $suburb   = (string) ($view['suburb'] ?? '');
        $about    = (string) ($view['about'] ?? '');
        $photo    = (string) ($view['photo'] ?? '');
        $services = isset($view['services']) && is_array($view['services']) ? $view['services'] : array();

        $html = '<section class="apd-basic">';
        if ('' !== $name) {
            $html .= '<h1>' . $e($name) . '</h1>';
        }
        if ('' !== $phone) {
            $tel   = (string) preg_replace('/[^0-9+]/', '', $phone);
            $html .= '<p class="apd-basic-phone">Call <a href="tel:' . $e($tel) . '">' . $e($phone) . '</a></p>';
        }
        if ('' !== $suburb) {
            $html .= '<p class="apd-basic-suburb">' . $e($suburb) . '</p>';
        }
        if ('' !== $photo) {
            $html .= '<img class="apd-basic-photo" loading="lazy" src="' . $e($photo) . '" alt="">';
        }
        if ('' !== $about) {
            $html .= '<p class="apd-basic-about">' . $e($about) . '</p>';
        }
        if ($services) {
            $html .= '<ul class="apd-basic-services">';
            foreach ($services as $service) {
                $html .= '<li>' . $e($service) . '</li>';
            }
            $html .= '</ul>';
        }
        $html .= '</section>';

        $html .= '<footer class="apd-site-footer apd-basic-footer">';
        if ('' !== $footer_url) {
            $html .= '<a href="' . $e($footer_url) . '">' . $e($footer_text) . '</a>';
        } else {
            $html .= $e($footer_text);
        }
        if ('' !== $upgrade_url) {
            $html .= ' <a class="apd-basic-upgrade" href="' . $e($upgrade_url) . '">Upgrade</a>';
        }
        $html .= '</footer>';

        return $html;
    }
}
