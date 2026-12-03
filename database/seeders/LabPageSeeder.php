<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Lab\LabCategory;
use App\Lab\LabTest;
use Illuminate\Database\Seeder;

/**
 * Podstrona „Laboratorium Vilab" wg makiety A3, razem z katalogiem badań.
 *
 * Ceny są puste celowo: na makiecie wszystkie mają dopisek „do
 * potwierdzenia", a wpisanie zmyślonej kwoty na stronie przychodni
 * byłoby gorsze niż jej brak.
 */
class LabPageSeeder extends Seeder
{
    public const SLUG = 'laboratorium-vilab';

    private const PHONE = '84 664 22 49';

    private const HOURS = '7:00–9:30';

    public function run(): void
    {
        $this->tests();

        $content = [
            $this->header(),
            $this->catalog(),
            $this->audience(),
            $this->preparation(),
            $this->practical(),
            $this->easyRead(),
            $this->cta(),
        ];

        Page::query()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'title' => 'Laboratorium Vilab',
                'status' => PageStatus::Published,
                'published_at' => now()->subDay(),
                'meta_title' => 'Laboratorium Vilab – badania w Tomaszowie Lubelskim',
                'meta_description' => 'Badania laboratoryjne w budynku Poradni Rodzinnej, '
                    .'ul. Janusza Petera 3. Pobrania '.self::HOURS.'. Na skierowanie '
                    .'w ramach NFZ oraz odpłatnie.',
                'content' => $content,
                'published_content' => $content,
            ],
        );
    }

    /** Najczęściej wybierane badania z makiety. */
    private function tests(): void
    {
        $tests = [
            ['Morfologia krwi', LabCategory::Blood, 'krew', '1 dzień roboczy', true, 10],
            ['OB (odczyn Biernackiego)', LabCategory::Blood, 'krew', '1 dzień roboczy', true, 20],
            ['Czas protrombinowy (PT, INR)', LabCategory::Coagulation, 'osocze', '1 dzień roboczy', true, 30],
            ['D-dimery', LabCategory::Coagulation, 'osocze', '1 dzień roboczy', true, 40],
            ['Badanie ogólne moczu z osadem', LabCategory::Urine, 'mocz', '1 dzień roboczy', true, 50],
            ['Glukoza na czczo', LabCategory::Diabetes, 'krew', '1 dzień roboczy', false, 60],
            ['Hemoglobina glikowana (HbA1c)', LabCategory::Diabetes, 'krew', '2 dni robocze', false, 70],
            ['TSH', LabCategory::Thyroid, 'krew', '1 dzień roboczy', false, 80],
            ['FT3 i FT4', LabCategory::Thyroid, 'krew', '2 dni robocze', false, 90],
            ['Lipidogram', LabCategory::Biochemistry, 'krew', '1 dzień roboczy', false, 100],
            ['Kreatynina z eGFR', LabCategory::Biochemistry, 'krew', '1 dzień roboczy', false, 110],
            ['Żelazo i ferrytyna', LabCategory::Vitamins, 'krew', '2 dni robocze', false, 120],
            ['Witamina D (25-OH)', LabCategory::Vitamins, 'krew', '3 dni robocze', false, 130],
            ['Badanie kału na krew utajoną', LabCategory::Stool, 'kał', '2 dni robocze', false, 140],
            ['CRP (białko C-reaktywne)', LabCategory::Infections, 'krew', '1 dzień roboczy', false, 150],
            ['PSA całkowite', LabCategory::Tumor, 'krew', '2 dni robocze', false, 160],
            ['Kwas moczowy', LabCategory::Other, 'krew', '1 dzień roboczy', false, 170],
        ];

        foreach ($tests as [$name, $category, $material, $turnaround, $popular, $position]) {
            LabTest::query()->updateOrCreate(
                ['name' => $name],
                [
                    'category' => $category,
                    'material' => $material,
                    'turnaround' => $turnaround,
                    // Cennik laboratorium nie jest jeszcze potwierdzony.
                    'price' => null,
                    'popular' => $popular,
                    'position' => $position,
                ],
            );
        }
    }

    /** @return array<string, mixed> */
    private function header(): array
    {
        return $this->block('page-header', [
            'eyebrow' => 'Laboratorium diagnostyczne',
            'heading' => 'Laboratorium Vilab',
            'lead' => 'Badania laboratoryjne na miejscu — w budynku Poradni Rodzinnej, '
                .'ul. Janusza Petera 3 w Tomaszowie Lubelskim.',
            'badges' => [
                ['icon' => 'shield', 'text' => 'NFZ – na skierowanie'],
                ['icon' => 'check', 'text' => 'Odpłatnie – bez skierowania'],
                ['icon' => 'clock', 'text' => 'Pobrania '.self::HOURS],
            ],
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink('Badania i ceny', '#badania'),
        ]);
    }

    /** @return array<string, mixed> */
    private function catalog(): array
    {
        return $this->block('lab-catalog', [
            'heading' => 'Badania i ceny',
            'lead' => 'Wyszukaj badanie i sprawdź materiał, czas oczekiwania na wynik '
                .'oraz cenę badania bez skierowania.',
            'search_label' => 'Wyszukaj badanie',
            'search_placeholder' => 'np. morfologia, TSH, witamina D',
            'show_popular' => true,
            'note' => 'Na skierowanie lekarza (NFZ) badania są bezpłatne. Ceny dotyczą badań '
                .'odpłatnych, bez skierowania. Część badań specjalistycznych realizuje '
                .'laboratorium partnerskie.',
            'price_list' => $this->urlLink('Cennik badań (PDF) – wkrótce', '#cennik'),
        ]);
    }

    /** @return array<string, mixed> */
    private function audience(): array
    {
        return $this->block('cards', [
            'heading' => 'Dla kogo',
            'lead' => '',
            'badges' => [],
            'items' => [
                [
                    'icon' => 'shield',
                    'title' => 'Pacjenci Poradni',
                    'text' => 'Na skierowanie lekarza, w ramach NFZ.',
                ],
                [
                    'icon' => 'people',
                    'title' => 'Osoby prywatne',
                    'text' => 'Badania odpłatnie, bez skierowania.',
                ],
                [
                    'icon' => 'lab',
                    'title' => 'Inne placówki medyczne',
                    'text' => 'Laboratorium wykonuje badania także dla innych zakładów '
                        .'opieki zdrowotnej.',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function preparation(): array
    {
        return $this->block('faq', [
            'heading' => 'Jak przygotować się do badań',
            'items' => [
                [
                    'question' => 'Jak przygotować się do pobrania krwi?',
                    'answer' => $this->richText(
                        'Krew pobieramy rano, w godzinach '.self::HOURS.'.',
                        [
                            'Na czczo 8–12 godzin. Można pić niegazowaną wodę.',
                            'Dzień wcześniej bez alkoholu i intensywnego wysiłku.',
                            'Leki przyjmowane na stałe – zgodnie z zaleceniem lekarza.',
                        ],
                    ),
                ],
                [
                    'question' => 'Jak przygotować badanie moczu?',
                    'answer' => $this->richText(
                        'Szczegóły przygotowania potwierdzamy w rejestracji. '
                            .'Zadzwoń pod '.self::PHONE.'.',
                    ),
                ],
                [
                    'question' => 'Kiedy odbiorę wynik?',
                    'answer' => $this->richText(
                        'Czas oczekiwania podajemy przy każdym badaniu w katalogu wyżej. '
                            .'Wyniki odbiera się w rejestracji.',
                    ),
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function practical(): array
    {
        return $this->block('list-cards', [
            'heading' => 'Dobrze wiedzieć',
            'lead' => '',
            'items' => [
                [
                    'icon' => 'clock',
                    'title' => 'Godziny pobrań',
                    'bullets' => self::HOURS."\nod poniedziałku do piątku",
                    'note' => 'Godziny do potwierdzenia z laboratorium.',
                ],
                [
                    'icon' => 'phone',
                    'title' => 'Rejestracja',
                    'bullets' => self::PHONE."\nrejestracja telefoniczna",
                    'note' => 'Nie prowadzimy zapisów online.',
                ],
                [
                    'icon' => 'accessibility',
                    'title' => 'Dostępność placówki',
                    'bullets' => "podjazd przy wejściu\ngabinety na parterze\n"
                        ."toaleta dla osób z niepełnosprawnościami\npętla indukcyjna w rejestracji",
                    'note' => '',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function easyRead(): array
    {
        return $this->block('easy-read', [
            'heading' => 'Laboratorium w tekście łatwym do czytania',
            'items' => [
                ['icon' => 'document', 'text' => 'Lekarz daje Ci skierowanie na badanie.'],
                ['icon' => 'clock', 'text' => 'Przychodzisz rano, między 7:00 a 9:30.'],
                ['icon' => 'drop', 'text' => 'Pielęgniarka pobiera Ci krew. To trwa krótko.'],
                ['icon' => 'check', 'text' => 'Na skierowanie badanie jest za darmo.'],
                ['icon' => 'people', 'text' => 'Wynik odbierasz w rejestracji.'],
            ],
            'link' => $this->urlLink('Wszystkie teksty łatwe do czytania', '#etr'),
        ]);
    }

    /** @return array<string, mixed> */
    private function cta(): array
    {
        return $this->block('cta', [
            'heading' => 'Opieka koordynowana – szersze badania w ramach POZ',
            'lead' => 'Lekarz rodzinny może zaplanować i zlecić dodatkowe badania, '
                .'a w uzasadnionych przypadkach także konsultację specjalisty.',
            'tone' => 'navy',
            'link' => $this->urlLink('Opieka koordynowana – szczegóły', '/opieka-koordynowana'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function block(string $type, array $data): array
    {
        return ['type' => $type, 'data' => $data];
    }

    /** @return array<string, mixed> */
    private function phoneLink(string $label): array
    {
        return $this->urlLink($label, 'tel:'.preg_replace('/\s+/', '', self::PHONE));
    }

    /** @return array<string, mixed> */
    private function urlLink(string $label, string $url): array
    {
        return [
            'type' => 'url',
            'page_id' => null,
            'url' => $url,
            'label' => $label,
            'new_tab' => false,
        ];
    }

    /**
     * @param  array<int, string>  $bullets
     * @return array<string, mixed>
     */
    private function richText(string $paragraph, array $bullets = []): array
    {
        $content = [[
            'type' => 'paragraph',
            'content' => [['type' => 'text', 'text' => $paragraph]],
        ]];

        if ($bullets !== []) {
            $content[] = [
                'type' => 'bulletList',
                'content' => array_map(
                    fn (string $item): array => [
                        'type' => 'listItem',
                        'content' => [[
                            'type' => 'paragraph',
                            'content' => [['type' => 'text', 'text' => $item]],
                        ]],
                    ],
                    $bullets,
                ),
            ];
        }

        return ['type' => 'doc', 'content' => $content];
    }
}
