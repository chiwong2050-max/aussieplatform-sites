<?php
/**
 * FAQ items for generated business sites. Built only from real owner data.
 * Missing facts are skipped. No invented prices, credentials or reviews.
 */

if (!function_exists('apd_sites_faq_items')) {
    /**
     * @return list<array{id:string,q:string,a:string}>
     */
    function apd_sites_faq_items(array $data): array
    {
        $name = trim((string) ($data['business_name'] ?? $data['name'] ?? ''));
        if ('' === $name) {
            $name = 'This business';
        }
        $suburb = trim((string) ($data['suburb'] ?? ''));
        $area   = trim((string) ($data['service_area'] ?? ''));
        $phone  = trim((string) ($data['phone'] ?? ''));
        $email  = trim((string) ($data['email'] ?? ''));
        $hours  = trim((string) ($data['hours'] ?? ''));
        $langs  = trim((string) ($data['languages'] ?? $data['languages_spoken'] ?? ''));

        $services = array();
        if (!empty($data['services']) && is_array($data['services'])) {
            foreach ($data['services'] as $row) {
                $title = is_array($row) ? trim((string) ($row['title'] ?? '')) : trim((string) $row);
                if ('' !== $title) {
                    $services[] = $title;
                }
            }
        }

        $items = array();

        if ($services) {
            $list = apd_sites_faq_list($services);
            $items[] = array(
                'id' => 'services',
                'q'  => 'What services does ' . $name . ' offer?',
                'a'  => $name . ' offers ' . $list . '.',
            );
        }

        if ('' !== $area || '' !== $suburb) {
            $where = '' !== $area ? $area : $suburb;
            $items[] = array(
                'id' => 'area',
                'q'  => 'Where does ' . $name . ' work?',
                'a'  => $name . ' works in ' . $where . '.',
            );
        }

        $contact = array();
        if ('' !== $phone) {
            $contact[] = 'call ' . $phone;
        }
        if ('' !== $email) {
            $contact[] = 'email ' . $email;
        }
        if ($contact) {
            $items[] = array(
                'id' => 'book',
                'q'  => 'How do I book or get in touch with ' . $name . '?',
                'a'  => 'You can ' . apd_sites_faq_list($contact) . ' to ask about a time that suits you.',
            );
        }

        if ('' !== $hours) {
            $items[] = array(
                'id' => 'hours',
                'q'  => 'What are the opening hours for ' . $name . '?',
                'a'  => 'Hours are ' . $hours . '. Get in touch if you need a time outside the usual hours.',
            );
        }

        $mobile = apd_sites_faq_mentions_mobile($data);
        if ($mobile) {
            $items[] = array(
                'id' => 'mobile',
                'q'  => 'Does ' . $name . ' offer mobile or home visits?',
                'a'  => 'Yes. ' . $name . ' offers mobile or home visits. Get in touch to check whether a visit can be arranged in your area.',
            );
        }

        if ('' !== $langs) {
            $items[] = array(
                'id' => 'languages',
                'q'  => 'What languages are spoken at ' . $name . '?',
                'a'  => $name . ' has noted the following languages: ' . $langs . '.',
            );
        }

        if ($services || '' !== $phone || '' !== $email) {
            $items[] = array(
                'id' => 'first-visit',
                'q'  => 'What should I expect at a first visit?',
                'a'  => 'Get in touch to book a time that suits you. Share any questions or needs when you make contact so the visit can be planned comfortably. Wear comfortable clothing, and mention any injuries or areas to be careful with.',
            );
        }

        if (count($items) > 8) {
            $items = array_slice($items, 0, 8);
        }
        return $items;
    }
}

if (!function_exists('apd_sites_faq_list')) {
    /**
     * Natural English list: "a, b and c".
     */
    function apd_sites_faq_list(array $parts): string
    {
        $parts = array_values(array_filter(array_map('trim', $parts), static function ($p) {
            return '' !== $p;
        }));
        $n = count($parts);
        if (0 === $n) {
            return '';
        }
        if (1 === $n) {
            return $parts[0];
        }
        if (2 === $n) {
            return $parts[0] . ' and ' . $parts[1];
        }
        $last = array_pop($parts);
        return implode(', ', $parts) . ' and ' . $last;
    }
}

if (!function_exists('apd_sites_faq_mentions_mobile')) {
    function apd_sites_faq_mentions_mobile(array $data): bool
    {
        $hay = strtolower((string) ($data['hero_heading'] ?? '') . ' ' . (string) ($data['hero_sub'] ?? '') . ' ' . (string) ($data['about'] ?? '') . ' ' . (string) ($data['service_area'] ?? ''));
        if (!empty($data['services']) && is_array($data['services'])) {
            foreach ($data['services'] as $row) {
                if (is_array($row)) {
                    $hay .= ' ' . (string) ($row['title'] ?? '') . ' ' . (string) ($row['text'] ?? '');
                } else {
                    $hay .= ' ' . (string) $row;
                }
            }
        }
        return (bool) preg_match('/\b(mobile|home visit|home visits|house call|at home|mobile visit)\b/i', $hay);
    }
}

if (!function_exists('apd_sites_faq_heading')) {
    function apd_sites_faq_heading(): string
    {
        return 'Frequently asked questions';
    }
}

if (!function_exists('apd_sites_faq_html')) {
    /**
     * Visible FAQ block. $heading_tag is h1 on the /faq/ page and h2 on the main page.
     */
    function apd_sites_faq_html(array $items, string $heading = '', string $heading_tag = 'h2'): string
    {
        if (!$items) {
            return '';
        }
        $heading = '' !== $heading ? $heading : apd_sites_faq_heading();
        $tag     = in_array($heading_tag, array('h1', 'h2'), true) ? $heading_tag : 'h2';
        $esc     = function_exists('apd_site_escape') ? 'apd_site_escape' : 'htmlspecialchars';
        $html    = '<section class="apd-faq" id="faq">';
        $html   .= '<' . $tag . '>' . $esc($heading) . '</' . $tag . '>';
        foreach ($items as $item) {
            $q = (string) ($item['q'] ?? '');
            $a = (string) ($item['a'] ?? '');
            if ('' === $q || '' === $a) {
                continue;
            }
            $html .= '<div class="apd-faq-item">';
            $html .= '<h3>' . $esc($q) . '</h3>';
            $html .= '<p>' . $esc($a) . '</p>';
            $html .= '</div>';
        }
        $html .= '</section>';
        $html .= '<style>'
            . '.apd-faq{max-width:760px;margin:2.5rem auto;padding:0 1.25rem 2rem;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#1f2937}'
            . '.apd-faq h1,.apd-faq h2{font-size:1.5rem;margin:0 0 1rem;line-height:1.3}'
            . '.apd-faq-item{margin:0 0 1.1rem;padding:0 0 1.1rem;border-bottom:1px solid #e5e7eb}'
            . '.apd-faq-item:last-child{border-bottom:0;padding-bottom:0}'
            . '.apd-faq-item h3{font-size:1.05rem;margin:0 0 .35rem;line-height:1.35}'
            . '.apd-faq-item p{margin:0;line-height:1.55;color:#374151}'
            . '</style>';
        return $html;
    }
}

if (!function_exists('apd_sites_faq_schema')) {
    /**
     * FAQPage graph node. Empty array when there is nothing to publish.
     */
    function apd_sites_faq_schema(array $items, string $page_url = ''): array
    {
        $entities = array();
        foreach ($items as $item) {
            $q = trim((string) ($item['q'] ?? ''));
            $a = trim((string) ($item['a'] ?? ''));
            if ('' === $q || '' === $a) {
                continue;
            }
            $entities[] = array(
                '@type'          => 'Question',
                'name'           => $q,
                'acceptedAnswer' => array(
                    '@type' => 'Answer',
                    'text'  => $a,
                ),
            );
        }
        if (!$entities) {
            return array();
        }
        $node = array(
            '@type'      => 'FAQPage',
            'mainEntity' => $entities,
        );
        if ('' !== $page_url) {
            $node['@id'] = $page_url . '#faq';
            $node['url'] = $page_url;
        }
        return $node;
    }
}
