<?php
/**
 * CLI: send at most one gentle after-publish checklist reminder per site.
 * Usage: WP_ROOT=... php wizard-cli.php --remind
 */
if (php_sapi_name() !== 'cli') {
    exit;
}

$root = getenv('WP_ROOT') ?: '';
if ($root === '' || !is_file(rtrim($root, '/').'/wp-load.php')) {
    fwrite(STDERR, "Set WP_ROOT to a WordPress root.\n");
    exit(2);
}

$argv_ok = in_array('--remind', $argv ?? array(), true);
if (!$argv_ok) {
    fwrite(STDERR, "Usage: php wizard-cli.php --remind\n");
    exit(2);
}

if (function_exists('apd_sites_in_thumb_quiet_hours') && apd_sites_in_thumb_quiet_hours()) {
    fwrite(STDOUT, "quiet hours, skip\n");
    exit(0);
}

$_SERVER['HTTP_HOST'] = getenv('WP_HOST') ?: 'localhost';
require rtrim($root, '/') . '/wp-load.php';

if (!function_exists('apd_sites_table') || !function_exists('apd_sites_send_checklist_reminder')) {
    fwrite(STDERR, "wizard helpers not loaded\n");
    exit(3);
}

global $wpdb;
$table = apd_sites_table();
$rows = $wpdb->get_results("SELECT * FROM {$table} WHERE status IN ('review','live','trial') ORDER BY id ASC", ARRAY_A);
$sent = 0;
$cap = 20;
foreach ((array) $rows as $row) {
    if ($sent >= $cap) {
        break;
    }
    $data = json_decode((string) ($row['data'] ?? ''), true);
    if (!is_array($data)) {
        $data = array();
    }
    if (!apd_sites_reminder_due($row, $data)) {
        continue;
    }
    if (apd_sites_send_checklist_reminder($row)) {
        $sent++;
        fwrite(STDOUT, 'sent listing ' . (int) ($row['listing_id'] ?? 0) . "\n");
    }
}
fwrite(STDOUT, "done sent={$sent}\n");
