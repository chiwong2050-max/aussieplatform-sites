<?php
/**
 * Tradie quote tool: job templates and the quote maths, as plain PHP.
 *
 * Ported from the reference build's `src/lib/pricing.ts` (the single source of
 * truth there) so the plugin gives the same total, to the cent, for the same
 * inputs. Pure PHP, no WordPress dependency, so it can be unit tested.
 *
 * Money is shown in Australian dollars (A$). GST is presented as plain
 * information: it is added only when the tradie marks the business as
 * registered for GST. There is no AI and no market data — every template
 * figure is an editable starting point the tradie confirms.
 */

if (!function_exists('apd_tqt_trades')) {
    /**
     * The trades the tool offers, in the same order as the reference.
     *
     * @return array<int,array{id:string,label:string}>
     */
    function apd_tqt_trades(): array
    {
        return array(
            array('id' => 'plumber', 'label' => 'Plumber'),
            array('id' => 'electrician', 'label' => 'Electrician'),
            array('id' => 'painter', 'label' => 'Painter'),
            array('id' => 'carpenter', 'label' => 'Carpenter'),
            array('id' => 'landscaper', 'label' => 'Landscaper'),
            array('id' => 'cleaner', 'label' => 'Cleaner'),
            array('id' => 'handyman', 'label' => 'Handyman'),
            array('id' => 'tiler', 'label' => 'Tiler'),
            array('id' => 'roofer', 'label' => 'Roofer'),
            array('id' => 'fencer', 'label' => 'Fencer'),
        );
    }
}

if (!function_exists('apd_tqt_units')) {
    /**
     * The units a line item can use.
     *
     * @return array<int,string>
     */
    function apd_tqt_units(): array
    {
        return array('hour', 'each', 'metre', 'square metre', 'day');
    }
}

if (!function_exists('apd_tqt_states')) {
    /**
     * Australian states and territories, for the location picker.
     *
     * @return array<int,string>
     */
    function apd_tqt_states(): array
    {
        return array('NSW', 'VIC', 'QLD', 'WA', 'SA', 'TAS', 'ACT', 'NT');
    }
}

if (!function_exists('apd_tqt_estimate_only_line')) {
    /**
     * The one line every quote must carry.
     */
    function apd_tqt_estimate_only_line(): string
    {
        return 'Estimate only. Final price may change after inspection.';
    }
}

if (!function_exists('apd_tqt_gst_note')) {
    /**
     * Plain-language GST note shown next to the total.
     */
    function apd_tqt_gst_note(): string
    {
        return 'GST is shown separately only when the business is registered for GST. It is not a tax we calculate or pay for you.';
    }
}

if (!function_exists('apd_tqt_quote_statuses')) {
    /**
     * Quote statuses (draft is the only one the tradie sets by hand).
     *
     * @return array<int,string>
     */
    function apd_tqt_quote_statuses(): array
    {
        return array('draft', 'sent', 'accepted', 'declined', 'expired');
    }
}

if (!function_exists('apd_tqt_job_request_statuses')) {
    /**
     * Statuses for a job request coming from the public form.
     *
     * @return array<int,string>
     */
    function apd_tqt_job_request_statuses(): array
    {
        return array('new', 'contacted', 'quoted', 'closed');
    }
}

if (!function_exists('apd_tqt_job_templates')) {
    /**
     * Job templates: inputs plus a formula for common jobs. Every figure is a
     * sensible default the tradie confirms and edits, never a market price.
     *
     * @return array<int,array{id:string,trade:string,name:string,summary:string,inputs:array}>
     */
    function apd_tqt_job_templates(): array
    {
        return array(
            // --- Plumber ---
            array(
                'id' => 'plumb-tap', 'trade' => 'plumber', 'name' => 'Replace a tap',
                'summary' => 'Swap a leaking or worn tap or mixer.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 1, 'min' => 0.5, 'max' => 4, 'step' => 0.25),
                    array('key' => 'taps', 'label' => 'Number of taps', 'unit' => 'each', 'default' => 1, 'min' => 1, 'max' => 10),
                    array('key' => 'tap_cost', 'label' => 'Tap cost each', 'unit' => 'each', 'default' => 60, 'min' => 20, 'max' => 500, 'step' => 5),
                ),
            ),
            array(
                'id' => 'plumb-drain', 'trade' => 'plumber', 'name' => 'Unblock a drain',
                'summary' => 'Clear a blocked drain with a drain machine.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 1.5, 'min' => 0.5, 'max' => 6, 'step' => 0.25),
                    array('key' => 'machine_hire', 'label' => 'Drain machine hire', 'unit' => 'day', 'default' => 80, 'min' => 0, 'max' => 400, 'step' => 10),
                ),
            ),
            array(
                'id' => 'plumb-hws', 'trade' => 'plumber', 'name' => 'Hot water service swap',
                'summary' => 'Remove the old unit and install a new hot water service.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 4, 'min' => 2, 'max' => 8, 'step' => 0.5),
                    array('key' => 'unit_cost', 'label' => 'Hot water unit cost', 'unit' => 'each', 'default' => 1200, 'min' => 500, 'max' => 4000, 'step' => 50),
                    array('key' => 'fittings', 'label' => 'Valves and fittings cost', 'unit' => 'each', 'default' => 150, 'min' => 0, 'max' => 800, 'step' => 10),
                ),
            ),
            // --- Electrician ---
            array(
                'id' => 'elec-pp', 'trade' => 'electrician', 'name' => 'Add a power point',
                'summary' => 'Install a new single or double power point.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 1.5, 'min' => 0.5, 'max' => 4, 'step' => 0.25),
                    array('key' => 'points', 'label' => 'Number of power points', 'unit' => 'each', 'default' => 1, 'min' => 1, 'max' => 10),
                    array('key' => 'point_cost', 'label' => 'Power point cost each', 'unit' => 'each', 'default' => 35, 'min' => 10, 'max' => 200, 'step' => 5),
                ),
            ),
            array(
                'id' => 'elec-light', 'trade' => 'electrician', 'name' => 'Install a light fitting',
                'summary' => 'Swap or install a light fitting.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 1.5, 'min' => 0.5, 'max' => 4, 'step' => 0.25),
                    array('key' => 'lights', 'label' => 'Number of fittings', 'unit' => 'each', 'default' => 1, 'min' => 1, 'max' => 12),
                    array('key' => 'light_cost', 'label' => 'Fitting cost each', 'unit' => 'each', 'default' => 80, 'min' => 20, 'max' => 600, 'step' => 5),
                ),
            ),
            array(
                'id' => 'elec-board', 'trade' => 'electrician', 'name' => 'Switchboard check',
                'summary' => 'Inspect the switchboard and safety switches.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 2, 'min' => 1, 'max' => 5, 'step' => 0.5),
                    array('key' => 'rcbo', 'label' => 'Safety switches to add', 'unit' => 'each', 'default' => 0, 'min' => 0, 'max' => 8),
                    array('key' => 'rcbo_cost', 'label' => 'Safety switch cost each', 'unit' => 'each', 'default' => 180, 'min' => 0, 'max' => 600, 'step' => 10),
                ),
            ),
            // --- Painter ---
            array(
                'id' => 'paint-room', 'trade' => 'painter', 'name' => 'Paint a room',
                'summary' => 'Prep, cut in and two coats for one room.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 8, 'min' => 2, 'max' => 24, 'step' => 0.5),
                    array('key' => 'paint_cost', 'label' => 'Paint cost', 'unit' => 'each', 'default' => 180, 'min' => 50, 'max' => 800, 'step' => 10),
                ),
            ),
            array(
                'id' => 'paint-ext', 'trade' => 'painter', 'name' => 'Paint exterior',
                'summary' => 'Exterior walls, prep and two coats.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 24, 'min' => 8, 'max' => 60, 'step' => 1),
                    array('key' => 'paint_cost', 'label' => 'Exterior paint cost', 'unit' => 'each', 'default' => 450, 'min' => 100, 'max' => 2000, 'step' => 25),
                ),
            ),
            // --- Carpenter ---
            array(
                'id' => 'carp-door', 'trade' => 'carpenter', 'name' => 'Hang a door',
                'summary' => 'Hang and fit an internal or external door.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 2, 'min' => 1, 'max' => 5, 'step' => 0.25),
                    array('key' => 'doors', 'label' => 'Number of doors', 'unit' => 'each', 'default' => 1, 'min' => 1, 'max' => 10),
                    array('key' => 'hardware', 'label' => 'Hinges and hardware each', 'unit' => 'each', 'default' => 40, 'min' => 0, 'max' => 300, 'step' => 5),
                ),
            ),
            array(
                'id' => 'carp-deck', 'trade' => 'carpenter', 'name' => 'Build a deck',
                'summary' => 'Timber deck construction, priced per square metre.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 40, 'min' => 8, 'max' => 120, 'step' => 1),
                    array('key' => 'sqm', 'label' => 'Deck size (square metres)', 'unit' => 'square metre', 'default' => 20, 'min' => 1, 'max' => 200),
                    array('key' => 'sqm_cost', 'label' => 'Timber and fixings per square metre', 'unit' => 'square metre', 'default' => 95, 'min' => 30, 'max' => 400, 'step' => 5),
                ),
            ),
            // --- Landscaper ---
            array(
                'id' => 'land-lawn', 'trade' => 'landscaper', 'name' => 'Lawn care',
                'summary' => 'Mow, edge and tidy the lawn.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 2, 'min' => 0.5, 'max' => 8, 'step' => 0.25),
                    array('key' => 'green_waste', 'label' => 'Green waste removal', 'unit' => 'each', 'default' => 0, 'min' => 0, 'max' => 400, 'step' => 10),
                ),
            ),
            array(
                'id' => 'land-bed', 'trade' => 'landscaper', 'name' => 'Garden bed build',
                'summary' => 'Build and plant a new garden bed.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 6, 'min' => 2, 'max' => 20, 'step' => 0.5),
                    array('key' => 'materials', 'label' => 'Soil, mulch and plants cost', 'unit' => 'each', 'default' => 320, 'min' => 50, 'max' => 2000, 'step' => 10),
                ),
            ),
            array(
                'id' => 'land-pave', 'trade' => 'landscaper', 'name' => 'Paving',
                'summary' => 'Prepare the base and lay pavers.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 16, 'min' => 4, 'max' => 60, 'step' => 1),
                    array('key' => 'sqm', 'label' => 'Area (square metres)', 'unit' => 'square metre', 'default' => 15, 'min' => 1, 'max' => 200),
                    array('key' => 'sqm_cost', 'label' => 'Pavers and sand per square metre', 'unit' => 'square metre', 'default' => 55, 'min' => 20, 'max' => 300, 'step' => 5),
                ),
            ),
            // --- Cleaner ---
            array(
                'id' => 'clean-lease', 'trade' => 'cleaner', 'name' => 'End of lease clean',
                'summary' => 'Full end-of-lease clean to get the bond back.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 6, 'min' => 2, 'max' => 12, 'step' => 0.5),
                    array('key' => 'supplies', 'label' => 'Supplies and equipment', 'unit' => 'each', 'default' => 40, 'min' => 0, 'max' => 200, 'step' => 5),
                ),
            ),
            array(
                'id' => 'clean-regular', 'trade' => 'cleaner', 'name' => 'Regular clean',
                'summary' => 'Weekly or fortnightly house clean.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours per visit', 'unit' => 'hour', 'default' => 3, 'min' => 1, 'max' => 8, 'step' => 0.5),
                    array('key' => 'visits', 'label' => 'Number of visits', 'unit' => 'each', 'default' => 1, 'min' => 1, 'max' => 12),
                ),
            ),
            // --- Handyman ---
            array(
                'id' => 'handy-jobs', 'trade' => 'handyman', 'name' => 'Handyman jobs (half day)',
                'summary' => 'A run of small odd jobs in one visit.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 4, 'min' => 1, 'max' => 8, 'step' => 0.5),
                    array('key' => 'materials', 'label' => 'Small materials allowance', 'unit' => 'each', 'default' => 60, 'min' => 0, 'max' => 500, 'step' => 10),
                ),
            ),
            array(
                'id' => 'handy-tv', 'trade' => 'handyman', 'name' => 'Mount a TV',
                'summary' => 'Wall-mount a TV and tidy the cables.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 1.5, 'min' => 0.5, 'max' => 4, 'step' => 0.25),
                    array('key' => 'bracket', 'label' => 'Bracket cost', 'unit' => 'each', 'default' => 60, 'min' => 0, 'max' => 400, 'step' => 5),
                ),
            ),
            // --- Tiler ---
            array(
                'id' => 'tile-bathroom', 'trade' => 'tiler', 'name' => 'Tile a bathroom floor',
                'summary' => 'Tile a bathroom floor, ready for waterproofing.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 12, 'min' => 4, 'max' => 40, 'step' => 1),
                    array('key' => 'sqm', 'label' => 'Area (square metres)', 'unit' => 'square metre', 'default' => 8, 'min' => 1, 'max' => 60),
                    array('key' => 'sqm_cost', 'label' => 'Tiles, adhesive and grout per square metre', 'unit' => 'square metre', 'default' => 70, 'min' => 20, 'max' => 400, 'step' => 5),
                ),
            ),
            array(
                'id' => 'tile-splashback', 'trade' => 'tiler', 'name' => 'Kitchen splashback',
                'summary' => 'Tile a kitchen splashback.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 5, 'min' => 2, 'max' => 16, 'step' => 0.5),
                    array('key' => 'sqm', 'label' => 'Area (square metres)', 'unit' => 'square metre', 'default' => 3, 'min' => 0.5, 'max' => 20, 'step' => 0.5),
                    array('key' => 'sqm_cost', 'label' => 'Tiles and adhesive per square metre', 'unit' => 'square metre', 'default' => 85, 'min' => 20, 'max' => 500, 'step' => 5),
                ),
            ),
            // --- Roofer ---
            array(
                'id' => 'roof-repair', 'trade' => 'roofer', 'name' => 'Roof repair',
                'summary' => 'Replace broken tiles and fix leaks.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 4, 'min' => 1, 'max' => 12, 'step' => 0.5),
                    array('key' => 'materials', 'label' => 'Tiles and sealant cost', 'unit' => 'each', 'default' => 180, 'min' => 0, 'max' => 1200, 'step' => 10),
                ),
            ),
            array(
                'id' => 'roof-gutter', 'trade' => 'roofer', 'name' => 'Gutter cleaning',
                'summary' => 'Clear gutters and downpipes.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 3, 'min' => 1, 'max' => 8, 'step' => 0.5),
                    array('key' => 'metres', 'label' => 'Gutter length (metres)', 'unit' => 'metre', 'default' => 0, 'min' => 0, 'max' => 200),
                    array('key' => 'guard_cost', 'label' => 'Gutter guard per metre (if adding)', 'unit' => 'metre', 'default' => 30, 'min' => 0, 'max' => 120, 'step' => 5),
                ),
            ),
            // --- Fencer ---
            array(
                'id' => 'fence-panel', 'trade' => 'fencer', 'name' => 'Colorbond fence panel',
                'summary' => 'Remove an old panel and install a new one.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 5, 'min' => 2, 'max' => 12, 'step' => 0.5),
                    array('key' => 'metres', 'label' => 'Fence length (metres)', 'unit' => 'metre', 'default' => 10, 'min' => 1, 'max' => 100),
                    array('key' => 'metre_cost', 'label' => 'Panel and posts per metre', 'unit' => 'metre', 'default' => 90, 'min' => 30, 'max' => 350, 'step' => 5),
                ),
            ),
            array(
                'id' => 'fence-timber', 'trade' => 'fencer', 'name' => 'Timber paling fence',
                'summary' => 'Build or replace a timber paling fence.',
                'inputs' => array(
                    array('key' => 'hours', 'label' => 'Hours on site', 'unit' => 'hour', 'default' => 20, 'min' => 6, 'max' => 60, 'step' => 1),
                    array('key' => 'metres', 'label' => 'Fence length (metres)', 'unit' => 'metre', 'default' => 20, 'min' => 1, 'max' => 150),
                    array('key' => 'metre_cost', 'label' => 'Palings, posts and rails per metre', 'unit' => 'metre', 'default' => 75, 'min' => 25, 'max' => 300, 'step' => 5),
                ),
            ),
        );
    }
}

if (!function_exists('apd_tqt_template')) {
    /**
     * One template by id, or null.
     *
     * @return array|null
     */
    function apd_tqt_template(string $id): ?array
    {
        foreach (apd_tqt_job_templates() as $template) {
            if ($template['id'] === $id) {
                return $template;
            }
        }
        return null;
    }
}

if (!function_exists('apd_tqt_templates_for_trade')) {
    /**
     * The templates that belong to one trade.
     *
     * @return array<int,array>
     */
    function apd_tqt_templates_for_trade(string $trade): array
    {
        $out = array();
        foreach (apd_tqt_job_templates() as $template) {
            if ($template['trade'] === $trade) {
                $out[] = $template;
            }
        }
        return $out;
    }
}

if (!function_exists('apd_tqt_to_num')) {
    /**
     * Numbers only, with a fallback — the same rule as the reference toNum().
     */
    function apd_tqt_to_num($value, $fallback = 0)
    {
        if (is_int($value) || is_float($value)) {
            $n = (float) $value;
        } elseif (is_string($value) && '' !== trim($value)) {
            // Keep only digits, sign and one dot, so "A$1,200" still reads.
            $clean = preg_replace('/[^0-9.\-]/', '', $value);
            $n = (float) $clean;
        } elseif (is_bool($value)) {
            $n = $value ? 1.0 : 0.0;
        } else {
            return $fallback;
        }
        return is_finite($n) ? $n : $fallback;
    }
}

if (!function_exists('apd_tqt_round2')) {
    /**
     * Round half away from zero to cents — the one rounding rule everywhere.
     * Mirrors the reference round2() (Math.round((n + EPSILON) * 100) / 100).
     */
    function apd_tqt_round2($n): float
    {
        $n = (float) $n;
        return round(($n + PHP_FLOAT_EPSILON) * 100) / 100;
    }
}

if (!function_exists('apd_tqt_money')) {
    /**
     * Money as a plain string, e.g. "A$12.34".
     */
    function apd_tqt_money($n): string
    {
        $symbol = function_exists('apd_sites_currency') ? apd_sites_currency() : 'A$';
        return $symbol . number_format(apd_tqt_round2(apd_tqt_to_num($n)), 2, '.', '');
    }
}

if (!function_exists('apd_tqt_hourly_line')) {
    /**
     * A labour line: hours at the tradie's hourly rate (default 80).
     */
    function apd_tqt_hourly_line($hours, array $rates, string $label): array
    {
        return array(
            'description' => $label,
            'kind' => 'labour',
            'unit' => 'hour',
            'quantity' => $hours,
            'unit_price' => apd_tqt_to_num($rates['hourly_rate'] ?? null, 80),
        );
    }
}

if (!function_exists('apd_tqt_material_line')) {
    /**
     * A material line: carries the tradie's materials markup.
     */
    function apd_tqt_material_line(string $label, $qty, $unitPrice, string $unit = 'each'): array
    {
        return array(
            'description' => $label,
            'kind' => 'material',
            'unit' => $unit,
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'apply_markup' => true,
        );
    }
}

if (!function_exists('apd_tqt_extra_line')) {
    /**
     * An "other" line: hire, waste removal and the like.
     */
    function apd_tqt_extra_line(string $label, $qty, $unitPrice): array
    {
        return array(
            'description' => $label,
            'kind' => 'other',
            'unit' => 'each',
            'quantity' => $qty,
            'unit_price' => $unitPrice,
        );
    }
}

if (!function_exists('apd_tqt_template_inputs')) {
    /**
     * The inputs of a template, as key => value, with the defaults filled in.
     * Missing keys fall back to the template default so the maths always runs.
     *
     * @param array $given Values the tradie typed.
     * @return array<string,float>
     */
    function apd_tqt_template_inputs(string $id, array $given = array()): array
    {
        $template = apd_tqt_template($id);
        $out = array();
        if (!$template) {
            return $out;
        }
        foreach ($template['inputs'] as $input) {
            $key = $input['key'];
            $out[$key] = array_key_exists($key, $given)
                ? apd_tqt_to_num($given[$key], (float) $input['default'])
                : (float) $input['default'];
        }
        return $out;
    }
}

if (!function_exists('apd_tqt_build_lines')) {
    /**
     * Turn a template plus the tradie's inputs and rates into quote line items.
     * This is a straight port of the reference JOB_TEMPLATES build functions.
     *
     * @param array $inputs Values the tradie typed (defaults are filled in).
     * @param array $rates  hourly_rate, call_out_fee, materials_markup_percent, ...
     * @return array<int,array>
     */
    function apd_tqt_build_lines(string $id, array $inputs = array(), array $rates = array()): array
    {
        $i = apd_tqt_template_inputs($id, $inputs);
        if (!$i) {
            return array();
        }

        switch ($id) {
            case 'plumb-tap':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — replace tap / mixer'),
                    apd_tqt_material_line('New tap or mixer', $i['taps'], $i['tap_cost']),
                );
            case 'plumb-drain':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — locate and clear blockage'),
                    apd_tqt_extra_line('Drain machine hire', 1, $i['machine_hire']),
                );
            case 'plumb-hws':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — remove old unit, install new'),
                    apd_tqt_material_line('Hot water unit (supply)', 1, $i['unit_cost']),
                    apd_tqt_material_line('Valves and fittings', 1, $i['fittings']),
                );
            case 'elec-pp':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — install power point(s)'),
                    apd_tqt_material_line('Power point outlet', $i['points'], $i['point_cost']),
                );
            case 'elec-light':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — install light fitting(s)'),
                    apd_tqt_material_line('Light fitting (supply)', $i['lights'], $i['light_cost']),
                );
            case 'elec-board':
                $lines = array(apd_tqt_hourly_line($i['hours'], $rates, 'Labour — switchboard inspection and safety check'));
                if ($i['rcbo'] > 0) {
                    $lines[] = apd_tqt_material_line('Safety switch (RCBO)', $i['rcbo'], $i['rcbo_cost']);
                }
                return $lines;
            case 'paint-room':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — prep, cut in and two coats'),
                    apd_tqt_material_line('Paint (walls and ceiling)', 1, $i['paint_cost']),
                );
            case 'paint-ext':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — exterior prep and two coats'),
                    apd_tqt_material_line('Exterior paint', 1, $i['paint_cost']),
                );
            case 'carp-door':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — hang and fit door(s)'),
                    apd_tqt_material_line('Hinges and hardware', $i['doors'], $i['hardware']),
                );
            case 'carp-deck':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — deck construction'),
                    apd_tqt_material_line('Timber and fixings', $i['sqm'], $i['sqm_cost'], 'square metre'),
                );
            case 'land-lawn':
                $lines = array(apd_tqt_hourly_line($i['hours'], $rates, 'Labour — mow, edge and tidy'));
                if ($i['green_waste'] > 0) {
                    $lines[] = apd_tqt_extra_line('Green waste removal', 1, $i['green_waste']);
                }
                return $lines;
            case 'land-bed':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — build garden bed'),
                    apd_tqt_material_line('Soil, mulch and plants', 1, $i['materials']),
                );
            case 'land-pave':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — prepare base and lay pavers'),
                    apd_tqt_material_line('Pavers and bedding sand', $i['sqm'], $i['sqm_cost'], 'square metre'),
                );
            case 'clean-lease':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — full end of lease clean'),
                    apd_tqt_material_line('Supplies and equipment', 1, $i['supplies']),
                );
            case 'clean-regular':
                $visits = (int) $i['visits'];
                $noun = 1 === $visits ? 'visit' : 'visits';
                return array(
                    apd_tqt_hourly_line(
                        $i['hours'] * $i['visits'],
                        $rates,
                        'Labour — regular clean (' . $visits . ' ' . $noun . ')'
                    ),
                );
            case 'handy-jobs':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — general handyman tasks'),
                    apd_tqt_material_line('Small materials allowance', 1, $i['materials']),
                );
            case 'handy-tv':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — mount TV and tidy cables'),
                    apd_tqt_material_line('TV bracket', 1, $i['bracket']),
                );
            case 'tile-bathroom':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — floor tiling'),
                    apd_tqt_material_line('Tiles, adhesive and grout', $i['sqm'], $i['sqm_cost'], 'square metre'),
                );
            case 'tile-splashback':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — splashback tiling'),
                    apd_tqt_material_line('Tiles and adhesive', $i['sqm'], $i['sqm_cost'], 'square metre'),
                );
            case 'roof-repair':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — replace tiles / fix leaks'),
                    apd_tqt_material_line('Tiles and sealant', 1, $i['materials']),
                );
            case 'roof-gutter':
                $lines = array(apd_tqt_hourly_line($i['hours'], $rates, 'Labour — clear gutters and downpipes'));
                if ($i['metres'] > 0) {
                    $lines[] = apd_tqt_material_line('Gutter guard', $i['metres'], $i['guard_cost'], 'metre');
                }
                return $lines;
            case 'fence-panel':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — remove old panel, install new'),
                    apd_tqt_material_line('Colorbond panel and posts', $i['metres'], $i['metre_cost'], 'metre'),
                );
            case 'fence-timber':
                return array(
                    apd_tqt_hourly_line($i['hours'], $rates, 'Labour — build timber paling fence'),
                    apd_tqt_material_line('Palings, posts and rails', $i['metres'], $i['metre_cost'], 'metre'),
                );
        }
        return array();
    }
}

if (!function_exists('apd_tqt_line_amount')) {
    /**
     * The money for one line: quantity × unit price, plus materials markup,
     * less any per-line discount. Unrounded on purpose, so summing lines and
     * rounding the total once keeps the cents exact. The one place this rule
     * lives, shared by the totals and the public quote page.
     *
     * @param array $item         A line item.
     * @param float $markupPercent Materials markup, in percent.
     */
    function apd_tqt_line_amount(array $item, float $markupPercent = 0.0): float
    {
        $amount = apd_tqt_to_num($item['quantity'] ?? null) * apd_tqt_to_num($item['unit_price'] ?? null);
        if (!empty($item['apply_markup'])) {
            $amount = $amount * (1 + $markupPercent / 100);
        }
        return $amount - apd_tqt_to_num($item['discount'] ?? null);
    }
}

if (!function_exists('apd_tqt_compute_totals')) {
    /**
     * The one calculation used everywhere:
     *  1. per line: qty x unit price, + markup on materials if flagged, - line discount
     *  2. + call-out fee
     *  3. - quote-level discount (amount, or percent of the running subtotal)
     *  4. topped up to the minimum charge if needed
     *  5. + GST on top if the business is GST registered
     *
     * @param array      $items    Line items.
     * @param array|null $settings hourly_rate, call_out_fee, minimum_charge,
     *                             materials_markup_percent, gst_registered, gst_percent.
     * @param array|null $discount array{type:string,value:number} or null.
     * @return array
     */
    function apd_tqt_compute_totals(array $items, ?array $settings = null, ?array $discount = null): array
    {
        $s = is_array($settings) ? $settings : array();
        $callOutFee = apd_tqt_round2(apd_tqt_to_num($s['call_out_fee'] ?? null));
        $markupPct = apd_tqt_to_num($s['materials_markup_percent'] ?? null, 0);
        $gstPct = !empty($s['gst_registered']) ? apd_tqt_to_num($s['gst_percent'] ?? null, 10) : 0;
        $minCharge = apd_tqt_round2(apd_tqt_to_num($s['minimum_charge'] ?? null));

        $labour = 0.0;
        $materials = 0.0;
        $other = 0.0;
        $lineDiscounts = 0.0;

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $amount = apd_tqt_line_amount($item, $markupPct);
            $disc = apd_tqt_to_num($item['discount'] ?? null);
            $lineDiscounts += $disc;

            $kind = (string) ($item['kind'] ?? '');
            if ('labour' === $kind) {
                $labour += $amount;
            } elseif ('material' === $kind) {
                $materials += $amount;
            } else {
                $other += $amount;
            }
        }

        $subtotal = apd_tqt_round2($labour + $materials + $other + $callOutFee);

        $quoteDiscountAmount = 0.0;
        if (is_array($discount) && apd_tqt_to_num($discount['value'] ?? null) > 0) {
            $dv = apd_tqt_to_num($discount['value'] ?? null);
            $quoteDiscountAmount = ('percent' === (string) ($discount['type'] ?? ''))
                ? apd_tqt_round2(($subtotal * $dv) / 100)
                : apd_tqt_round2($dv);
            $quoteDiscountAmount = min($quoteDiscountAmount, $subtotal);
            $subtotal = apd_tqt_round2($subtotal - $quoteDiscountAmount);
        }

        $minimumApplied = $minCharge > 0 && $subtotal < $minCharge;
        if ($minimumApplied) {
            $subtotal = $minCharge;
        }

        $gstAmount = apd_tqt_round2(($subtotal * $gstPct) / 100);

        return array(
            'labour' => apd_tqt_round2($labour),
            'materials' => apd_tqt_round2($materials),
            'other' => apd_tqt_round2($other),
            'call_out_fee' => $callOutFee,
            'line_discounts' => apd_tqt_round2($lineDiscounts),
            'quote_discount' => $quoteDiscountAmount,
            'minimum_applied' => $minimumApplied,
            'subtotal' => $subtotal,
            'gst_percent' => $gstPct,
            'gst_amount' => $gstAmount,
            'total' => apd_tqt_round2($subtotal + $gstAmount),
        );
    }
}

if (!function_exists('apd_tqt_default_valid_until')) {
    /**
     * Default validity: 30 days from now, as a plain Y-m-d date.
     * Pass $now (a unix timestamp) in tests for a fixed answer.
     */
    function apd_tqt_default_valid_until(?int $now = null): string
    {
        $base = null === $now ? time() : $now;
        return date('Y-m-d', $base + 30 * 86400);
    }
}

if (!function_exists('apd_tqt_share_message')) {
    /**
     * Ready-to-paste share message the tradie sends from their own app.
     *
     * @param array $opts business_name, customer_name, job_title, total, url.
     */
    function apd_tqt_share_message(array $opts): string
    {
        $business = (string) ($opts['business_name'] ?? '');
        $customer = trim((string) ($opts['customer_name'] ?? ''));
        $job = trim((string) ($opts['job_title'] ?? ''));
        $total = apd_tqt_to_num($opts['total'] ?? null);
        $url = (string) ($opts['url'] ?? '');

        return implode("\n", array(
            'Hi ' . ('' !== $customer ? $customer : 'there') . ',',
            '',
            'Here is your quote from ' . $business . ('' !== $job ? ' for ' . $job : '') . ':',
            $url,
            '',
            'Total: ' . apd_tqt_money($total) . ' (incl. GST if applicable)',
            apd_tqt_estimate_only_line(),
            '',
            '— ' . $business,
        ));
    }
}
