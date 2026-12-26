<?php

namespace App\Services;

class PublicSiteUrl
{
    public static function base(): string
    {
        $url = rtrim((string) config('app.url'), '/');
        $parts = parse_url($url);
        abort_unless(is_array($parts) && in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            && filter_var($url, FILTER_VALIDATE_URL) !== false && isset($parts['host']) && ! isset($parts['user']) && ! isset($parts['pass'])
            && ! isset($parts['query']) && ! isset($parts['fragment'])
            && ! preg_match('/[\\x00-\\x20\\x7f]/', $url) && ! str_contains($url, '\\'), 503);

        return $url;
    }
}
