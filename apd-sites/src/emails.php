<?php
/**
 * Trial emails: which email is due for a site, and the wording of each one.
 * Pure PHP (apart from the small escaping fallback), so the decisions and the
 * content can be unit tested without WordPress.
 *
 * Four emails:
 *   1. welcome      - when the owner presses Publish.
 *   2. reminder_3d  - about 3 days before the trial ends.
 *   3. last_day     - on the last day of the trial.
 *   4. offer_30d    - about 30 days after the site dropped to the free page.
 *
 * Nothing here sends anything: the WordPress layer (wp/emails.php) calls
 * wp_mail() and stores the per-site log. Every email is sent at most once,
 * even if the daily job runs twice.
 */

if (!function_exists('apd_site_email_types')) {
    /**
     * @return array type => human label
     */
    function apd_site_email_types(): array
    {
        return array(
            'welcome'     => 'Welcome',
            'reminder_3d' => 'Trial ends in 3 days',
            'last_day'    => 'Last trial day',
            'offer_30d'   => 'Offer still here',
        );
    }
}

if (!function_exists('apd_site_email_log')) {
    /**
     * The per-site email log: type => array('sent_at' => datetime).
     *
     * @return array
     */
    function apd_site_email_log(array $site): array
    {
        $raw = isset($site['emails']) ? (string) $site['emails'] : '';
        if ('' === trim($raw)) {
            return array();
        }
        $log = json_decode($raw, true);
        return is_array($log) ? $log : array();
    }
}

if (!function_exists('apd_site_email_sent')) {
    /**
     * Has this email type already been sent for this site?
     */
    function apd_site_email_sent(array $site, string $type): bool
    {
        $log = apd_site_email_log($site);
        return !empty($log[$type]['sent_at']);
    }
}

if (!function_exists('apd_site_email_optout')) {
    function apd_site_email_optout(array $site): bool
    {
        return (int) ($site['optout'] ?? 0) > 0;
    }
}

if (!function_exists('apd_site_email_is_test')) {
    function apd_site_email_is_test(array $site): bool
    {
        return (int) ($site['is_test'] ?? 0) > 0;
    }
}

if (!function_exists('apd_site_email_has_owner')) {
    /**
     * A site can only be emailed when an owner actually built it: the row must
     * carry the builder's user id. (The email address itself is checked by the
     * sender, which needs the directory listing.)
     */
    function apd_site_email_has_owner(array $site): bool
    {
        return (int) ($site['user_id'] ?? 0) > 0;
    }
}

if (!function_exists('apd_site_email_due')) {
    /**
     * The single trial email that is due for this site right now, or '' when
     * none is. Only one email per site per run, so the job never floods an
     * owner. The switch itself is applied by the caller (apd_site_email_should_send).
     *
     * @param array $site    Site row.
     * @param int   $now     Current unix timestamp.
     * @param bool  $billing Whether billing (and so the free-basic drop) is on.
     * @return string welcome|reminder_3d|last_day|offer_30d|''
     */
    function apd_site_email_due(array $site, int $now, bool $billing): string
    {
        // Never email a test site, an opted-out site, or one without an owner.
        if (apd_site_email_optout($site) || apd_site_email_is_test($site) || !apd_site_email_has_owner($site)) {
            return '';
        }

        // Production records paid plans in the existing `plan` column: never
        // send trial reminders to a site that is already paid.
        if ((int) ($site['paid'] ?? 0) > 0) {
            return '';
        }
        $pv = strtolower(trim((string) ($site['plan'] ?? '')));
        if ('' !== $pv && (function_exists('apd_site_plan_is_paid') ? apd_site_plan_is_paid($pv) : in_array($pv, array('paid', 'yearly', 'monthly'), true))) {
            return '';
        }

        $status = strtolower(trim((string) ($site['status'] ?? '')));
        $slug   = trim((string) ($site['slug'] ?? '')) ;
        if (('pending' !== $status && 'live' !== $status) || '' === $slug) {
            return '';
        }

        // 1. Welcome, as soon as the site is published by its owner.
        if (!apd_site_email_sent($site, 'welcome')) {
            return 'welcome';
        }

        $trial_start = (string) ($site['trial_start'] ?? '');
        $end         = apd_site_trial_end($trial_start);

        if ($end > 0 && $now < $end) {
            $days = apd_site_trial_days_left($trial_start, $now);
            if ($days <= 1 && !apd_site_email_sent($site, 'last_day')) {
                return 'last_day';
            }
            if ($days >= 2 && $days <= 3 && !apd_site_email_sent($site, 'reminder_3d')) {
                return 'reminder_3d';
            }
            return '';
        }

        // 4. Once, about 30 days after the trial ended and the site dropped to
        // the free basic page. Only applies when billing (and the drop) is on.
        if ($billing
            && 'live' === $status
            && $end > 0
            && $now >= $end + 30 * DAY_IN_SECONDS
            && !apd_site_email_sent($site, 'offer_30d')) {
            return 'offer_30d';
        }

        return '';
    }
}

if (!function_exists('apd_site_email_should_send')) {
    /**
     * Apply the APD_SITES_EMAILS switch. With the switch off nothing is sent,
     * whatever the site's state.
     */
    function apd_site_email_should_send(bool $emails_on, array $site, int $now, bool $billing): string
    {
        if (!$emails_on) {
            return '';
        }
        return apd_site_email_due($site, $now, $billing);
    }
}

if (!function_exists('apd_sites_email_plan')) {
    /**
     * The list of emails a run would send: one per site, at most $max items.
     * Each item holds only the site id and the email type, never an address, so
     * a dry run can never leak one.
     *
     * @param array $sites    Site rows.
     * @param int   $now      Current unix timestamp.
     * @param bool  $billing  Whether billing is on.
     * @param bool  $emails_on Whether sending is switched on.
     * @param int   $max      Cap per run.
     * @return array list of array('site_id' => int, 'type' => string)
     */
    function apd_sites_email_plan(array $sites, int $now, bool $billing, bool $emails_on, int $max = 50): array
    {
        $out = array();
        $max = max(1, $max);
        foreach ($sites as $site) {
            if (!is_array($site)) {
                continue;
            }
            if (count($out) >= $max) {
                break;
            }
            $type = apd_site_email_should_send($emails_on, $site, $now, $billing);
            if ('' === $type) {
                continue;
            }
            $out[] = array('site_id' => (int) ($site['id'] ?? 0), 'type' => $type);
        }
        return $out;
    }
}

if (!function_exists('apd_site_email_content')) {
    /**
     * Build one email: subject + plain text + simple HTML. Plain, friendly
     * Australian wording, family safe, signed with the brand name.
     *
     * @param string $type  Email type key.
     * @param array  $site  Site row.
     * @param array  $data  Decoded site data (business_name, ...).
     * @param array  $links site_url, upgrade_url, optout_url.
     * @return array subject, text, html
     */
    function apd_site_email_content(string $type, array $site, array $data, array $links): array
    {
        $e = static function ($value): string {
            return function_exists('apd_site_escape')
                ? apd_site_escape($value)
                : htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };

        $business    = trim((string) ($data['business_name'] ?? ($data['name'] ?? '')));
        $business    = '' !== $business ? $business : 'your business';
        $brand       = apd_sites_brand();
        $domain      = apd_sites_domain();
        $days        = apd_site_trial_days();
        $site_url    = (string) ($links['site_url'] ?? '');
        $upgrade_url = (string) ($links['upgrade_url'] ?? '');
        $optout_url  = (string) ($links['optout_url'] ?? '');

        $end      = apd_site_trial_end((string) ($site['trial_start'] ?? ''));
        $end_date = $end > 0 ? gmdate('j F Y', $end) : '';
        $price    = apd_sites_currency() . apd_sites_price_month() . ' a month or '
            . apd_sites_currency() . apd_sites_price_year() . ' a year';

        $text_paras = array();
        $html_paras = array();

        switch ($type) {
            case 'reminder_3d':
                $subject = '3 days left on your free trial - ' . $business;
                $text_paras[] = "G'day,";
                $text_paras[] = 'Just a heads up: your free trial for ' . $business . ' ends on '
                    . ($end_date !== '' ? $end_date : 'soon') . '. That is about 3 days away.';
                if ('' !== $site_url) {
                    $text_paras[] = "Your website is here:\n" . $site_url;
                }
                $text_paras[] = 'Love it? A paid plan keeps everything going - your own domain, no '
                    . $domain . ' branding, a quote form, more pages and photos, and a spot up the front of search.';
                if ('' !== $upgrade_url) {
                    $text_paras[] = "Upgrade here:\n" . $upgrade_url;
                }
                $text_paras[] = "Cheers,\nThe " . $brand . ' team';
                break;

            case 'last_day':
                $subject = 'Your free trial ends today - ' . $business;
                $text_paras[] = "G'day,";
                $text_paras[] = 'Today is the last day of your free trial for ' . $business . '.';
                if ('' !== $site_url) {
                    $text_paras[] = "Your website is here:\n" . $site_url;
                }
                $text_paras[] = 'Want to keep the full site - your own domain, no ' . $domain
                    . ' branding, the quote form, more pages and photos, and a featured spot in search? You can upgrade today.';
                if ('' !== $upgrade_url) {
                    $text_paras[] = "Upgrade here:\n" . $upgrade_url;
                }
                $text_paras[] = 'If you do nothing, your site stays online as a free basic page, so nothing is lost.';
                $text_paras[] = "Cheers,\nThe " . $brand . ' team';
                break;

            case 'offer_30d':
                $subject = 'Your ' . $domain . ' offer is still here - ' . $business;
                $text_paras[] = "G'day,";
                $text_paras[] = 'A little while back your free trial for ' . $business . ' finished. Your site is still online as a free basic page - nothing was deleted.';
                $text_paras[] = 'Ready for the full website? A paid plan (' . $price . ') gives you your own domain, no '
                    . $domain . ' branding, a quote form, more pages and photos, and a featured spot in search.';
                if ('' !== $upgrade_url) {
                    $text_paras[] = "Upgrade here:\n" . $upgrade_url;
                }
                $text_paras[] = "Cheers,\nThe " . $brand . ' team';
                break;

            case 'welcome':
            default:
                $subject = 'Your new website for ' . $business;
                $text_paras[] = "G'day,";
                $text_paras[] = 'Thanks for building a website for ' . $business . ' with ' . $brand . '.';
                if ('' !== $site_url) {
                    $text_paras[] = "Your website address is:\n" . $site_url;
                }
                $text_paras[] = 'Your free trial starts now and runs for ' . $days . ' days. We are giving the site a quick check and it should be live shortly. You can view it any time at the address above.';
                $text_paras[] = 'It is free for the whole trial - no card, nothing to cancel. We will send you a friendly reminder before it ends.';
                $text_paras[] = "Cheers,\nThe " . $brand . ' team';
                break;
        }

        // Every email carries the same short footer: why they got it and a
        // one-click way to stop the reminders.
        $text_paras[] = 'You are getting this because you built a website at ' . $domain . '.';
        if ('' !== $optout_url) {
            $text_paras[] = 'To stop these reminders, use this link: ' . $optout_url;
        }

        foreach ($text_paras as $para) {
            $html   = $e($para);
            $html   = nl2br($html, false);
            // Turn the bare URLs into links for the HTML part only.
            foreach (array($site_url, $upgrade_url, $optout_url) as $url) {
                if ('' !== $url) {
                    $html = str_replace($e($url), '<a href="' . $e($url) . '">' . $e($url) . '</a>', $html);
                }
            }
            $html_paras[] = '<p>' . $html . '</p>';
        }

        $html = '<!DOCTYPE html><html lang="en-AU"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . $e($subject) . '</title></head><body>'
            . implode("\n", $html_paras)
            . '</body></html>';

        return array(
            'subject' => $subject,
            'text'    => implode("\n\n", $text_paras),
            'html'    => $html,
        );
    }
}
