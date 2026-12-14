<?php
/**
 * Tradie quote tool — the public screen.
 *
 * The shared quote lives at /q/<code>/. It is server-rendered through the
 * site's own apd_layout() so it is readable without JavaScript, and it is
 * always noindex (the layout is asked not to index it). It never shows the
 * tradie's private notes or the customer's contact details, only the estimate
 * the tradie chose to share.
 *
 * Admin screens stay noindex through wp/quotetool.php (admin_head meta), so
 * nothing here touches admin.
 *
 * Registered only when the module is switched on.
 */

if (!function_exists('apd_tqt_quote_code_from_path')) {
    /**
     * Pull the share code out of /q/<code>/ (or /q/<code>). Empty when the
     * request is not a quote page.
     */
    function apd_tqt_quote_code_from_path(string $uri): string
    {
        $path = function_exists('apd_site_request_path')
            ? apd_site_request_path($uri)
            : (string) (parse_url($uri, PHP_URL_PATH) ?: '');
        if (preg_match('#^/q/([a-z0-9]{4,20})/?$#i', $path, $m)) {
            return strtolower($m[1]);
        }
        return '';
    }
}

if (!function_exists('apd_tqt_quote_not_found_body')) {
    /**
     * A kind, plain message when a quote link is wrong or has been withdrawn.
     */
    function apd_tqt_quote_not_found_body(): string
    {
        return '<h1>Quote not found</h1>'
            . '<p>This quote link may be wrong, may have been withdrawn, or may have expired.</p>'
            . '<p class="mut">If you were sent this link, please ask the business to send it again.</p>'
            . '<p><a class="btn big" href="/">Go to the home page</a></p>';
    }
}

if (!function_exists('apd_tqt_quote_page_body')) {
    /**
     * The visible quote. Uses the site's existing card/list styles, so no new
     * CSS is needed and it always looks like the rest of the site.
     *
     * @param array $quote  A row from tqt_quotes.
     * @param array $tradie The matching tqt_tradies row (may be empty).
     */
    function apd_tqt_quote_page_body(array $quote, array $tradie = array()): string
    {
        $business = (string) ($tradie['business_name'] ?? '');
        $customer = (string) ($quote['customer_name'] ?? '');
        $job      = (string) ($quote['job_title'] ?? '');
        $suburb   = (string) ($quote['job_address_suburb'] ?? '');
        $code     = (string) ($quote['share_code'] ?? '');
        $status   = (string) ($quote['status'] ?? 'sent');
        $valid    = (string) ($quote['valid_until'] ?? '');
        $markup   = apd_tqt_to_num($tradie['materials_markup_percent'] ?? null, 0);
        $lines    = isset($quote['line_items']) ? (json_decode((string) $quote['line_items'], true) ?: array()) : array();

        $h = '<h1>Quote</h1>';
        if ('' !== $business) {
            $h .= '<p class="mut">From ' . esc_html($business) . '</p>';
        }
        if ('' !== $customer) {
            $h .= '<p>For ' . esc_html($customer) . '</p>';
        }
        if ('' !== $job) {
            $h .= '<h2>' . esc_html($job) . '</h2>';
        }
        if ('' !== $suburb) {
            $h .= '<p class="mut">' . esc_html($suburb) . '</p>';
        }

        if (in_array($status, array('accepted', 'declined'), true)) {
            $h .= '<div class="flash">'
                . ('accepted' === $status ? 'You accepted this quote.' : 'You said no to this quote.')
                . '</div>';
        }

        if ($lines) {
            $h .= '<dl class="kv">';
            foreach ($lines as $line) {
                if (!is_array($line)) {
                    continue;
                }
                $label = (string) ($line['label'] ?? '');
                $qty   = apd_tqt_to_num($line['quantity'] ?? null);
                $unit  = (string) ($line['unit'] ?? '');
                $amount = apd_tqt_line_amount($line, $markup);
                $h .= '<dt>' . esc_html($label) . '</dt><dd>'
                    . esc_html(apd_tqt_money($amount));
                if ($qty > 0 && '' !== $unit) {
                    $h .= ' <span class="mut">' . esc_html(rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.')) . ' ' . esc_html($unit) . '</span>';
                }
                $h .= '</dd>';
            }
            $h .= '</dl>';
        } else {
            $h .= '<p class="mut">Please contact the business for the item breakdown.</p>';
        }

        $h .= '<div class="card"><dl class="kv">';
        $h .= '<dt>Subtotal</dt><dd>' . esc_html(apd_tqt_money($quote['subtotal'] ?? 0)) . '</dd>';
        $gst = apd_tqt_to_num($quote['gst_amount'] ?? null);
        if ($gst > 0) {
            $h .= '<dt>GST</dt><dd>' . esc_html(apd_tqt_money($gst)) . '</dd>';
        }
        $h .= '<dt>Total</dt><dd><strong>' . esc_html(apd_tqt_money($quote['total'] ?? 0)) . '</strong></dd>';
        if ('' !== $valid) {
            $h .= '<dt>Valid until</dt><dd>' . esc_html($valid) . '</dd>';
        }
        $h .= '</dl></div>';

        $h .= '<div class="note"><p>' . esc_html(apd_tqt_estimate_only_line()) . '</p>';
        $h .= '<p>' . esc_html(apd_tqt_gst_note()) . '</p></div>';

        if (!in_array($status, array('accepted', 'declined'), true) && '' !== $code) {
            $api   = function_exists('rest_url') ? rest_url(apd_tqt_rest_namespace()) : '';
            $nonce = function_exists('wp_create_nonce') ? wp_create_nonce('wp_rest') : '';
            $h .= '<div class="tqt-respond" data-api="' . esc_url($api) . '" data-nonce="' . esc_attr($nonce) . '">'
                . '<p><button type="button" class="btn big" data-tqt-respond="accept" data-code="' . esc_attr($code) . '">Accept this quote</button></p>'
                . '<p><button type="button" class="btn alt" data-tqt-respond="decline" data-code="' . esc_attr($code) . '">Not this time</button></p>'
                . '<p class="mut" role="status" data-tqt-respond-msg></p>'
                . '</div>';
        }

        return $h;
    }
}

if (!function_exists('apd_tqt_render_quote_page')) {
    /**
     * Serve /q/<code>/ from this plugin (before the directory core's router).
     */
    function apd_tqt_render_quote_page(): void
    {
        static $running = false;
        if ($running) {
            return;
        }
        $code = apd_tqt_quote_code_from_path((string) ($_SERVER['REQUEST_URI'] ?? ''));
        if ('' === $code) {
            return;
        }
        $running = true;

        if (!function_exists('apd_layout')) {
            return;
        }

        $db = apd_tqt_db();
        if (!$db) {
            $GLOBALS['apd_code'] = 500;
            apd_layout('Quote', apd_tqt_quote_not_found_body(), '/', '', false);
            return;
        }

        $t = apd_tqt_table_names();
        $row = $db->get_row($db->prepare("SELECT * FROM {$t['quotes']} WHERE share_code = %s AND archived = 0 LIMIT 1", $code), ARRAY_A);

        if (!$row || (isset($row['status']) && 'draft' === $row['status'])) {
            $GLOBALS['apd_code'] = 404;
            apd_layout('Quote not found', apd_tqt_quote_not_found_body(), '/', '', false);
            return;
        }

        // Quietly note the first view so the tradie can see it was opened.
        if (empty($row['viewed_at'])) {
            $db->update($t['quotes'], array('viewed_at' => current_time('mysql')), array('id' => (int) $row['id']));
        }

        $tradie = apd_tqt_tradie_by_id((int) ($row['tradie_id'] ?? 0));
        wp_enqueue_script('tqt-front');

        $title = '' !== (string) ($row['job_title'] ?? '') ? (string) $row['job_title'] : 'Quote';
        apd_layout('Quote — ' . $title, apd_tqt_quote_page_body($row, $tradie ?: array()), '/', 'Your quote', false);
    }
}

if (function_exists('add_action') && function_exists('apd_tqt_enabled') && apd_tqt_enabled()) {
    // Priority 3: after the privacy handler (2), before the core router (5).
    add_action('template_redirect', 'apd_tqt_render_quote_page', 3);
}
