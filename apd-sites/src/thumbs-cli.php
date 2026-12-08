<?php
/**
 * CLI: generate Pick-a-design preview screenshots for this WordPress site.
 * Usage: php thumbs-cli.php [--id=template-id] [--all] [--force]
 * Must be run with cwd or WP_ROOT pointing at the site public_html.
 */
if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

$root = getenv('WP_ROOT');
if (!$root) {
    $here = __DIR__;
    // .../wp-content/mu-plugins/apd-sites/src
    $guess = dirname($here, 5);
    if (is_file($guess . '/wp-load.php')) {
        $root = $guess;
    }
}
if (!$root || !is_file(rtrim($root, '/') . '/wp-load.php')) {
    fwrite(STDERR, "Cannot find wp-load.php. Set WP_ROOT.\n");
    exit(1);
}

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? (getenv('WP_HOST') ?: 'localhost');
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTPS'] = 'on';
define('WP_USE_THEMES', false);
require rtrim($root, '/') . '/wp-load.php';

if (!function_exists('apd_sites_thumb_generate')) {
    fwrite(STDERR, "thumbs.php is not loaded.\n");
    exit(1);
}

$opts = array('id' => '', 'all' => false, 'force' => false);
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--all') {
        $opts['all'] = true;
    } elseif ($arg === '--force') {
        $opts['force'] = true;
    } elseif (str_starts_with($arg, '--id=')) {
        $opts['id'] = substr($arg, 5);
    }
}

$ids = array();
if ($opts['id'] !== '') {
    $ids[] = basename($opts['id']);
} else {
    $tpl = function_exists('apd_site_templates_root') ? apd_site_templates_root() : '';
    if ($tpl && is_dir($tpl)) {
        foreach (scandir($tpl) ?: array() as $fn) {
            if ($fn === '.' || $fn === '..') {
                continue;
            }
            if (is_dir($tpl . '/' . $fn) && is_file($tpl . '/' . $fn . '/meta.json')) {
                $ids[] = $fn;
            }
        }
    }
}

if (!$ids) {
    fwrite(STDERR, "No templates found.\n");
    exit(1);
}

$ok = 0;
$fail = 0;
foreach ($ids as $id) {
    $res = apd_sites_thumb_generate($id, $opts['force']);
    if (!empty($res['ok'])) {
        $ok++;
        $skip = !empty($res['skipped']) ? ' skipped' : '';
        $bytes = isset($res['bytes']) ? (' ' . $res['bytes'] . 'B') : '';
        echo "OK $id$skip$bytes\n";
    } else {
        $fail++;
        echo "FAIL $id " . ($res['error'] ?? 'error') . "\n";
    }
}
echo "done ok=$ok fail=$fail\n";
exit($fail ? 2 : 0);
