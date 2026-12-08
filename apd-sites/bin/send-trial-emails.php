<?php
/**
 * Send the trial emails that are due right now.
 *
 * Usage:
 *   php bin/send-trial-emails.php            send the due emails (max 50)
 *   php bin/send-trial-emails.php --dry-run  print who would get which email,
 *                                            sending nothing (site id and
 *                                            email type only, never an address)
 *
 * The script needs WordPress: it looks for wp-load.php up the tree from this
 * file and in the current directory, and loads it so wp_mail(), the database
 * and the directory core are all available. Set APD_SITES_WP_LOAD to point at
 * wp-load.php directly if the search cannot find it.
 *
 * Nothing is sent while APD_SITES_EMAILS is off.
 */

if ('cli' !== PHP_SAPI) {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

$args = array_slice($argv, 1);
$dry  = in_array('--dry-run', $args, true);

/**
 * Find wp-load.php by walking up from this file and checking the current
 * directory.
 */
function apd_sites_cli_find_wp_load(): string
{
    $env = getenv('APD_SITES_WP_LOAD');
    if (is_string($env) && '' !== $env && is_file($env)) {
        return $env;
    }

    $candidates = array();
    $dir        = __DIR__;
    for ($i = 0; $i < 8; $i++) {
        $dir          = dirname($dir);
        $candidates[] = $dir . '/wp-load.php';
    }
    $candidates[] = getcwd() . '/wp-load.php';

    foreach ($candidates as $candidate) {
        if ('' !== $candidate && is_file($candidate)) {
            return $candidate;
        }
    }
    return '';
}

$wp_load = apd_sites_cli_find_wp_load();
if ('' === $wp_load) {
    fwrite(STDERR, "Could not find wp-load.php. Run this from the WordPress root or set APD_SITES_WP_LOAD.\n");
    exit(1);
}

require_once $wp_load;

if (!function_exists('apd_sites_run_due_emails')) {
    fwrite(STDERR, "APD Sites is not loaded (is the plugin in mu-plugins?).\n");
    exit(1);
}

if (!$dry && !(defined('APD_SITES_EMAILS') && APD_SITES_EMAILS)) {
    fwrite(STDOUT, "APD_SITES_EMAILS is off. Nothing to send.\n");
    exit(0);
}

$result = apd_sites_run_due_emails(50, $dry);

foreach ($result as $item) {
    if ($dry) {
        fwrite(STDOUT, 'DRY RUN  site ' . (int) $item['site_id'] . ' -> ' . $item['type'] . " (not sent)\n");
    } elseif (!empty($item['sent'])) {
        fwrite(STDOUT, 'SENT     site ' . (int) $item['site_id'] . ' -> ' . $item['type'] . "\n");
    } else {
        fwrite(STDOUT, 'SKIPPED  site ' . (int) $item['site_id'] . ' -> ' . $item['type'] . "\n");
    }
}

if ($dry) {
    fwrite(STDOUT, count($result) . " email(s) would be sent.\n");
} else {
    fwrite(STDOUT, count($result) . " email(s) processed.\n");
}

exit(0);
