<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Server-rendered Latvian marketing pages for organic search (SSR HTML for crawlers).
 */
final class MarketingPageController extends AbstractController
{
    private const string CANONICAL_ORIGIN = 'https://www.hevvi.app';

    /**
     * @return array<string, array{
     *     title: string,
     *     description: string,
     *     h1: string,
     *     intro: string,
     *     sections: list<array{h2: string, body: string}>,
     *     cta: string
     * }>
     */
    private function pages(): array
    {
        return [
            'paletu-piegade' => [
                'title' => 'Palešu piegāde Latvijā 48 stundu laikā | Hevvi',
                'description' => 'Pasūtiet palešu piegādi Latvijā ar Hevvi — no 100 kg, caurspīdīga cena un piegāde līdz 48 stundām. Ērti kā taksometra brauciens.',
                'h1' => 'Palešu piegāde Latvijā',
                'intro' => 'Hevvi palīdz uzņēmumiem ātri pasūtīt palešu piegādi visā Latvijā. Norādiet adresi, izmērus un svaru — saņemiet cenu un rezervējiet pārvadājumu bez garām sarunām ar loģistikas aģentiem.',
                'sections' => [
                    [
                        'h2' => 'Kad nepieciešama palešu piegāde',
                        'body' => 'Palešu piegāde ir piemērota standarta un nestandarta kravām no 100 kg: noliktavu piegādēm, B2B sūtījumiem, būvmateriāliem un iepakotām precēm. Hevvi fokusē rūpēties par maršruta un cenas aprēķinu, lai jūs varētu koncentrēties uz biznesu.',
                    ],
                    [
                        'h2' => 'Kā tas darbojas',
                        'body' => '1) Izveidojiet pieprasījumu portālā. 2) Ievadiet paņemšanas un piegādes adreses, svaru un gabarītus. 3) Saņemiet cenas piedāvājumu. 4) Apstipriniet un sekojiet piegādei. Tipiskais mērķis — piegāde līdz 48 stundām Latvijas teritorijā.',
                    ],
                    [
                        'h2' => 'Kāpēc Hevvi, nevis klasiskais kurjers',
                        'body' => 'Venipak, DPD un Smartposti labi der sīkpaku sūtījumiem. Hevvi ir veidots smagākām un palešu kravām: lielāks svars, lielāki gabarīti un caurspīdīgs cenas aprēķins jau pie pasūtīšanas.',
                    ],
                ],
                'cta' => 'Pasūtīt palešu piegādi',
            ],
            'palesu-parvadajumi' => [
                'title' => 'Palešu pārvadājumi Latvijā | Hevvi',
                'description' => 'Palešu pārvadājumi Latvijā ar Hevvi: ātrs pieprasījums, skaidra cena un piegāde līdz 48 stundām. Ideāli B2B un smagākām kravām.',
                'h1' => 'Palešu pārvadājumi',
                'intro' => 'Meklējat uzticamus palešu pārvadājumus Latvijā? Hevvi savieno kravas nosūtītājus ar pieejamiem pārvadātājiem, lai palešu kravas tiktu nogādātas ātri un ar saprotamu cenu.',
                'sections' => [
                    [
                        'h2' => 'Palešu pārvadājumi uzņēmumiem',
                        'body' => 'Regulāriem piegāžu ritmiem un vienreizējiem sūtījumiem Hevvi ļauj ātri noformēt palešu pārvadājumu bez sarežģītas loģistikas koordinācijas. Piedāvājums tiek veidots pēc maršruta, svara un gabarītiem.',
                    ],
                    [
                        'h2' => 'Kas ietekmē cenu',
                        'body' => 'Cenu ietekmē paņemšanas un piegādes zona, kopējais svars, palešu vietas un tas, vai krava ir nestandarta. Aprēķins notiek automātiski, lai jūs redzētu kopējo summu pirms apstiprinājuma.',
                    ],
                    [
                        'h2' => 'Saistītie pakalpojumi',
                        'body' => 'Papildus palešu pārvadājumiem Hevvi nodrošina arī vispārēju kravu piegādi Latvijā un nestandarta kravu piegādi, kad gabarīti pārsniedz standarta palešu izmēru.',
                    ],
                ],
                'cta' => 'Saņemt cenas piedāvājumu',
            ],
            'kravu-piegade-latvija' => [
                'title' => 'Kravu piegāde Latvijā no 100 kg | Hevvi',
                'description' => 'Kravu piegāde Latvijā ar Hevvi — smagām kravām no 100 kg, piegāde līdz 48 stundām, ērta cena tiešsaistē. Pasūtiet kā taksometru.',
                'h1' => 'Kravu piegāde Latvijā',
                'intro' => 'Hevvi ir platforma smago kravu piegādei Latvijā. Ja jums jānogādā 100 kg+ krava Rīgā, Pierīgā vai citā Latvijas novadā, izveidojiet pieprasījumu un saņemiet cenu dažu soļu laikā.',
                'sections' => [
                    [
                        'h2' => 'Piegāde visā Latvijā',
                        'body' => 'Mēs apkalpojam maršrutus Latvijas teritorijā — no Rīgas un Pierīgas līdz tālākiem novadiem. Norādiet precīzas adreses kartē, lai sistēma atrastu piemērotu zonu un cenu.',
                    ],
                    [
                        'h2' => 'Ērti kā taksometra brauciens',
                        'body' => 'Nav jāzvana vairākiem pārvadātājiem. Hevvi sniedz skaidru piedāvājumu, rēķinu un piegādes statusu vienuviet. Tas samazina laiku no pieprasījuma līdz kravas kustībai.',
                    ],
                    [
                        'h2' => 'Salīdzinājums ar pakomātu tīkliem',
                        'body' => 'Pakomātu un kurjeru tīkli (piemēram, DPD, Venipak, Smartposti) ir lieliski sīkpaku sūtījumiem. Hevvi fokusējas uz smagākām kravām un palešu loģistiku, kur standarta kurjeru ierobežojumi bieži neder.',
                    ],
                ],
                'cta' => 'Pasūtīt kravu piegādi',
            ],
            'nestandarta-kravu-piegade' => [
                'title' => 'Nestandarta kravu piegāde Latvijā | Hevvi',
                'description' => 'Nestandarta kravu piegāde Latvijā: lieli gabarīti, palešu vietas un caurspīdīgs cenas aprēķins. Hevvi — piegāde līdz 48 stundām.',
                'h1' => 'Nestandarta kravu piegāde',
                'intro' => 'Ja krava pārsniedz standarta palešu gabarītus, Hevvi aprēķina cenu pēc palešu vietām un maršruta. Nestandarta kravu piegāde Latvijā kļūst saprotama jau pirms pasūtījuma apstiprināšanas.',
                'sections' => [
                    [
                        'h2' => 'Kas ir nestandarta krava',
                        'body' => 'Nestandarta krava parasti nozīmē, ka garums, platums vai augstums pārsniedz tipisko palešu aploksni (piemēram, 120×80×188 cm). Šādos gadījumos cena tiek balstīta uz aizņemto palešu vietu skaitu, ne tikai uz svaru kilogramos.',
                    ],
                    [
                        'h2' => 'Kā Hevvi rēķina cenu',
                        'body' => 'Sistēma novērtē gabarītus, nosaka palešu vietas un atrisina cenu pēc zonas matricas. Jūs redzat piedāvājumu pirms apstiprinājuma, lai nestandarta krava nebūtu „melnā kaste”.',
                    ],
                    [
                        'h2' => 'Kad izvēlēties Hevvi',
                        'body' => 'Izvēlieties Hevvi, ja jums vajag nestandarta vai palešu kravu piegādi Latvijā ar ātru noformēšanu, skaidru cenu un piegādes mērķi līdz 48 stundām.',
                    ],
                ],
                'cta' => 'Aprēķināt nestandarta kravas cenu',
            ],
        ];
    }

    #[Route(
        '/lv/{slug}',
        name: 'marketing_lv_page',
        requirements: ['slug' => 'paletu-piegade|palesu-parvadajumi|kravu-piegade-latvija|nestandarta-kravu-piegade'],
        methods: ['GET'],
    )]
    public function lvPage(string $slug): Response
    {
        $pages = $this->pages();
        if (!isset($pages[$slug])) {
            throw new NotFoundHttpException();
        }

        $page = $pages[$slug];
        $canonical = self::CANONICAL_ORIGIN . '/lv/' . $slug;

        $related = [];
        foreach ($pages as $otherSlug => $otherPage) {
            if ($otherSlug === $slug) {
                continue;
            }
            $related[] = [
                'slug' => $otherSlug,
                'title' => $otherPage['h1'],
            ];
        }

        return $this->render('public/seo/marketing_page.html.twig', [
            'lang' => 'lv',
            'title' => $page['title'],
            'meta_description' => $page['description'],
            'canonical' => $canonical,
            'hreflang' => [
                ['lang' => 'lv', 'href' => $canonical],
                ['lang' => 'x-default', 'href' => self::CANONICAL_ORIGIN . '/'],
            ],
            'h1' => $page['h1'],
            'intro' => $page['intro'],
            'sections' => $page['sections'],
            'cta_label' => $page['cta'],
            'related' => $related,
            'og_type' => 'website',
        ]);
    }
}
