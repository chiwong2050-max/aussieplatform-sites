<?php
/**
 * Tradie quote tool: small validation helpers, as plain PHP.
 *
 * Ported from the reference build's `src/app/api/utils/validate.ts` so the
 * plugin cleans input the same way. Pure PHP, no WordPress dependency, so it
 * can be unit tested.
 */

if (!function_exists('apd_tqt_clean_str')) {
    /**
     * Trim, cut to a maximum length and return null if nothing is left.
     */
    function apd_tqt_clean_str($value, int $max = 500): ?string
    {
        if (null === $value || is_array($value) || is_object($value)) {
            return null;
        }
        $s = trim((string) $value);
        if (function_exists('mb_substr')) {
            $s = mb_substr($s, 0, $max, 'UTF-8');
        } else {
            $s = substr($s, 0, $max);
        }
        return '' !== $s ? $s : null;
    }
}

if (!function_exists('apd_tqt_clean_num')) {
    /**
     * A number, or the fallback when the value is not one.
     */
    function apd_tqt_clean_num($value, $fallback = 0)
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? $value : $fallback;
        }
        if (is_string($value) && '' !== trim($value)) {
            $clean = preg_replace('/[^0-9.\-]/', '', $value);
            if ('' === $clean || !is_numeric($clean)) {
                return $fallback;
            }
            return (float) $clean;
        }
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }
        return $fallback;
    }
}

if (!function_exists('apd_tqt_is_email')) {
    /**
     * A plain email shape check, capped at 200 characters.
     */
    function apd_tqt_is_email($value): bool
    {
        $s = trim((string) (is_scalar($value) ? $value : ''));
        if ('' === $s || strlen($s) > 200) {
            return false;
        }
        return 1 === preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $s);
    }
}

if (!function_exists('apd_tqt_random_code')) {
    /**
     * A short, share-friendly code. Letters that look like digits are left
     * out so a code is easy to read out loud.
     */
    function apd_tqt_random_code(int $length = 10): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
        $max = strlen($chars) - 1;
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $chars[random_int(0, $max)];
        }
        return $out;
    }
}

if (!function_exists('apd_tqt_slugify')) {
    /**
     * A URL-safe slug: lower case, dashes, no leading or trailing dash.
     */
    function apd_tqt_slugify(string $value): string
    {
        $s = strtolower($value);
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);
        $s = trim((string) $s, '-');
        return substr($s, 0, 60);
    }
}

if (!function_exists('apd_tqt_rate_allow')) {
    /**
     * A simple per-key rate limit. The caller owns the store; this keeps the
     * rule in one testable place. Returns true while the key is under limit
     * for the current window, false once it goes over.
     *
     * @param array  $hits   Store, keyed by string, each {count, reset}.
     * @param string $key    Who is asking (an IP, for example).
     * @param int    $limit  Allowed hits inside the window.
     * @param int    $now    Current unix time.
     * @param int    $window Window length in seconds.
     */
    function apd_tqt_rate_allow(array &$hits, string $key, int $limit, int $now, int $window): bool
    {
        if ($limit <= 0) {
            return false;
        }
        $entry = isset($hits[$key]) && is_array($hits[$key]) ? $hits[$key] : null;
        if (!$entry || !isset($entry['reset']) || (int) $entry['reset'] < $now) {
            $hits[$key] = array('count' => 1, 'reset' => $now + $window);
            return true;
        }
        $entry['count'] = (int) $entry['count'] + 1;
        $hits[$key] = $entry;
        return $entry['count'] <= $limit;
    }
}

if (!function_exists('apd_tqt_profanity_words')) {
    /**
     * The rude-word list used to hide words from public pages and flag them.
     *
     * @return array<int,string>
     */
    function apd_tqt_profanity_words(): array
    {
        return array(
            'arsehole', 'asshole', 'bastard', 'bitch', 'bollocks', 'bugger', 'bullshit',
            'cock', 'cunt', 'damn', 'dickhead', 'fuck', 'fuk', 'motherfucker', 'nigger',
            'piss', 'prick', 'shit', 'slut', 'twat', 'wanker', 'whore',
        );
    }
}

if (!function_exists('apd_tqt_contains_profanity')) {
    /**
     * True if the text holds a rude word (whole word, case-insensitive).
     */
    function apd_tqt_contains_profanity($text): bool
    {
        $s = strtolower((string) (is_scalar($text) ? $text : ''));
        if ('' === $s) {
            return false;
        }
        foreach (apd_tqt_profanity_words() as $word) {
            if (1 === preg_match('/\b' . preg_quote($word, '/') . '\b/', $s)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('apd_tqt_mask_profanity')) {
    /**
     * Replace rude words with same-length asterisks, so a public page never
     * shows them but an admin can still see something was written.
     */
    function apd_tqt_mask_profanity($text): string
    {
        $s = (string) (is_scalar($text) ? $text : '');
        foreach (apd_tqt_profanity_words() as $word) {
            $s = preg_replace_callback(
                '/\b' . preg_quote($word, '/') . '\b/i',
                static function (array $m): string {
                    $len = function_exists('mb_strlen') ? mb_strlen($m[0], 'UTF-8') : strlen($m[0]);
                    return str_repeat('*', $len);
                },
                $s
            );
        }
        return $s;
    }
}

if (!function_exists('apd_tqt_is_rude_search')) {
    /**
     * True if a search query is rude. The UI shows "no matches" and never
     * echoes it back.
     */
    function apd_tqt_is_rude_search($text): bool
    {
        return apd_tqt_contains_profanity($text);
    }
}
