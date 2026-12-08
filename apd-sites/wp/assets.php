<?php
/**
 * Public copies of template images.
 *
 * MU-plugins is not web-readable (700, and 403 by design), so thumbnails and
 * stock photos are published under wp-content/apd-sites-assets/.
 */

if (!function_exists('apd_sites_public_assets_dir')) {
    function apd_sites_public_assets_dir(): string
    {
        if (defined('WP_CONTENT_DIR')) {
            return rtrim((string) WP_CONTENT_DIR, '/\\') . '/apd-sites-assets/templates';
        }
        return dirname(__DIR__, 2) . '/apd-sites-assets/templates';
    }
}

if (!function_exists('apd_sites_public_assets_url')) {
    function apd_sites_public_assets_url(): string
    {
        if (function_exists('content_url')) {
            $url = rtrim((string) content_url('apd-sites-assets/templates'), '/');
            // The site is served on HTTPS (Cloudflare / force-SSL). content_url()
            // can still return http behind the proxy, which browsers then block.
            if (function_exists('set_url_scheme')) {
                $url = set_url_scheme($url, 'https');
            } elseif (0 === strpos($url, 'http://')) {
                $url = 'https://' . substr($url, 7);
            }
            return $url;
        }
        return '';
    }
}

if (!function_exists('apd_sites_is_publishable_image')) {
    function apd_sites_is_publishable_image(string $filename): bool
    {
        return (bool) preg_match('/\.(?:webp|jpe?g|png|gif|svg)$/i', $filename);
    }
}

if (!function_exists('apd_sites_sync_public_assets')) {
    /**
     * Copy each template's image files into the public assets folder.
     * Missing destination directories are created when the process can write.
     *
     * @return int Number of files copied or refreshed.
     */
    function apd_sites_sync_public_assets(): int
    {
        $root = function_exists('apd_site_templates_root') ? apd_site_templates_root() : '';
        $dest = apd_sites_public_assets_dir();
        if ('' === $root || !is_dir($root)) {
            return 0;
        }
        if (!is_dir($dest)) {
            if (!@mkdir($dest, 0755, true) && !is_dir($dest)) {
                return 0;
            }
        }
        // Deny PHP execution if Apache serves this folder.
        $ht = $dest . '/../.htaccess';
        if (!is_file($ht)) {
            @file_put_contents(
                $ht,
                "Options -Indexes\n<FilesMatch \"\\.(?i:php|phtml|phar|pl|py|exe)$\">\nRequire all denied\n</FilesMatch>\n"
            );
        }
        $copied = 0;
        $templates = is_dir($root) ? scandir($root) : false;
        if (false === $templates) {
            return 0;
        }
        foreach ($templates as $id) {
            if ('.' === $id || '..' === $id) {
                continue;
            }
            $src_dir = $root . '/' . $id . '/images';
            if (!is_dir($src_dir)) {
                continue;
            }
            $out_dir = $dest . '/' . $id . '/images';
            if (!is_dir($out_dir) && !@mkdir($out_dir, 0755, true) && !is_dir($out_dir)) {
                continue;
            }
            $files = scandir($src_dir);
            if (false === $files) {
                continue;
            }
            foreach ($files as $file) {
                if ('.' === $file || '..' === $file || !apd_sites_is_publishable_image($file)) {
                    continue;
                }
                $from = $src_dir . '/' . $file;
                $to   = $out_dir . '/' . $file;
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
        }
        return $copied;
    }
}

if (function_exists('add_action')) {
    add_action('init', 'apd_sites_sync_public_assets', 20);
}
