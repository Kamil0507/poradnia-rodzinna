<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\Concerns\BuildsPageContent;
use Illuminate\Database\Seeder;

/**
 * Podstrona „Poradnie POZ".
 *
 * Cztery placówki z telefonami to jedyne twarde dane, jakie mamy —
 * reszta strony tłumaczy, co się u lekarza rodzinnego załatwia i jak
 * złożyć deklarację wyboru.
 */
class PrimaryCarePageSeeder extends Seeder
{
    use BuildsPageContent;

    public const SLUG = 'poradnie-poz';

    public function run(): void
    {
        $content = [
            $this->header(),
            $this->locations(),
            $this->scope(),
            $this->declaration(),
            $this->easyRead(),
            $this->closingCta(
                'Zapisz się do lekarza rodzinnego',
                'Deklarację wyboru złożysz w rejestracji dowolnej z naszych placówek.',
            ),
        ];

        Page::query()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'title' => 'Poradnie POZ',
                'status' => PageStatus::Published,
                'published_at' => now()->subDay(),
                'meta_title' => 'Poradnie POZ – lekarz rodzinny blisko domu',
                'meta_description' => 'Lekarz rodzinny, pielęgniarka i położna w czterech '
                    .'miejscowościach: Tomaszów Lubelski, Podhorce, Krynice, Jarczów.',
                'content' => $content,
                'published_content' => $content,
            ],
        );
    }

    /** @return array<string, mixed> */
    private function header(): array
    {
        return $this->block('page-header', [
            'eyebrow' => 'Podstawowa opieka zdrowotna',
            'heading' => 'Poradnie POZ',
            'lead' => 'Lekarz rodzinny, pielęgniarka i położna w czterech miejscowościach. '
                .'Zadzwoń do placówki, w której się leczysz.',
            'badges' => [
                ['icon' => 'shield', 'text' => 'NFZ'],
                ['icon' => 'check', 'text' => 'Bez skierowania'],
                ['icon' => 'pin', 'text' => 'Cztery placówki'],
            ],
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink('Profilaktyka i szczepienia', '/profilaktyka-i-szczepienia'),
            'ring_center' => '',
            'ring_center_note' => '',
            'ring_alt' => '',
            'ring' => [],
        ]);
    }

    /** @return array<string, mixed> */
    private function locations(): array
    {
        return $this->block('locations', [
            'heading' => 'Gdzie przyjmujemy',
            'lead' => 'Każda placówka ma własny numer rejestracji.',
            'items' => [
                [
                    'name' => 'Tomaszów Lubelski',
                    'primary' => true,
                    'address' => "ul. Janusza Petera 3\n22-600 Tomaszów Lubelski",
                    'phone' => self::PHONE,
                    'map' => $this->urlLink('Tomaszów Lubelski – mapa dojazdu', 'https://maps.google.com/'),
                ],
                [
                    'name' => 'Podhorce',
                    'primary' => false,
                    'address' => "Podhorce 155\n22-600 Tomaszów Lubelski",
                    'phone' => '84 666 46 81',
                    'map' => $this->urlLink('Podhorce – mapa dojazdu', 'https://maps.google.com/'),
                ],
                [
                    'name' => 'Krynice',
                    'primary' => false,
                    'address' => "Krynice 83\n22-610 Krynice",
                    'phone' => '84 663 02 09',
                    'map' => $this->urlLink('Krynice – mapa dojazdu', 'https://maps.google.com/'),
                ],
                [
                    'name' => 'Jarczów',
                    'primary' => false,
                    'address' => "ul. Piłsudskiego 1\n22-640 Jarczów",
                    'phone' => '84 663 45 29',
                    'map' => $this->urlLink('Jarczów – mapa dojazdu', 'https://maps.google.com/'),
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function scope(): array
    {
        return $this->block('cards', [
            'heading' => 'Co załatwisz u lekarza rodzinnego',
            'lead' => '',
            'badges' => [
                ['text' => 'Lekarz rodzinny'],
                ['text' => 'Pielęgniarka'],
                ['text' => 'Położna'],
            ],
            'items' => [
                [
                    'icon' => 'stethoscope',
                    'title' => 'Porada lekarska',
                    'text' => 'Diagnoza, leczenie i prowadzenie chorób przewlekłych.',
                ],
                [
                    'icon' => 'document',
                    'title' => 'Recepty i skierowania',
                    'text' => 'Także recepty na leki przyjmowane na stałe.',
                ],
                [
                    'icon' => 'lab',
                    'title' => 'Badania laboratoryjne',
                    'text' => 'Zlecenie i pobranie w budynku przychodni.',
                ],
                [
                    'icon' => 'heart',
                    'title' => 'Opieka nad dzieckiem',
                    'text' => 'Bilanse zdrowia i szczepienia obowiązkowe.',
                ],
                [
                    'icon' => 'clipboard',
                    'title' => 'Zwolnienia lekarskie',
                    'text' => 'Wystawiane elektronicznie, trafiają prosto do ZUS.',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function declaration(): array
    {
        return $this->block('steps', [
            'heading' => 'Jak zapisać się do lekarza rodzinnego',
            'lead' => 'Wybór lekarza POZ to jedna kartka — deklaracja wyboru. '
                .'Składa się ją raz i obowiązuje do odwołania.',
            'items' => [
                [
                    'title' => 'Przyjdź do rejestracji',
                    'text' => 'Do dowolnej z naszych czterech placówek. Weź dokument '
                        .'tożsamości i numer PESEL.',
                ],
                [
                    'title' => 'Wypełnij deklarację',
                    'text' => 'Formularz dostaniesz na miejscu. Wybierasz w nim lekarza, '
                        .'pielęgniarkę i położną.',
                ],
                [
                    'title' => 'Gotowe',
                    'text' => 'Od tej chwili korzystasz z naszej opieki w ramach NFZ. '
                        .'Zmiana lekarza jest bezpłatna dwa razy w roku.',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function easyRead(): array
    {
        return $this->block('easy-read', [
            'heading' => 'Lekarz rodzinny – tekst łatwy do czytania',
            'items' => [
                ['icon' => 'people', 'text' => 'Lekarz rodzinny to Twój pierwszy lekarz.'],
                ['icon' => 'document', 'text' => 'Żeby się zapisać, wypełniasz jedną kartkę. '
                    .'To jest deklaracja wyboru.'],
                ['icon' => 'phone', 'text' => 'Na wizytę umawiasz się przez telefon.'],
                ['icon' => 'check', 'text' => 'Nie potrzebujesz skierowania.'],
                ['icon' => 'pin', 'text' => 'Mamy cztery przychodnie. Wybierasz tę blisko domu.'],
            ],
            'link' => $this->urlLink('Wszystkie teksty łatwe do czytania', '/dla-pacjenta'),
        ]);
    }
}
