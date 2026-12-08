<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\Concerns\BuildsPageContent;
use Illuminate\Database\Seeder;

/**
 * Podstrona „Profilaktyka i szczepienia".
 *
 * UWAGA przy przekazywaniu klientowi: to jedyna z podstron, której treści
 * nie da się wyprowadzić z materiałów, jakie dostaliśmy. Zakres programów
 * profilaktycznych i lista szczepień zależą od umowy przychodni z NFZ,
 * a tej nie znamy.
 *
 * Dlatego strona mówi, CO można załatwić, i w każdej sekcji odsyła po
 * potwierdzenie do rejestracji — zamiast wymieniać konkretne programy,
 * których przychodnia może nie prowadzić. Napisanie „robimy przesiewowe
 * badanie X", gdy go nie ma, to nie literówka, tylko wprowadzenie
 * pacjenta w błąd.
 */
class PreventionPageSeeder extends Seeder
{
    use BuildsPageContent;

    public const SLUG = 'profilaktyka-i-szczepienia';

    public function run(): void
    {
        $content = [
            $this->header(),
            $this->programmes(),
            $this->vaccinations(),
            $this->steps(),
            $this->easyRead(),
            $this->closingCta(
                'Zapytaj, z czego możesz skorzystać',
                'Rejestracja sprawdzi, które badania profilaktyczne i szczepienia '
                    .'przysługują Ci w tym roku.',
            ),
        ];

        Page::query()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'title' => 'Profilaktyka i szczepienia',
                'status' => PageStatus::Published,
                'published_at' => now()->subDay(),
                'meta_title' => 'Profilaktyka i szczepienia w Poradni Rodzinnej',
                'meta_description' => 'Badania profilaktyczne, bilanse dzieci i szczepienia '
                    .'w ramach podstawowej opieki zdrowotnej. Rejestracja '.self::PHONE.'.',
                'content' => $content,
                'published_content' => $content,
            ],
        );
    }

    /** @return array<string, mixed> */
    private function header(): array
    {
        return $this->block('page-header', [
            'eyebrow' => 'Zdrowie, zanim zacznie boleć',
            'heading' => 'Profilaktyka i szczepienia',
            'lead' => 'Badania profilaktyczne, bilanse dzieci i szczepienia prowadzi '
                .'Twój lekarz rodzinny. Zakres zmienia się co roku — potwierdzamy go '
                .'w rejestracji.',
            'badges' => [
                ['icon' => 'shield', 'text' => 'NFZ'],
                ['icon' => 'people', 'text' => 'Dla pacjentów z deklaracją POZ'],
            ],
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink('Poradnie POZ', '/poradnie-poz'),
            'ring_center' => '',
            'ring_center_note' => '',
            'ring_alt' => '',
            'ring' => [],
        ]);
    }

    /** @return array<string, mixed> */
    private function programmes(): array
    {
        return $this->block('list-cards', [
            'heading' => 'Badania profilaktyczne',
            'lead' => 'Lekarz rodzinny ocenia, które badania są dla Ciebie wskazane, '
                .'i wystawia na nie zlecenie.',
            'items' => [
                [
                    'icon' => 'heart',
                    'title' => 'Serce i układ krążenia',
                    'bullets' => "pomiar ciśnienia\nbadania z krwi oceniające ryzyko\n"
                        .'rozmowa o stylu życia',
                    'note' => 'Zakres ustala lekarz podczas wizyty.',
                ],
                [
                    'icon' => 'drop',
                    'title' => 'Cukrzyca',
                    'bullets' => "glukoza na czczo\nocena czynników ryzyka",
                    'note' => '',
                ],
                [
                    'icon' => 'female',
                    'title' => 'Zdrowie kobiety',
                    'bullets' => "opieka położnej POZ\nopieka nad kobietą w ciąży",
                    'note' => 'Poradnia Ginekologiczna przyjmuje w tym samym budynku.',
                ],
                [
                    'icon' => 'people',
                    'title' => 'Bilanse dzieci',
                    'bullets' => "badania w wyznaczonych rocznikach\n"
                        ."ocena rozwoju\nkwalifikacja do szczepień",
                    'note' => 'Terminy bilansów przypomina pielęgniarka.',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function vaccinations(): array
    {
        return $this->block('cards', [
            'heading' => 'Szczepienia',
            'lead' => 'Szczepimy w gabinecie zabiegowym, po kwalifikacji lekarskiej '
                .'w dniu szczepienia.',
            'badges' => [],
            'items' => [
                [
                    'icon' => 'shield',
                    'title' => 'Szczepienia obowiązkowe dzieci',
                    'text' => 'Według kalendarza szczepień. Bezpłatne.',
                ],
                [
                    'icon' => 'calendar',
                    'title' => 'Szczepienia zalecane',
                    'text' => 'Dostępność i odpłatność sprawdzisz w rejestracji.',
                ],
                [
                    'icon' => 'check',
                    'title' => 'Kwalifikacja przed szczepieniem',
                    'text' => 'Lekarz bada i decyduje, czy można szczepić tego dnia.',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function steps(): array
    {
        return $this->block('steps', [
            'heading' => 'Jak się umówić',
            'lead' => '',
            'items' => [
                [
                    'title' => 'Zadzwoń',
                    'text' => 'Pod '.self::PHONE.'. Powiedz, czego dotyczy wizyta — '
                        .'badania profilaktycznego czy szczepienia.',
                ],
                [
                    'title' => 'Przyjdź na wizytę',
                    'text' => 'Weź książeczkę zdrowia dziecka, jeśli szczepione jest dziecko.',
                ],
                [
                    'title' => 'Odbierz wynik albo zaświadczenie',
                    'text' => 'Wyniki badań odbiera się w rejestracji.',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function easyRead(): array
    {
        return $this->block('easy-read', [
            'heading' => 'Profilaktyka – tekst łatwy do czytania',
            'items' => [
                ['icon' => 'check', 'text' => 'Badanie profilaktyczne robisz, zanim '
                    .'poczujesz się chory.'],
                ['icon' => 'stethoscope', 'text' => 'Lekarz rodzinny mówi, jakie badania '
                    .'są dla Ciebie dobre.'],
                ['icon' => 'phone', 'text' => 'Dzwonisz do rejestracji i umawiasz termin.'],
                ['icon' => 'shield', 'text' => 'Szczepienie chroni przed chorobą.'],
                ['icon' => 'people', 'text' => 'Dzieci szczepimy według kalendarza szczepień.'],
            ],
            'link' => $this->urlLink('Wszystkie teksty łatwe do czytania', '/dla-pacjenta'),
        ]);
    }
}
