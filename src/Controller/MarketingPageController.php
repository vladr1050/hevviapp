<?php

declare(strict_types=1);

namespace App\Controller;

use App\Marketing\MarketingPages;
use App\Service\OrderOffer\Oversized\OversizedCargoCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Server-rendered marketing pages for organic search (SSR HTML for crawlers).
 */
final class MarketingPageController extends AbstractController
{
    /** @var array<string, array{src: string, width: int, height: int}> */
    private const array VISUALS = [
        'status' => ['src' => 'images/seo/visual-status.png', 'width' => 1364, 'height' => 778],
        'trucks' => ['src' => 'images/seo/visual-trucks.png', 'width' => 1400, 'height' => 1017],
        'form' => ['src' => 'images/seo/visual-form.png', 'width' => 1372, 'height' => 752],
    ];

    public function __construct(
        private readonly MarketingPages $pages,
    ) {
    }

    #[Route(
        '/{slug}',
        name: 'marketing_lv_legacy',
        requirements: ['slug' => 'paletu-piegade|palesu-parvadajumi|kravu-piegade-latvija|nestandarta-kravu-piegade'],
        methods: ['GET'],
    )]
    public function lvLegacy(string $slug): RedirectResponse
    {
        return $this->redirect('/lv/' . $slug, Response::HTTP_MOVED_PERMANENTLY);
    }

    #[Route(
        '/{lang}/{slug}',
        name: 'marketing_page',
        requirements: [
            'lang' => 'en|lv|lt|et|nl',
            'slug' => 'pallet-delivery|pallet-transport|cargo-delivery|oversized-cargo-delivery|paletu-piegade|palesu-parvadajumi|kravu-piegade-latvija|nestandarta-kravu-piegade|paleciu-pristatymas|paleciu-pervezimas|kroviniu-pristatymas|nestandartiniu-kroviniu-pristatymas|kaubaaluste-vedu|kaubaaluste-transport|kaubavedu|erimoodulise-kauba-vedu|palletlevering|palletransport|vrachtvervoer|exceptioneel-transport',
        ],
        methods: ['GET'],
    )]
    public function page(
        string $lang,
        string $slug,
        TranslatorInterface $translator,
        #[Autowire('%app.registration_open%')] bool $registrationOpen,
    ): Response {
        $intent = $this->pages->intentForSlug($lang, $slug);
        if ($intent === null) {
            throw new NotFoundHttpException();
        }

        return $this->servicePage($lang, $intent, $slug, $translator, $registrationOpen);
    }

    private function servicePage(
        string $lang,
        string $intent,
        string $slug,
        TranslatorInterface $translator,
        bool $registrationOpen,
    ): Response {
        $pageKey = 'pages.' . $intent;
        $params = [
            '%height%' => (string) (int) OversizedCargoCalculator::PALLET_HEIGHT_CM,
            '%weight%' => (string) (int) OversizedCargoCalculator::PALLET_MAX_WEIGHT_KG,
        ];
        $t = static fn (string $key): string => $translator->trans($key, $params, 'seo', $lang);
        $canonical = $this->pages->url($lang, $intent);
        if ($canonical === null) {
            throw new NotFoundHttpException();
        }

        $indexable = $this->pages->isLanguagePublic($lang);

        $faq = [];
        for ($i = 0; $i < 6; ++$i) {
            $faq[] = [
                'q' => $t($pageKey . '.faq.' . $i . '.q'),
                'a' => $t($pageKey . '.faq.' . $i . '.a'),
            ];
        }

        $steps = [];
        for ($i = 0; $i < 4; ++$i) {
            $steps[] = [
                'title' => $t($pageKey . '.steps.' . $i . '.title'),
                'text' => $t($pageKey . '.steps.' . $i . '.text'),
            ];
        }

        $facts = [];
        for ($i = 0; $i < 6; ++$i) {
            $facts[] = [
                'label' => $t($pageKey . '.facts.' . $i . '.label'),
                'value' => $t($pageKey . '.facts.' . $i . '.value'),
            ];
        }

        $chips = [];
        for ($i = 0; $i < 4; ++$i) {
            $chips[] = $t($pageKey . '.chips.' . $i);
        }

        $priceItems = [];
        for ($i = 0; $i < 4; ++$i) {
            $priceItems[] = [
                'title' => $t($pageKey . '.price_items.' . $i . '.title'),
                'text' => $t($pageKey . '.price_items.' . $i . '.text'),
            ];
        }

        $other = [];
        foreach (MarketingPages::INTENTS as $otherIntent) {
            if ($otherIntent === $intent) {
                continue;
            }
            $href = $this->pages->path($lang, $otherIntent);
            if ($href === null) {
                continue;
            }
            $other[] = [
                'href' => $href,
                'title' => $t('service.other.' . $otherIntent . '.title'),
                'text' => $t('service.other.' . $otherIntent . '.text'),
            ];
        }

        $visualKey = $t($pageKey . '.visual');
        $visual = self::VISUALS[$visualKey] ?? null;
        if (\is_array($visual) && $lang !== 'en') {
            $localized = preg_replace('/\.png$/', '-' . $lang . '.png', $visual['src']);
            if (\is_string($localized) && is_file($this->getParameter('kernel.project_dir') . '/public/' . $localized)) {
                $visual['src'] = $localized;
            }
        }
        $heroPanel = 'images/seo/hero-delivery-panel.png';
        if ($lang !== 'en') {
            $localizedPanel = 'images/seo/hero-delivery-panel-' . $lang . '.png';
            if (is_file($this->getParameter('kernel.project_dir') . '/public/' . $localizedPanel)) {
                $heroPanel = $localizedPanel;
            }
        }

        $faqSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $item['a'],
                ],
            ], $faq),
        ];

        return $this->render('public/seo/service_page.html.twig', [
            'lang' => $lang,
            'registration_open' => $registrationOpen,
            'indexable' => $indexable,
            'title' => $t($pageKey . '.title'),
            'meta_description' => $t($pageKey . '.description'),
            'canonical' => $canonical,
            'og_locale' => $this->pages->ogLocale($lang),
            'hreflang' => $indexable ? $this->pages->hreflang($intent) : [],
            'language_alternates' => $this->pages->languageAlternates($lang, $intent),
            'h1' => $t($pageKey . '.h1'),
            'lead' => $t($pageKey . '.lead'),
            'chips' => $chips,
            'cta_label' => $registrationOpen ? $t('cta.quote') : $t('cta.early_access'),
            'visual_key' => $visualKey,
            'visual' => $visual,
            'hero_panel' => $heroPanel,
            'how_title' => $t('service.how_title'),
            'steps' => $steps,
            'facts_title' => $t('service.facts_title'),
            'facts' => $facts,
            'price_title' => $t('service.price_title'),
            'price_items' => $priceItems,
            'faq_title' => $t('service.faq_title'),
            'faq' => $faq,
            'faq_schema' => $faqSchema,
            'other_title' => $t('service.other_title'),
            'other' => $other,
            'final_title' => $registrationOpen ? $t('service.final_quote_title') : $t('service.final_early_title'),
            'final_text' => $registrationOpen ? $t('service.final_quote_text') : $t('service.final_early_text'),
        ]);
    }
}
