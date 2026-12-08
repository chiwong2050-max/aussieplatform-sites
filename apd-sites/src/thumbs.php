<?php
/**
 * Builder "Pick a design" card names, style labels, and cached preview screenshots.
 * Screenshots are the top of each design's sample page (no admin chrome).
 */
if (!defined('ABSPATH') && php_sapi_name() !== 'cli') {
    exit;
}

function apd_sites_hex_luma(string $hex): float
{
    $hex = ltrim(trim($hex), '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return 1.0;
    }
    $r = hexdec(substr($hex, 0, 2)) / 255;
    $g = hexdec(substr($hex, 2, 2)) / 255;
    $b = hexdec(substr($hex, 4, 2)) / 255;
    return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
}

function apd_sites_bg_tone(array $meta): string
{
    $bg = '';
    if (!empty($meta['colors']['bg']) && is_string($meta['colors']['bg'])) {
        $bg = (string) $meta['colors']['bg'];
    }
    $luma = apd_sites_hex_luma($bg !== '' ? $bg : '#ffffff');
    if ($luma < 0.35) {
        return 'dark';
    }
    // Warm cream / parchment (massage-a/b/c use #eeeee6).
    if (preg_match('/^#?(f[5-9]|e[8-f]|f[0-4]e|eee)/i', ltrim($bg, '#')) && $luma < 0.96 && $luma > 0.7) {
        $r = hexdec(substr(str_pad(ltrim($bg, '#'), 6, '0'), 0, 2));
        $b = hexdec(substr(str_pad(ltrim($bg, '#'), 6, '0'), 4, 2));
        if ($r - $b > 8) {
            return 'warm';
        }
        // #eeeee6 is slightly warm (r=238, b=230)
        if ($r >= $b) {
            return 'warm';
        }
    }
    return 'light';
}

function apd_sites_layout_kind(array $meta): string
{
    $id = (string) ($meta['id'] ?? '');
    if ($id === 'example-gallery') {
        return 'gallery first';
    }
    if ($id === 'example-services') {
        return 'services first';
    }
    if ($id === 'example-classic') {
        return 'big photo hero';
    }
    $stock = (isset($meta['stock']) && is_array($meta['stock'])) ? $meta['stock'] : array();
    if (!empty($stock['hero_image'])) {
        return 'big photo hero';
    }
    return 'about first';
}

function apd_sites_style_label(array $meta): string
{
    $custom = trim((string) ($meta['style_label'] ?? ''));
    if ($custom !== '') {
        return $custom;
    }
    $tone = apd_sites_bg_tone($meta);
    $layout = apd_sites_layout_kind($meta);
    $tone_phrase = array(
        'dark'  => 'Dark & elegant',
        'warm'  => 'Warm cream',
        'light' => 'Light & simple',
    );
    $prefix = $tone_phrase[$tone] ?? 'Light & simple';
    return $prefix . ', ' . $layout;
}

function apd_sites_name_tokens(string $name): array
{
    $s = strtolower($name);
    $s = preg_replace('/[^a-z0-9]+/', ' ', $s);
    $filler = array('therapy', 'studio', 'clinic', 'and', 'the', 'a', 'an', 'for', 'wellness', 'professional');
    $out = array();
    foreach (preg_split('/\s+/', trim((string) $s)) as $w) {
        if ($w === '' || in_array($w, $filler, true)) {
            continue;
        }
        $out[] = $w;
    }
    return $out;
}

function apd_sites_names_are_close(string $a, string $b): bool
{
    if (strcasecmp(trim($a), trim($b)) === 0) {
        return true;
    }
    $ta = apd_sites_name_tokens($a);
    $tb = apd_sites_name_tokens($b);
    if (!$ta || !$tb) {
        return false;
    }
    $sa = array_values(array_unique($ta));
    $sb = array_values(array_unique($tb));
    $ia = array_intersect($sa, $sb);
    if (count($ia) === count($sa) || count($ia) === count($sb)) {
        return true;
    }
    $union = array_unique(array_merge($sa, $sb));
    return (count($ia) / max(1, count($union))) >= 0.6;
}

function apd_sites_card_name(array $meta, array $pool = array()): string
{
    $custom = trim((string) ($meta['card_name'] ?? ''));
    if ($custom !== '') {
        return $custom;
    }
    $known = array(
        'deep-tissue-massage'        => 'Deep Tissue, about first',
        'massage-b'                  => 'Deep Tissue, photo hero',
        'massage-c'                  => 'Day Spa, warm cream',
        'relaxation-massage-spa'     => 'Relaxation Spa, light',
        'massage-a'                  => 'Remedial, warm cream',
        'remedial-massage'           => 'Remedial, light clinic',
        'myotherapy'                 => 'Myotherapy, light clinic',
        'myotherapy-a'               => 'Myotherapy, warm cream',
        'example-classic'            => 'Classic hero',
        'example-gallery'            => 'Gallery first',
        'example-services'           => 'Services first',
        'cleaning-a'                 => 'Bright & Tidy Cleaning',
        'cleaning-b'                 => 'Fresh Home Cleaning',
    );
    $id = (string) ($meta['id'] ?? '');
    if (isset($known[$id])) {
        return $known[$id];
    }
    $name = trim((string) ($meta['name'] ?? $id));
    if ($name === '') {
        $name = $id;
    }
    if (!$pool) {
        return $name;
    }
    $dup = false;
    foreach ($pool as $other) {
        if (!is_array($other)) {
            continue;
        }
        $oid = (string) ($other['id'] ?? '');
        if ($oid === '' || $oid === $id) {
            continue;
        }
        $oname = trim((string) ($other['name'] ?? $oid));
        if (apd_sites_names_are_close($name, $oname)) {
            $dup = true;
            break;
        }
    }
    if (!$dup) {
        return $name;
    }
    $layout = apd_sites_layout_kind($meta);
    $tone = apd_sites_bg_tone($meta);
    $short = array('dark' => 'dark', 'warm' => 'warm cream', 'light' => 'light');
    $tone_s = $short[$tone] ?? 'light';
    return $name . ', ' . $tone_s . ', ' . $layout;
}

function apd_sites_previews_dir(): string
{
    if (defined('WP_CONTENT_DIR')) {
        return rtrim((string) WP_CONTENT_DIR, '/\\') . '/apd-sites-assets/previews';
    }
    return dirname(__DIR__, 2) . '/apd-sites-assets/previews';
}

function apd_sites_previews_url(): string
{
    if (function_exists('content_url')) {
        $url = rtrim((string) content_url('apd-sites-assets/previews'), '/');
        if (function_exists('set_url_scheme')) {
            $url = set_url_scheme($url, 'https');
        } elseif (str_starts_with($url, 'http://')) {
            $url = 'https://' . substr($url, 7);
        }
        return $url;
    }
    return '';
}

function apd_sites_preview_thumb_file(string $id): string
{
    $id = preg_replace('/[^a-zA-Z0-9._-]+/', '', $id);
    return apd_sites_previews_dir() . '/' . $id . '.webp';
}

function apd_sites_preview_thumb_url(string $id): string
{
    $id = preg_replace('/[^a-zA-Z0-9._-]+/', '', $id);
    $file = apd_sites_preview_thumb_file($id);
    if ($id === '' || !is_file($file)) {
        return '';
    }
    $base = apd_sites_previews_url();
    if ($base === '') {
        return '';
    }
    return rtrim($base, '/') . '/' . rawurlencode($id) . '.webp?v=' . filemtime($file);
}

function apd_sites_preview_source_mtime(string $id): int
{
    $root = function_exists('apd_site_templates_root') ? apd_site_templates_root() : '';
    $dir = rtrim($root, '/\\') . '/' . basename($id);
    $t = 0;
    foreach (array('template.html', 'style.css', 'meta.json') as $f) {
        $p = $dir . '/' . $f;
        if (is_file($p)) {
            $t = max($t, (int) filemtime($p));
        }
    }
    $img = $dir . '/images';
    if (is_dir($img)) {
        foreach (scandir($img) ?: array() as $fn) {
            if ($fn === '.' || $fn === '..') {
                continue;
            }
            $p = $img . '/' . $fn;
            if (is_file($p)) {
                $t = max($t, (int) filemtime($p));
            }
        }
    }
    return $t;
}

function apd_sites_preview_thumb_stale(string $id): bool
{
    $file = apd_sites_preview_thumb_file($id);
    if (!is_file($file) || filesize($file) < 1000) {
        return true;
    }
    $src = apd_sites_preview_source_mtime($id);
    return $src > 0 && $src > (int) filemtime($file);
}

function apd_sites_chrome_bin(): string
{
    $env = getenv('APD_THUMBS_CHROME');
    if (is_string($env) && $env !== '' && is_executable($env)) {
        return $env;
    }
    $link = '/opt/apd-thumbs/chrome-headless-shell';
    if (is_executable($link)) {
        return $link;
    }
    $hits = glob('/opt/apd-thumbs/browsers/chrome-headless-shell/*/chrome-headless-shell-linux64/chrome-headless-shell') ?: array();
    if ($hits) {
        rsort($hits);
        if (is_executable($hits[0])) {
            return $hits[0];
        }
    }
    foreach (array('chromium', 'chromium-browser', 'google-chrome', 'google-chrome-stable') as $n) {
        $w = trim((string) shell_exec('command -v ' . escapeshellarg($n) . ' 2>/dev/null'));
        if ($w !== '' && is_executable($w)) {
            return $w;
        }
    }
    return '';
}

function apd_sites_thumb_rewrite_images(string $html, string $id): string
{
    $id = basename($id);
    $assets = '';
    if (function_exists('apd_sites_public_assets_dir')) {
        $assets = rtrim(apd_sites_public_assets_dir(), '/\\') . '/' . $id;
    }
    if ($assets === '' || !is_dir($assets)) {
        $root = function_exists('apd_site_templates_root') ? apd_site_templates_root() : '';
        $assets = rtrim($root, '/\\') . '/' . $id;
    }
    $assets = realpath($assets) ?: $assets;
    // Map public template URL and relative images/ to file:// so Chrome
    // does not depend on nginx/DNS while capturing.
    $map = static function (string $url) use ($assets, $id): string {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, 'data:') || str_starts_with($url, 'file:')) {
            return $url;
        }
        $path = '';
        if (preg_match('#(?:^|/)apd-sites-assets/templates/' . preg_quote($id, '#') . '/(.+)$#', $url, $m)) {
            $path = $assets . '/' . ltrim($m[1], '/');
        } elseif (preg_match('#^(?:\./)?images/([^?]+)#', $url, $m)) {
            $path = $assets . '/images/' . $m[1];
        } elseif (preg_match('#^images/([^?]+)#', $url, $m)) {
            $path = $assets . '/images/' . $m[1];
        }
        if ($path !== '' && is_file($path)) {
            return 'file://' . $path;
        }
        return $url;
    };
    $html = (string) preg_replace_callback('/(\bsrc\s*=\s*)(["\'])([^"\']+)(\2)/i', static function ($m) use ($map) {
        return $m[1] . $m[2] . $map($m[3]) . $m[4];
    }, $html);
    $html = (string) preg_replace_callback('/(\burl\()(["\']?)([^)\'"]+)(\2\))/i', static function ($m) use ($map) {
        return $m[1] . $m[2] . $map($m[3]) . $m[4];
    }, $html);
    return $html;
}

function apd_sites_thumb_render_html(string $id): string
{
    $id = basename($id);
    $root = apd_site_templates_root();
    $meta = function_exists('apd_site_load_meta') ? apd_site_load_meta($root, $id) : array();
    if (!is_array($meta) || !$meta) {
        return '';
    }
    $meta['id'] = $id;
    $sample = function_exists('apd_site_sample_data') ? apd_site_sample_data($meta) : array();
    $data = function_exists('apd_sites_render_data') ? apd_sites_render_data($meta, $sample, 0) : $sample;
    $html = apd_site_render_document($root, $id, $data, array(
        'title'      => (string) ($meta['name'] ?? $id),
        'description'=> '',
        'indexing'   => false,
        'header'     => '',
        'footer'     => '',
        'lang'       => function_exists('apd_sites_i18n_locale') ? apd_sites_i18n_locale() : 'en-AU',
        'dir'        => function_exists('apd_sites_i18n_dir') ? apd_sites_i18n_dir() : 'ltr',
    ));
    return apd_sites_thumb_rewrite_images($html, $id);
}

function apd_sites_thumb_generate(string $id, bool $force = false): array
{
    $id = basename($id);
    $out = array('ok' => false, 'id' => $id, 'file' => '', 'error' => '');
    if ($id === '') {
        $out['error'] = 'Missing template id.';
        return $out;
    }
    $dest = apd_sites_preview_thumb_file($id);
    if (!$force && !apd_sites_preview_thumb_stale($id) && is_file($dest)) {
        $out['ok'] = true;
        $out['file'] = $dest;
        $out['skipped'] = true;
        return $out;
    }
    $chrome = apd_sites_chrome_bin();
    if ($chrome === '') {
        $out['error'] = 'Headless Chrome is not installed yet.';
        return $out;
    }
    $html = apd_sites_thumb_render_html($id);
    if (strlen($html) < 200) {
        $out['error'] = 'Could not render the sample page.';
        return $out;
    }
    $work = '/tmp/apd-thumb-work-' . getmypid();
    if (!is_dir($work) && !mkdir($work, 0700, true) && !is_dir($work)) {
        $out['error'] = 'Could not create a work folder.';
        return $out;
    }
    $html_path = $work . '/' . $id . '.html';
    $png_path  = $work . '/' . $id . '.png';
    file_put_contents($html_path, $html);
    $cmd = array(
        $chrome,
        '--headless=new',
        '--disable-gpu',
        '--no-sandbox',
        '--hide-scrollbars',
        '--disable-dev-shm-usage',
        '--allow-file-access-from-files',
        '--window-size=1280,800',
        '--default-background-color=FFFFFFFF',
        '--screenshot=' . $png_path,
        '--virtual-time-budget=8000',
        'file://' . $html_path,
    );
    $proc = proc_open($cmd, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, $work, array(
        'HOME' => '/tmp',
        'CHROME_HEADLESS' => '1',
    ));
    if (!is_resource($proc)) {
        $out['error'] = 'Could not start Chrome.';
        return $out;
    }
    stream_set_timeout($pipes[1], 25);
    stream_set_timeout($pipes[2], 25);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($proc);
    if (!is_file($png_path) || filesize($png_path) < 1000) {
        $out['error'] = 'Chrome did not write a screenshot.' . ($code ? " exit=$code" : '');
        @unlink($html_path);
        return $out;
    }
    $dir = dirname($dest);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $ok = apd_sites_thumb_to_webp($png_path, $dest);
    @unlink($png_path);
    @unlink($html_path);
    @rmdir($work);
    if (!$ok || !is_file($dest)) {
        $out['error'] = 'Could not write the WebP thumbnail.';
        return $out;
    }
    if (function_exists('posix_getpwnam')) {
        $u = posix_getpwnam('ausweb');
        if ($u) {
            @chown($dest, (int) $u['uid']);
            @chgrp($dest, (int) $u['gid']);
            @chown($dir, (int) $u['uid']);
            @chgrp($dir, (int) $u['gid']);
        }
    }
    @chmod($dest, 0644);
    $out['ok'] = true;
    $out['file'] = $dest;
    $out['bytes'] = filesize($dest);
    return $out;
}

function apd_sites_thumb_to_webp(string $png, string $dest): bool
{
    if (!function_exists('imagecreatefrompng') || !function_exists('imagewebp')) {
        return @copy($png, preg_replace('/\.webp$/', '.png', $dest));
    }
    $im = @imagecreatefrompng($png);
    if (!$im) {
        return false;
    }
    $w = imagesx($im);
    $h = imagesy($im);
    // Keep the top of the page; trim any leftover empty bottom if Chrome
    // wrote a taller canvas than 800px.
    $target_h = (int) round($w * 800 / 1280);
    if ($target_h > 0 && $target_h < $h) {
        $crop = imagecreatetruecolor($w, $target_h);
        imagecopy($crop, $im, 0, 0, 0, 0, $w, $target_h);
        imagedestroy($im);
        $im = $crop;
        $h = $target_h;
    }
    // Card-sized webp, still sharp enough on a 2x display.
    $tw = 960;
    $th = (int) max(1, round($h * ($tw / max(1, $w))));
    $out = imagecreatetruecolor($tw, $th);
    imagecopyresampled($out, $im, 0, 0, 0, 0, $tw, $th, $w, $h);
    $tmp = $dest . '.tmp.webp';
    $ok = imagewebp($out, $tmp, 82);
    imagedestroy($im);
    imagedestroy($out);
    if ($ok && is_file($tmp)) {
        return @rename($tmp, $dest);
    }
    @unlink($tmp);
    return false;
}

function apd_sites_thumb_queue_path(): string
{
    return '/var/lib/apd-thumbs/queue';
}

function apd_sites_thumb_enqueue(string $host, string $id): void
{
    $id = basename($id);
    $host = basename($host);
    if ($id === '' || $host === '') {
        return;
    }
    $dir = apd_sites_thumb_queue_path();
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $line = $host . "\t" . $id . "\t" . date('c') . "\n";
    @file_put_contents($dir . '/' . $host . '__' . $id . '.job', $line);
}

function apd_sites_in_thumb_quiet_hours(?DateTimeInterface $now = null): bool
{
    // Melbourne: skip ~1:30am backup window and the 3am job window.
    $tz = new DateTimeZone('Australia/Melbourne');
    $t = $now ? DateTimeImmutable::createFromInterface($now)->setTimezone($tz) : new DateTimeImmutable('now', $tz);
    $hm = ((int) $t->format('H')) * 60 + (int) $t->format('i');
    return ($hm >= 50 && $hm < 140) || ($hm >= 160 && $hm < 220);
}

function apd_sites_card_thumb_src(string $id, array $meta): string
{
    $preview = apd_sites_preview_thumb_url($id);
    if ($preview !== '') {
        return $preview;
    }
    $thumb = isset($meta['thumbnail']) ? (string) $meta['thumbnail'] : '';
    if ($thumb !== '' && function_exists('apd_sites_template_url')) {
        return rtrim(apd_sites_template_url($id), '/') . '/' . ltrim($thumb, '/');
    }
    return '';
}
