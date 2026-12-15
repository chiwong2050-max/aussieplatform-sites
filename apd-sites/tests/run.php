<?php
/**
 * Tiny acceptance test runner. No Composer, no WordPress required.
 *
 * Run from the plugin folder:
 *   cd apd-sites && php tests/run.php
 */

$apd_sites  = dirname(__DIR__);              // .../apd-sites
$repo_root  = dirname($apd_sites);           // repo root
$src_dir    = $apd_sites . '/src';
$templates  = $apd_sites . '/templates';
$fixtures   = $apd_sites . '/tests/fixtures';
$work_dir   = $apd_sites . '/tests/tmp';

// The quote tool publishes its bundles under wp-content/apd-sites-assets/.
// Point that at a scratch folder so the asset sync can be exercised safely.
if (!defined('WP_CONTENT_DIR')) {
    define('WP_CONTENT_DIR', $work_dir . '/wp-content');
}

/*
 * Minimal WordPress stubs so the real reference core (reference/zz-apd-core.php)
 * can be loaded without WordPress. Only the symbols it touches at include time
 * are needed.
 */
if (!defined('ABSPATH')) {
    define('ABSPATH', $repo_root . '/');
}
if (!function_exists('add_action')) {
    function add_action($hook, $callback = null, $priority = 10, $args = 1)
    {
        return true;
    }
}
if (!function_exists('add_filter')) {
    function add_filter($hook, $callback = null, $priority = 10, $args = 1)
    {
        return true;
    }
}
if (!function_exists('apply_filters')) {
    function apply_filters($hook, $value = null, ...$args)
    {
        return $value;
    }
}
if (!function_exists('do_action')) {
    function do_action($hook, ...$args)
    {
        return null;
    }
}
if (!function_exists('add_shortcode')) {
    function add_shortcode($tag, $callback = null)
    {
        return true;
    }
}

/*
 * A few more stubs, so the quote tool's WordPress layer can be exercised
 * without WordPress. Only the symbols the tool touches are needed.
 */
if (!function_exists('esc_html')) {
    function esc_html($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
if (!function_exists('esc_url')) {
    function esc_url($url)
    {
        return (string) $url;
    }
}
if (!function_exists('shortcode_atts')) {
    function shortcode_atts($pairs, $atts, $shortcode = '')
    {
        $atts = (array) $atts;
        $out  = array();
        foreach ((array) $pairs as $key => $default) {
            $out[$key] = array_key_exists($key, $atts) ? $atts[$key] : $default;
        }
        return $out;
    }
}
if (!function_exists('wp_enqueue_script')) {
    function wp_enqueue_script(...$args)
    {
        return true;
    }
}
if (!function_exists('wp_enqueue_style')) {
    function wp_enqueue_style(...$args)
    {
        return true;
    }
}
if (!function_exists('wp_register_script')) {
    function wp_register_script(...$args)
    {
        return true;
    }
}
if (!function_exists('wp_register_style')) {
    function wp_register_style(...$args)
    {
        return true;
    }
}
if (!function_exists('content_url')) {
    function content_url($path = '')
    {
        return 'http://example.com/wp-content/' . ltrim((string) $path, '/');
    }
}
if (!function_exists('set_url_scheme')) {
    function set_url_scheme($url, $scheme = null)
    {
        if ('https' === $scheme) {
            return (string) preg_replace('#^http://#', 'https://', (string) $url);
        }
        return (string) $url;
    }
}
if (!function_exists('rest_url')) {
    function rest_url($path = '')
    {
        return 'https://example.com/wp-json/' . ltrim((string) $path, '/');
    }
}
if (!function_exists('wp_create_nonce')) {
    function wp_create_nonce($action = -1)
    {
        return 'testnonce';
    }
}

require_once $src_dir . '/trade-families.php';
require_once $src_dir . '/sanitise.php';
require_once $src_dir . '/validate.php';
require_once $src_dir . '/render.php';
require_once $src_dir . '/routing.php';
require_once $src_dir . '/trial.php';
require_once $src_dir . '/brand.php';
require_once $src_dir . '/emails.php';
require_once $src_dir . '/clicksites.php';
require_once $src_dir . '/writer.php';
require_once $src_dir . '/importer.php';
require_once $src_dir . '/sitemap.php';
require_once $src_dir . '/indexnow.php';
require_once $src_dir . '/privacy.php';
require_once $src_dir . '/quotetool-pricing.php';
require_once $src_dir . '/quotetool-validate.php';
require_once $repo_root . '/reference/zz-apd-core.php';
require_once $apd_sites . '/wp/privacy.php';
require_once $apd_sites . '/wp/quotetool.php';
require_once $apd_sites . '/wp/quotetool-rest.php';
require_once $apd_sites . '/wp/quotetool-pages.php';
require_once $apd_sites . '/wp/quotetool-embed.php';

$GLOBALS['apd_pass'] = 0;
$GLOBALS['apd_fail'] = 0;

function t_ok($condition, string $message): void
{
    if ($condition) {
        $GLOBALS['apd_pass']++;
        echo "  PASS  {$message}\n";
    } else {
        $GLOBALS['apd_fail']++;
        echo "  FAIL  {$message}\n";
    }
}

function t_eq($expected, $actual, string $message): void
{
    t_ok(
        $expected === $actual,
        $message . ($expected === $actual ? '' : ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')')
    );
}

function rrmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = scandir($dir);
    foreach ($items as $item) {
        if ('.' === $item || '..' === $item) {
            continue;
        }
        $path = $dir . '/' . $item;
        if (is_dir($path)) {
            rrmdir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

function copydir(string $src, string $dst): void
{
    if (!is_dir($dst)) {
        @mkdir($dst, 0775, true);
    }
    $items = scandir($src);
    foreach ($items as $item) {
        if ('.' === $item || '..' === $item) {
            continue;
        }
        $s = $src . '/' . $item;
        $d = $dst . '/' . $item;
        if (is_dir($s)) {
            copydir($s, $d);
        } else {
            copy($s, $d);
        }
    }
}

echo "APD Sites acceptance tests\n";
echo str_repeat('-', 60) . "\n";

/* ------------------------------------------------------------------ *
 * 1. Importer
 * ------------------------------------------------------------------ */
echo "\nImporter\n";
$fixture    = $fixtures . '/clicksites-sample';
$import_out = $work_dir . '/example-import';
rrmdir($import_out);

$report = apd_site_import_clicksites($fixture, $import_out, array(
    'id'     => 'example-import',
    'name'   => 'Example Import',
    'trades' => array('*'),
));

$imported_html = is_file($import_out . '/template.html') ? (string) file_get_contents($import_out . '/template.html') : '';
$imported_css  = is_file($import_out . '/style.css') ? (string) file_get_contents($import_out . '/style.css') : '';

t_ok(false === stripos($imported_html, '<script'), 'importer removes <script> tags');
t_ok(false === stripos($imported_html, 'onclick'), 'importer removes onclick attributes');
t_ok(false === stripos($imported_html, 'onload'), 'importer removes other on* attributes');
t_ok(false === stripos($imported_html, 'javascript:'), 'importer removes javascript: URLs');
t_ok(false === stripos($imported_html, '<iframe'), 'importer removes external iframes');
t_ok(false === stripos($imported_html, 'google-analytics'), 'importer removes tracking pixels');
t_ok(false === stripos($imported_html, 'external.example.com'), 'importer removes off-site forms');
t_ok(false === stripos($imported_css, '@import'), 'importer strips @import rules');
t_ok(in_array('slogan', $report['placeholders']['unknown'], true), 'importer reports unknown placeholders (slogan)');
t_ok(in_array('images/hero.jpg', $report['images'], true), 'importer copies local images into the template');
t_ok(count($report['removed']) > 0, 'importer reports what it removed');
$imported_meta = json_decode((string) file_get_contents($import_out . '/meta.json'), true);
t_ok(is_array($imported_meta) && false === $imported_meta['example'], 'imported template meta.json has example:false');

/* ------------------------------------------------------------------ *
 * 2. Trade families
 * ------------------------------------------------------------------ */
echo "\nTrade families\n";
$family_map = apd_site_trade_family_map();
$missing    = array();
foreach (array_keys(apd_trades()) as $slug) {
    if (!isset($family_map[$slug])) {
        $missing[] = $slug;
    }
}
t_ok(!$missing, 'every apd_trades() slug maps to a family' . ($missing ? ': ' . implode(', ', $missing) : ''));

$counts = array();
foreach (apd_site_families() as $def) {
    foreach ($def['trades'] as $trade) {
        $counts[$trade] = isset($counts[$trade]) ? $counts[$trade] + 1 : 1;
    }
}
$dupes = array();
foreach ($counts as $trade => $count) {
    if ($count > 1) {
        $dupes[] = $trade;
    }
}
t_ok(!$dupes, 'each trade belongs to exactly one family' . ($dupes ? ': ' . implode(', ', $dupes) : ''));
t_eq('build', apd_site_trade_family('plumber'), 'plumber is in the build family');
t_eq('pets', apd_site_trade_family('dog-walking'), 'dog-walking is in the pets family');

/* ------------------------------------------------------------------ *
 * 3. Gallery
 * ------------------------------------------------------------------ */
echo "\nGallery\n";
$gallery      = apd_site_gallery($templates, array('plumber'));
$gallery_keys = array_keys($gallery);
t_eq(4, count($gallery), 'gallery lists the plumbing template plus the 3 Example layouts for a plumber');
t_eq('plumbing-a', $gallery_keys[0], 'the trade specific template sorts before the Example layouts');
$example_count = 0;
foreach ($gallery as $meta) {
    if (!empty($meta['example'])) {
        $example_count++;
    }
}
t_eq(3, $example_count, 'the 3 Example layouts are marked example:true');

$gallery_tmp = $work_dir . '/gallery';
rrmdir($gallery_tmp);
@mkdir($gallery_tmp, 0775, true);
foreach (array('example-classic', 'example-services', 'example-gallery') as $tid) {
    copydir($templates . '/' . $tid, $gallery_tmp . '/' . $tid);
}
@mkdir($gallery_tmp . '/plumber-special', 0775, true);
file_put_contents(
    $gallery_tmp . '/plumber-special/meta.json',
    json_encode(array('id' => 'plumber-special', 'name' => 'Plumber special', 'example' => false, 'trades' => array('plumber'), 'fields' => array()))
);
file_put_contents($gallery_tmp . '/plumber-special/template.html', '<p>{{name}}</p>');

$sorted      = apd_site_gallery($gallery_tmp, array('plumber'));
$sorted_keys = array_keys($sorted);
t_eq('plumber-special', $sorted_keys[0], 'a trades:["plumber"] template sorts before the Example layouts');

/* ------------------------------------------------------------------ *
 * 4. Renderer and validator
 * ------------------------------------------------------------------ */
echo "\nRenderer and validator\n";
$classic_meta = apd_site_load_meta($templates, 'example-classic');
$render_data  = array(
    'name'        => '<b>Bob</b>',
    'phone'       => '0400 000 000',
    'description' => 'Friendly & reliable',
    'services'    => array(array('title' => 'Blocked drains')),
);
$rendered = apd_site_render($templates, 'example-classic', $render_data);
t_ok(false !== strpos($rendered, '&lt;b&gt;Bob&lt;/b&gt;'), 'renderer escapes HTML in owner text');
t_ok(false === strpos($rendered, '<b>Bob</b>'), 'renderer never outputs raw owner HTML');
t_ok(false !== strpos($rendered, 'Friendly &amp; reliable'), 'renderer escapes ampersands');

$errors = apd_site_validate($classic_meta['fields'], array());
t_ok(isset($errors['name']) && isset($errors['phone']), 'missing required fields fail validation');
$valid = apd_site_validate($classic_meta['fields'], array('name' => 'Bob', 'phone' => '0400 000 000'));
t_eq(0, count($valid), 'valid data passes validation');
$too_long = apd_site_validate($classic_meta['fields'], array('name' => str_repeat('a', 200), 'phone' => '1'));
t_ok(isset($too_long['name']), 'fields longer than max fail validation');

/* ------------------------------------------------------------------ *
 * 5. Indexing and route gating
 * ------------------------------------------------------------------ */
echo "\nIndexing and route gating\n";
$doc  = apd_site_render_document($templates, 'example-classic', array('name' => 'Bob'), array('indexing' => false));
$head = substr($doc, 0, (int) strpos($doc, '</head>'));
t_ok(false !== strpos($head, 'noindex'), 'with indexing off the rendered head contains noindex');

$doc_index = apd_site_render_document($templates, 'example-classic', array('name' => 'Bob'), array('indexing' => true));
$head_index = substr($doc_index, 0, (int) strpos($doc_index, '</head>'));
t_ok(false !== strpos($head_index, 'index,follow'), 'with indexing on the rendered head allows indexing');

t_eq(404, apd_site_route_status('/site/1-my-plumbing/', false, false), 'with APD_SITES_ON off a non-admin gets 404');
t_eq(200, apd_site_route_status('/site/1-my-plumbing/', true, false), 'admins can still test routes when off');
t_eq(200, apd_site_route_status('/site/1-my-plumbing/', false, true), 'the route runs when the switch is on');
t_eq(404, apd_site_route_status('/some/other/path/', false, true), 'unrelated paths are not handled');

/* ------------------------------------------------------------------ *
 * 6. Real ClickSites designs
 * ------------------------------------------------------------------ */
echo "\nReal ClickSites designs\n";
$real_templates = array(
    'cleaning-a'   => 'cleaning',
    'cleaning-b'   => 'cleaning',
    'electrical-a' => 'electrical',
    'plumbing-a'   => 'plumbing',
);
foreach ($real_templates as $tid => $family) {
    $meta = apd_site_load_meta($templates, $tid);
    if (!is_array($meta)) {
        t_ok(false, $tid . ': meta.json loads');
        continue;
    }
    t_ok(true, $tid . ': meta.json loads');
    t_eq(false, $meta['example'] ?? null, $tid . ': meta.json has example:false');
    t_eq($family, (string) ($meta['family'] ?? ''), $tid . ': meta family is ' . $family);

    $thumb = (string) ($meta['thumbnail'] ?? '');
    t_ok('' !== $thumb && is_file($templates . '/' . $tid . '/' . $thumb), $tid . ': thumbnail file exists');

    $html = apd_site_template_html($templates, $tid);
    t_ok(is_string($html) && '' !== $html, $tid . ': template.html exists');
    $html = (string) $html;
    t_ok(false === stripos($html, '<script'), $tid . ': no <script> left');
    t_ok(false === stripos($html, 'clicksite'), $tid . ': no ClickSites branding left');
    t_ok(false === stripos($html, '__NEXT_DATA__'), $tid . ': no __NEXT_DATA__ left');
    t_ok(false === stripos($html, 'onclick'), $tid . ': no onclick attributes left');
    t_ok(false === stripos($html, 'javascript:'), $tid . ': no javascript: URLs left');
    t_ok(false === stripos($html, 'google-analytics'), $tid . ': no analytics left');
    t_ok(false !== strpos($html, '{{business_name}}'), $tid . ': business_name placeholder present');
    t_ok(false !== strpos($html, '{{phone}}'), $tid . ': phone placeholder present');
    t_ok(false !== strpos($html, '{{#each services}}'), $tid . ': services block present');
    t_ok(false !== strpos($html, '{{#each testimonials}}'), $tid . ': testimonials block present (hidden until real)');
    t_ok(0 === preg_match('/\b\d+\s*%/', $html), $tid . ': no made-up percentage claims');
    t_ok(
        0 === preg_match('/\b(?:years?\s+(?:of\s+)?experience|award[- ]winning|established|satisfaction guaranteed)\b/i', $html),
        $tid . ': no made-up awards or experience claims'
    );

    // The four real exports must still resolve their trades from the design family.
    $expected = apd_site_design_family_trades($family);
    t_eq($expected, $meta['trades'] ?? array(), $tid . ': trades come from the ' . $family . ' family');
}

/* ------------------------------------------------------------------ *
 * 7. Importer on a Next.js export
 * ------------------------------------------------------------------ */
echo "\nImporter (Next.js)\n";
$nd_fixture = $fixtures . '/nextjs-sample';
$nd_out     = $work_dir . '/nextjs-import';
rrmdir($nd_out);
$report_nd = apd_site_import_clicksites($nd_fixture, $nd_out, array(
    'id'     => 'nextjs-import',
    'name'   => 'Next.js Import',
    'family' => 'cleaning',
));
t_eq('nextjs', $report_nd['mode'] ?? '', 'a Next.js export is rebuilt from __NEXT_DATA__');

$nd_html = is_file($nd_out . '/template.html') ? (string) file_get_contents($nd_out . '/template.html') : '';
t_ok(false === stripos($nd_html, '<script'), 'rebuilt template has no scripts');
t_ok(false === stripos($nd_html, 'clicksite'), 'rebuilt template has no ClickSites branding');
t_ok(false !== strpos($nd_html, '{{business_name}}'), 'rebuilt template keeps the business_name placeholder');
t_ok(false !== strpos($nd_html, '{{#each services}}'), 'rebuilt template keeps the services block');

$nd_meta = json_decode((string) file_get_contents($nd_out . '/meta.json'), true);
t_ok(is_array($nd_meta) && false === ($nd_meta['example'] ?? null), 'rebuilt meta.json has example:false');
t_eq('cleaning', (string) ($nd_meta['family'] ?? ''), 'rebuilt meta.json keeps the family');
t_eq(apd_site_design_family_trades('cleaning'), $nd_meta['trades'] ?? array(), 'rebuilt meta.json resolves the family trades');

$removed_blob = strtolower(implode(' | ', $report_nd['removed']));
t_ok(false !== strpos($removed_blob, 'testimonial'), 'importer drops the demo testimonials (no fake reviews)');
t_ok(false !== strpos($removed_blob, 'claim'), 'importer reports the made-up claims it removed');

// If a real export is on disk, its payload must parse too.
$real_src = $repo_root . '/import/cleaning-a/index.html';
if (is_file($real_src)) {
    $nd_real = apd_site_cs_next_data((string) file_get_contents($real_src));
    t_ok(is_array($nd_real) && !empty($nd_real['content']), 'a real ClickSites export parses from __NEXT_DATA__ (cleaning-a)');
} else {
    echo "  NOTE  import/cleaning-a not on disk, skipped the real-export parse check\n";
}

/* ------------------------------------------------------------------ *
 * 8. Rendering with missing fields
 * ------------------------------------------------------------------ */
echo "\nRendering with missing fields\n";
$empty_rendered = apd_site_render($templates, 'cleaning-a', array());
t_ok(false === strpos($empty_rendered, '{{'), 'no unrendered placeholders when every field is missing');
t_ok(false === stripos($empty_rendered, '<script'), 'missing data never introduces a script');
t_ok(false !== strpos($empty_rendered, 'Call '), 'the phone call link still renders');

$partial = apd_site_render($templates, 'cleaning-a', array('business_name' => 'Bob', 'phone' => '0400 000 000'));
t_ok(false !== strpos($partial, 'Bob'), 'partial data renders the business name');
t_ok(false !== strpos($partial, 'apd-logo-text'), 'with no logo the business name is shown as a text logo');
t_ok(false === strpos($partial, 'src="{{logo}}"'), 'no logo image is output when the logo is missing');
$with_logo = apd_site_render($templates, 'cleaning-a', array('business_name' => 'Bob', 'phone' => '0400 000 000', 'logo' => 'https://example.com/logo.webp'));
t_ok(false !== strpos($with_logo, 'https://example.com/logo.webp'), 'a logo URL still renders as an image');
t_ok(false === strpos($with_logo, 'apd-logo-text'), 'the text logo is hidden when a logo image is present');
$else_html = apd_site_render_blocks('{{#if logo}}IMG{{else}}TEXT {{business_name}}{{/if}}', array('business_name' => 'Bob'));
t_eq('TEXT Bob', $else_html, '{{else}} renders the fallback when the flag is empty');
t_ok(false === strpos($partial, 'apd-card'), 'no service cards render when services are empty');
t_ok(false === strpos($partial, 'apd-testimonials'), 'the testimonials section stays hidden with no real reviews');

$stock_merged = apd_site_stock_merge(
    array(
        'hero_image' => 'images/hero.webp',
        'gallery'    => array(array('image' => 'images/g1.webp', 'caption' => '')),
    ),
    array(),
    '/base'
);
t_eq('/base/images/hero.webp', $stock_merged['hero_image'], 'the stock hero image fills an empty slot');
t_eq('/base/images/g1.webp', $stock_merged['gallery'][0]['image'], 'the stock gallery gets the base URL prefix');

/* ------------------------------------------------------------------ *
 * 9. Owner access
 * ------------------------------------------------------------------ */
echo "\nOwner access\n";
t_ok(apd_site_can_manage(5, 5, false), 'the listing owner can manage their own site');
t_ok(!apd_site_can_manage(5, 7, false), 'another logged-in user cannot manage the site');
t_ok(!apd_site_can_manage(5, 0, false), 'a logged-out visitor cannot manage the site');
t_ok(apd_site_can_manage(5, 0, true), 'an admin can manage any site');

$owner_route = apd_site_match_route('/my-site/12/');
t_ok(
    is_array($owner_route) && 'owner' === $owner_route['route'] && 12 === $owner_route['listing_id'],
    '/my-site/<listing-id>/ matches the owner route'
);
$live_route = apd_site_match_route('/site/bob-plumbing/');
t_ok(
    is_array($live_route) && 'live' === $live_route['route'] && 'bob-plumbing' === $live_route['slug'],
    '/site/<slug>/ matches the live route'
);

/* ------------------------------------------------------------------ *
 * 10. The no-AI writer
 * ------------------------------------------------------------------ */
echo "\nWriter (no-AI) for every family\n";
$writer_trades = array(
    'build'   => 'electrician',
    'outdoor' => 'gardener',
    'home'    => 'cleaner',
    'auto'    => 'mechanic',
    'repair'  => 'appliance-repair',
    'pets'    => 'dog-walking',
    'pro'     => 'tutor',
);
foreach ($writer_trades as $family => $trade) {
    $ctx  = array(
        'business_name' => 'Northside ' . $trade,
        'trade'         => $trade,
        'suburb'        => 'Parramatta',
        'state'         => 'NSW',
        'service_area'  => 'Parramatta',
        'services'      => array(array('title' => 'General work')),
    );
    $copy = apd_site_write_copy($ctx);
    $ok   = '' !== trim((string) ($copy['hero_heading'] ?? ''))
        && '' !== trim((string) ($copy['hero_sub'] ?? ''))
        && '' !== trim((string) ($copy['about'] ?? ''))
        && '' !== trim((string) ($copy['cta_text'] ?? ''));
    t_ok($ok, $family . ': the writer fills every text field');
    t_ok('' !== trim((string) ($copy['services'][0]['text'] ?? '')), $family . ': each service gets its own short line');
    $blob = implode(' ', array(
        (string) ($copy['hero_heading'] ?? ''),
        (string) ($copy['hero_sub'] ?? ''),
        (string) ($copy['about'] ?? ''),
        (string) ($copy['services'][0]['text'] ?? ''),
    ));
    t_ok(false === strpos($blob, '{'), $family . ': no unfilled {placeholders} remain');
    t_ok(0 === preg_match('/\b\d+\s*%/', $blob), $family . ': no made-up percentage claims');
}

$copy_a = apd_site_write_copy(array('business_name' => 'Alpha Cleaning', 'trade' => 'cleaner', 'suburb' => 'Ryde'));
$copy_b = apd_site_write_copy(array('business_name' => 'Zeta Cleaning', 'trade' => 'cleaner', 'suburb' => 'Ryde'));
t_ok(
    $copy_a['about'] !== $copy_b['about'] || $copy_a['hero_heading'] !== $copy_b['hero_heading'],
    'different businesses get different wording'
);

$ai_ctx = array(
    'business_name' => 'Fallback Co',
    'trade'         => 'plumber',
    'suburb'        => 'Bondi',
    'services'      => array(array('title' => 'Blocked drains')),
);
t_ok(!apd_sites_ai_enabled(), 'the AI writer is disabled while APD_SITES_AI is off');
t_ok(null === apd_sites_ai_write($ai_ctx), 'the AI writer returns null when no key is available');
t_eq(apd_site_write_copy($ai_ctx), apd_sites_write_copy($ai_ctx), 'apd_sites_write_copy falls back to the no-AI writer');

/* ------------------------------------------------------------------ *
 * 11. Trial and publish
 * ------------------------------------------------------------------ */
echo "\nTrial and publish\n";
t_eq('Free 14-day trial, then A$9/month or A$49/year (GST included)', apd_site_plan_text(), 'the plan text matches the offer');
t_eq(14, apd_site_trial_days(), 'the free trial is 14 days');

$pub = apd_site_publish_fields('2026-01-01 09:00:00');
t_eq('pending', $pub['status'], 'publishing sends the site to the review queue');
t_eq('2026-01-01 09:00:00', $pub['trial_start'], 'publishing stores the trial start time');

$start = '2026-01-01 09:00:00';
$t0    = (int) strtotime($start);
t_eq(14, apd_site_trial_days_left($start, $t0), 'a fresh trial has 14 days left');
t_eq(1, apd_site_trial_days_left($start, $t0 + 13 * DAY_IN_SECONDS), 'the last trial day still shows 1 day left');
t_eq(0, apd_site_trial_days_left($start, $t0 + 14 * DAY_IN_SECONDS), 'an ended trial shows 0 days left');

t_eq('review', apd_site_trial_state('pending', $start, $t0, false), 'a pending site reads as in review');
t_eq('trial', apd_site_trial_state('live', $start, $t0, false), 'an approved site during its trial reads as trial');
t_eq('expired', apd_site_trial_state('live', $start, $t0 + 15 * DAY_IN_SECONDS, false), 'an ended trial with billing off reads as expired');
t_eq('live', apd_site_trial_state('live', $start, $t0 + 15 * DAY_IN_SECONDS, true), 'with billing on an ended trial stays live');
t_eq('rejected', apd_site_trial_state('rejected', $start, $t0, false), 'a rejected site reads as rejected');

t_ok(!apd_site_billing_required(true, false), 'with billing off nothing is ever billing-required');
t_ok(apd_site_billing_required(true, true), 'with billing on the filter decides');
t_ok(!apd_site_billing_required(false, true), 'with billing on and an empty filter, nothing is required');

/* ------------------------------------------------------------------ *
 * 12. Sample design preview data
 * ------------------------------------------------------------------ */
echo "\nSample design preview\n";
$sample_meta = array(
    'id'    => 'demo-trade',
    'name'  => 'Residential and Commercial Painting',
    'stock' => array(
        'hero_image'  => 'images/hero.webp',
        'about_image' => 'images/about.webp',
        'gallery'     => array(array('image' => 'images/g1.webp', 'caption' => '')),
        'services'    => array(array('title' => 'Interior Painting Perfection', 'text' => 'Smooth, even coats.', 'image' => 'images/s1.webp')),
        'why_us'      => array(array('title' => 'Careful prep', 'text' => 'We protect your rooms.', 'image' => 'images/w1.webp')),
    ),
);
$sample = apd_site_sample_data($sample_meta);
t_eq('Residential and Commercial Painting', $sample['business_name'], 'sample data uses the template name');
t_eq('1300 000 000', $sample['phone'], 'sample data uses a clearly fake phone number');
t_eq('hello@example.com', $sample['email'], 'sample data uses a reserved example email');
t_eq('Interior Painting Perfection', $sample['services'][0]['title'], 'sample data keeps stock service titles');
t_eq('', $sample['services'][0]['image'], 'sample service images stay empty for stock_merge');
t_ok(empty($sample['testimonials']), 'sample data has no testimonials');
$sample_merged = apd_site_stock_merge($sample_meta['stock'], $sample, 'https://example.com/templates/demo-trade');
t_eq('https://example.com/templates/demo-trade/images/hero.webp', $sample_merged['hero_image'], 'sample hero image uses the public assets prefix');
t_eq('https://example.com/templates/demo-trade/images/s1.webp', $sample_merged['services'][0]['image'], 'sample service image uses the public assets prefix');
t_eq('https://example.com/templates/demo-trade/images/g1.webp', $sample_merged['gallery'][0]['image'], 'sample gallery uses the public assets prefix');

foreach (array('painting-a', 'carpenter-a', 'cleaning-a') as $tid) {
    $meta = apd_site_load_meta($templates, $tid);
    if (!is_array($meta)) {
        t_ok(false, $tid . ': sample preview meta loads');
        continue;
    }
    $data = apd_site_stock_merge(
        (isset($meta['stock']) && is_array($meta['stock'])) ? $meta['stock'] : array(),
        apd_site_sample_data($meta),
        'https://assets.example/templates/' . $tid
    );
    $doc = apd_site_render_document($templates, $tid, $data, array(
        'title'    => 'Preview: ' . (string) ($meta['name'] ?? $tid),
        'indexing' => false,
        'header'   => '<div class="apd-sample-bar">Preview: ' . apd_site_escape((string) ($meta['name'] ?? $tid)) . '</div>',
    ));
    $head = substr($doc, 0, (int) strpos($doc, '</head>'));
    t_ok(false !== strpos($head, 'noindex'), $tid . ': sample document is noindex');
    t_ok(false !== strpos($doc, 'apd-sample-bar'), $tid . ': sample document includes the preview bar');
    t_ok(false !== strpos($doc, apd_site_escape((string) ($meta['name'] ?? $tid))), $tid . ': sample document includes the template name');
    t_ok(false !== strpos($doc, 'https://assets.example/templates/' . $tid . '/'), $tid . ': sample document uses prefixed stock image URLs');
    t_ok(false === strpos($doc, 'pagead2.googlesyndication'), $tid . ': sample document has no AdSense');
    t_ok(false === strpos($doc, 'zz-amz-help'), $tid . ': sample document has no Amazon box');
    t_ok(false === strpos($doc, 'buymeacoffee'), $tid . ': sample document has no BMC link');
    t_ok(false === strpos($doc, '{{'), $tid . ': sample document has no leftover placeholders');
}

$header_doc = apd_site_render_document($templates, 'example-classic', array('name' => 'Bob'), array(
    'indexing' => false,
    'header'   => '<div class="apd-sample-bar">Preview: Test</div>',
));
t_ok(
    false !== strpos($header_doc, "<body>\n<div class=\"apd-sample-bar\">Preview: Test</div>"),
    'render_document prefixes the optional header inside the body'
);

/* ------------------------------------------------------------------ *
 * 13. Plan states (free basic after the trial)
 * ------------------------------------------------------------------ */
echo "\nPlan states\n";
$t1       = (int) strtotime('2026-01-01 09:00:00');
$in_trial = $t1 + 2 * DAY_IN_SECONDS;
$ended    = $t1 + 20 * DAY_IN_SECONDS;

t_eq('draft', apd_site_plan_state(array('status' => 'draft'), $in_trial, true), 'a draft site is draft');
t_eq('in_review', apd_site_plan_state(array('status' => 'pending'), $in_trial, true), 'a published site reads as in review');
t_eq('rejected', apd_site_plan_state(array('status' => 'rejected'), $in_trial, true), 'a rejected site reads as rejected');

$live_trial = array('status' => 'live', 'trial_start' => '2026-01-01 09:00:00', 'paid' => 0);
t_eq('trial', apd_site_plan_state($live_trial, $in_trial, true), 'while the trial runs the full site is kept (trial)');
t_eq('free_basic', apd_site_plan_state($live_trial, $ended, true), 'with billing on an ended trial drops to the free basic page');
t_eq('trial_ended_live', apd_site_plan_state($live_trial, $ended, false), 'with billing off an ended trial stays live (current behaviour)');

$paid_row = array('status' => 'live', 'trial_start' => '2026-01-01 09:00:00', 'paid' => 1);
t_eq('paid', apd_site_plan_state($paid_row, $ended, true), 'a paid site keeps the full site after the trial');
t_eq('paid', apd_site_plan_state($paid_row, $in_trial, true), 'a paid site reads as paid during the trial too');

$no_trial = array('status' => 'live', 'trial_start' => '0000-00-00 00:00:00', 'paid' => 0);
t_eq('trial', apd_site_plan_state($no_trial, $ended, true), 'a live site with no recorded trial is never dropped by accident');
t_eq('trial', apd_site_plan_state($no_trial, $ended, false), 'a live site with no trial stays trial with billing off');

// Production records paid plans in the existing `plan` column.
$plan_col = array('status' => 'live', 'trial_start' => '2026-01-01 09:00:00', 'paid' => 0, 'plan' => 'yearly');
t_eq('paid', apd_site_plan_state($plan_col, $ended, true), 'a site marked yearly paid in the plan column reads as paid');

/* ------------------------------------------------------------------ *
 * 14. Free basic page after the trial
 * ------------------------------------------------------------------ */
echo "\nFree basic page\n";
$basic_data = array(
    'business_name' => 'Bob & Sons Plumbing',
    'phone'         => '0400 000 000',
    'suburb'        => 'Parramatta',
    'about'         => 'Friendly & reliable since day one.',
    'services'      => array(
        array('title' => 'Blocked drains'),
        array('title' => 'Leaking taps'),
        array('title' => 'Hot water'),
        array('title' => 'Gas fitting'),
    ),
    'photos'        => array('images/one.jpg', 'images/two.jpg'),
);
$basic_view = apd_site_basic_view($basic_data);
t_eq('Bob & Sons Plumbing', $basic_view['name'], 'the basic view keeps the business name');
t_eq('0400 000 000', $basic_view['phone'], 'the basic view keeps the phone');
t_eq('Parramatta', $basic_view['suburb'], 'the basic view keeps the suburb');
t_eq('Friendly & reliable since day one.', $basic_view['about'], 'the basic view keeps the about text');
t_eq('images/one.jpg', $basic_view['photo'], 'the basic view keeps one photo');
t_eq(3, count($basic_view['services']), 'the basic view shows at most 3 services');

$basic_owner = apd_site_basic_html($basic_view, array('upgrade_url' => 'https://aussieplatform.app/my-site/7/'));
t_ok(false !== strpos($basic_owner, 'Bob &amp; Sons Plumbing'), 'the basic page escapes and shows the business name');
t_ok(false !== strpos($basic_owner, 'tel:0400000000'), 'the basic page keeps a tap-to-call link');
t_ok(false !== strpos($basic_owner, 'Friendly &amp; reliable'), 'the basic page keeps the about text (escaped)');
t_ok(false !== strpos($basic_owner, 'Website by aussieplatform.app'), 'the basic page shows the aussieplatform branding');
t_ok(false !== strpos($basic_owner, 'apd-basic-upgrade'), 'the owning tradie sees an Upgrade link');
t_ok(false === strpos($basic_owner, 'gallery'), 'the basic page hides the gallery');
t_ok(false === strpos($basic_owner, 'apd-card'), 'the basic page hides the full service cards');
t_ok(false === strpos($basic_owner, '<form'), 'the basic page has no quote form');

$basic_visitor = apd_site_basic_html($basic_view);
t_ok(false === strpos($basic_visitor, 'apd-basic-upgrade'), 'a visitor never sees the Upgrade link');
t_ok(false !== strpos($basic_visitor, 'Website by aussieplatform.app'), 'a visitor still sees the branding line');

/* ------------------------------------------------------------------ *
 * 15. Reusable brand settings (defaults unchanged)
 * ------------------------------------------------------------------ */
echo "\nBrand settings\n";
t_eq('aussieplatform', apd_sites_brand(), 'the default brand is aussieplatform');
t_eq('aussieplatform.app', apd_sites_domain(), 'the default domain is aussieplatform.app');
t_eq('A$', apd_sites_currency(), 'the default currency is A$');
t_eq(9, apd_sites_price_month(), 'the default monthly price is 9');
t_eq(49, apd_sites_price_year(), 'the default yearly price is 49');
t_eq('Website by aussieplatform.app', apd_sites_footer_text(), 'the default footer text is unchanged');
t_ok('' !== apd_site_plan_text(), 'the plan text is not empty');

/* ------------------------------------------------------------------ *
 * 16. Trial emails
 * ------------------------------------------------------------------ */
echo "\nTrial emails\n";
$email_row = array(
    'id'          => 42,
    'user_id'     => 7,
    'status'      => 'live',
    'slug'        => 'bob-plumbing',
    'trial_start' => '2026-01-01 09:00:00',
);
$es  = $t1 + 2 * DAY_IN_SECONDS;              // 12 days left
$end = apd_site_trial_end('2026-01-01 09:00:00');

t_eq('welcome', apd_site_email_should_send(true, $email_row, $es, false), 'the first email after publishing is the welcome');
t_eq('', apd_site_email_should_send(false, $email_row, $es, false), 'with the email switch off nothing is due');
t_eq('', apd_site_email_due(array_merge($email_row, array('is_test' => 1)), $es, false), 'a test site is never emailed');
t_eq('', apd_site_email_due(array_merge($email_row, array('optout' => 1)), $es, false), 'an opted-out site is never emailed');
t_eq('', apd_site_email_due(array_merge($email_row, array('user_id' => 0)), $es, false), 'a site with no owner is never emailed');

$welcomed = array_merge($email_row, array('emails' => json_encode(array('welcome' => array('sent_at' => '2026-01-02 09:00:00')))));
t_eq('', apd_site_email_due($welcomed, $es, false), 'the welcome email is never sent twice');

t_eq('reminder_3d', apd_site_email_due($welcomed, $end - 3 * DAY_IN_SECONDS, false), 'three days before the end the reminder is due');
t_eq('last_day', apd_site_email_due($welcomed, $end - 3600, false), 'on the last day the last-day email is due');

$last_sent = array_merge($email_row, array('emails' => json_encode(array(
    'welcome'  => array('sent_at' => '2026-01-02 09:00:00'),
    'last_day' => array('sent_at' => '2026-01-15 09:00:00'),
))));
t_eq('', apd_site_email_due($last_sent, $end - 3600, false), 'the last-day email is never sent twice');

$offer_at = $end + 31 * DAY_IN_SECONDS;
t_eq('offer_30d', apd_site_email_due($welcomed, $offer_at, true), 'about a month after the drop the offer email is due');
t_eq('', apd_site_email_due($welcomed, $offer_at, false), 'with billing off there is no offer email');

$offer_sent = array_merge($email_row, array('emails' => json_encode(array(
    'welcome'   => array('sent_at' => '2026-01-02 09:00:00'),
    'offer_30d' => array('sent_at' => '2026-02-15 09:00:00'),
))));
t_eq('', apd_site_email_due($offer_sent, $offer_at, true), 'the offer email is never sent twice');

$content = apd_site_email_content('welcome', $email_row, array('business_name' => 'Bob & Sons'), array(
    'site_url'   => 'https://aussieplatform.app/site/bob-plumbing/',
    'optout_url' => 'https://aussieplatform.app/site/bob-plumbing/?apd_sites_optout=abc',
));
t_ok(false !== strpos($content['subject'], 'Bob & Sons'), 'the email subject names the business');
t_ok(false !== strpos($content['text'], 'bob-plumbing'), 'the plain text carries the site address');
t_ok(false !== strpos($content['text'], 'aussieplatform'), 'the plain text is signed with the brand');
t_ok(false !== strpos($content['text'], 'stop these reminders'), 'every email says how to stop the reminders');
t_ok(false !== strpos($content['html'], '<!DOCTYPE html>'), 'the HTML part is a simple email document');

/* ------------------------------------------------------------------ *
 * 17. Daily job plan (dry run)
 * ------------------------------------------------------------------ */
echo "\nTrial email plan\n";
$plan_sites = array(
    $email_row,
    array('id' => 43, 'user_id' => 8, 'status' => 'live', 'slug' => 'x', 'trial_start' => '2026-01-01 09:00:00', 'is_test' => 1),
    array('id' => 44, 'user_id' => 0, 'status' => 'live', 'slug' => 'y', 'trial_start' => '2026-01-01 09:00:00'),
);
$plan = apd_sites_email_plan($plan_sites, $es, false, true, 50);
t_eq(1, count($plan), 'the plan lists one email (the test and owner-less sites are skipped)');
t_eq(42, $plan[0]['site_id'], 'the plan names the site id');
t_eq('welcome', $plan[0]['type'], 'the plan names the email type');
t_eq(array('site_id', 'type'), array_keys($plan[0]), 'the plan carries only the site id and the type');
t_ok(false === strpos(json_encode($plan), '@'), 'no email address appears anywhere in the plan (safe for --dry-run)');

t_eq(array(), apd_sites_email_plan($plan_sites, $es, false, false, 50), 'with the switch off the plan is empty');

$capped = apd_sites_email_plan(
    array(
        array('id' => 1, 'user_id' => 1, 'status' => 'live', 'slug' => 'a', 'trial_start' => '2026-01-01 09:00:00'),
        array('id' => 2, 'user_id' => 1, 'status' => 'live', 'slug' => 'b', 'trial_start' => '2026-01-01 09:00:00'),
        array('id' => 3, 'user_id' => 1, 'status' => 'live', 'slug' => 'c', 'trial_start' => '2026-01-01 09:00:00'),
    ),
    $es,
    false,
    true,
    2
);
t_eq(2, count($capped), 'the plan never exceeds the per-run cap');

/* ------------------------------------------------------------------ *
 * 18. Sitemap <lastmod> and IndexNow
 * ------------------------------------------------------------------ */
echo "\nSitemap lastmod and IndexNow\n";

// A real per-page date is used as-is, never replaced by one shared today.
t_eq('2026-03-04', apd_site_sitemap_norm_date('2026-03-04 09:30:00'), 'a MySQL datetime becomes a plain date');
t_eq('2026-03-04', apd_site_sitemap_norm_date('2026-03-04'), 'a plain date is kept as-is');
t_eq('', apd_site_sitemap_norm_date(''), 'an empty date stays empty (no fake today)');
t_eq('', apd_site_sitemap_norm_date('0000-00-00 00:00:00'), 'a zero MySQL date stays empty');
t_eq('2026-03-04', apd_site_sitemap_norm_date((string) strtotime('2026-03-04 12:00:00')), 'a unix timestamp becomes a plain date');

t_eq('2026-03-04', apd_site_sitemap_latest(array('2026-01-01', '2026-03-04', '2025-12-31')), 'latest picks the newest real date');
t_eq('', apd_site_sitemap_latest(array('', '0000-00-00')), 'latest ignores empty dates');

// Every URL keeps its own lastmod.
$e_a  = apd_site_sitemap_entry('https://example.com/a/', '2026-01-02', 'weekly', '0.6');
$e_b  = apd_site_sitemap_entry('https://example.com/b/', '2026-05-06', 'weekly', '0.6');
t_eq('2026-01-02', $e_a['lastmod'], 'an entry keeps its own lastmod');
t_ok($e_a['lastmod'] !== $e_b['lastmod'], 'two pages can carry different lastmod dates');

$e_none = apd_site_sitemap_entry('https://example.com/c/', '');
t_ok(!isset($e_none['lastmod']), 'an entry with no real date has no lastmod at all');

// Chunking keeps each file under the 50,000 URL limit (sitemap index).
$many = array();
for ($i = 0; $i < 50010; $i++) {
    $many[] = apd_site_sitemap_entry('https://example.com/p/' . $i . '/', '');
}
$chunks = apd_site_sitemap_chunk($many);
t_eq(2, count($chunks), 'a list over 50,000 URLs splits into a two-file sitemap index');
t_eq(50000, count($chunks[0]), 'the first file holds exactly 50,000 URLs');
t_eq(10, count($chunks[1]), 'the remainder goes into the second file');

// The XML is valid and each <url> carries its own date.
$xml = apd_site_sitemap_urlset_xml(array($e_a, $e_b));
t_ok(false !== strpos($xml, '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'), 'the file is a valid sitemap urlset');
t_ok(false !== strpos($xml, '<loc>https://example.com/a/</loc><lastmod>2026-01-02</lastmod>'), 'each url carries its own lastmod');
t_ok(false === strpos($xml, gmdate('Y-m-d')), 'no page is stamped with the current date');
t_ok(false === strpos($xml, '<lastmod></lastmod>'), 'a page with no date gets no empty lastmod tag');

$index_xml = apd_site_sitemap_index_xml(array(array('loc' => 'https://example.com/sitemap-1.xml', 'lastmod' => '2026-05-06')));
t_ok(false !== strpos($index_xml, '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'), 'the index is a valid sitemapindex');
t_ok(false !== strpos($index_xml, '<loc>https://example.com/sitemap-1.xml</loc>'), 'the index points at the child file');

// IndexNow batching: absolute, unique, at most 100 per call.
$batches = apd_site_indexnow_batch(array(
    'https://example.com/a/',
    'https://example.com/a/',
    'not-a-url',
    '',
    'https://example.com/b/',
), 100);
t_eq(1, count($batches), 'the cleaned URL list fits in one call');
t_eq(2, count($batches[0]), 'duplicates and non-absolute URLs are dropped');

$big = array();
for ($i = 0; $i < 250; $i++) {
    $big[] = 'https://example.com/n/' . $i . '/';
}
$big_batches = apd_site_indexnow_batch($big, 100);
t_eq(3, count($big_batches), '250 URLs split into three batches');
t_eq(100, count($big_batches[0]), 'no batch carries more than 100 URLs');
t_eq(50, count($big_batches[2]), 'the last batch carries the remainder');

// IndexNow payload shape and host.
$payload = apd_site_indexnow_payload('example.com', 'abc12345abc12345', 'https://example.com/abc12345abc12345.txt', array('https://example.com/a/'));
t_eq(array('host', 'key', 'keyLocation', 'urlList'), array_keys($payload), 'the payload has exactly the four IndexNow keys');
t_eq('example.com', apd_site_indexnow_host('https://www.example.com/a/'), 'the host drops the www prefix');
t_eq('', apd_site_indexnow_host('not-a-url'), 'a bad URL yields no host');

// Key format and eligibility.
t_ok(apd_site_indexnow_key_ok('abc12345abc12345'), 'a normal IndexNow key is accepted');
t_ok(!apd_site_indexnow_key_ok('short'), 'a too-short key is rejected');
t_ok(!apd_site_indexnow_key_ok('has spaces here'), 'a key with spaces is rejected');
t_ok(!apd_site_indexnow_eligible('https://example.com/a/', false), 'a noindex page is never pinged');
t_ok(apd_site_indexnow_eligible('https://example.com/a/', true), 'an indexable absolute URL is pinged');
t_ok(!apd_site_indexnow_eligible('/relative/', true), 'a relative URL is never pinged');

// The documented endpoint, and the 100-URL cap.
t_eq('https://api.indexnow.org/indexnow', apd_site_indexnow_endpoint(), 'the IndexNow endpoint is the documented one');
t_eq(100, apd_site_indexnow_max_urls(), 'at most 100 URLs are sent per call');

/* ------------------------------------------------------------------ *
 * 19. Privacy policy (advertising and cookies)
 * ------------------------------------------------------------------ */
echo "\nPrivacy policy\n";

t_eq('support@aussieplatform.app', apd_site_privacy_support_email(), 'the support address follows the brand domain');
t_eq('13 December 2026', apd_site_privacy_last_updated(), 'the last-updated date is set');

$priv_contact  = 'https://example.com/contact/';
$priv_email    = 'support@example.com';
$priv_sections = apd_site_privacy_sections($priv_email, $priv_contact);

// Build the visible text the way a crawler that ignores scripts sees it.
$priv_text = apd_site_privacy_intro() . ' ' . apd_site_privacy_last_updated();
$priv_headings = array();
foreach ($priv_sections as $sec) {
    $priv_headings[] = $sec['heading'];
    $priv_text .= ' ' . $sec['heading'] . ' ' . $sec['html'];
}
$priv_visible = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($priv_text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
$priv_words   = array_values(array_filter(explode(' ', $priv_visible), static function ($w) {
    return '' !== $w;
}));

// The AdSense wording the policy must carry.
t_ok(in_array('Advertising and cookies', $priv_headings, true), 'the policy has an "Advertising and cookies" section');
foreach (array('Google', 'AdSense', 'cookies', 'third-party vendors', 'Ads Settings', 'aboutads.info') as $needle) {
    t_ok(false !== strpos($priv_text, $needle), 'the policy mentions ' . $needle);
}
t_ok(false !== strpos($priv_text, 'https://adssettings.google.com/'), 'the opt-out link points at Google Ads Settings');
t_ok(false !== strpos($priv_text, 'https://www.aboutads.info/choices/'), 'the opt-out link points at aboutads.info');
t_ok(false !== strpos($priv_text, 'https://policies.google.com/technologies/partner-sites'), 'it links "How Google uses information"');
t_ok(false !== strpos($priv_text, 'block or delete cookies'), 'it says people can block or delete cookies');

// The extra sections asked for.
t_ok(in_array('Cookies and similar technologies', $priv_headings, true), 'the policy lists cookies and similar technologies');
t_ok(in_array('Visitors in the EEA, the UK and Switzerland', $priv_headings, true), 'the policy covers the EEA, the UK and Switzerland');
t_ok(false !== strpos($priv_text, $priv_email) && false !== strpos($priv_text, $priv_contact), 'the Contact line carries the support address and a Contact-page link');

// It keeps the true existing statements.
foreach (array('Australian Privacy Principles', 'hashed password', 'Google account', 'shown publicly', 'Analytics') as $keep) {
    t_ok(false !== strpos($priv_text, $keep), 'the policy still says ' . $keep);
}

// No false claims or invented numbers were added.
t_ok(false === stripos($priv_text, 'never shown'), 'no false "ads are never shown" claim');
t_ok(0 === preg_match('/\b\d{2,}\s+(?:reviews|customers|businesses|members|users|tradies)\b/i', $priv_visible), 'no invented counts');

// Visible words once the HTML is stripped. The full page adds the site header
// and footer on top of this.
t_ok(count($priv_words) >= 450, 'the policy text is at least 450 words (' . count($priv_words) . ')');

// The WordPress layer builds the page from the same text.
t_ok(apd_sites_privacy_is_request('/privacy/'), '/privacy/ is matched');
t_ok(apd_sites_privacy_is_request('/privacy'), '/privacy with no trailing slash is matched');
t_ok(!apd_sites_privacy_is_request('/privacy/extra/'), 'a deeper /privacy/ path is not matched');
t_ok(!apd_sites_privacy_is_request('/'), 'the home page is not the privacy page');

$priv_body = apd_sites_privacy_body();
t_ok(false !== strpos($priv_body, '<h1>Privacy policy</h1>'), 'the page body has the Privacy policy heading');
t_ok(false !== strpos($priv_body, 'Last updated ' . apd_site_privacy_last_updated()), 'the body shows the last-updated date');
t_ok(false !== strpos($priv_body, '<h2>Advertising and cookies</h2>'), 'the body has the Advertising and cookies heading');
t_ok(false !== strpos($priv_body, 'support@aussieplatform.app'), 'the body shows the support address');
t_ok(false !== strpos($priv_body, 'href="/contact/"'), 'the body links the Contact page');
t_ok(false !== strpos($priv_body, 'adssettings.google.com'), 'the body carries the opt-out link');

/* ------------------------------------------------------------------ *
 * 20. Tradie quote tool
 * ------------------------------------------------------------------ */
echo "\nTradie quote tool\n";

// Off until the owner switches it on.
t_ok(!apd_tqt_enabled(), 'the quote tool is off by default');
t_eq('tqt/v1', apd_tqt_rest_namespace(), 'the REST namespace is tqt/v1');

// Trades, units and states.
t_eq(10, count(apd_tqt_trades()), 'ten trades are offered');
t_eq(
    array('NSW', 'VIC', 'QLD', 'WA', 'SA', 'TAS', 'ACT', 'NT'),
    apd_tqt_states(),
    'the eight Australian states and territories are listed'
);
t_ok(in_array('square metre', apd_tqt_units(), true), 'the square metre is a unit');

// Templates: every id unique, every trade covered, every input complete.
$tqt_templates = apd_tqt_job_templates();
t_eq(23, count($tqt_templates), '23 job templates are offered');

$tqt_ids     = array();
$tqt_trades  = array_column(apd_tqt_trades(), 'id');
$tqt_covered = array();
$tqt_keys_ok = true;
foreach ($tqt_templates as $tpl) {
    $tqt_ids[]                  = $tpl['id'];
    $tqt_covered[$tpl['trade']] = true;
    if (!isset($tpl['id'], $tpl['trade'], $tpl['name'], $tpl['summary'], $tpl['inputs'])
        || !in_array($tpl['trade'], $tqt_trades, true)
        || !is_array($tpl['inputs']) || !$tpl['inputs']) {
        $tqt_keys_ok = false;
    }
    foreach ($tpl['inputs'] as $inp) {
        if (!isset($inp['key'], $inp['label'], $inp['unit'], $inp['default'])) {
            $tqt_keys_ok = false;
        }
    }
}
t_eq(count($tqt_templates), count(array_unique($tqt_ids)), 'every template id is unique');
t_ok($tqt_keys_ok, 'every template has id, trade, name, summary and complete inputs');

$tqt_missing = array();
foreach ($tqt_trades as $tid) {
    if (empty($tqt_covered[$tid])) {
        $tqt_missing[] = $tid;
    }
}
t_eq(array(), $tqt_missing, 'every trade has at least one template');

$tqt_resolve_ok = true;
foreach ($tqt_ids as $tid) {
    $t = apd_tqt_template($tid);
    if (!is_array($t) || $t['id'] !== $tid) {
        $tqt_resolve_ok = false;
    }
}
t_ok($tqt_resolve_ok, 'every template id resolves back to its template');
t_ok(null === apd_tqt_template('nope'), 'an unknown template id returns null');
t_eq(3, count(apd_tqt_templates_for_trade('plumber')), 'a plumber has three templates');

// Inputs fill in the defaults.
t_eq(
    array('hours' => 1.0, 'taps' => 1.0, 'tap_cost' => 60.0),
    apd_tqt_template_inputs('plumb-tap'),
    'template inputs fill in the defaults'
);
t_eq(array(), apd_tqt_template_inputs('nope'), 'unknown template inputs are empty');

// Rounding and money.
t_eq(12.34, apd_tqt_round2(12.344), 'money rounds to the cent');
t_eq(12.35, apd_tqt_round2(12.346), 'money rounds up past half a cent');
t_eq('A$149.00', apd_tqt_money(149), 'money is shown in Australian dollars');
t_eq('A$1200.00', apd_tqt_money('A$1,200'), 'a formatted string still reads as a number');
t_eq(1200.0, apd_tqt_to_num('A$1,200'), 'the number reader strips the symbol and comma');
t_eq(7, apd_tqt_to_num(null, 7), 'the number reader falls back when there is nothing');

// One line's money: quantity x price, plus markup, less a discount.
t_eq(100.0, apd_tqt_line_amount(array('quantity' => 2, 'unit_price' => 50)), 'a line is quantity times price');
t_eq(69.0, apd_tqt_line_amount(array('quantity' => 1, 'unit_price' => 60, 'apply_markup' => true), 15), 'a material line carries the markup');
t_eq(90.0, apd_tqt_line_amount(array('quantity' => 2, 'unit_price' => 50, 'discount' => 10)), 'a line discount comes off');

// A full quote: the same inputs give the same total, to the cent.
$tqt_rates = array(
    'hourly_rate'              => 80,
    'call_out_fee'             => 0,
    'minimum_charge'           => 0,
    'materials_markup_percent' => 15,
    'gst_registered'           => false,
    'gst_percent'              => 10,
);

$tqt_lines = apd_tqt_build_lines('plumb-tap', array(), $tqt_rates);
t_eq(2, count($tqt_lines), 'a tap replacement builds two lines');

$tqt_totals = apd_tqt_compute_totals($tqt_lines, $tqt_rates, null);
t_eq(80.0, $tqt_totals['labour'], 'labour is one hour at the hourly rate');
t_eq(69.0, $tqt_totals['materials'], 'the material line carries the 15% markup');
t_eq(149.0, $tqt_totals['subtotal'], 'the subtotal adds up');
t_eq(0.0, $tqt_totals['gst_amount'], 'no GST is added when the business is not registered');
t_eq(149.0, $tqt_totals['total'], 'with no GST the total is the subtotal');

$tqt_again = apd_tqt_compute_totals(apd_tqt_build_lines('plumb-tap', array(), $tqt_rates), $tqt_rates, null);
t_eq($tqt_totals['total'], $tqt_again['total'], 'the same inputs give the same total, to the cent');

// GST is plain information: added only when the business is registered.
$tqt_gst_rates                   = $tqt_rates;
$tqt_gst_rates['gst_registered'] = true;
$tqt_gst = apd_tqt_compute_totals($tqt_lines, $tqt_gst_rates, null);
t_eq(14.9, $tqt_gst['gst_amount'], 'GST is 10% when the business is registered');
t_eq(163.9, $tqt_gst['total'], 'the total adds the GST on top');

// A call-out fee, a minimum charge and a discount all move the subtotal.
$tqt_fee_rates                 = $tqt_rates;
$tqt_fee_rates['call_out_fee'] = 30;
t_eq(179.0, apd_tqt_compute_totals($tqt_lines, $tqt_fee_rates, null)['subtotal'], 'the call-out fee is added');

$tqt_min_rates                   = $tqt_rates;
$tqt_min_rates['minimum_charge'] = 200;
$tqt_min = apd_tqt_compute_totals($tqt_lines, $tqt_min_rates, null);
t_eq(200.0, $tqt_min['subtotal'], 'the minimum charge tops up a small job');
t_ok($tqt_min['minimum_applied'], 'the minimum charge is flagged as applied');

$tqt_disc = apd_tqt_compute_totals($tqt_lines, $tqt_rates, array('type' => 'amount', 'value' => 49));
t_eq(49.0, $tqt_disc['quote_discount'], 'an amount discount comes off the subtotal');
t_eq(100.0, $tqt_disc['subtotal'], 'the discounted subtotal is correct');

$tqt_pct = apd_tqt_compute_totals($tqt_lines, $tqt_rates, array('type' => 'percent', 'value' => 10));
t_eq(14.9, $tqt_pct['quote_discount'], 'a percent discount is a share of the subtotal');
t_eq(134.1, $tqt_pct['subtotal'], 'the percent discount reduces the subtotal');

// Small validation helpers.
t_eq('hi', apd_tqt_clean_str('  hi  '), 'whitespace is trimmed');
t_eq(null, apd_tqt_clean_str(''), 'an empty string becomes null');
t_eq(null, apd_tqt_clean_str(array()), 'an array is never a string');
t_eq('xxxxx', apd_tqt_clean_str(str_repeat('x', 10), 5), 'text is cut to the maximum length');
t_eq(1200.0, apd_tqt_clean_num('1,200'), 'a number string is cleaned');
t_eq(5, apd_tqt_clean_num('abc', 5), 'a non-number falls back');
t_ok(apd_tqt_is_email('sam@example.com'), 'a plain email passes');
t_ok(!apd_tqt_is_email('sam@example'), 'an email without a dot fails');
t_eq('fix-the-leaking-tap', apd_tqt_slugify('Fix the Leaking Tap!'), 'a slug is lower case with dashes');

$tqt_share_code = apd_tqt_random_code(8);
t_ok(8 === strlen($tqt_share_code), 'a share code is the length asked for');
t_ok(1 === preg_match('/^[abcdefghjkmnpqrstuvwxyz23456789]+$/', $tqt_share_code), 'a share code skips look-alike characters');

// A gentle per-IP rate limit.
$tqt_hits = array();
t_ok(apd_tqt_rate_allow($tqt_hits, 'ip', 2, 1000, 86400), 'the first hit is allowed');
t_ok(apd_tqt_rate_allow($tqt_hits, 'ip', 2, 1000, 86400), 'the second hit is allowed');
t_ok(!apd_tqt_rate_allow($tqt_hits, 'ip', 2, 1000, 86400), 'the third hit is over the limit');
t_ok(apd_tqt_rate_allow($tqt_hits, 'ip', 2, 1000 + 86400 + 1, 86400), 'a new day allows again');
t_ok(!apd_tqt_rate_allow($tqt_hits, 'ip', 0, 1000, 86400), 'a zero limit blocks everything');

// The honeypot and the rude-word filter.
t_ok(apd_tqt_honeypot_ok(''), 'an empty honeypot field passes');
t_ok(apd_tqt_honeypot_ok('   '), 'whitespace in the honeypot still passes');
t_ok(!apd_tqt_honeypot_ok('bot'), 'a filled honeypot fails');
t_ok(apd_tqt_contains_profanity('you are a bastard'), 'a rude word is found');
t_ok(!apd_tqt_contains_profanity('a classy job well done'), 'clean text passes');
t_eq('a ******* job', apd_tqt_mask_profanity('a bastard job'), 'a rude word is masked, same length');
t_ok(apd_tqt_is_rude_search('shit'), 'a rude search is flagged');

// Settings: defaults, sanitising and the off-by-default switch.
$tqt_defaults = apd_tqt_default_settings();
t_eq('Australia', $tqt_defaults['tqt_default_country'], 'the default country is Australia');
t_eq(10, $tqt_defaults['tqt_default_gst_percent'], 'the default GST rate is 10 percent');
t_eq(5, $tqt_defaults['tqt_rate_limit_per_day'], 'the default public submission limit is five a day');
t_eq(0, apd_tqt_sanitise_option('tqt_profanity_filter', ''), 'an unticked filter saves as zero');
t_eq(1, apd_tqt_sanitise_option('tqt_profanity_filter', '1'), 'a ticked filter saves as one');

// Tables and the dbDelta schema.
$tqt_tables = apd_tqt_table_names();
t_eq(6, count($tqt_tables), 'the module adds six tables');
t_eq('tqt_quotes', $tqt_tables['quotes'], 'table names carry the tqt_ prefix');

$tqt_schema    = apd_tqt_schema_sql('wp_', 'DEFAULT CHARACTER SET utf8mb4');
t_eq(6, count($tqt_schema), 'the schema creates six tables');
$tqt_schema_ok = true;
foreach ($tqt_schema as $sql) {
    if (false === strpos($sql, 'CREATE TABLE wp_tqt_') || false === strpos($sql, 'PRIMARY KEY  (id)')) {
        $tqt_schema_ok = false;
    }
}
t_ok($tqt_schema_ok, 'every table has a primary key and the wp_ prefix');

// Every REST route names real callbacks, and the admin routes are locked down.
$tqt_routes    = apd_tqt_rest_map();
t_ok(count($tqt_routes) > 0, 'the route table is not empty');
$tqt_routes_ok = true;
$tqt_admin_ok  = true;
foreach ($tqt_routes as $r) {
    if (empty($r['route']) || '/' !== $r['route'][0] || empty($r['callback']) || empty($r['permission'])) {
        $tqt_routes_ok = false;
    }
    if (!function_exists($r['permission']) || !function_exists($r['callback'])) {
        $tqt_routes_ok = false;
    }
    if (0 === strpos($r['route'], '/admin/') && 'apd_tqt_perm_admin' !== $r['permission']) {
        $tqt_admin_ok = false;
    }
}
t_ok($tqt_routes_ok, 'every route starts with a slash and names real callbacks');
t_ok($tqt_admin_ok, 'every admin route needs manage_options');
t_ok(apd_tqt_perm_public(), 'a public route is open');
t_ok(!apd_tqt_perm_admin(), 'an admin route needs manage_options');

// The public quote page at /q/<code>/ is matched and never indexed.
t_eq('abc12345', apd_tqt_quote_code_from_path('/q/abc12345/'), 'a quote code is read from the path');
t_eq('abc12345', apd_tqt_quote_code_from_path('/q/abc12345'), 'a quote code works without the trailing slash');
t_eq('ab12cd34', apd_tqt_quote_code_from_path('/q/AB12CD34/'), 'a quote code is lower-cased');
t_eq('', apd_tqt_quote_code_from_path('/q/abc/'), 'a too-short code is not a quote');
t_eq('', apd_tqt_quote_code_from_path('/quote/abc12345/'), 'a different path is not a quote');
t_eq('', apd_tqt_quote_code_from_path('/'), 'the home page is not a quote');

$tqt_nf = apd_tqt_quote_not_found_body();
t_ok(false !== strpos($tqt_nf, 'Quote not found'), 'a missing quote says so kindly');
t_ok(false !== strpos($tqt_nf, 'href="/"'), 'the missing-quote page links home');

$tqt_quote_row = array(
    'share_code'         => 'abc12345',
    'status'             => 'sent',
    'customer_name'      => 'Sam',
    'job_title'          => 'Fix a leaky tap',
    'job_address_suburb' => 'Parramatta NSW',
    'subtotal'           => 149,
    'gst_amount'         => 0,
    'total'              => 149,
    'valid_until'        => '2027-01-13',
    'line_items'         => json_encode(array(
        array('label' => 'Labour', 'quantity' => 1, 'unit' => 'hour', 'unit_price' => 80, 'kind' => 'labour'),
    )),
);
$tqt_quote_body = apd_tqt_quote_page_body($tqt_quote_row, array('business_name' => 'Ace Plumbing', 'materials_markup_percent' => 15));
t_ok(false !== strpos($tqt_quote_body, 'Ace Plumbing'), 'the quote shows the business name');
t_ok(false !== strpos($tqt_quote_body, 'A$149.00'), 'the quote shows the total in dollars');
t_ok(false !== strpos($tqt_quote_body, 'Accept this quote'), 'the quote offers an accept button');
t_ok(false !== strpos($tqt_quote_body, apd_tqt_estimate_only_line()), 'the quote carries the estimate-only line');
t_ok(false !== strpos($tqt_quote_body, apd_tqt_gst_note()), 'the quote carries the plain GST note');

// The shortcode and the block both render the same light embed.
$tqt_short = apd_tqt_render_tool(array('trade' => 'plumber', 'height' => 600));
t_ok(false !== strpos($tqt_short, 'class="tqt-embed"'), 'the shortcode renders the embed container');
t_ok(false !== strpos($tqt_short, 'data-trade="plumber"'), 'the shortcode passes a valid trade through');
t_ok(false !== strpos($tqt_short, '<noscript>'), 'the embed has a no-JavaScript fallback');
t_ok(false !== strpos($tqt_short, 'min-height:600px'), 'the shortcode honours the height');
t_ok(false !== strpos(apd_tqt_render_tool(array('trade' => 'wizard')), 'data-trade=""'), 'an unknown trade is dropped');
t_ok(false !== strpos(apd_tqt_render_block(array('trade' => 'electrician', 'height' => 700)), 'data-trade="electrician"'), 'the block renders the same embed');

// The bundles are served from a public folder, never from mu-plugins.
$tqt_asset = apd_tqt_assets_url('front.js');
t_eq(
    'https://example.com/wp-content/apd-sites-assets/quotetool/front.js',
    $tqt_asset,
    'the front bundle is served from wp-content/apd-sites-assets/quotetool/'
);
t_ok(false === strpos($tqt_asset, 'mu-plugins'), 'the bundle URL never points at mu-plugins');
t_ok(false === strpos($tqt_asset, '/apd-sites/apd-sites/'), 'the bundle URL is not doubled');
t_eq(
    'https://example.com/wp-content/apd-sites-assets/quotetool/front.css',
    apd_tqt_assets_url('front.css'),
    'the stylesheet is served from the public folder too'
);

rrmdir(apd_tqt_public_assets_dir());
t_eq(4, apd_tqt_sync_public_assets(), 'the sync copies the four bundles');
t_ok(is_file(apd_tqt_public_assets_dir() . '/front.js'), 'front.js is published to the public folder');
t_ok(is_file(apd_tqt_public_assets_dir() . '/block.js'), 'block.js is published to the public folder');
t_ok(is_file(apd_tqt_public_assets_dir() . '/admin.css'), 'admin.css is published to the public folder');
t_ok(is_file(apd_tqt_public_assets_dir() . '/.htaccess'), 'the public folder denies PHP execution');

// A public page slug is generated from the business name.
t_eq('ace-plumbing', apd_tqt_unique_page_slug('Ace Plumbing'), 'a slug is built from the business name');
t_eq('bob-sons-plumbing', apd_tqt_unique_page_slug('Bob & Sons Plumbing!'), 'punctuation is dropped from the slug');
t_ok(0 === strpos(apd_tqt_unique_page_slug('!!!'), 'tradie-'), 'a name with no usable letters still gets a slug');
t_ok(strlen(apd_tqt_unique_page_slug(str_repeat('long name ', 20))) <= 60, 'the slug never exceeds 60 characters');

// The no-storage calculator has its own, higher daily cap.
t_eq(120, apd_tqt_estimate_rate_limit(), 'the calculator has its own daily cap of 120');
t_ok(apd_tqt_estimate_rate_limit() > $tqt_defaults['tqt_rate_limit_per_day'], 'the calculator cap is higher than the public form cap');

// A quote response is final: the first answer is kept.
$tqt_first = apd_tqt_quote_response('sent', 'accept');
t_ok($tqt_first['ok'] && $tqt_first['changed'] && 'accepted' === $tqt_first['status'], 'a first accept is recorded as accepted');
t_ok(!apd_tqt_quote_response('accepted', 'decline')['ok'], 'a quote that was accepted cannot later be declined');
t_ok(apd_tqt_quote_response('accepted', 'accept')['ok'], 're-sending the same accept is fine');
t_ok('accepted' === apd_tqt_quote_response('accepted', 'accept')['status'], 're-sending the same accept keeps the status');
t_ok(!apd_tqt_quote_response('declined', 'accept')['changed'], 'a declined quote is not flipped to accepted');
t_eq('declined', apd_tqt_quote_response('declined', 'decline')['status'], 're-sending the same decline keeps the status');
t_eq('already_responded', apd_tqt_quote_response('declined', 'accept')['error'], 'a different choice is refused with a clear reason');

// The estimate tool is attached to a tradie's own listing page.
t_eq(12, apd_tqt_listing_id_from_path('/biz/12-bob-plumbing/'), 'a listing id is read from the /biz/ path');
t_eq(12, apd_tqt_listing_id_from_path('/biz/12-bob-plumbing/?x=1'), 'the listing path is matched with a query string');
t_eq(0, apd_tqt_listing_id_from_path('/find/'), 'a non-listing path has no listing id');

/* ------------------------------------------------------------------ *
 * 21. php -l on every file
 * ------------------------------------------------------------------ */
echo "\nphp -l\n";
$php_files = array($repo_root . '/zz-apd-sites.php');
$scan_dirs = array($apd_sites, $repo_root . '/reference');
foreach ($scan_dirs as $dir) {
    if (!is_dir($dir)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->isFile() && 'php' === strtolower($file->getExtension())) {
            $php_files[] = $file->getPathname();
        }
    }
}
$php_binary = PHP_BINARY;
$lint_fail  = array();
foreach (array_unique($php_files) as $file) {
    $output = array();
    $rc     = 0;
    exec(escapeshellarg($php_binary) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $rc);
    if (0 !== $rc) {
        $lint_fail[] = $file . ' :: ' . implode(' ', $output);
    }
}
t_ok(!$lint_fail, 'php -l passes on every PHP file (' . count(array_unique($php_files)) . ' files)');
foreach ($lint_fail as $fail) {
    echo '        ' . $fail . "\n";
}

/* ------------------------------------------------------------------ */
echo "\n" . str_repeat('-', 60) . "\n";
echo 'Passed: ' . $GLOBALS['apd_pass'] . '  Failed: ' . $GLOBALS['apd_fail'] . "\n";
exit($GLOBALS['apd_fail'] > 0 ? 1 : 0);
