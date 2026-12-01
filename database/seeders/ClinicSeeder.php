<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Media\MediaItem;
use App\Cms\Menus\Menu;
use App\Cms\Pages\Page;
use App\Cms\Settings\SettingsRepository;
use Illuminate\Database\Seeder;

/**
 * Strona główna realizacji „Poradnia Rodzinna".
 *
 * Treść przepisana z makiet (Wariant A2 – po uwagach 11.11), żeby dało się
 * obejrzeć układ bez ręcznego klikania w panelu. Docelowo redakcja
 * prowadzi ją sama — to jest punkt startowy, nie źródło prawdy.
 *
 * Uruchamiany po CmsPocSeeder: nadpisuje stronę główną układem klienta,
 * zostawiając resztę danych demonstracyjnych CMS-a.
 */
class ClinicSeeder extends Seeder
{
    private const PHONE = '84 664 22 49';

    public function run(): void
    {
        $home = Page::query()->where('slug', (string) config('cms.home_slug'))->first();

        if ($home === null) {
            return;
        }

        $content = [
            $this->hero(),
            $this->infoStrip(),
            $this->clinics(),
            $this->locations(),
            $this->coordinatedCare(),
            $this->lab(),
            $this->aboutDoctor(),
            $this->contact(),
        ];

        $this->settings();
        $this->menus();

        $home->update([
            'title' => 'Poradnia Rodzinna',
            'meta_title' => 'Poradnia Rodzinna w Tomaszowie Lubelskim',
            'meta_description' => 'Lekarz rodzinny, poradnie specjalistyczne i laboratorium '
                .'w jednym budynku. Rejestracja telefoniczna '.self::PHONE.'.',
            'content' => $content,
            'published_content' => $content,
        ]);
    }

    /** Dane firmy: stopka, SEO i adresat formularza biorą je stąd. */
    private function settings(): void
    {
        app(SettingsRepository::class)->save([
            'site_name' => 'Poradnia Rodzinna',
            'contact_email' => 'rejestracja@poradniarodzinna.eu',
            'contact_phone' => self::PHONE,
            'address' => 'Poradnia Rodzinna
ul. Janusza Petera 3
22-600 Tomaszów Lubelski',
            'footer_note' => 'Rejestracja prowadzona telefonicznie. Nie prowadzimy zapisów online.',
        ]);
    }

    /** Menu nagłówka i dwie kolumny stopki. */
    private function menus(): void
    {
        $this->menu('main', 'Menu główne', [
            'Poradnie specjalistyczne' => '#poradnie',
            'Poradnie POZ' => '#placowki',
            'Opieka koordynowana' => '#opieka',
            'Laboratorium' => '#laboratorium',
            'Kontakt' => '#kontakt',
        ]);

        $this->menu('footer-skroty', 'Na skróty', [
            'Poradnie specjalistyczne' => '#poradnie',
            'Poradnie POZ' => '#placowki',
            'Opieka koordynowana' => '#opieka',
            'Laboratorium Vilab' => '#laboratorium',
        ]);

        $this->menu('footer-informacje', 'Informacje', [
            'Deklaracje i dokumenty' => '#dokumenty',
            'Dostępność placówek' => '#dostepnosc',
            'Ochrona danych (RODO)' => '#rodo',
            'Polityka prywatności' => '#prywatnosc',
        ]);
    }

    /** @param array<string, string> $items etykieta => adres */
    private function menu(string $handle, string $name, array $items): void
    {
        Menu::query()->updateOrCreate(
            ['handle' => $handle],
            [
                'name' => $name,
                'items' => array_values(array_map(
                    fn (string $label, string $url): array => [
                        'link' => $this->urlLink($label, $url),
                        'children' => [],
                    ],
                    array_keys($items),
                    $items,
                )),
            ],
        );
    }

    /** @return array<string, mixed> */
    private function hero(): array
    {
        return $this->block('hero', [
            'heading' => 'Opieka medyczna dla całej rodziny',
            'lead' => 'Lekarz rodzinny, poradnie specjalistyczne i laboratorium '
                .'w jednym budynku w Tomaszowie Lubelskim.',
            'variant' => 'default',
            'image' => [
                'media_id' => MediaItem::query()->value('id'),
                'alt_override' => null,
                'decorative' => false,
            ],
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink('Nasze poradnie', '#poradnie'),
            'phone_note' => 'Rejestracja telefoniczna · '.self::PHONE,
        ]);
    }

    /** @return array<string, mixed> */
    private function infoStrip(): array
    {
        return $this->block('info-strip', [
            'items' => [
                [
                    'icon' => 'phone',
                    'title' => 'Rejestracja telefoniczna',
                    'highlight' => self::PHONE,
                    'text' => 'Tomaszów Lubelski. Numery do pozostałych placówek niżej na stronie.',
                    'link' => $this->urlLink('Telefony do placówek POZ', '#placowki'),
                ],
                [
                    'icon' => 'heart',
                    'title' => 'Opieka koordynowana',
                    'highlight' => '',
                    'text' => 'Choroby przewlekłe prowadzone przez lekarza rodzinnego i specjalistów.',
                    'link' => $this->urlLink('Jak działa opieka koordynowana', '#opieka'),
                ],
                [
                    'icon' => 'lab',
                    'title' => 'Laboratorium Vilab',
                    'highlight' => '7:00–9:30',
                    'text' => 'Pobrania w budynku poradni, bez wcześniejszych zapisów.',
                    'link' => $this->urlLink('Przygotowanie do badań', '#laboratorium'),
                ],
                [
                    'icon' => 'accessibility',
                    'title' => 'Dostępność placówek',
                    'highlight' => '',
                    'text' => 'Podjazd, winda, toaleta dla osób z niepełnosprawnościami.',
                    'link' => $this->urlLink('Szczegóły dostępności', '#dostepnosc'),
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function clinics(): array
    {
        $names = [
            'Poradnia Kardiologiczna',
            'Poradnia Chorób Metabolicznych',
            'Poradnia Endokrynologiczna',
            'Poradnia Neurologiczna',
            'Poradnia Reumatologiczna',
            'Poradnia Ginekologiczna',
            'Poradnia Chorób Płuc i Pulmonologiczna',
            'Poradnia Logopedyczna',
            'Poradnia Medycyny Sportowej',
        ];

        return $this->block('clinics-grid', [
            'heading' => 'Poradnie specjalistyczne',
            'lead' => 'Wszystkie poradnie przyjmują w Tomaszowie Lubelskim, '
                .'przy ul. Janusza Petera 3, w ramach NFZ.',
            'all_link' => $this->urlLink('Wszystkie poradnie specjalistyczne', '#poradnie'),
            'items' => array_map(
                fn (string $name): array => [
                    'icon' => 'stethoscope',
                    'link' => $this->urlLink($name, '#poradnie'),
                ],
                $names,
            ),
        ]);
    }

    /** @return array<string, mixed> */
    private function locations(): array
    {
        return $this->block('locations', [
            'heading' => 'Poradnie POZ – lekarz rodzinny blisko domu',
            'lead' => 'Lekarz rodzinny, pielęgniarka i położna w czterech miejscowościach. '
                .'Zadzwoń do placówki, w której się leczysz.',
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
    private function coordinatedCare(): array
    {
        $specialities = [
            ['icon' => 'heart', 'name' => 'Kardiologia'],
            ['icon' => 'lab', 'name' => 'Diabetologia'],
            ['icon' => 'stethoscope', 'name' => 'Endokrynologia'],
            ['icon' => 'stethoscope', 'name' => 'Pulmonologia'],
            ['icon' => 'lab', 'name' => 'Nefrologia'],
        ];

        return $this->block('coordinated-care', [
            'label' => 'Opieka koordynowana',
            'heading' => 'Kompleksowa diagnostyka i leczenie chorób przewlekłych w jednym miejscu',
            'lead' => 'Pod opieką lekarza rodzinnego i zespołu specjalistów, '
                .'bez samodzielnego szukania poradni.',
            'cta' => $this->urlLink('Opieka koordynowana – jak skorzystać', '#opieka'),
            'items' => $specialities,
        ]);
    }

    /** @return array<string, mixed> */
    private function lab(): array
    {
        return $this->block('lab', [
            'heading' => 'Laboratorium Vilab na miejscu',
            'text' => 'Krew i inne próbki pobieramy w budynku poradni przy '
                .'ul. Janusza Petera 3. Na badania podstawowe nie trzeba się zapisywać.',
            'logo' => ['media_id' => null, 'alt_override' => null, 'decorative' => false],
            'hours_label' => 'Godziny pobrań',
            'hours' => '7:00–9:30',
            'hours_note' => 'Sprawdź, czy Twoje badanie wymaga przyjścia na czczo.',
            'links' => [
                ['link' => $this->urlLink('Jak przygotować się do badań', '#laboratorium')],
                ['link' => $this->urlLink('Badania i ceny', '#laboratorium')],
            ],
        ]);
    }

    /**
     * Sekcja „Twój lekarz rodzinny na każdym etapie życia".
     *
     * Korzysta z core'owego bloku text-image — makieta nie wymaga tu
     * niczego, czego biblioteka nie ma, więc nie powstaje blok projektowy.
     *
     * @return array<string, mixed>
     */
    private function aboutDoctor(): array
    {
        return $this->block('text-image', [
            'heading' => 'Twój lekarz rodzinny na każdym etapie życia',
            'image_position' => 'right',
            'image' => [
                'media_id' => MediaItem::query()->value('id'),
                'alt_override' => 'Logopeda podczas zajęć z dzieckiem',
                'decorative' => false,
            ],
            'text' => [
                'type' => 'doc',
                'content' => [
                    [
                        'type' => 'paragraph',
                        'content' => [[
                            'type' => 'text',
                            'text' => 'Od ponad 30 lat opiekujemy się pacjentami '
                                .'z Tomaszowa Lubelskiego i okolic, jako pierwszy '
                                .'punkt kontaktu w sprawach zdrowia całej rodziny.',
                        ]],
                    ],
                    [
                        'type' => 'bulletList',
                        'content' => array_map(
                            fn (string $item): array => [
                                'type' => 'listItem',
                                'content' => [[
                                    'type' => 'paragraph',
                                    'content' => [['type' => 'text', 'text' => $item]],
                                ]],
                            ],
                            [
                                'Dziewięć poradni specjalistycznych w jednym budynku',
                                'Cztery przychodnie POZ: Tomaszów Lubelski, Podhorce, Krynice, Jarczów',
                                'Laboratorium Vilab na miejscu',
                            ],
                        ),
                    ],
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function contact(): array
    {
        return $this->block('contact-details', [
            'heading' => 'Kontakt',
            'address' => 'ul. Janusza Petera 3
22-600 Tomaszów Lubelski',
            'phone' => self::PHONE,
            'email' => 'rejestracja@poradniarodzinna.eu',
            'hours' => 'Rejestracja czynna od poniedziałku do piątku.',
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink('Napisz e-mail', 'mailto:rejestracja@poradniarodzinna.eu'),
            'map' => ['media_id' => null, 'alt_override' => null, 'decorative' => true],
            'map_link' => $this->urlLink('Wyznacz trasę w Mapach Google', 'https://maps.google.com/'),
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
}
