<?php

declare(strict_types=1);

namespace App\Controller;

use App\Marketing\MarketingPages;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Crawlability endpoints for search engines (robots.txt + sitemap.xml).
 */
final class SeoController extends AbstractController
{
    public function __construct(
        private readonly MarketingPages $pages,
    ) {
    }

    #[Route('/robots.txt', name: 'seo_robots', methods: ['GET'])]
    public function robots(): Response
    {
        $allows = ["Allow: /"];
        foreach ($this->pages->publicLanguages() as $lang) {
            $allows[] = 'Allow: /' . $lang . '/';
        }

        $body = "User-agent: *\n" . implode("\n", $allows) . <<<'TXT'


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
        $lastmod = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d');

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($this->pages->sitemapPaths() as $path) {
            $loc = MarketingPages::CANONICAL_ORIGIN . ($path === '/' ? '/' : $path);
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . htmlspecialchars($loc, ENT_XML1) . '</loc>';
            $xml[] = '    <lastmod>' . $lastmod . '</lastmod>';
            $xml[] = '    <changefreq>weekly</changefreq>';
            $xml[] = '    <priority>' . ($path === '/' ? '1.0' : '0.9') . '</priority>';
            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return new Response(implode("\n", $xml) . "\n", Response::HTTP_OK, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
