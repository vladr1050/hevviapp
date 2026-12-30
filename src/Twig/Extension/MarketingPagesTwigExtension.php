<?php

declare(strict_types=1);

namespace App\Twig\Extension;

use App\Marketing\MarketingPages;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class MarketingPagesTwigExtension extends AbstractExtension
{
    public function __construct(
        private readonly MarketingPages $marketingPages,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('seo_footer_links', $this->footerLinks(...)),
            new TwigFunction('seo_nl_published', $this->marketingPages->isNlPublished(...)),
        ];
    }

    /**
     * @return list<array{intent: string, path: string}>
     */
    public function footerLinks(string $lang): array
    {
        if (!$this->marketingPages->isKnownLanguage($lang) || ($lang === 'nl' && !$this->marketingPages->isNlPublished())) {
            $lang = 'en';
        }

        return $this->marketingPages->footerLinks($lang);
    }
}
