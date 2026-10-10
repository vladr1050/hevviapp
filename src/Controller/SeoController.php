<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Crawlability endpoints for search engines (robots.txt + sitemap.xml).
 */
final class SeoController extends AbstractController
{
    private const string CANONICAL_ORIGIN = 'https://www.hevvi.app';

    #[Route('/robots.txt', name: 'seo_robots', methods: ['GET'])]
    public function robots(): Response
    {
        $body = <<<TXT
User-agent: *
Allow: /
Allow: /lv/

Disallow: /admin
Disallow: /api/
Disallow: /user/
Disallow: /carrier/
Disallow: /files/
Disallow: /logout
Disallow: /login
Disallow: /registration

Sitemap: https://www.hevvi.app/sitemap.xml

TXT;

        return new Response($body, Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    #[Route('/sitemap.xml', name: 'seo_sitemap', methods: ['GET'])]
    public function sitemap(): Response
    {
        $urls = [
            ['loc' => '/', 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => '/lv/paletu-piegade', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => '/lv/palesu-parvadajumi', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => '/lv/kravu-piegade-latvija', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => '/lv/nestandarta-kravu-piegade', 'changefreq' => 'weekly', 'priority' => '0.9'],
        ];

        $lastmod = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d');

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($urls as $url) {
            $loc = self::CANONICAL_ORIGIN . $url['loc'];
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . htmlspecialchars($loc, ENT_XML1) . '</loc>';
            $xml[] = '    <lastmod>' . $lastmod . '</lastmod>';
            $xml[] = '    <changefreq>' . $url['changefreq'] . '</changefreq>';
            $xml[] = '    <priority>' . $url['priority'] . '</priority>';
            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return new Response(implode("\n", $xml) . "\n", Response::HTTP_OK, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
