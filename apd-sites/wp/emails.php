<?php
/**
 * Trial email sending. This is the WordPress half of the trial emails: it
 * resolves the owner's address, sends with the directory's own wp_mail(),
 * keeps a per-site log so nothing is ever sent twice, and runs the daily job.
 *
 * The decisions and the wording live in src/emails.php, which is pure PHP so
 * it can be unit tested. Nothing here sends anything while APD_SITES_EMAILS is
 * off, and test sites and opted-out sites are always skipped.
 */

if (!function_exists('apd_sites_ensure_email_code')) {
    /**
     * Make sure the pure email/trial code is loaded. The router loads it for
     * site pages; the daily job and the CLI run outside that path.
     */
    function apd_sites_ensure_email_code(): void
    {
        if (!function_exists('apd_site_email_content')) {
            $dir = defined('APD_SITES_DIR') ? APD_SITES_DIR : dirname(__DIR__);
            if (is_file($dir . '/src/trial.php')) {
                require_once $dir . '/src/trial.php';
            }
            if (is_file($dir . '/src/emails.php')) {
                require_once $dir . '/src/emails.php';
            }
        }
    }
}

if (!function_exists('apd_sites_row_data')) {
    /**
     * Decode a site row's stored data.
     */
    function apd_sites_row_data(array $row): array
    {
        $data = json_decode((string) ($row['data'] ?? ''), true);
        return is_array($data) ? $data : array();
    }
}

if (!function_exists('apd_sites_owner_email')) {
    /**
     * The site owner's email address. Only a person who actually built the
     * site is ever returned: the WP account that pressed Publish first, then
     * the directory listing's email, then the address typed in the builder.
     * An empty string means "do not email".
     */
    function apd_sites_owner_email(array $row): string
    {
        if (!apd_site_email_has_owner($row)) {
            return '';
        }

        $clean = function ($value): string {
            return function_exists('apd_site_clean_email')
                ? apd_site_clean_email($value)
                : (filter_var(trim((string) $value), FILTER_VALIDATE_EMAIL) ? trim((string) $value) : '');
        };

        $user_id = (int) ($row['user_id'] ?? 0);
        if ($user_id > 0 && function_exists('get_userdata')) {
            $user = get_userdata($user_id);
            if ($user && !empty($user->user_email)) {
                $email = $clean($user->user_email);
                if ('' !== $email) {
                    return $email;
                }
            }
        }

        if (function_exists('apd_get')) {
            $listing = apd_get((int) ($row['listing_id'] ?? 0));
            if (is_object($listing) && !empty($listing->email)) {
                $email = $clean($listing->email);
                if ('' !== $email) {
                    return $email;
                }
            }
        }

        $data = apd_sites_row_data($row);
        if (!empty($data['email'])) {
            $email = $clean($data['email']);
            if ('' !== $email) {
                return $email;
            }
        }

        return '';
    }
}

if (!function_exists('apd_sites_email_links')) {
    /**
     * The three links an email can carry. The opt-out link is signed.
     */
    function apd_sites_email_links(array $row): array
    {
        $listing_id = (int) ($row['listing_id'] ?? 0);
        return array(
            'site_url'    => '' !== (string) ($row['slug'] ?? '') ? apd_sites_live_url((string) $row['slug']) : '',
            'upgrade_url' => $listing_id > 0 ? apd_sites_step_url($listing_id, 7) : '',
            'optout_url'  => function_exists('apd_sites_optout_url') ? apd_sites_optout_url($row) : '',
        );
    }
}

if (!function_exists('apd_sites_send_trial_email')) {
    /**
     * Send one trial email for one site and log it. Returns true only when
     * wp_mail() accepted it. Skips (and never logs) when the switch is off,
     * the site is a test, the site opted out, the address is missing, or the
     * email has already been sent.
     */
    function apd_sites_send_trial_email(array $row, string $type): bool
    {
        apd_sites_ensure_email_code();

        if (!apd_sites_emails_on() || '' === $type) {
            return false;
        }
        if (apd_site_email_is_test($row) || apd_site_email_optout($row)) {
            return false;
        }
        if (apd_site_email_sent($row, $type)) {
            return false;
        }

        $site_id = (int) ($row['id'] ?? 0);
        if ($site_id <= 0) {
            return false;
        }

        $to = apd_sites_owner_email($row);
        if ('' === $to) {
            return false;
        }

        $content = apd_site_email_content($type, $row, apd_sites_row_data($row), apd_sites_email_links($row));

        $headers = array('Content-Type: text/html; charset=UTF-8');
        $from    = apd_sites_from_email();
        if ('' !== $from) {
            $headers[] = 'From: ' . apd_sites_brand() . ' <' . $from . '>';
        }
        // Replies go to the site's own support address, never a personal mailbox.
        $headers[] = 'Reply-To: ' . apd_sites_brand() . ' <' . ('' !== $from ? $from : 'support@' . apd_sites_domain()) . '>';

        // The plain-text version goes out as the alternative body (see the
        // phpmailer_init hook below), giving a simple HTML email with a
        // readable text fallback - no extra mail library needed.
        $GLOBALS['apd_sites_email_alt'] = (string) $content['text'];
        $sent = wp_mail($to, (string) $content['subject'], (string) $content['html'], $headers);
        unset($GLOBALS['apd_sites_email_alt']);

        if (!$sent) {
            return false;
        }

        $log          = apd_site_email_log($row);
        $log[$type]   = array('sent_at' => current_time('mysql'));
        apd_sites_set_email_log($site_id, (string) wp_json_encode($log));

        return true;
    }
}

if (!function_exists('apd_sites_send_welcome')) {
    /**
     * Send the welcome email for a freshly published site, if it is due.
     */
    function apd_sites_send_welcome(int $listing_id): bool
    {
        if (!apd_sites_emails_on()) {
            return false;
        }
        $row = apd_sites_get_site_by_listing($listing_id);
        if (!$row) {
            return false;
        }
        return apd_sites_send_trial_email($row, 'welcome');
    }
}

if (!function_exists('apd_sites_run_due_emails')) {
    /**
     * Find the emails due right now and (unless it is a dry run) send them.
     * At most $max are handled per run.
     *
     * @return array list of array('site_id' => int, 'type' => string, 'sent' => bool)
     *               This list never carries an email address.
     */
    function apd_sites_run_due_emails(int $max = 50, bool $dry_run = false): array
    {
        apd_sites_ensure_email_code();

        $billing   = apd_sites_billing_on();
        $emails_on = apd_sites_emails_on();
        $now       = apd_sites_now();

        $sites = function_exists('apd_sites_all_sites') ? apd_sites_all_sites(1000) : array();

        $by_id = array();
        foreach ($sites as $site) {
            if (is_array($site) && isset($site['id'])) {
                $by_id[(int) $site['id']] = $site;
            }
        }

        $plan = apd_sites_email_plan($sites, $now, $billing, $emails_on, $max);

        $out = array();
        foreach ($plan as $item) {
            $site_id = (int) $item['site_id'];
            $type    = (string) $item['type'];
            $sent    = false;
            if (!$dry_run && isset($by_id[$site_id])) {
                $sent = apd_sites_send_trial_email($by_id[$site_id], $type);
            }
            $out[] = array('site_id' => $site_id, 'type' => $type, 'sent' => $sent);
        }

        return $out;
    }
}

if (!function_exists('apd_sites_phpmailer_alt')) {
    /**
     * Give the HTML email a plain-text alternative body.
     *
     * @param mixed $phpmailer The PHPMailer instance passed by WordPress.
     */
    function apd_sites_phpmailer_alt($phpmailer): void
    {
        if (!empty($GLOBALS['apd_sites_email_alt']) && is_object($phpmailer) && property_exists($phpmailer, 'AltBody')) {
            $phpmailer->AltBody = (string) $GLOBALS['apd_sites_email_alt'];
        }
    }
}

if (!function_exists('apd_sites_cron_run')) {
    /**
     * The daily job behind the apd_sites_daily cron event.
     */
    function apd_sites_cron_run(): void
    {
        apd_sites_run_due_emails(50, false);
    }
}

if (!function_exists('apd_sites_cron_schedule')) {
    /**
     * Make sure the daily event is scheduled. Cheap to call on every request;
     * the event itself does nothing while the email switch is off.
     */
    function apd_sites_cron_schedule(): void
    {
        if (!function_exists('wp_next_scheduled') || !function_exists('wp_schedule_event')) {
            return;
        }
        if (!wp_next_scheduled('apd_sites_daily')) {
            wp_schedule_event(time() + 3600, 'daily', 'apd_sites_daily');
        }
    }
}

if (function_exists('add_action')) {
    add_action('init', 'apd_sites_cron_schedule');
    add_action('apd_sites_daily', 'apd_sites_cron_run');
    add_action('phpmailer_init', 'apd_sites_phpmailer_alt');
}
