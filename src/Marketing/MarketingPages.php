<?php

declare(strict_types=1);

namespace App\Marketing;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Language-specific SEO service URLs. Dutch stays unpublished unless NL_SEO_PUBLISHED is true.
 */
final class MarketingPages
{
    public const string CANONICAL_ORIGIN = 'https://www.hevvi.app';

    public const string INTENT_PALLET_DELIVERY = 'pallet_delivery';

    public const string INTENT_PALLET_TRANSPORT = 'pallet_transport';

    public const string INTENT_CARGO_DELIVERY = 'cargo_delivery';

    public const string INTENT_OVERSIZED_CARGO = 'oversized_cargo';

    /** @var list<string> */
    public const array INTENTS = [
        self::INTENT_PALLET_DELIVERY,
        self::INTENT_PALLET_TRANSPORT,
        self::INTENT_CARGO_DELIVERY,
        self::INTENT_OVERSIZED_CARGO,
    ];

    /** @var list<string> */
    public const array LANGUAGES = ['en', 'lv', 'lt', 'et', 'nl'];

    /** @var array<string, array<string, string>> */
    private const array SLUGS = [
        'en' => [
            self::INTENT_PALLET_DELIVERY => 'pallet-delivery',
            self::INTENT_PALLET_TRANSPORT => 'pallet-transport',
            self::INTENT_CARGO_DELIVERY => 'cargo-delivery',
            self::INTENT_OVERSIZED_CARGO => 'oversized-cargo-delivery',
        ],
        'lv' => [
            self::INTENT_PALLET_DELIVERY => 'paletu-piegade',
            self::INTENT_PALLET_TRANSPORT => 'palesu-parvadajumi',
            self::INTENT_CARGO_DELIVERY => 'kravu-piegade-latvija',
            self::INTENT_OVERSIZED_CARGO => 'nestandarta-kravu-piegade',
        ],
        'lt' => [
            self::INTENT_PALLET_DELIVERY => 'paleciu-pristatymas',
            self::INTENT_PALLET_TRANSPORT => 'paleciu-pervezimas',
            self::INTENT_CARGO_DELIVERY => 'kroviniu-pristatymas',
            self::INTENT_OVERSIZED_CARGO => 'nestandartiniu-kroviniu-pristatymas',
        ],
        'et' => [
            self::INTENT_PALLET_DELIVERY => 'kaubaaluste-vedu',
            self::INTENT_PALLET_TRANSPORT => 'kaubaaluste-transport',
            self::INTENT_CARGO_DELIVERY => 'kaubavedu',
            self::INTENT_OVERSIZED_CARGO => 'erimoodulise-kauba-vedu',
        ],
        'nl' => [
            self::INTENT_PALLET_DELIVERY => 'palletlevering',
            self::INTENT_PALLET_TRANSPORT => 'palletransport',
            self::INTENT_CARGO_DELIVERY => 'vrachtvervoer',
            self::INTENT_OVERSIZED_CARGO => 'exceptioneel-transport',
        ],
    ];

    /** @var array<string, string> */
    private const array OG_LOCALES = [
        'en' => 'en_US',
        'lv' => 'lv_LV',
        'lt' => 'lt_LT',
        'et' => 'et_EE',
        'nl' => 'nl_NL',
    ];

    public function __construct(
        #[Autowire('%app.nl_seo_published%')]
        private readonly bool $nlSeoPublished,
    ) {
    }

    public function isNlPublished(): bool
    {
        return $this->nlSeoPublished;
    }

    public function isKnownLanguage(string $lang): bool
    {
        return isset(self::SLUGS[$lang]);
    }

    public function isLanguagePublic(string $lang): bool
    {
        if (!$this->isKnownLanguage($lang)) {
            return false;
        }

        return $lang !== 'nl' || $this->nlSeoPublished;
    }

    /** @return list<string> */
    public function publicLanguages(): array
    {
        $langs = [];
        foreach (self::LANGUAGES as $lang) {
            if ($this->isLanguagePublic($lang)) {
                $langs[] = $lang;
            }
        }

        return $langs;
    }

    public function slug(string $lang, string $intent): ?string
    {
        return self::SLUGS[$lang][$intent] ?? null;
    }

    public function intentForSlug(string $lang, string $slug): ?string
    {
        $map = self::SLUGS[$lang] ?? null;
        if ($map === null) {
            return null;
        }

        $intent = array_search($slug, $map, true);

        return $intent === false ? null : $intent;
    }

    public function path(string $lang, string $intent): ?string
    {
        $slug = $this->slug($lang, $intent);

        return $slug === null ? null : '/' . $lang . '/' . $slug;
    }

    public function url(string $lang, string $intent): ?string
    {
        $path = $this->path($lang, $intent);

        return $path === null ? null : self::CANONICAL_ORIGIN . $path;
    }

    public function ogLocale(string $lang): string
    {
        return self::OG_LOCALES[$lang] ?? 'en_US';
    }

    /**
     * @return list<array{lang: string, href: string}>
     */
    public function hreflang(string $intent): array
    {
        $items = [];
        foreach ($this->publicLanguages() as $lang) {
            $url = $this->url($lang, $intent);
            if ($url !== null) {
                $items[] = ['lang' => $lang, 'href' => $url];
            }
        }

        $xDefault = $this->url('en', $intent);
        if ($xDefault !== null) {
            $items[] = ['lang' => 'x-default', 'href' => $xDefault];
        }

        return $items;
    }

    /**
     * @return list<array{lang: string, href: string, current: bool}>
     */
    public function languageAlternates(string $currentLang, string $intent): array
    {
        $items = [];
        foreach (self::LANGUAGES as $lang) {
            if ($lang !== $currentLang && !$this->isLanguagePublic($lang)) {
                continue;
            }
            $path = $this->path($lang, $intent);
            if ($path === null) {
                continue;
            }
            $items[] = [
                'lang' => $lang,
                'href' => $path,
                'current' => $lang === $currentLang,
            ];
        }

        return $items;
    }

    /**
     * @return list<array{intent: string, path: string}>
     */
    public function footerLinks(string $lang): array
    {
        $links = [];
        foreach (self::INTENTS as $intent) {
            $path = $this->path($lang, $intent);
            if ($path !== null) {
                $links[] = ['intent' => $intent, 'path' => $path];
            }
        }

        return $links;
    }

    /**
     * @return list<string>
     */
    public function sitemapPaths(): array
    {
        $paths = ['/'];
        foreach ($this->publicLanguages() as $lang) {
            foreach (self::INTENTS as $intent) {
                $path = $this->path($lang, $intent);
                if ($path !== null) {
                    $paths[] = $path;
                }
            }
        }

        return $paths;
    }
}
