<?php
/**
 * Focused tests for /website-designs/ landing pages. No full template pack required.
 *
 *   php tests/designs-run.php
 */
$apd_sites = dirname(__DIR__);
$src_dir   = $apd_sites . '/src';

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname($apd_sites) . '/');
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

require_once $src_dir . '/trade-families.php';
require_once $src_dir . '/sanitise.php';
require_once $src_dir . '/render.php';
require_once $src_dir . '/routing.php';
require_once $src_dir . '/host-config.php';
require_once $src_dir . '/i18n.php';
require_once $src_dir . '/translate.php';
require_once $src_dir . '/writer.php';
require_once $src_dir . '/faq.php';
require_once $src_dir . '/designs.php';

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
    $ok = $expected === $actual;
    t_ok($ok, $message);
    if (!$ok) {
        echo '        expected ' . var_export($expected, true) . ' got ' . var_export($actual, true) . "\n";
    }
}

echo "Design landing pages\n";

$hub_route = apd_site_match_route('/website-designs/');
t_ok(is_array($hub_route) && 'designs_hub' === $hub_route['route'] && '' === ($hub_route['lang'] ?? 'x'), 'hub path matches');
$hub_zh = apd_site_match_route('/website-designs/zh/');
t_ok(is_array($hub_zh) && 'designs_hub' === $hub_zh['route'] && 'zh' === $hub_zh['lang'], 'hub Chinese path matches');
$item_route = apd_site_match_route('/website-designs/electrical-a/');
t_ok(is_array($item_route) && 'designs_item' === $item_route['route'] && 'electrical-a' === $item_route['slug'], 'template path matches');
$item_ar = apd_site_match_route('/website-designs/electrical-a/ar/');
t_ok(is_array($item_ar) && 'designs_item' === $item_ar['route'] && 'ar' === $item_ar['lang'], 'template Arabic path matches');
$prev_route = apd_site_match_route('/website-designs/electrical-a/preview/');
t_ok(is_array($prev_route) && 'designs_preview' === $prev_route['route'], 'preview path matches');

t_eq(200, apd_site_route_status('/website-designs/', false, false), 'design pages are public even when APD_SITES_ON is off');
t_eq(200, apd_site_route_status('/website-designs/electrical-a/', false, false), 'a template page is public when the builder switch is off');
t_eq(200, apd_site_route_status('/website-designs/electrical-a/preview/', false, false), 'the sample preview is public (and stays noindex)');
t_eq(404, apd_site_route_status('/site/1-my-plumbing/', false, false), 'live /site/ pages stay 404 for the public while the builder switch is off');

t_eq('noindex,follow', apd_designs_robots(false, false), 'landing pages are noindex while the switch is off');
t_eq('index,follow', apd_designs_robots(false, true), 'landing pages may be indexed when the switch is on');
t_eq('noindex,follow', apd_designs_robots(true, true), 'the sample preview stays noindex even after go-live');
t_ok(!apd_designs_public_index(), 'APD_DESIGNS_PUBLIC_INDEX is off in tests');
t_ok(array() === apd_designs_sitemap_paths(''), 'sitemaps stay empty while the switch is off');

$meta_el = array(
    'id'     => 'electrical-a',
    'name'   => 'Sparks Electrical',
    'trades' => array('electrician'),
);
$copy_el = apd_designs_item_copy($meta_el, '');
t_ok(false !== stripos($copy_el['title'], 'Sparks Electrical'), 'title uses the design name');
t_ok(false !== stripos($copy_el['title'], 'electrician') || false !== stripos($copy_el['title'], 'electrical'), 'title names the business type');
t_ok(strlen($copy_el['description']) >= 40 && strlen($copy_el['description']) <= 300, 'meta description is a short real sentence');
t_ok(count($copy_el['faq']) >= 5 && count($copy_el['faq']) <= 7, 'FAQ has 5–7 questions');
$faq_blob = json_encode($copy_el['faq']);
t_ok(false !== stripos($faq_blob, 'Pricing coming soon'), 'FAQ does not quote a price while billing is off');
t_ok(false === stripos($faq_blob, 'A$49') && false === stripos($faq_blob, 'A$39'), 'FAQ does not advertise a yearly price');
t_ok(is_array($copy_el['keywords']) && count($copy_el['keywords']) >= 3, 'keywords are recorded for the report');

$schema = apd_designs_schema($copy_el, 'https://example.test/website-designs/electrical-a/', 'https://example.test/img.webp', 'Sparks Electrical website design for an electrician');
$encoded = json_encode($schema, JSON_UNESCAPED_SLASHES);
t_ok(false !== $encoded && is_array(json_decode($encoded, true)), 'schema JSON parses');
$types = array();
if (isset($schema['@graph']) && is_array($schema['@graph'])) {
    foreach ($schema['@graph'] as $node) {
        if (isset($node['@type'])) {
            $types[] = $node['@type'];
        }
    }
}
t_ok(in_array('Organization', $types, true), 'schema includes Organization');
t_ok(in_array('WebPage', $types, true), 'schema includes WebPage');
t_ok(in_array('FAQPage', $types, true), 'schema includes FAQPage');
t_ok(false === stripos($encoded, 'aggregateRating') && false === stripos($encoded, '"Review"'), 'schema has no fake reviews or ratings');

$hub = apd_designs_hub_copy('');
$hub_html = apd_designs_document(apd_designs_hub_body(array('electrical-a' => $meta_el), $hub), $hub, 'https://example.test/website-designs/', apd_designs_hreflang_map(''), false);
t_ok(false !== strpos($hub_html, 'noindex,follow'), 'hub document is noindex while the switch is off');
t_ok(false !== strpos($hub_html, 'hreflang="x-default"'), 'hub has x-default hreflang');
t_ok(false !== strpos($hub_html, 'hreflang="zh-CN"') || false !== strpos($hub_html, 'hreflang="zh"'), 'hub has a Chinese hreflang');
t_ok(false === strpos($hub_html, '/site/'), 'hub does not link to demo /site/ pages');
t_ok(false === stripos($hub_html, 'richmond-'), 'hub does not mention demo business slugs');

$item_html = apd_designs_document(apd_designs_item_body($meta_el, $copy_el), $copy_el, 'https://example.test/website-designs/electrical-a/', apd_designs_hreflang_map('electrical-a'), false, 'https://example.test/img.webp', apd_designs_image_alt($meta_el, $copy_el));
t_ok(false !== strpos($item_html, 'application/ld+json'), 'item page includes JSON-LD');
t_ok(false !== strpos($item_html, '/website-designs/electrical-a/preview/'), 'item page iframes the sample preview');
t_ok(false === strpos($item_html, '/site/'), 'item page does not link to demo /site/ pages');
t_ok(false !== strpos($item_html, 'website design for an electrician') || false !== strpos($item_html, 'website design for an electrician'), 'preview image has an alt');

$zh_copy = apd_designs_item_copy($meta_el, 'zh');
$zh_html = apd_designs_document(apd_designs_item_body($meta_el, $zh_copy), $zh_copy, 'https://example.test/website-designs/electrical-a/zh/', apd_designs_hreflang_map('electrical-a'), false);
t_ok(false !== strpos($zh_html, 'lang="zh-CN"') || false !== strpos($zh_html, 'lang="zh"'), 'Chinese page sets lang');
$ar_copy = apd_designs_item_copy($meta_el, 'ar');
$ar_html = apd_designs_document(apd_designs_item_body($meta_el, $ar_copy), $ar_copy, 'https://example.test/website-designs/electrical-a/ar/', apd_designs_hreflang_map('electrical-a'), false);
t_ok(false !== strpos($ar_html, 'dir="rtl"'), 'Arabic page is right-to-left');
t_ok(false !== strpos($ar_html, 'lang="ar-SA"') || false !== strpos($ar_html, 'lang="ar"'), 'Arabic page sets lang');

$sample = apd_designs_sample_data($meta_el);
t_eq('Sample design', $sample['business_name'], 'sample preview is labelled as a sample');
t_eq('', $sample['phone'], 'sample preview has no real-looking phone number');
t_eq('', $sample['email'], 'sample preview has no email address');
t_ok(empty($sample['testimonials']), 'sample preview has no testimonials');
t_ok(false !== stripos((string) $sample['about'], 'not a real business') || false !== stripos((string) $sample['about'], 'sample'), 'sample about text is clearly a sample');

$classic = array('id' => 'example-classic', 'name' => 'Classic hero', 'trades' => array('*'));
$copy_c  = apd_designs_item_copy($classic, '');
t_ok('' !== trim($copy_c['type']), 'generic designs use the app business type, not a blank type');

$lint_files = array(
    $src_dir . '/designs.php',
    $src_dir . '/routing.php',
    $apd_sites . '/wp/designs-pages.php',
    dirname($apd_sites) . '/zz-apd-sites.php',
);
$lint_fail = array();
foreach ($lint_files as $file) {
    $output = array();
    $rc     = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $rc);
    if (0 !== $rc) {
        $lint_fail[] = $file . ' :: ' . implode(' ', $output);
    }
}
t_ok(!$lint_fail, 'php -l passes on the new and changed files');
foreach ($lint_fail as $fail) {
    echo '        ' . $fail . "\n";
}

echo "\n" . str_repeat('-', 60) . "\n";
echo 'Passed: ' . $GLOBALS['apd_pass'] . '  Failed: ' . $GLOBALS['apd_fail'] . "\n";
exit($GLOBALS['apd_fail'] > 0 ? 1 : 0);
