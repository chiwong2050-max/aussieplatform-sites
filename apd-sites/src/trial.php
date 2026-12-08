<?php
/**
 * Trial and publishing rules for tradie mini-websites. Pure PHP, no WordPress
 * dependency, so the decisions can be unit tested.
 *
 * With APD_SITES_BILLING off, publishing a site simply starts a free trial and
 * sends it to the review queue. When the trial runs out and billing is still
 * off, the site stays live and the owner only sees a friendly banner. When
 * billing is on, an unpaid site becomes a free basic page with the host brand.
 */

if (!function_exists('apd_sites_brand')) {
    require_once __DIR__ . '/brand.php';
}

if (!defined('DAY_IN_SECONDS')) {
    define('DAY_IN_SECONDS', 86400);
}

if (!function_exists('apd_site_trial_days')) {
    /**
     * Length of the free trial in days.
     */
    function apd_site_trial_days(): int
    {
        return 14;
    }
}

if (!function_exists('apd_site_plan_text')) {
    /**
     * The plan shown on the publish step.
     */
    function apd_site_plan_text(): string
    {
        if (function_exists('apd_sites_pricing_offer')) {
            $offer = apd_sites_pricing_offer();
            return (string) ($offer['plan_text'] ?? '');
        }
        return '14-day free trial, then A$49 a year or A$9 a month (GST included)';
    }
}

if (!function_exists('apd_site_trial_end')) {
    /**
     * Unix timestamp the trial ends, or 0 when there is no trial.
     */
    function apd_site_trial_end(string $trial_start): int
    {
        $trial_start = trim($trial_start);
        if ('' === $trial_start || '0000-00-00 00:00:00' === $trial_start) {
            return 0;
        }
        $ts = strtotime($trial_start);
        if (false === $ts) {
            return 0;
        }
        return $ts + apd_site_trial_days() * DAY_IN_SECONDS;
    }
}

if (!function_exists('apd_site_trial_days_left')) {
    /**
     * Whole days left in the trial (0 once it has ended).
     */
    function apd_site_trial_days_left(string $trial_start, int $now): int
    {
        $end = apd_site_trial_end($trial_start);
        if ($end <= 0 || $now >= $end) {
            return 0;
        }
        return (int) ceil(($end - $now) / DAY_IN_SECONDS);
    }
}

if (!function_exists('apd_site_trial_state')) {
    /**
     * The display state for a site row.
     *
     * @param string $status      Stored status: draft|pending|live|rejected.
     * @param string $trial_start Trial start datetime (mysql format).
     * @param int    $now         Current unix timestamp.
     * @param bool   $billing     Whether billing is switched on.
     * @return string draft|review|trial|live|expired|rejected
     */
    function apd_site_trial_state(string $status, string $trial_start, int $now, bool $billing, string $plan = ''): string
    {
        $status = strtolower(trim($status));
        if ('draft' === $status) {
            return 'draft';
        }
        if ('pending' === $status) {
            return 'review';
        }
        if ('rejected' === $status) {
            return 'rejected';
        }
        if ('live' !== $status) {
            return '' !== $status ? $status : 'draft';
        }
        $end = apd_site_trial_end($trial_start);
        if ($end <= 0) {
            return $billing ? 'live' : 'trial';
        }
        if ($now <= $end) {
            return 'trial';
        }
        if ($billing && function_exists('apd_site_plan_is_paid') && apd_site_plan_is_paid($plan)) {
            return 'live';
        }
        return 'expired';
    }
}

if (!function_exists('apd_site_plan_state')) {
    /**
     * The plan state for a site row. This is the newer, richer state used by
     * the free basic page, the admin screen and the trial emails.
     *
     * @param array    $site    A site row (status, trial_start, paid).
     * @param int      $now     Current unix timestamp.
     * @param bool|null $billing Override the billing switch (for tests). Null
     *                          reads APD_SITES_BILLING.
     * @return string draft|in_review|trial|free_basic|paid|rejected|trial_ended_live
     */
    function apd_site_plan_state(array $site, int $now, $billing = null): string
    {
        if (null === $billing) {
            $billing = function_exists('apd_sites_billing_on')
                ? apd_sites_billing_on()
                : (defined('APD_SITES_BILLING') && APD_SITES_BILLING);
        }
        $billing = (bool) $billing;

        $status = strtolower(trim((string) ($site['status'] ?? 'draft')));
        $paid   = (int) ($site['paid'] ?? 0) > 0;
        // Production records paid plans in the existing `plan` column
        // (yearly / monthly / paid, set by the admin plan buttons).
        if (!$paid && '' !== trim((string) ($site['plan'] ?? ''))) {
            $pv = strtolower(trim((string) $site['plan']));
            $paid = function_exists('apd_site_plan_is_paid')
                ? apd_site_plan_is_paid($pv)
                : in_array($pv, array('paid', 'yearly', 'monthly'), true);
        }

        if ('draft' === $status) {
            return 'draft';
        }
        if ('pending' === $status) {
            return 'in_review';
        }
        if ('rejected' === $status) {
            return 'rejected';
        }
        if ('live' !== $status) {
            return '' !== $status ? $status : 'draft';
        }

        // Live and approved: a paid flag keeps the full site for good.
        if ($paid) {
            return 'paid';
        }
        $end = apd_site_trial_end((string) ($site['trial_start'] ?? ''));
        if ($end <= 0 || $now <= $end) {
            // Still in the trial, or a live site that never recorded a trial.
            // Either way the full site is kept: nothing is dropped by accident.
            return 'trial';
        }
        // Trial over: drop to the free basic page only when billing is switched
        // on. With billing off the current behaviour is kept: the site stays
        // fully live behind the renewal banner.
        return $billing ? 'free_basic' : 'trial_ended_live';
    }
}

if (!function_exists('apd_site_publish_fields')) {
    /**
     * The columns set when an owner presses Publish. Publishing starts the free
     * trial and moves the site into the existing review queue.
     *
     * @return array status + trial_start for apd_sites_save_site().
     */
    function apd_site_publish_fields(string $now): array
    {
        return array(
            'status'      => 'pending',
            'trial_start' => $now,
        );
    }
}

if (!function_exists('apd_site_billing_required')) {
    /**
     * Whether the site needs a paid plan before it can go live.
     *
     * The real hook is the WordPress filter apd_sites_billing_required, added by
     * wp/routes.php. This pure helper keeps the default decision testable: with
     * billing off nothing is ever required.
     */
    function apd_site_billing_required(bool $filter_value, bool $billing_on): bool
    {
        if (!$billing_on) {
            return false;
        }
        return (bool) $filter_value;
    }
}
