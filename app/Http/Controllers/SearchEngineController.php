<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SearchEngineController
{
    public function sitemap(): Response
    {
        // The portfolio is a single-page website; section anchors are not separate pages.
        $home = htmlspecialchars($this->siteUrl().'/', ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return response('<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>'.$home.'</loc></url></urlset>'."\n")
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=300');
    }

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow: /admin/\nDisallow: /chat\nSitemap: ".$this->siteUrl()."/sitemap.xml\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=300');
    }

    private function siteUrl(): string
    {
        $url = rtrim((string) config('app.url'), '/');
        $parts = parse_url($url);
        abort_unless(is_array($parts) && in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            && isset($parts['host']) && ! isset($parts['user']) && ! isset($parts['pass'])
            && ! isset($parts['query']) && ! isset($parts['fragment'])
            && ! preg_match('/[\r\n]/', $url), 503);

        return $url;
    }
}
