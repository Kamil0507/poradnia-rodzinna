<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\Concerns\BuildsPageContent;
use Illuminate\Database\Seeder;

/**
 * Podstrona „Poradnie specjalistyczne".
 *
 * Makiety A3 nie obejmują tej strony — jest złożona z klocków biblioteki
 * w tym samym języku wizualnym co Opieka koordynowana i Laboratorium.
 *
 * Treść trzyma się faktów, które są już w projekcie: adres, telefon,
 * lista dziewięciu poradni, NFZ. Nie dopisujemy godzin przyjęć ani nazwisk
 * lekarzy, bo tych nikt nam nie podał, a na stronie przychodni zmyślony
 * szczegół jest gorszy niż jego brak.
 */
class SpecialistClinicsPageSeeder extends Seeder
{
    use BuildsPageContent;

    public const SLUG = 'poradnie-specjalistyczne';

    public function run(): void
    {
        $content = [
            $this->header(),
            $this->clinics(),
            $this->visit(),
            $this->faq(),
            $this->closingCta(
                'Umów wizytę w poradni specjalistycznej',
                'Rejestracja jest telefoniczna. Przygotuj skierowanie i numer PESEL.',
            ),
        ];

        Page::query()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'title' => 'Poradnie specjalistyczne',
                'status' => PageStatus::Published,
                'published_at' => now()->subDay(),
                'meta_title' => 'Poradnie specjalistyczne w Tomaszowie Lubelskim',
                'meta_description' => 'Dziewięć poradni specjalistycznych w jednym budynku '
                    .'przy '.self::ADDRESS.'. Przyjęcia w ramach NFZ, rejestracja '
                    .self::PHONE.'.',
                'content' => $content,
                'published_content' => $content,
            ],
        );
    }

    /** @return array<string, mixed> */
    private function header(): array
    {
        return $this->block('page-header', [
            'eyebrow' => 'Tomaszów Lubelski · ul. Petera 3',
            'heading' => 'Poradnie specjalistyczne',
            'lead' => 'Dziewięć poradni w jednym budynku. Wszystkie przyjmują '
                .'w ramach NFZ, na skierowanie od lekarza.',
            'badges' => [
                ['icon' => 'shield', 'text' => 'NFZ'],
                ['icon' => 'document', 'text' => 'Na skierowanie'],
                ['icon' => 'pin', 'text' => 'Wszystkie pod jednym adresem'],
            ],
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink('Opieka koordynowana', '/opieka-koordynowana'),
            'ring_center' => '',
            'ring_center_note' => '',
            'ring_alt' => '',
            'ring' => [],
        ]);
    }

    /**
     * Siatka poradni. Każda kafelka prowadzi na podstronę poradni,
     * a nie — jak wcześniej — pod numer rejestracji: opis zakresu
     * świadczeń jest tym, czego pacjent w tym miejscu szuka.
     *
     * @return array<string, mixed>
     */
    private function clinics(): array
    {
        $icons = [
            'Poradnia Kardiologiczna' => 'heart',
            'Poradnia Chorób Metabolicznych' => 'drop',
            'Poradnia Endokrynologiczna' => 'stethoscope',
            'Poradnia Neurologiczna' => 'stethoscope',
            'Poradnia Reumatologiczna' => 'stethoscope',
            'Poradnia Ginekologiczna' => 'female',
            'Poradnia Chorób Płuc – Pulmonologiczna' => 'pulse',
            'Poradnia Logopedyczna' => 'speech',
            'Poradnia Medycyny Sportowej' => 'people',
        ];

        return $this->block('clinics-grid', [
            'heading' => 'Nasze poradnie',
            'lead' => 'Każda poradnia ma własną stronę z zakresem świadczeń, listą lekarzy '
                .'i informacją, jak przygotować się do wizyty.',
            'all_link' => $this->phoneLink('Zapytaj o termin'),
            'items' => array_map(
                fn (string $name, string $icon): array => [
                    'icon' => $icon,
                    'link' => $this->urlLink(
                        $name,
                        SpecialistClinicPagesSeeder::links()[$name],
                    ),
                ],
                array_keys($icons),
                $icons,
            ),
        ]);
    }

    /** @return array<string, mixed> */
    private function visit(): array
    {
        return $this->block('steps', [
            'heading' => 'Jak umówić wizytę',
            'lead' => 'Do poradni specjalistycznej potrzebne jest skierowanie '
                .'od lekarza — wyjątki określają przepisy NFZ.',
            'items' => [
                [
                    'title' => 'Zdobądź skierowanie',
                    'text' => 'Wystawia je lekarz rodzinny albo inny lekarz ubezpieczenia '
                        .'zdrowotnego.',
                ],
                [
                    'title' => 'Zadzwoń do rejestracji',
                    'text' => 'Pod numer '.self::PHONE.'. Podaj numer PESEL i poradnię, '
                        .'do której masz skierowanie.',
                ],
                [
                    'title' => 'Przyjdź na wizytę',
                    'text' => 'Weź dokument tożsamości i oryginał skierowania. '
                        .'Jeśli nie możesz przyjść — odwołaj termin telefonicznie.',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function faq(): array
    {
        return $this->block('faq', [
            'heading' => 'Pytania o wizyty u specjalisty',
            'items' => [
                [
                    'question' => 'Czy do każdej poradni potrzebne jest skierowanie?',
                    'answer' => $this->richText(
                        'Zasadniczo tak. Przepisy NFZ przewidują wyjątki — o to, czy '
                            .'dotyczą Twojej sytuacji, zapytaj w rejestracji pod '
                            .self::PHONE.'.',
                    ),
                ],
                [
                    'question' => 'Jak odwołać albo przełożyć wizytę?',
                    'answer' => $this->richText(
                        'Telefonicznie, pod '.self::PHONE.'. Odwołany termin trafia '
                            .'do innego pacjenta, więc każda informacja się liczy.',
                    ),
                ],
                [
                    'question' => 'Gdzie odbiorę wynik badania zleconego przez specjalistę?',
                    'answer' => $this->richText(
                        'Badania laboratoryjne wykonuje i wydaje laboratorium w budynku '
                            .'przychodni. Szczegóły są na stronie Laboratorium Vilab.',
                    ),
                ],
            ],
        ]);
    }
}
