<?php
/**
 * The privacy policy text, including the advertising and cookie parts, as
 * plain data. Pure PHP, no WordPress dependency, so it can be unit tested.
 *
 * The WordPress layer (wp/privacy.php) renders these sections through the
 * directory's own apd_layout(), so every site that loads this plugin serves
 * the same policy. Only statements that are true for the live site belong
 * here: no invented claims, no hidden text.
 */

if (!function_exists('apd_site_privacy_last_updated')) {
    /**
     * The real date this policy text last changed.
     */
    function apd_site_privacy_last_updated(): string
    {
        return '13 December 2026';
    }
}

if (!function_exists('apd_site_privacy_support_email')) {
    /**
     * The support address shown in the policy's Contact line. Follows the
     * brand domain, so a second brand gets its own address.
     */
    function apd_site_privacy_support_email(): string
    {
        $domain = function_exists('apd_sites_domain') ? trim((string) apd_sites_domain()) : '';
        if ('' === $domain) {
            $domain = 'aussieplatform.app';
        }
        return 'support@' . $domain;
    }
}

if (!function_exists('apd_site_privacy_intro')) {
    /**
     * The one-line summary shown under the page heading.
     */
    function apd_site_privacy_intro(): string
    {
        return 'We collect as little as we need and follow the Australian Privacy Principles.';
    }
}

if (!function_exists('apd_site_privacy_sections')) {
    /**
     * The policy, section by section. Each section is a heading (plain text)
     * and an HTML body that only ever contains our own fixed links plus the
     * escaped support address.
     *
     * @return array<int,array{heading:string,html:string}>
     */
    function apd_site_privacy_sections(string $support_email, string $contact_url): array
    {
        $e = static function (string $value): string {
            return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $link = static function (string $href, string $text, bool $external = true) use ($e): string {
            $attrs = $external ? ' target="_blank" rel="noopener nofollow"' : '';
            return '<a href="' . $e($href) . '"' . $attrs . '>' . $e($text) . '</a>';
        };
        $mail = $link('mailto:' . $support_email, $support_email, false);

        return array(
            array(
                'heading' => 'What we collect',
                'html'    => '<p><b>Account:</b> your name, email and a securely hashed password, or your Google account name and email if you sign in with Google.<br>'
                    . '<b>Listings:</b> the business details you enter. Phone, website, email, address, ABN, licence number, description and logo are <b>shown publicly</b> on your listing.<br>'
                    . '<b>Reports:</b> what you tell us, and a one-way scrambled version of your IP address to stop abuse.<br>'
                    . '<b>Analytics:</b> cookie-free, anonymous visit counts (self-hosted Umami).</p>',
            ),
            array(
                'heading' => 'How we use it',
                'html'    => '<p>To run the directory, review listings, handle reports and keep the site safe. '
                    . 'We don\'t sell your information, and we don\'t use your account or listing details to target ads.</p>',
            ),
            array(
                'heading' => 'Your choices',
                'html'    => '<p>You can edit or delete your listings any time from My listings. '
                    . 'To delete your account, use the feedback button or email us and we\'ll remove it.</p>',
            ),
            array(
                'heading' => 'Advertising and cookies',
                'html'    => '<p>This site may show advertising served by Google AdSense. '
                    . 'Some pages also carry clearly labelled Amazon affiliate links.</p>'
                    . '<p>Third-party vendors, including Google, use cookies (and similar technologies) to serve ads based on a person\'s prior visits to this website or other websites. '
                    . 'Google\'s use of advertising cookies enables it and its partners to serve ads based on your visit to this site and/or other sites on the Internet.</p>'
                    . '<p>You can opt out of personalised advertising by visiting ' . $link('https://adssettings.google.com/', 'Google Ads Settings')
                    . ', and you can opt out of some third-party vendors\' use of cookies for personalised advertising at '
                    . $link('https://www.aboutads.info/choices/', 'aboutads.info')
                    . ' or ' . $link('https://optout.networkadvertising.org/', 'optout.networkadvertising.org') . '. '
                    . 'You can read how Google uses information from sites or apps that use its services at '
                    . $link('https://policies.google.com/technologies/partner-sites', 'How Google uses information from sites or apps that use our services')
                    . ', and read ' . $link('https://policies.google.com/technologies/ads', 'Google\'s advertising policies') . '.</p>'
                    . '<p>You can also block or delete cookies in your browser settings. If you do, some features may work less well.</p>',
            ),
            array(
                'heading' => 'Cookies and similar technologies',
                'html'    => '<p>Here is what the site stores on your device, and why:</p>'
                    . '<ul>'
                    . '<li><b>Signing in and safety:</b> cookies that keep you signed in and help protect forms from abuse. Without them you would have to sign in again as you move around the site.</li>'
                    . '<li><b>Your settings:</b> small files that remember the language you chose, so pages open the way you left them.</li>'
                    . '<li><b>Analytics:</b> our visitor counts use no cookies at all. They are anonymous, and we cannot tell who you are.</li>'
                    . '<li><b>Advertising:</b> Google and its partners may set advertising cookies so they can show ads based on your visits to this and other sites.</li>'
                    . '<li><b>Offline storage:</b> the site keeps a cached copy of some pages and files on your device so it loads faster and still opens when you are offline.</li>'
                    . '</ul>',
            ),
            array(
                'heading' => 'Visitors in the EEA, the UK and Switzerland',
                'html'    => '<p>If you are in the European Economic Area, the United Kingdom or Switzerland, '
                    . 'we only use advertising cookies and show personalised (interest-based) ads after you have given your consent, where the law requires it.</p>',
            ),
            array(
                'heading' => 'Storage',
                'html'    => '<p>Data is stored on our own server. We use reasonable security measures, but no system is perfectly secure.</p>',
            ),
            array(
                'heading' => 'Contact',
                'html'    => '<p>Questions about privacy? Email ' . $mail . ' or use our '
                    . $link($contact_url, 'Contact page', false) . '.</p>',
            ),
        );
    }
}
