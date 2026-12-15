<?php
/**
 * Tradie quote tool — REST routes (namespace tqt/v1).
 *
 * Mirrors the reference app's API (see docs/ROUTES.md) with the same access
 * rules: public routes are open (plus honeypot and a gentle rate limit),
 * tradie routes need a signed-in WordPress user, and every admin route needs
 * manage_options. Registered only when the module is switched on.
 *
 * Nothing here touches payments or a separate sign-in: a tradie is just a
 * WordPress user.
 */

if (!function_exists('apd_tqt_rest_map')) {
    /**
     * The route table: route, methods, handler, permission callback, args.
     * Kept as data so the access rules can be reviewed and tested in one place.
     *
     * @return array<int,array{route:string,methods:string,callback:string,permission:string,args:array}>
     */
    function apd_tqt_rest_map(): array
    {
        $code = '(?P<code>[a-z0-9]+)';
        $slug = '(?P<slug>[a-z0-9-]+)';
        $id   = '(?P<id>\d+)';

        return array(
            // Tradie profile.
            array('route' => '/me', 'methods' => 'GET', 'callback' => 'apd_tqt_rest_me_get', 'permission' => 'apd_tqt_perm_logged_in', 'args' => array()),
            array('route' => '/me', 'methods' => 'POST, PUT', 'callback' => 'apd_tqt_rest_me_save', 'permission' => 'apd_tqt_perm_logged_in', 'args' => array()),

            // Rate items (the tradie's own price list).
            array('route' => '/rate-items', 'methods' => 'GET', 'callback' => 'apd_tqt_rest_rate_items_list', 'permission' => 'apd_tqt_perm_logged_in', 'args' => array()),
            array('route' => '/rate-items', 'methods' => 'POST', 'callback' => 'apd_tqt_rest_rate_item_create', 'permission' => 'apd_tqt_perm_logged_in', 'args' => array()),
            array('route' => '/rate-items/' . $id, 'methods' => 'PATCH', 'callback' => 'apd_tqt_rest_rate_item_update', 'permission' => 'apd_tqt_perm_rate_owner', 'args' => array()),
            array('route' => '/rate-items/' . $id, 'methods' => 'DELETE', 'callback' => 'apd_tqt_rest_rate_item_delete', 'permission' => 'apd_tqt_perm_rate_owner', 'args' => array()),

            // Quotes (the tradie's own list).
            array('route' => '/quotes', 'methods' => 'GET', 'callback' => 'apd_tqt_rest_quotes_list', 'permission' => 'apd_tqt_perm_logged_in', 'args' => array(
                'status' => array('sanitize_callback' => 'sanitize_key'),
                'search' => array('sanitize_callback' => 'sanitize_text_field'),
                'page'   => array('sanitize_callback' => 'absint'),
            )),
            array('route' => '/quotes', 'methods' => 'POST', 'callback' => 'apd_tqt_rest_quote_create', 'permission' => 'apd_tqt_perm_logged_in', 'args' => array()),
            array('route' => '/quotes/' . $id, 'methods' => 'GET', 'callback' => 'apd_tqt_rest_quote_get', 'permission' => 'apd_tqt_perm_quote_owner', 'args' => array()),
            array('route' => '/quotes/' . $id, 'methods' => 'PATCH', 'callback' => 'apd_tqt_rest_quote_update', 'permission' => 'apd_tqt_perm_quote_owner', 'args' => array()),
            array('route' => '/quotes/' . $id, 'methods' => 'DELETE', 'callback' => 'apd_tqt_rest_quote_delete', 'permission' => 'apd_tqt_perm_quote_owner', 'args' => array()),

            // Public: the shared quote page never needs a sign-in.
            array('route' => '/public/quote/' . $code, 'methods' => 'GET', 'callback' => 'apd_tqt_rest_public_quote_get', 'permission' => 'apd_tqt_perm_public', 'args' => array()),
            array('route' => '/public/quote/' . $code . '/respond', 'methods' => 'POST', 'callback' => 'apd_tqt_rest_public_quote_respond', 'permission' => 'apd_tqt_perm_public', 'args' => array()),
            array('route' => '/public/tradie/' . $slug, 'methods' => 'GET', 'callback' => 'apd_tqt_rest_public_tradie_get', 'permission' => 'apd_tqt_perm_public', 'args' => array()),
            array('route' => '/public/job-request/' . $slug, 'methods' => 'POST', 'callback' => 'apd_tqt_rest_public_job_request_create', 'permission' => 'apd_tqt_perm_public', 'args' => array()),
            array('route' => '/public/embed-rates', 'methods' => 'GET', 'callback' => 'apd_tqt_rest_public_embed_rates', 'permission' => 'apd_tqt_perm_public', 'args' => array()),
            array('route' => '/public/estimate', 'methods' => 'POST', 'callback' => 'apd_tqt_rest_public_estimate', 'permission' => 'apd_tqt_perm_public', 'args' => array()),

            // Job requests and stats (signed-in tradie).
            array('route' => '/job-requests', 'methods' => 'GET', 'callback' => 'apd_tqt_rest_job_requests_list', 'permission' => 'apd_tqt_perm_logged_in', 'args' => array()),
            array('route' => '/job-requests/' . $id, 'methods' => 'PATCH', 'callback' => 'apd_tqt_rest_job_request_update', 'permission' => 'apd_tqt_perm_logged_in', 'args' => array()),
            array('route' => '/job-requests/export', 'methods' => 'GET', 'callback' => 'apd_tqt_rest_job_requests_export', 'permission' => 'apd_tqt_perm_logged_in', 'args' => array()),
            array('route' => '/stats', 'methods' => 'GET', 'callback' => 'apd_tqt_rest_stats', 'permission' => 'apd_tqt_perm_logged_in', 'args' => array()),
            array('route' => '/feedback', 'methods' => 'POST', 'callback' => 'apd_tqt_rest_feedback_create', 'permission' => 'apd_tqt_perm_public', 'args' => array()),

            // Admin only.
            array('route' => '/admin/feedback', 'methods' => 'GET', 'callback' => 'apd_tqt_rest_admin_feedback_list', 'permission' => 'apd_tqt_perm_admin', 'args' => array()),
            array('route' => '/admin/feedback/' . $id, 'methods' => 'PATCH', 'callback' => 'apd_tqt_rest_admin_feedback_update', 'permission' => 'apd_tqt_perm_admin', 'args' => array()),
            array('route' => '/admin/quotes', 'methods' => 'GET', 'callback' => 'apd_tqt_rest_admin_quotes_list', 'permission' => 'apd_tqt_perm_admin', 'args' => array()),
            array('route' => '/admin/audit', 'methods' => 'GET', 'callback' => 'apd_tqt_rest_admin_audit_list', 'permission' => 'apd_tqt_perm_admin', 'args' => array()),
        );
    }
}

if (!function_exists('apd_tqt_register_routes')) {
    /**
     * Register every route from the table above.
     */
    function apd_tqt_register_routes(): void
    {
        if (!function_exists('register_rest_route')) {
            return;
        }
        foreach (apd_tqt_rest_map() as $r) {
            register_rest_route(apd_tqt_rest_namespace(), $r['route'], array(
                'methods'             => $r['methods'],
                'callback'            => $r['callback'],
                'permission_callback' => $r['permission'],
                'args'                => $r['args'],
            ));
        }
    }
}

if (!function_exists('apd_tqt_db')) {
    function apd_tqt_db()
    {
        return $GLOBALS['wpdb'] ?? null;
    }
}

if (!function_exists('apd_tqt_rest_ok')) {
    /**
     * A small JSON-shaped response (uses the WP REST response when present).
     */
    function apd_tqt_rest_ok(array $data, int $status = 200)
    {
        if (function_exists('rest_ensure_response')) {
            $res = rest_ensure_response($data);
            if (method_exists($res, 'set_status')) {
                $res->set_status($status);
            }
            return $res;
        }
        return $data;
    }
}

if (!function_exists('apd_tqt_tradie_by_user')) {
    /**
     * The tradie row that belongs to a WordPress user, or null.
     */
    function apd_tqt_tradie_by_user(int $user_id): ?array
    {
        $db = apd_tqt_db();
        if (!$db || $user_id <= 0) {
            return null;
        }
        $t = apd_tqt_table_names();
        $row = $db->get_row($db->prepare("SELECT * FROM {$t['tradies']} WHERE wp_user_id = %d LIMIT 1", $user_id), ARRAY_A);
        return $row ?: null;
    }
}

if (!function_exists('apd_tqt_tradie_by_id')) {
    function apd_tqt_tradie_by_id(int $id): ?array
    {
        $db = apd_tqt_db();
        if (!$db || $id <= 0) {
            return null;
        }
        $t = apd_tqt_table_names();
        $row = $db->get_row($db->prepare("SELECT * FROM {$t['tradies']} WHERE id = %d LIMIT 1", $id), ARRAY_A);
        return $row ?: null;
    }
}

if (!function_exists('apd_tqt_perm_rate_owner')) {
    /**
     * A rate item can only be touched by the tradie who owns it (or an admin).
     */
    function apd_tqt_perm_rate_owner($request): bool
    {
        if (!apd_tqt_perm_logged_in()) {
            return false;
        }
        if (apd_tqt_perm_admin()) {
            return true;
        }
        $db = apd_tqt_db();
        if (!$db || !$request || !method_exists($request, 'get_param')) {
            return false;
        }
        $t = apd_tqt_table_names();
        $tradie = apd_tqt_tradie_by_user((int) get_current_user_id());
        if (!$tradie) {
            return false;
        }
        $owner = (int) $db->get_var($db->prepare("SELECT tradie_id FROM {$t['rate_items']} WHERE id = %d", (int) $request->get_param('id')));
        return $owner === (int) $tradie['id'];
    }
}

if (!function_exists('apd_tqt_perm_quote_owner')) {
    /**
     * A quote can only be read or changed by its owner (or an admin).
     */
    function apd_tqt_perm_quote_owner($request): bool
    {
        if (!apd_tqt_perm_logged_in()) {
            return false;
        }
        if (apd_tqt_perm_admin()) {
            return true;
        }
        $db = apd_tqt_db();
        if (!$db || !$request || !method_exists($request, 'get_param')) {
            return false;
        }
        $t = apd_tqt_table_names();
        $tradie = apd_tqt_tradie_by_user((int) get_current_user_id());
        if (!$tradie) {
            return false;
        }
        $owner = (int) $db->get_var($db->prepare("SELECT tradie_id FROM {$t['quotes']} WHERE id = %d", (int) $request->get_param('id')));
        return $owner === (int) $tradie['id'];
    }
}

if (!function_exists('apd_tqt_client_ip')) {
    /**
     * A best-effort client address for rate limiting only. Never stored raw
     * and never shown.
     */
    function apd_tqt_client_ip(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if ('' !== $ip) {
            return $ip;
        }
        return 'unknown';
    }
}

if (!function_exists('apd_tqt_public_rate_ok')) {
    /**
     * Gentle per-IP daily cap for the public forms. Uses the site setting,
     * unless a higher cap is passed in (the no-storage calculator).
     */
    function apd_tqt_public_rate_ok(string $bucket, ?int $limit = null): bool
    {
        if (!function_exists('get_transient')) {
            return true;
        }
        if (null === $limit) {
            $settings = apd_tqt_settings();
            $limit = (int) $settings['tqt_rate_limit_per_day'];
        }
        $limit = max(1, $limit);
        $key = 'apd_tqt_rl_' . md5($bucket . '|' . apd_tqt_client_ip() . '|' . gmdate('Ymd'));
        $count = (int) get_transient($key);
        if ($count >= $limit) {
            return false;
        }
        set_transient($key, $count + 1, defined('DAY_IN_SECONDS') ? DAY_IN_SECONDS : 86400);
        return true;
    }
}

if (!function_exists('apd_tqt_quote_response')) {
    /**
     * What a customer's accept/decline should do to a quote. A response is
     * final: the first answer is kept. Sending the same choice again is fine;
     * a different choice is refused.
     *
     * @return array{ok:bool,status:string,error:string,changed:bool}
     */
    function apd_tqt_quote_response(string $current, string $choice): array
    {
        $target = 'accept' === $choice ? 'accepted' : 'declined';
        if (in_array($current, array('accepted', 'declined'), true)) {
            if ($current === $target) {
                return array('ok' => true, 'status' => $current, 'error' => '', 'changed' => false);
            }
            return array('ok' => false, 'status' => $current, 'error' => 'already_responded', 'changed' => false);
        }
        return array('ok' => true, 'status' => $target, 'error' => '', 'changed' => true);
    }
}

if (!function_exists('apd_tqt_maybe_filter_text')) {
    /**
     * Optionally mask rude words, and say whether anything was found.
     *
     * @return array{text:string,flagged:bool}
     */
    function apd_tqt_maybe_filter_text(string $text): array
    {
        $settings = apd_tqt_settings();
        $flagged = apd_tqt_contains_profanity($text);
        if ($flagged && (int) $settings['tqt_profanity_filter'] === 1) {
            return array('text' => apd_tqt_mask_profanity($text), 'flagged' => true);
        }
        return array('text' => $text, 'flagged' => $flagged);
    }
}

/* ---------------------------------------------------------------------------
 * Handlers
 * ------------------------------------------------------------------------- */

if (!function_exists('apd_tqt_rest_me_get')) {
    function apd_tqt_rest_me_get($request)
    {
        $row = apd_tqt_tradie_by_user((int) get_current_user_id());
        return apd_tqt_rest_ok(array('tradie' => $row));
    }
}

if (!function_exists('apd_tqt_rest_me_save')) {
    function apd_tqt_rest_me_save($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('error' => 'no_database'), 500);
        }
        $user_id = (int) get_current_user_id();
        $in = (array) $request->get_json_params();
        $settings = apd_tqt_settings();
        $t = apd_tqt_table_names();
        $now = current_time('mysql');

        $row = array(
            'wp_user_id'               => $user_id,
            'business_name'            => apd_tqt_clean_str($in['business_name'] ?? '', 191) ?? '',
            'trade'                    => apd_tqt_clean_str($in['trade'] ?? '', 40) ?? 'handyman',
            'service_area_text'        => apd_tqt_clean_str($in['service_area_text'] ?? '', 1000),
            'suburb'                   => apd_tqt_clean_str($in['suburb'] ?? '', 80),
            'state_region'             => apd_tqt_clean_str($in['state_region'] ?? '', 80),
            'country'                  => apd_tqt_clean_str($in['country'] ?? $settings['tqt_default_country'], 60) ?? 'Australia',
            'postcode'                 => apd_tqt_clean_str($in['postcode'] ?? '', 10),
            'phone'                    => apd_tqt_clean_str($in['phone'] ?? '', 30),
            'email'                    => apd_tqt_clean_str($in['email'] ?? '', 200),
            'show_phone'               => empty($in['show_phone']) ? 0 : 1,
            'show_email'               => empty($in['show_email']) ? 0 : 1,
            'abn_text'                 => apd_tqt_clean_str($in['abn_text'] ?? '', 40),
            'hourly_rate'              => max(0, apd_tqt_clean_num($in['hourly_rate'] ?? $settings['tqt_default_hourly_rate'], 80)),
            'call_out_fee'             => max(0, apd_tqt_clean_num($in['call_out_fee'] ?? $settings['tqt_default_call_out_fee'], 0)),
            'minimum_charge'           => max(0, apd_tqt_clean_num($in['minimum_charge'] ?? 0, 0)),
            'materials_markup_percent' => max(0, apd_tqt_clean_num($in['materials_markup_percent'] ?? $settings['tqt_default_markup_percent'], 15)),
            'gst_registered'           => empty($in['gst_registered']) ? 0 : 1,
            'gst_percent'              => max(0, apd_tqt_clean_num($in['gst_percent'] ?? $settings['tqt_default_gst_percent'], 10)),
            'terms_note'               => apd_tqt_clean_str($in['terms_note'] ?? $settings['tqt_default_terms_note'], 1000),
            'updated_at'               => $now,
        );

        $existing = apd_tqt_tradie_by_user($user_id);

        // A public slug so job requests and the tradie page can be reached.
        // Set it from the business name on first save; a tradie may change it.
        $requested = apd_tqt_clean_str($in['page_slug'] ?? '', 191);
        if (null !== $requested && '' !== $requested) {
            $wanted = substr(apd_tqt_slugify($requested), 0, 60);
            if ('' !== $wanted) {
                $row['page_slug'] = apd_tqt_unique_page_slug($wanted, $existing ? (int) $existing['id'] : 0);
            }
        } elseif (!$existing || '' === (string) ($existing['page_slug'] ?? '')) {
            $row['page_slug'] = apd_tqt_unique_page_slug((string) $row['business_name'], $existing ? (int) $existing['id'] : 0);
        }

        if ($existing) {
            $db->update($t['tradies'], $row, array('id' => (int) $existing['id']));
            $id = (int) $existing['id'];
        } else {
            $row['created_at'] = $now;
            $db->insert($t['tradies'], $row);
            $id = (int) $db->insert_id;
        }
        apd_tqt_audit('save_profile', 'tradie', (string) $id);
        return apd_tqt_rest_ok(array('tradie' => apd_tqt_tradie_by_id($id)));
    }
}

if (!function_exists('apd_tqt_rest_rate_items_list')) {
    function apd_tqt_rest_rate_items_list($request)
    {
        $db = apd_tqt_db();
        $tradie = apd_tqt_tradie_by_user((int) get_current_user_id());
        if (!$db || !$tradie) {
            return apd_tqt_rest_ok(array('items' => array()));
        }
        $t = apd_tqt_table_names();
        $rows = $db->get_results($db->prepare("SELECT * FROM {$t['rate_items']} WHERE tradie_id = %d ORDER BY name ASC", (int) $tradie['id']), ARRAY_A);
        return apd_tqt_rest_ok(array('items' => $rows ?: array()));
    }
}

if (!function_exists('apd_tqt_rest_rate_item_create')) {
    function apd_tqt_rest_rate_item_create($request)
    {
        $db = apd_tqt_db();
        $tradie = apd_tqt_tradie_by_user((int) get_current_user_id());
        if (!$db || !$tradie) {
            return apd_tqt_rest_ok(array('error' => 'no_tradie'), 400);
        }
        $in = (array) $request->get_json_params();
        $t = apd_tqt_table_names();
        $name = apd_tqt_clean_str($in['name'] ?? '', 191);
        if (!$name) {
            return apd_tqt_rest_ok(array('error' => 'name_required'), 400);
        }
        $data = array(
            'tradie_id'  => (int) $tradie['id'],
            'name'       => $name,
            'unit'       => in_array((string) ($in['unit'] ?? 'hour'), apd_tqt_units(), true) ? (string) $in['unit'] : 'hour',
            'unit_price' => max(0, apd_tqt_clean_num($in['unit_price'] ?? 0, 0)),
            'trade'      => apd_tqt_clean_str($in['trade'] ?? '', 40),
            'is_active'  => empty($in['is_active']) && array_key_exists('is_active', $in) ? 0 : 1,
            'created_at' => current_time('mysql'),
        );
        $db->insert($t['rate_items'], $data);
        $id = (int) $db->insert_id;
        apd_tqt_audit('create_rate_item', 'rate_item', (string) $id);
        return apd_tqt_rest_ok(array('id' => $id), 201);
    }
}

if (!function_exists('apd_tqt_rest_rate_item_update')) {
    function apd_tqt_rest_rate_item_update($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('error' => 'no_database'), 500);
        }
        $in = (array) $request->get_json_params();
        $t = apd_tqt_table_names();
        $id = (int) $request->get_param('id');
        $data = array();
        if (isset($in['name'])) {
            $data['name'] = apd_tqt_clean_str($in['name'], 191) ?? '';
        }
        if (isset($in['unit']) && in_array((string) $in['unit'], apd_tqt_units(), true)) {
            $data['unit'] = (string) $in['unit'];
        }
        if (isset($in['unit_price'])) {
            $data['unit_price'] = max(0, apd_tqt_clean_num($in['unit_price'], 0));
        }
        if (isset($in['is_active'])) {
            $data['is_active'] = empty($in['is_active']) ? 0 : 1;
        }
        if ($data) {
            $db->update($t['rate_items'], $data, array('id' => $id));
            apd_tqt_audit('update_rate_item', 'rate_item', (string) $id);
        }
        return apd_tqt_rest_ok(array('ok' => true));
    }
}

if (!function_exists('apd_tqt_rest_rate_item_delete')) {
    function apd_tqt_rest_rate_item_delete($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('error' => 'no_database'), 500);
        }
        $t = apd_tqt_table_names();
        $id = (int) $request->get_param('id');
        $db->delete($t['rate_items'], array('id' => $id));
        apd_tqt_audit('delete_rate_item', 'rate_item', (string) $id);
        return apd_tqt_rest_ok(array('ok' => true));
    }
}

if (!function_exists('apd_tqt_rest_quotes_list')) {
    function apd_tqt_rest_quotes_list($request)
    {
        $db = apd_tqt_db();
        $tradie = apd_tqt_tradie_by_user((int) get_current_user_id());
        if (!$db || !$tradie) {
            return apd_tqt_rest_ok(array('items' => array(), 'total' => 0));
        }
        $t = apd_tqt_table_names();
        $status = sanitize_key((string) $request->get_param('status'));
        $search = sanitize_text_field((string) $request->get_param('search'));
        $page = max(1, (int) $request->get_param('page'));
        $per = 20;

        $where = 'tradie_id = %d AND archived = 0';
        $params = array((int) $tradie['id']);
        if ('' !== $status && in_array($status, apd_tqt_quote_statuses(), true)) {
            $where .= ' AND status = %s';
            $params[] = $status;
        }
        if ('' !== $search) {
            $like = '%' . $db->esc_like($search) . '%';
            $where .= ' AND (customer_name LIKE %s OR job_title LIKE %s)';
            $params[] = $like;
            $params[] = $like;
        }

        $total = (int) $db->get_var($db->prepare("SELECT COUNT(*) FROM {$t['quotes']} WHERE {$where}", $params));
        $offset = ($page - 1) * $per;
        $sql = $db->prepare(
            "SELECT * FROM {$t['quotes']} WHERE {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d",
            array_merge($params, array($per, $offset))
        );
        $rows = $db->get_results($sql, ARRAY_A);
        return apd_tqt_rest_ok(array('items' => $rows ?: array(), 'total' => $total, 'page' => $page, 'per_page' => $per));
    }
}

if (!function_exists('apd_tqt_rest_quote_create')) {
    function apd_tqt_rest_quote_create($request)
    {
        $db = apd_tqt_db();
        $tradie = apd_tqt_tradie_by_user((int) get_current_user_id());
        if (!$db || !$tradie) {
            return apd_tqt_rest_ok(array('error' => 'no_tradie'), 400);
        }
        $in = (array) $request->get_json_params();
        $t = apd_tqt_table_names();
        $now = current_time('mysql');

        $lines = isset($in['line_items']) && is_array($in['line_items']) ? $in['line_items'] : array();
        $settings = apd_tqt_settings();
        $rate_settings = array(
            'hourly_rate'              => $tradie['hourly_rate'] ?? $settings['tqt_default_hourly_rate'],
            'call_out_fee'             => $tradie['call_out_fee'] ?? 0,
            'minimum_charge'           => $tradie['minimum_charge'] ?? 0,
            'materials_markup_percent' => $tradie['materials_markup_percent'] ?? 15,
            'gst_registered'           => !empty($tradie['gst_registered']),
            'gst_percent'              => $tradie['gst_percent'] ?? 10,
        );
        $discount = null;
        if (!empty($in['discount_type']) && apd_tqt_to_num($in['discount_value'] ?? 0) > 0) {
            $discount = array('type' => (string) $in['discount_type'], 'value' => apd_tqt_to_num($in['discount_value']));
        }
        $totals = apd_tqt_compute_totals($lines, $rate_settings, $discount);

        $code = apd_tqt_random_code(10);
        $data = array(
            'tradie_id'          => (int) $tradie['id'],
            'share_code'         => $code,
            'customer_name'      => apd_tqt_clean_str($in['customer_name'] ?? '', 120),
            'customer_email'     => apd_tqt_clean_str($in['customer_email'] ?? '', 200),
            'customer_phone'     => apd_tqt_clean_str($in['customer_phone'] ?? '', 30),
            'job_title'          => apd_tqt_clean_str($in['job_title'] ?? '', 200),
            'job_address_suburb' => apd_tqt_clean_str($in['job_address_suburb'] ?? '', 120),
            'notes'              => apd_tqt_clean_str($in['notes'] ?? '', 2000),
            'line_items'         => wp_json_encode($lines),
            'subtotal'           => $totals['subtotal'],
            'gst_amount'         => $totals['gst_amount'],
            'total'              => $totals['total'],
            'valid_until'        => apd_tqt_clean_str($in['valid_until'] ?? '', 10) ?? apd_tqt_default_valid_until(),
            'status'             => 'draft',
            'discount_type'      => $discount['type'] ?? null,
            'discount_value'     => $discount['value'] ?? 0,
            'created_at'         => $now,
            'updated_at'         => $now,
        );
        $db->insert($t['quotes'], $data);
        $id = (int) $db->insert_id;
        apd_tqt_audit('create_quote', 'quote', (string) $id);

        return apd_tqt_rest_ok(array(
            'id'         => $id,
            'share_code' => $code,
            'share_url'  => rtrim(apd_tqt_site_url(), '/') . '/q/' . $code . '/',
            'totals'     => $totals,
        ), 201);
    }
}

if (!function_exists('apd_tqt_rest_quote_get')) {
    function apd_tqt_rest_quote_get($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('error' => 'no_database'), 500);
        }
        $t = apd_tqt_table_names();
        $row = $db->get_row($db->prepare("SELECT * FROM {$t['quotes']} WHERE id = %d", (int) $request->get_param('id')), ARRAY_A);
        return apd_tqt_rest_ok(array('quote' => $row ?: null));
    }
}

if (!function_exists('apd_tqt_rest_quote_update')) {
    function apd_tqt_rest_quote_update($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('error' => 'no_database'), 500);
        }
        $in = (array) $request->get_json_params();
        $t = apd_tqt_table_names();
        $id = (int) $request->get_param('id');
        $data = array('updated_at' => current_time('mysql'));
        foreach (array('customer_name' => 120, 'customer_email' => 200, 'customer_phone' => 30, 'job_title' => 200, 'job_address_suburb' => 120, 'notes' => 2000) as $field => $max) {
            if (isset($in[$field])) {
                $data[$field] = apd_tqt_clean_str($in[$field], $max);
            }
        }
        if (isset($in['status']) && in_array((string) $in['status'], apd_tqt_quote_statuses(), true)) {
            $data['status'] = (string) $in['status'];
        }
        if (isset($in['archived'])) {
            $data['archived'] = empty($in['archived']) ? 0 : 1;
        }
        $db->update($t['quotes'], $data, array('id' => $id));
        apd_tqt_audit('update_quote', 'quote', (string) $id);
        return apd_tqt_rest_ok(array('ok' => true));
    }
}

if (!function_exists('apd_tqt_rest_quote_delete')) {
    function apd_tqt_rest_quote_delete($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('error' => 'no_database'), 500);
        }
        $t = apd_tqt_table_names();
        $id = (int) $request->get_param('id');
        // Soft delete: keep the record for the audit trail.
        $db->update($t['quotes'], array('archived' => 1, 'updated_at' => current_time('mysql')), array('id' => $id));
        apd_tqt_audit('archive_quote', 'quote', (string) $id);
        return apd_tqt_rest_ok(array('ok' => true));
    }
}

if (!function_exists('apd_tqt_public_quote_row')) {
    /**
     * The public view of a quote. Never exposes the tradie's private notes
     * or customer contact details.
     */
    function apd_tqt_public_quote_row(array $row): array
    {
        return array(
            'share_code'    => $row['share_code'] ?? '',
            'business_name' => apd_tqt_public_business_name((int) ($row['tradie_id'] ?? 0)),
            'customer_name' => $row['customer_name'] ?? '',
            'job_title'     => $row['job_title'] ?? '',
            'suburb'        => $row['job_address_suburb'] ?? '',
            'line_items'    => json_decode((string) ($row['line_items'] ?? '[]'), true) ?: array(),
            'subtotal'      => apd_tqt_to_num($row['subtotal'] ?? 0),
            'gst_amount'    => apd_tqt_to_num($row['gst_amount'] ?? 0),
            'total'         => apd_tqt_to_num($row['total'] ?? 0),
            'valid_until'   => $row['valid_until'] ?? '',
            'status'        => $row['status'] ?? 'draft',
            'estimate_only' => apd_tqt_estimate_only_line(),
        );
    }
}

if (!function_exists('apd_tqt_public_business_name')) {
    function apd_tqt_public_business_name(int $tradie_id): string
    {
        $tradie = apd_tqt_tradie_by_id($tradie_id);
        return $tradie ? (string) $tradie['business_name'] : '';
    }
}

if (!function_exists('apd_tqt_rest_public_quote_get')) {
    function apd_tqt_rest_public_quote_get($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('error' => 'no_database'), 500);
        }
        $t = apd_tqt_table_names();
        $code = apd_tqt_slugify((string) $request->get_param('code'));
        $row = $db->get_row($db->prepare("SELECT * FROM {$t['quotes']} WHERE share_code = %s AND archived = 0 LIMIT 1", $code), ARRAY_A);
        if (!$row) {
            return apd_tqt_rest_ok(array('error' => 'not_found'), 404);
        }
        if (isset($row['status']) && 'draft' === $row['status']) {
            return apd_tqt_rest_ok(array('error' => 'not_ready'), 404);
        }
        return apd_tqt_rest_ok(array('quote' => apd_tqt_public_quote_row($row)));
    }
}

if (!function_exists('apd_tqt_rest_public_quote_respond')) {
    function apd_tqt_rest_public_quote_respond($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('error' => 'no_database'), 500);
        }
        if (!apd_tqt_public_rate_ok('quote_respond')) {
            return apd_tqt_rest_ok(array('error' => 'too_many'), 429);
        }
        $in = (array) $request->get_json_params();
        $choice = sanitize_key((string) ($in['response'] ?? ''));
        if (!in_array($choice, array('accept', 'decline'), true)) {
            return apd_tqt_rest_ok(array('error' => 'bad_response'), 400);
        }
        $t = apd_tqt_table_names();
        $code = apd_tqt_slugify((string) $request->get_param('code'));
        $row = $db->get_row($db->prepare("SELECT id, status FROM {$t['quotes']} WHERE share_code = %s AND archived = 0 LIMIT 1", $code), ARRAY_A);
        if (!$row) {
            return apd_tqt_rest_ok(array('error' => 'not_found'), 404);
        }
        $decision = apd_tqt_quote_response((string) ($row['status'] ?? ''), $choice);
        if (!$decision['ok']) {
            return apd_tqt_rest_ok(array('error' => $decision['error'], 'status' => $decision['status']), 409);
        }
        if ($decision['changed']) {
            $message = apd_tqt_clean_str($in['message'] ?? '', 1000);
            $db->update($t['quotes'], array(
                'status'            => $decision['status'],
                'customer_response' => $message,
                'responded_at'      => current_time('mysql'),
                'updated_at'        => current_time('mysql'),
            ), array('id' => (int) $row['id']));
            apd_tqt_audit('quote_' . $choice, 'quote', (string) $row['id']);
        }
        return apd_tqt_rest_ok(array('ok' => true, 'status' => $decision['status']));
    }
}

if (!function_exists('apd_tqt_rest_public_tradie_get')) {
    function apd_tqt_rest_public_tradie_get($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('error' => 'no_database'), 500);
        }
        $t = apd_tqt_table_names();
        $slug = apd_tqt_slugify((string) $request->get_param('slug'));
        $row = $db->get_row($db->prepare("SELECT * FROM {$t['tradies']} WHERE page_slug = %s LIMIT 1", $slug), ARRAY_A);
        if (!$row) {
            return apd_tqt_rest_ok(array('error' => 'not_found'), 404);
        }
        $public = array(
            'business_name' => $row['business_name'],
            'trade'         => $row['trade'],
            'suburb'        => $row['suburb'],
            'state_region'  => $row['state_region'],
            'service_area'  => $row['service_area_text'],
            'phone'         => $row['show_phone'] ? $row['phone'] : '',
            'email'         => $row['show_email'] ? $row['email'] : '',
        );
        return apd_tqt_rest_ok(array('tradie' => $public));
    }
}

if (!function_exists('apd_tqt_rest_public_job_request_create')) {
    function apd_tqt_rest_public_job_request_create($request)
    {
        if (!apd_tqt_honeypot_ok($request->get_param('website'))) {
            return apd_tqt_rest_ok(array('ok' => true), 201); // pretend success to bots
        }
        if (!apd_tqt_public_rate_ok('job_request')) {
            return apd_tqt_rest_ok(array('error' => 'too_many'), 429);
        }
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('error' => 'no_database'), 500);
        }
        $in = (array) $request->get_json_params();
        $t = apd_tqt_table_names();
        $slug = apd_tqt_slugify((string) $request->get_param('slug'));
        $tradie = $db->get_row($db->prepare("SELECT id FROM {$t['tradies']} WHERE page_slug = %s LIMIT 1", $slug), ARRAY_A);
        if (!$tradie) {
            return apd_tqt_rest_ok(array('error' => 'not_found'), 404);
        }

        $name = apd_tqt_clean_str($in['name'] ?? '', 120);
        $email = apd_tqt_clean_str($in['email'] ?? '', 200);
        if (!$name || !apd_tqt_is_email($email)) {
            return apd_tqt_rest_ok(array('error' => 'missing_fields'), 400);
        }
        $filtered = apd_tqt_maybe_filter_text((string) ($in['description'] ?? ''));

        $db->insert($t['job_requests'], array(
            'tradie_id'      => (int) $tradie['id'],
            'name'           => $name,
            'email'          => $email,
            'phone'          => apd_tqt_clean_str($in['phone'] ?? '', 30),
            'suburb'         => apd_tqt_clean_str($in['suburb'] ?? '', 80),
            'postcode'       => apd_tqt_clean_str($in['postcode'] ?? '', 10),
            'trade'          => apd_tqt_clean_str($in['trade'] ?? '', 40),
            'description'    => $filtered['text'],
            'preferred_time' => apd_tqt_clean_str($in['preferred_time'] ?? '', 120),
            'status'         => 'new',
            'created_at'     => current_time('mysql'),
        ));
        $id = (int) $db->insert_id;
        apd_tqt_audit('job_request', 'job_request', (string) $id, array('flagged' => $filtered['flagged']));
        return apd_tqt_rest_ok(array('ok' => true, 'id' => $id), 201);
    }
}

if (!function_exists('apd_tqt_rest_public_embed_rates')) {
    function apd_tqt_rest_public_embed_rates($request)
    {
        $tradie = apd_tqt_tradie_by_user((int) get_current_user_id());
        $rates = array(
            'hourly_rate'              => $tradie['hourly_rate'] ?? null,
            'call_out_fee'             => $tradie['call_out_fee'] ?? null,
            'materials_markup_percent' => $tradie['materials_markup_percent'] ?? null,
            'gst_percent'              => $tradie['gst_percent'] ?? null,
            'gst_registered'           => !empty($tradie['gst_registered']),
        );
        return apd_tqt_rest_ok(array(
            'trades'    => apd_tqt_trades(),
            'units'     => apd_tqt_units(),
            'templates' => apd_tqt_job_templates(),
            'rates'     => $rates,
        ));
    }
}

if (!function_exists('apd_tqt_rest_public_estimate')) {
    /**
     * A public, no-storage estimate for the on-page calculator. It runs the
     * same maths as a saved quote so the two can never disagree. Nothing is
     * written to the database.
     */
    function apd_tqt_rest_public_estimate($request)
    {
        if (!apd_tqt_public_rate_ok('estimate', apd_tqt_estimate_rate_limit())) {
            return apd_tqt_rest_ok(array('error' => 'too_many'), 429);
        }
        $in = (array) $request->get_json_params();
        $template = apd_tqt_clean_str($in['template'] ?? '', 60) ?? '';
        if (!apd_tqt_template($template)) {
            return apd_tqt_rest_ok(array('error' => 'bad_template'), 400);
        }
        $inputs = isset($in['inputs']) && is_array($in['inputs']) ? $in['inputs'] : array();
        $settings = apd_tqt_settings();
        $rates = array(
            'hourly_rate'              => $settings['tqt_default_hourly_rate'],
            'call_out_fee'             => $settings['tqt_default_call_out_fee'],
            'minimum_charge'           => 0,
            'materials_markup_percent' => $settings['tqt_default_markup_percent'],
            'gst_registered'           => false,
            'gst_percent'              => $settings['tqt_default_gst_percent'],
        );
        $lines = apd_tqt_build_lines($template, $inputs, $rates);
        $totals = apd_tqt_compute_totals($lines, $rates, null);
        return apd_tqt_rest_ok(array(
            'lines'         => $lines,
            'totals'        => $totals,
            'estimate_only' => apd_tqt_estimate_only_line(),
            'gst_note'      => apd_tqt_gst_note(),
        ));
    }
}

if (!function_exists('apd_tqt_rest_job_requests_list')) {
    function apd_tqt_rest_job_requests_list($request)
    {
        $db = apd_tqt_db();
        $tradie = apd_tqt_tradie_by_user((int) get_current_user_id());
        if (!$db || !$tradie) {
            return apd_tqt_rest_ok(array('items' => array(), 'total' => 0));
        }
        $t = apd_tqt_table_names();
        $rows = $db->get_results($db->prepare("SELECT * FROM {$t['job_requests']} WHERE tradie_id = %d ORDER BY created_at DESC", (int) $tradie['id']), ARRAY_A);
        return apd_tqt_rest_ok(array('items' => $rows ?: array(), 'total' => $rows ? count($rows) : 0));
    }
}

if (!function_exists('apd_tqt_rest_job_request_update')) {
    function apd_tqt_rest_job_request_update($request)
    {
        $db = apd_tqt_db();
        $tradie = apd_tqt_tradie_by_user((int) get_current_user_id());
        if (!$db || !$tradie) {
            return apd_tqt_rest_ok(array('error' => 'no_tradie'), 400);
        }
        $in = (array) $request->get_json_params();
        $t = apd_tqt_table_names();
        $id = (int) $request->get_param('id');
        $owner = (int) $db->get_var($db->prepare("SELECT tradie_id FROM {$t['job_requests']} WHERE id = %d", $id));
        if ($owner !== (int) $tradie['id'] && !apd_tqt_perm_admin()) {
            return apd_tqt_rest_ok(array('error' => 'forbidden'), 403);
        }
        $data = array();
        if (isset($in['status']) && in_array((string) $in['status'], apd_tqt_job_request_statuses(), true)) {
            $data['status'] = (string) $in['status'];
        }
        if (isset($in['notes'])) {
            $data['notes'] = apd_tqt_clean_str($in['notes'], 2000);
        }
        if ($data) {
            $db->update($t['job_requests'], $data, array('id' => $id));
            apd_tqt_audit('update_job_request', 'job_request', (string) $id);
        }
        return apd_tqt_rest_ok(array('ok' => true));
    }
}

if (!function_exists('apd_tqt_rest_job_requests_export')) {
    function apd_tqt_rest_job_requests_export($request)
    {
        $db = apd_tqt_db();
        $tradie = apd_tqt_tradie_by_user((int) get_current_user_id());
        if (!$db || !$tradie) {
            return apd_tqt_rest_ok(array('csv' => ''));
        }
        $t = apd_tqt_table_names();
        $rows = $db->get_results($db->prepare("SELECT name, email, phone, suburb, postcode, trade, preferred_time, status, created_at FROM {$t['job_requests']} WHERE tradie_id = %d ORDER BY created_at DESC", (int) $tradie['id']), ARRAY_A);
        $lines = array('Name,Email,Phone,Suburb,Postcode,Trade,Preferred time,Status,Created');
        foreach ((array) $rows as $row) {
            $lines[] = implode(',', array_map('apd_tqt_csv_cell', array_values($row)));
        }
        return apd_tqt_rest_ok(array('csv' => implode("\n", $lines)));
    }
}

if (!function_exists('apd_tqt_csv_cell')) {
    function apd_tqt_csv_cell($value): string
    {
        $s = str_replace('"', '""', (string) $value);
        return '"' . $s . '"';
    }
}

if (!function_exists('apd_tqt_rest_stats')) {
    function apd_tqt_rest_stats($request)
    {
        $db = apd_tqt_db();
        $tradie = apd_tqt_tradie_by_user((int) get_current_user_id());
        if (!$db || !$tradie) {
            return apd_tqt_rest_ok(array('quotes' => 0, 'accepted' => 0, 'requests' => 0));
        }
        $t = apd_tqt_table_names();
        return apd_tqt_rest_ok(array(
            'quotes'   => (int) $db->get_var($db->prepare("SELECT COUNT(*) FROM {$t['quotes']} WHERE tradie_id = %d AND archived = 0", (int) $tradie['id'])),
            'accepted' => (int) $db->get_var($db->prepare("SELECT COUNT(*) FROM {$t['quotes']} WHERE tradie_id = %d AND status = 'accepted'", (int) $tradie['id'])),
            'requests' => (int) $db->get_var($db->prepare("SELECT COUNT(*) FROM {$t['job_requests']} WHERE tradie_id = %d AND status = 'new'", (int) $tradie['id'])),
        ));
    }
}

if (!function_exists('apd_tqt_rest_feedback_create')) {
    function apd_tqt_rest_feedback_create($request)
    {
        if (!apd_tqt_honeypot_ok($request->get_param('website'))) {
            return apd_tqt_rest_ok(array('ok' => true), 201);
        }
        if (!apd_tqt_public_rate_ok('feedback')) {
            return apd_tqt_rest_ok(array('error' => 'too_many'), 429);
        }
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('error' => 'no_database'), 500);
        }
        $in = (array) $request->get_json_params();
        $message = apd_tqt_clean_str($in['message'] ?? '', 2000);
        if (!$message) {
            return apd_tqt_rest_ok(array('error' => 'message_required'), 400);
        }
        $type = in_array((string) ($in['type'] ?? 'problem'), array('problem', 'idea'), true) ? (string) $in['type'] : 'problem';
        $filtered = apd_tqt_maybe_filter_text($message);
        $t = apd_tqt_table_names();
        $db->insert($t['feedback'], array(
            'page_url'   => apd_tqt_clean_str($in['page_url'] ?? '', 255),
            'type'       => $type,
            'message'    => $filtered['text'],
            'email'      => apd_tqt_clean_str($in['email'] ?? '', 200),
            'status'     => 'new',
            'created_at' => current_time('mysql'),
        ));
        $id = (int) $db->insert_id;
        apd_tqt_audit('feedback', 'feedback', (string) $id, array('flagged' => $filtered['flagged']));
        return apd_tqt_rest_ok(array('ok' => true), 201);
    }
}

if (!function_exists('apd_tqt_rest_admin_feedback_list')) {
    function apd_tqt_rest_admin_feedback_list($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('items' => array()));
        }
        $t = apd_tqt_table_names();
        $rows = $db->get_results("SELECT * FROM {$t['feedback']} ORDER BY created_at DESC LIMIT 100", ARRAY_A);
        return apd_tqt_rest_ok(array('items' => $rows ?: array()));
    }
}

if (!function_exists('apd_tqt_rest_admin_feedback_update')) {
    function apd_tqt_rest_admin_feedback_update($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('error' => 'no_database'), 500);
        }
        $in = (array) $request->get_json_params();
        $status = in_array((string) ($in['status'] ?? 'new'), array('new', 'done', 'spam'), true) ? (string) $in['status'] : 'new';
        $t = apd_tqt_table_names();
        $id = (int) $request->get_param('id');
        $db->update($t['feedback'], array('status' => $status), array('id' => $id));
        apd_tqt_audit('update_feedback', 'feedback', (string) $id);
        return apd_tqt_rest_ok(array('ok' => true));
    }
}

if (!function_exists('apd_tqt_rest_admin_quotes_list')) {
    function apd_tqt_rest_admin_quotes_list($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('items' => array()));
        }
        $t = apd_tqt_table_names();
        $rows = $db->get_results("SELECT * FROM {$t['quotes']} ORDER BY created_at DESC LIMIT 100", ARRAY_A);
        return apd_tqt_rest_ok(array('items' => $rows ?: array()));
    }
}

if (!function_exists('apd_tqt_rest_admin_audit_list')) {
    function apd_tqt_rest_admin_audit_list($request)
    {
        $db = apd_tqt_db();
        if (!$db) {
            return apd_tqt_rest_ok(array('items' => array()));
        }
        $t = apd_tqt_table_names();
        $rows = $db->get_results("SELECT * FROM {$t['audit_log']} ORDER BY id DESC LIMIT 200", ARRAY_A);
        return apd_tqt_rest_ok(array('items' => $rows ?: array()));
    }
}

if (function_exists('add_action') && function_exists('apd_tqt_enabled') && apd_tqt_enabled()) {
    add_action('rest_api_init', 'apd_tqt_register_routes');
}
