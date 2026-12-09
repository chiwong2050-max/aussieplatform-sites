<?php
/**
 * Admin screen to review, approve or reject submitted mini-websites, and to
 * keep an eye on optional AI usage.
 */

if (!function_exists('apd_sites_set_status')) {
    /**
     * Update a site's stored status. Only the base statuses are allowed; the
     * trial/live/expired distinction is derived from the status and trial date.
     */
    function apd_sites_set_status(int $site_id, string $status, string $note = ''): bool
    {
        global $wpdb;
        if (!isset($wpdb) || $site_id <= 0) {
            return false;
        }
        $allowed = array('draft', 'pending', 'live', 'rejected');
        if (!in_array($status, $allowed, true)) {
            return false;
        }
        $fields  = array('status' => $status, 'updated' => current_time('mysql'));
        $formats = array('%s', '%s');
        if ('' !== $note) {
            $fields['note'] = mb_substr($note, 0, 255);
            $formats[]      = '%s';
        }
        $wpdb->update(apd_sites_table(), $fields, array('id' => $site_id), $formats, array('%d'));

        // Approving (live) or rejecting a site changes whether the page is
        // indexable: refresh the sitemap and queue the page for IndexNow.
        if (function_exists('apd_sites_page_changed')) {
            apd_sites_page_changed(0, $site_id);
        }

        return true;
    }
}

if (!function_exists('apd_sites_status_label')) {
    /**
     * Human label for a site's derived state.
     */
    function apd_sites_status_label(string $state): string
    {
        switch ($state) {
            case 'review':
                return 'In review';
            case 'trial':
                return 'Trial';
            case 'live':
                return 'Live';
            case 'expired':
                return 'Basic (trial ended)';
            case 'rejected':
                return 'Rejected';
            default:
                return 'Draft';
        }
    }
}

if (!function_exists('apd_sites_row_state')) {
    function apd_sites_row_state(array $row): string
    {
        return apd_site_trial_state(
            isset($row['status']) ? (string) $row['status'] : 'draft',
            isset($row['trial_start']) ? (string) $row['trial_start'] : '',
            apd_sites_now(),
            apd_sites_billing_on(),
            isset($row['plan']) ? (string) $row['plan'] : ''
        );
    }
}

if (!function_exists('apd_sites_row_plan_state')) {
    /**
     * The richer plan state for a row (draft, in_review, trial, free_basic,
     * paid, rejected, trial_ended_live). Added from aussieplatform-sites dcc431a.
     */
    function apd_sites_row_plan_state(array $row): string
    {
        return function_exists('apd_site_plan_state') ? apd_site_plan_state($row, apd_sites_now()) : '';
    }
}

if (!function_exists('apd_sites_plan_label')) {
    /**
     * Human label for a plan state.
     */
    function apd_sites_plan_label(string $state): string
    {
        switch ($state) {
            case 'draft':
                return 'Draft';
            case 'in_review':
                return 'In review';
            case 'trial':
                return 'Trial';
            case 'free_basic':
                return 'Free basic';
            case 'paid':
                return 'Paid';
            case 'rejected':
                return 'Rejected';
            case 'trial_ended_live':
                return 'Expired (stays live)';
            default:
                return '' !== $state ? $state : 'Draft';
        }
    }
}

if (!function_exists('apd_sites_state_filter')) {
    /**
     * The plan states the admin can filter by.
     */
    function apd_sites_state_filter(): array
    {
        return array('draft', 'in_review', 'trial', 'free_basic', 'paid', 'rejected', 'trial_ended_live');
    }
}

if (!function_exists('apd_sites_ai_log')) {
    /**
     * AI call counts for the last N days, newest first.
     *
     * @return array date => int
     */
    function apd_sites_ai_log(int $days = 7): array
    {
        $out = array();
        if (!function_exists('get_option')) {
            return $out;
        }
        for ($i = 0; $i < max(1, $days); $i++) {
            $date        = gmdate('Y-m-d', time() - $i * DAY_IN_SECONDS);
            $out[$date]  = (int) get_option('apd_sites_ai_calls_' . $date, 0);
        }
        return $out;
    }
}

if (!function_exists('apd_sites_resolve_reports')) {
    /**
     * Close the matching rows in the existing reports queue.
     */
    function apd_sites_resolve_reports(int $listing_id): void
    {
        global $wpdb;
        if (!isset($wpdb) || $listing_id <= 0) {
            return;
        }
        $table = apd_tb('reports');
        $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
        if ($exists !== $table) {
            return;
        }
        $cols = $wpdb->get_col("DESC {$table}", 0);
        if (!is_array($cols) || !in_array('status', $cols, true)) {
            return;
        }
        $key = in_array('listing_id', $cols, true) ? 'listing_id' : (in_array('post_id', $cols, true) ? 'post_id' : '');
        if ('' === $key) {
            return;
        }
        $wpdb->update($table, array('status' => 'closed'), array($key => $listing_id, 'reason' => 'Site review'), array('%s'), array('%d', '%s'));
    }
}

if (!function_exists('apd_sites_admin_menu')) {
    function apd_sites_admin_menu(): void
    {
        add_menu_page(
            'Tradie sites',
            'Tradie sites',
            'manage_options',
            'apd-sites',
            'apd_sites_admin_page',
            'dashicons-admin-site-alt3',
            58
        );
    }
}

if (!function_exists('apd_sites_get_site')) {
    function apd_sites_get_site(int $site_id)
    {
        global $wpdb;
        if (!isset($wpdb) || $site_id <= 0) {
            return null;
        }
        $table = apd_sites_table();
        $row   = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $site_id), ARRAY_A);
        return $row ?: null;
    }
}

if (!function_exists('apd_sites_admin_handle_post')) {
    function apd_sites_admin_handle_post(): void
    {
        if ('POST' !== strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') || !isset($_POST['apd_sites_action'])) {
            return;
        }
        check_admin_referer('apd_sites_admin');

        $site_id = isset($_POST['site_id']) ? (int) $_POST['site_id'] : 0;
        $action  = sanitize_key((string) $_POST['apd_sites_action']);
        $reason  = isset($_POST['reason']) ? sanitize_text_field(wp_unslash((string) $_POST['reason'])) : '';

        $status = '';
        if ('approve' === $action) {
            $status = 'live';
        } elseif ('reject' === $action) {
            $status = 'rejected';
        } elseif ('review' === $action) {
            $status = 'pending';
        }

        if ($site_id > 0 && '' !== $status) {
            apd_sites_set_status($site_id, $status, 'rejected' === $status ? $reason : '');
            $site = apd_sites_get_site($site_id);
            if ($site && 'pending' !== $status) {
                apd_sites_resolve_reports((int) $site['listing_id']);
            }
            echo '<div class="notice notice-success"><p>Site updated.</p></div>';
        }

        $plan_actions = array('save_domain', 'mark_paid', 'mark_yearly', 'mark_monthly', 'clear_paid');
        if ($site_id > 0 && in_array($action, $plan_actions, true)) {
            apd_sites_admin_save_domain_or_plan($site_id, $action);
        }
        if ('grant_featured_addon' === $action || 'revoke_featured_addon' === $action) {
            apd_sites_admin_featured_addon($action);
        }
    }
}


if (!function_exists('apd_sites_admin_save_domain_or_plan')) {
    /**
     * Record a custom-domain request or paid-plan flag. Does not touch nginx.
     */
    function apd_sites_admin_save_domain_or_plan(int $site_id, string $action): void
    {
        global $wpdb;
        if (!isset($wpdb) || $site_id <= 0) {
            return;
        }
        $fields  = array('updated' => current_time('mysql'));
        $formats = array('%s');
        if ('mark_paid' === $action || 'mark_yearly' === $action) {
            $fields['plan'] = 'yearly';
            $formats[]      = '%s';
        } elseif ('mark_monthly' === $action) {
            $fields['plan'] = 'monthly';
            $formats[]      = '%s';
        } elseif ('clear_paid' === $action) {
            $fields['plan'] = '';
            $formats[]      = '%s';
        } else {
            $raw = isset($_POST['custom_domain']) ? (string) wp_unslash($_POST['custom_domain']) : '';
            $raw = trim($raw);
            $host = '' === $raw ? '' : (function_exists('apd_sites_domain_validate') ? apd_sites_domain_validate($raw) : strtolower($raw));
            if ('' !== $raw && '' === $host) {
                echo '<div class="notice notice-error"><p>That domain is not valid. Use a name like example.com, with no http or path.</p></div>';
                return;
            }
            if ('' !== $host && function_exists('apd_sites_domain_is_ours') && apd_sites_domain_is_ours($host)) {
                echo '<div class="notice notice-error"><p>That is already one of our app addresses. Enter the customer\'s own domain.</p></div>';
                return;
            }
            $status = isset($_POST['custom_domain_status']) ? sanitize_key((string) $_POST['custom_domain_status']) : '';
            if (function_exists('apd_sites_domain_status_ok') && !apd_sites_domain_status_ok($status)) {
                $status = '';
            }
            if ('' !== $host && '' === $status) {
                $status = 'requested';
            }
            $fields['custom_domain']        = $host;
            $fields['custom_domain_status'] = $status;
            $formats[] = '%s';
            $formats[] = '%s';
        }
        $wpdb->update(apd_sites_table(), $fields, array('id' => $site_id), $formats, array('%d'));
        $row = function_exists('apd_sites_get_site') ? apd_sites_get_site($site_id) : null;
        $listing_id = $row && isset($row['listing_id']) ? (int) $row['listing_id'] : 0;
        if ($listing_id && function_exists('apd_sites_on_yearly_plan_paid')) {
            if ('mark_paid' === $action || 'mark_yearly' === $action) {
                $paid_at = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
                apd_sites_on_yearly_plan_paid($site_id, $listing_id, $paid_at);
            } elseif ('clear_paid' === $action || 'mark_monthly' === $action) {
                apd_sites_on_yearly_plan_cleared($listing_id);
            }
        }
        echo '<div class="notice notice-success"><p>Site updated.</p></div>';
    }
}

if (!function_exists('apd_sites_admin_featured_addon')) {
    /**
     * Grant or revoke the standalone featured add-on for a directory listing.
     * Live flags are only written when billing is on.
     */
    function apd_sites_admin_featured_addon(string $action): void
    {
        $listing_id = isset($_POST['featured_listing_id']) ? (int) $_POST['featured_listing_id'] : 0;
        if ($listing_id <= 0) {
            echo '<div class="notice notice-error"><p>Enter a directory listing ID.</p></div>';
            return;
        }
        if ('grant_featured_addon' === $action && function_exists('apd_sites_featured_grant')) {
            $paid_at = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
            apd_sites_featured_grant($listing_id, 'addon', $paid_at, 0);
            echo '<div class="notice notice-success"><p>Featured add-on recorded for listing #' . (int) $listing_id . ' (12 months). It is applied to the directory only when billing is on.</p></div>';
            return;
        }
        if ('revoke_featured_addon' === $action && function_exists('apd_sites_featured_revoke')) {
            apd_sites_featured_revoke($listing_id, 'addon');
            echo '<div class="notice notice-success"><p>Featured add-on removed for listing #' . (int) $listing_id . '.</p></div>';
        }
    }
}

if (!function_exists('apd_sites_admin_page')) {
    function apd_sites_admin_page(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('You are not allowed to review sites.');
        }

        apd_sites_admin_handle_post();

        $rows = apd_sites_all_sites(200);

        // Plan state filter (dcc431a).
        $filter = isset($_GET['state']) ? sanitize_key(wp_unslash((string) $_GET['state'])) : '';
        if ('' !== $filter && in_array($filter, apd_sites_state_filter(), true)) {
            $rows = array_values(array_filter($rows, static function ($row) use ($filter) {
                return apd_sites_row_plan_state($row) === $filter;
            }));
        }

        echo '<div class="wrap"><h1>Tradie mini-websites</h1>';
        echo '<p>The site queue mirrors the directory reports queue (reason: Site review). '
            . 'Plan: ' . esc_html(apd_site_plan_text()) . '.</p>';
        $domain_on = function_exists('apd_sites_custom_domain_on') && apd_sites_custom_domain_on();
        echo '<p>Custom domains are connected on request. Record the domain here and send the customer the DNS records. '
            . ($domain_on ? 'The automatic hook-up switch is on, but adding the nginx alias and certificate is still done by hand.' : 'The automatic hook-up switch is off, so nothing is added to nginx or certificates from this screen.')
            . '</p>';
        $emails_on = function_exists('apd_sites_emails_on') && apd_sites_emails_on();
        echo '<p>Trial emails are ' . ($emails_on ? '<strong>on</strong>' : 'off (APD_SITES_EMAILS)') . '.</p>';

        echo '<form method="get" style="margin:0 0 12px">';
        echo '<input type="hidden" name="page" value="apd-sites">';
        echo '<label>Plan state: <select name="state">';
        echo '<option value="">All</option>';
        foreach (apd_sites_state_filter() as $fstate) {
            echo '<option value="' . esc_attr($fstate) . '"' . ($filter === $fstate ? ' selected' : '') . '>'
                . esc_html(apd_sites_plan_label($fstate)) . '</option>';
        }
        echo '</select></label> <button class="button">Filter</button>';
        echo '</form>';

        echo '<table class="widefat striped"><thead><tr>';
        echo '<th>ID</th><th>Listing</th><th>Template</th><th>Status</th><th>Plan state</th><th>Trial left</th><th>Trial emails</th><th>Domain</th><th>Updated</th><th>Preview</th><th>Action</th>';
        echo '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $site_id    = (int) $row['id'];
            $listing_id = (int) $row['listing_id'];
            $template   = (string) $row['template'];
            $state      = apd_sites_row_state($row);
            $days       = apd_site_trial_days_left(isset($row['trial_start']) ? (string) $row['trial_start'] : '', apd_sites_now());
            $preview    = apd_sites_step_url($listing_id, 6, $template);
            $live       = '' !== (string) $row['slug'] ? apd_sites_live_url((string) $row['slug']) : '';
            $plan_state = apd_sites_row_plan_state($row);
            $elog       = function_exists('apd_site_email_log') ? apd_site_email_log($row) : array();

            echo '<tr>';
            echo '<td>' . esc_html($site_id) . '</td>';
            echo '<td>#' . esc_html($listing_id) . '</td>';
            echo '<td>' . esc_html($template) . '</td>';
            echo '<td>' . esc_html(apd_sites_status_label($state));
            if ('rejected' === $state && '' !== (string) $row['note']) {
                echo '<br><small>' . esc_html((string) $row['note']) . '</small>';
            }
            echo '</td>';
            echo '<td>' . esc_html(apd_sites_plan_label($plan_state)) . '</td>';
            echo '<td>' . ('trial' === $state ? esc_html($days . ' d') : '&mdash;') . '</td>';
            echo '<td><small>';
            foreach ((function_exists('apd_site_email_types') ? apd_site_email_types() : array()) as $etype => $elabel) {
                $sent_at = isset($elog[$etype]['sent_at']) ? (string) $elog[$etype]['sent_at'] : '';
                echo esc_html($elabel) . ': ' . ('' !== $sent_at ? esc_html($sent_at) : '&mdash;') . '<br>';
            }
            if (function_exists('apd_site_email_optout') && apd_site_email_optout($row)) {
                echo '<span class="apd-badge">Reminders off</span> ';
            }
            if (function_exists('apd_site_email_is_test') && apd_site_email_is_test($row)) {
                echo '<span class="apd-badge">Test</span>';
            }
            echo '</small></td>';
            $dom = isset($row['custom_domain']) ? (string) $row['custom_domain'] : '';
            $dst = isset($row['custom_domain_status']) ? (string) $row['custom_domain_status'] : '';
            $pln = isset($row['plan']) ? (string) $row['plan'] : '';
            echo '<td>';
            if ('' !== $dom) {
                echo esc_html($dom);
                if ('' !== $dst) {
                    echo ' <small>(' . esc_html($dst) . ')</small>';
                }
            } else {
                echo '&mdash;';
            }
            if ('' !== $pln) {
                echo '<br><small>plan: ' . esc_html($pln) . '</small>';
            }
            echo '</td>';
            echo '<td>' . esc_html((string) $row['updated']) . '</td>';
            echo '<td><a href="' . esc_url($preview) . '">Preview</a>';
            if ('' !== $live) {
                echo ' · <a href="' . esc_url($live) . '" target="_blank" rel="noopener">Open</a>';
            }
            echo '</td>';
            echo '<td>';
            echo '<form method="post" style="display:flex;flex-wrap:wrap;gap:4px;align-items:center">';
            wp_nonce_field('apd_sites_admin');
            echo '<input type="hidden" name="site_id" value="' . esc_attr($site_id) . '">';
            echo '<button class="button button-primary" name="apd_sites_action" value="approve">Approve</button> ';
            echo '<button class="button" name="apd_sites_action" value="review">Back to review</button> ';
            echo '<input type="text" name="reason" placeholder="Reject reason" value="">';
            echo '<button class="button" name="apd_sites_action" value="reject">Reject</button>';
            echo '<input type="text" name="custom_domain" placeholder="example.com" value="' . esc_attr($dom) . '" style="min-width:140px">';
            echo '<select name="custom_domain_status">';
            foreach (array('' => 'Domain status', 'requested' => 'Requested', 'pending' => 'Pending DNS', 'active' => 'Active', 'rejected' => 'Rejected') as $val => $label) {
                echo '<option value="' . esc_attr($val) . '"' . selected($dst, $val, false) . '>' . esc_html($label) . '</option>';
            }
            echo '</select>';
            echo '<button class="button" name="apd_sites_action" value="save_domain">Save domain</button>';
            echo '<button class="button" name="apd_sites_action" value="mark_yearly">Mark yearly paid</button>';
            echo '<button class="button" name="apd_sites_action" value="mark_monthly">Mark monthly paid</button>';
            echo '<button class="button" name="apd_sites_action" value="clear_paid">Clear paid</button>';
            echo '</form>';
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

        echo '<h2>Featured listing add-on</h2>';
        echo '<p>Use this for a directory listing that does not need a website. The 12-month Featured period is applied to the live directory only when billing is on. Near me results stay sorted by distance.</p>';
        echo '<form method="post" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0 0 24px">';
        wp_nonce_field('apd_sites_admin');
        echo '<input type="number" name="featured_listing_id" min="1" placeholder="Listing ID" style="width:10em">';
        echo '<button class="button" name="apd_sites_action" value="grant_featured_addon">Grant featured add-on (12 months)</button>';
        echo '<button class="button" name="apd_sites_action" value="revoke_featured_addon">Revoke featured add-on</button>';
        echo '</form>';

        // Optional AI usage.
        $cap = apd_sites_ai_daily_cap();
        $log = apd_sites_ai_log(7);
        echo '<h2>AI calls</h2>';
        if (!apd_sites_ai_enabled()) {
            echo '<p>AI writing is off. The built-in writer is used instead.</p>';
        } else {
            echo '<p>Daily cap: ' . esc_html($cap) . ' calls. Today: ' . esc_html(apd_sites_ai_calls_today()) . '.</p>';
        }
        echo '<table class="widefat striped" style="max-width:320px"><thead><tr><th>Day</th><th>Calls</th></tr></thead><tbody>';
        foreach ($log as $date => $count) {
            echo '<tr><td>' . esc_html($date) . '</td><td>' . esc_html($count) . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
}

if (function_exists('add_action')) {
    add_action('admin_menu', 'apd_sites_admin_menu');
}
