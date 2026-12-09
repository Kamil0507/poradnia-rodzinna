<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\Concerns\BuildsPageContent;
use Illuminate\Database\Seeder;

/**
 * Podstrona „Przygotowanie do badania USG jamy brzusznej".
 *
 * Treść pochodzi z dokumentu klienta (02 Poradnie specjalistyczne,
 * 05.11.2026) i jest przepisana wiernie — to zalecenia medyczne, więc
 * nic tu nie jest skracane ani dopisywane.
 *
 * Osobna strona, a nie sekcja w „Dla pacjenta": to instrukcja, którą
 * rejestracja podaje pacjentowi przed konkretnym terminem. Ma własny
 * adres do przekazania przez telefon i daje się wydrukować bez reszty
 * strony o sprawach formalnych.
 */
class UltrasoundPrepPageSeeder extends Seeder
{
    use BuildsPageContent;

    public const SLUG = 'przygotowanie-do-usg';

    public function run(): void
    {
        $content = [
            $this->header(),
            $this->intro(),
            $this->beforeExam(),
            $this->medicines(),
            $this->bladder(),
            $this->whatToBring(),
            $this->important(),
            $this->closingCta(
                'Masz wątpliwości co do przygotowania?',
                'Zadzwoń do rejestracji przed terminem badania — lepiej zapytać '
                    .'wcześniej niż przyjechać nieprzygotowanym.',
            ),
        ];

        Page::query()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'title' => 'Przygotowanie do badania USG jamy brzusznej',
                'status' => PageStatus::Published,
                'published_at' => now()->subDay(),
                'meta_title' => 'Przygotowanie do USG jamy brzusznej',
                'meta_description' => 'Jak przygotować się do badania USG jamy brzusznej: '
                    .'dieta, badanie na czczo, leki, wypełniony pęcherz i co zabrać '
                    .'ze sobą. Rejestracja '.self::PHONE.'.',
                'content' => $content,
                'published_content' => $content,
            ],
        );
    }

    /** @return array<string, mixed> */
    private function header(): array
    {
        return $this->block('page-header', [
            'eyebrow' => 'Przed badaniem',
            'heading' => 'Przygotowanie do badania USG jamy brzusznej',
            'lead' => 'Prawidłowe przygotowanie pozwala uzyskać dokładniejszy obraz '
                .'narządów wewnętrznych i zwiększa wiarygodność oceny.',
            'badges' => [
                ['icon' => 'clock', 'text' => 'Na czczo, co najmniej 6 godzin'],
                ['icon' => 'drop', 'text' => 'Wypełniony pęcherz moczowy'],
                ['icon' => 'document', 'text' => 'Skierowanie i wcześniejsze wyniki'],
            ],
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink('Sprawy formalne', '/dla-pacjenta'),
            'ring_center' => '',
            'ring_center_note' => '',
            'ring_alt' => '',
            'ring' => [],
        ]);
    }

    /** @return array<string, mixed> */
    private function intro(): array
    {
        return $this->prose('', [
            'Prawidłowe przygotowanie do badania USG jamy brzusznej pozwala uzyskać '
                .'dokładniejszy obraz narządów wewnętrznych i zwiększa wiarygodność '
                .'oceny ultrasonograficznej. Prosimy o zapoznanie się z poniższymi '
                .'zaleceniami i zastosowanie się do nich przed wizytą.',
        ]);
    }

    /**
     * Trzy dni przed badaniem, każdy z własną kartą.
     *
     * @return array<string, mixed>
     */
    private function beforeExam(): array
    {
        return $this->block('list-cards', [
            'heading' => 'Co robić przed badaniem',
            'lead' => 'Zalecenia liczone od dwóch dni przed terminem.',
            'items' => [
                [
                    'icon' => 'calendar',
                    'title' => 'Dwa dni przed badaniem — czego unikać',
                    'bullets' => implode("\n", [
                        'warzyw wzdymających, takich jak kapusta, kalafior, brokuły, cebula i fasola,',
                        'surowych warzyw i owoców,',
                        'roślin strączkowych,',
                        'ciemnego pieczywa, otrębów i produktów pełnoziarnistych,',
                        'potraw smażonych, tłustych i ciężkostrawnych,',
                        'napojów gazowanych,',
                        'produktów i potraw powodujących indywidualnie występujące wzdęcia.',
                    ]),
                    'note' => 'Zalecamy stosowanie lekkostrawnej diety, która ogranicza '
                        .'powstawanie gazów w przewodzie pokarmowym.',
                ],
                [
                    'icon' => 'check',
                    'title' => 'Dwa dni przed badaniem — co jest zalecane',
                    'bullets' => implode("\n", [
                        'lekkostrawne posiłki, np. gotowane mięso, ryby, ryż, drobne kasze i gotowane warzywa,',
                        'regularne spożywanie niewielkich porcji,',
                        'odpowiednie nawodnienie organizmu.',
                    ]),
                    'note' => 'W przypadku skłonności do wzdęć można rozważyć zastosowanie '
                        .'preparatu zawierającego symetykon lub dimetykon (np. Espumisan), '
                        .'zgodnie z ulotką preparatu lub zaleceniem lekarza.',
                ],
                [
                    'icon' => 'clock',
                    'title' => 'W dniu poprzedzającym badanie',
                    'bullets' => implode("\n", [
                        'spożywaj lekkostrawne posiłki,',
                        'ostatni posiłek zjedz najlepiej we wczesnych godzinach wieczornych,',
                        'unikaj napojów gazowanych i alkoholu,',
                        'nie spożywaj potraw ciężkostrawnych i wzdymających.',
                    ]),
                    'note' => '',
                ],
                [
                    'icon' => 'shield',
                    'title' => 'W dniu badania — badanie wykonuje się na czczo',
                    'bullets' => implode("\n", [
                        'nie jedz przez co najmniej 6 godzin przed badaniem,',
                        'możesz pić niewielkie ilości niegazowanej wody,',
                        'nie pij kawy ani mocnej herbaty,',
                        'nie pij napojów gazowanych ani słodzonych,',
                        'nie pal papierosów ani e-papierosów,',
                        'nie żuj gumy i nie spożywaj cukierków ani drażetek.',
                    ]),
                    'note' => 'Przestrzeganie tych zaleceń ogranicza ilość gazów w przewodzie '
                        .'pokarmowym i umożliwia lepszą ocenę narządów jamy brzusznej, '
                        .'w szczególności wątroby, pęcherzyka żółciowego, trzustki '
                        .'i dróg żółciowych.',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function medicines(): array
    {
        return $this->block('faq', [
            'heading' => 'Leki i cukrzyca',
            'items' => [
                [
                    'question' => 'Czy przyjąć leki, które biorę na stałe?',
                    'answer' => $this->richText(
                        'Leki przyjmowane na stałe należy przyjąć zgodnie z dotychczasowymi '
                            .'zaleceniami lekarza, popijając niewielką ilością niegazowanej wody.',
                    ),
                ],
                [
                    'question' => 'Choruję na cukrzycę — o czym pamiętać?',
                    'answer' => $this->richText(
                        'Prosimy zwrócić uwagę na cztery rzeczy:',
                        [
                            'poinformuj rejestrację o cukrzycy podczas ustalania terminu badania,',
                            'warto zaplanować badanie na możliwie wczesną godzinę,',
                            'nie pomijaj samodzielnie dawek insuliny ani leków przeciwcukrzycowych '
                                .'i nie zmieniaj sposobu odżywiania bez ustalenia odpowiedniego postępowania,',
                            'sposób przyjęcia leków i posiłku należy dostosować do rodzaju '
                                .'stosowanego leczenia oraz godziny badania, aby uniknąć niedocukrzenia.',
                        ],
                    ),
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function bladder(): array
    {
        return $this->singleList(
            'Czy należy mieć wypełniony pęcherz moczowy?',
            'Tak. Badanie obejmuje zazwyczaj również ocenę nerek, gruczołu krokowego '
                .'(prostaty), pęcherza moczowego lub narządów miednicy małej, więc '
                .'wypełnienie pęcherza jest konieczne.',
            'Co zrobić przed wyjściem z domu',
            [
                'około 1–2 godziny przed badaniem wypij 3–4 szklanki niegazowanej wody,',
                'nie oddawaj moczu przed badaniem.',
            ],
            icon: 'drop',
        );
    }

    /** @return array<string, mixed> */
    private function whatToBring(): array
    {
        return $this->singleList(
            'Co zabrać ze sobą na badanie?',
            'Prosimy o przyniesienie:',
            'Dokumenty i wyniki',
            [
                'dokumentu tożsamości,',
                'skierowania, jeżeli zostało wystawione,',
                'wyników wcześniejszych badań USG jamy brzusznej,',
                'wyników innych badań obrazowych (TK, MR), jeżeli były wykonywane,',
                'dokumentacji medycznej dotyczącej diagnozowanego problemu.',
            ],
            icon: 'document',
        );
    }

    /** @return array<string, mixed> */
    private function important(): array
    {
        return $this->singleList(
            'Ważne informacje',
            '',
            'Zanim przyjdziesz',
            [
                'Badanie USG jamy brzusznej jest bezpieczne, nieinwazyjne i bezbolesne.',
                'Niewłaściwe przygotowanie, szczególnie obecność dużej ilości gazów '
                    .'jelitowych, utrudni ocenę niektórych narządów.',
                'W przypadku wątpliwości dotyczących przygotowania, przyjmowanych leków '
                    .'lub chorób przewlekłych prosimy o kontakt z rejestracją przed '
                    .'terminem badania.',
            ],
            note: 'Dziękujemy za zastosowanie się do zaleceń. Prawidłowe przygotowanie '
                .'ułatwia przeprowadzenie badania i uzyskanie wiarygodnego wyniku.',
            icon: 'shield',
        );
    }
}
