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
            'legal_name' => '„Poradnia Rodzinna" Biachow-Fus, Dolanowski, Krawczyk, Podoba sp. j.',
            'contact_email' => 'rejestracja@poradniarodzinna.eu',
            'contact_phone' => self::PHONE,
            'address' => 'ul. Janusza Petera 3
22-600 Tomaszów Lubelski',
            'footer_note' => 'Rejestracja telefoniczna. Nie prowadzimy zapisów online.',
            'footer_strip_text' => 'Projekt „Dostępność Plus dla AOS" współfinansowany '
                .'ze środków Unii Europejskiej.',
            'footer_strip_link' => '#postepowania',
            'footer_strip_link_label' => 'Postępowania i projekty',
        ]);
    }

    /** Menu nagłówka i dwie kolumny stopki. */
    private function menus(): void
    {
        // Kolejność z uwag z 11.11 — ta sama w nagłówku, w stopce
        // i w menu mobilnym, bo to jedno menu, nie trzy.
        $this->menu('main', 'Menu główne', [
            'Strona główna' => '/',
            'Poradnie specjalistyczne' => '/poradnie-specjalistyczne',
            'Poradnie POZ' => '/poradnie-poz',
            'Profilaktyka i szczepienia' => '/profilaktyka-i-szczepienia',
            'Opieka koordynowana' => '/opieka-koordynowana',
            'Laboratorium Vilab' => '/laboratorium-vilab',
            'Dla pacjenta' => '/dla-pacjenta',
            'Kontakt' => '/kontakt',
        ]);

        $this->menu('pasek-dostepnosci', 'Skróty dostępności', [
            'Tekst łatwy do czytania' => '/dla-pacjenta#etr',
            'Deklaracja dostępności' => '/dla-pacjenta',
            'Mapa strony' => '#mapa-strony',
        ]);

        $this->menu('footer-skroty', 'Na skróty', [
            'Poradnie specjalistyczne' => '/poradnie-specjalistyczne',
            'Poradnie POZ' => '/poradnie-poz',
            'Profilaktyka i szczepienia' => '/profilaktyka-i-szczepienia',
            'Opieka koordynowana' => '/opieka-koordynowana',
            'Laboratorium Vilab' => '/laboratorium-vilab',
            'Dla pacjenta' => '/dla-pacjenta',
            'Kontakt' => '/kontakt',
        ]);

        $this->menu('footer-informacje', 'Informacje', [
            'Deklaracja dostępności' => '/dla-pacjenta',
            'Mapa strony' => '#mapa-strony',
            'RODO' => '/dla-pacjenta',
            'Prawa pacjenta' => '/dla-pacjenta',
            'Polityka prywatności' => '#prywatnosc',
            'Postępowania i projekty' => '#postepowania',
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
            'eyebrow' => 'Tomaszów Lubelski · Podhorce · Krynice · Jarczów',
            'heading' => 'Opieka medyczna',
            'heading_accent' => 'dla całej rodziny',
            'lead' => 'Lekarz rodzinny, poradnie specjalistyczne i laboratorium '
                .'na miejscu — wszystko w jednym budynku w Tomaszowie Lubelskim.',
            'image_caption' => 'Zdjęcie tymczasowe – sprzed remontu',
            'variant' => 'default',
            'image' => $this->photo(ClinicPhotosSeeder::BUILDING),
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink('Nasze poradnie', '#poradnie'),
            'phone_note' => 'Rejestracja telefoniczna: '.self::PHONE,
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
                    'text' => 'Tomaszów Lubelski. Numery do filii — w sekcji Poradnie POZ.',
                    'link' => $this->urlLink('Telefony do placówek POZ', '/poradnie-poz'),
                ],
                [
                    'icon' => 'heart',
                    'title' => 'Opieka koordynowana',
                    'highlight' => '',
                    'text' => 'Badania i konsultacje specjalistów zlecane przez lekarza rodzinnego.',
                    'link' => $this->urlLink('Opieka koordynowana – jak skorzystać', '/opieka-koordynowana'),
                ],
                [
                    'icon' => 'lab',
                    'title' => 'Laboratorium Vilab',
                    'highlight' => '7:00–9:30',
                    'text' => 'Pobrania materiału w budynku przychodni.',
                    'link' => $this->urlLink('Przygotowanie do badań', '/laboratorium-vilab'),
                ],
                [
                    'icon' => 'accessibility',
                    'title' => 'Dostępność placówek',
                    'highlight' => '',
                    'text' => 'Podjazd, gabinety na parterze, toaleta dla osób '
                        .'z niepełnosprawnościami, pętla indukcyjna.',
                    'link' => $this->urlLink('Dostępność placówki – szczegóły', '/dla-pacjenta'),
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function clinics(): array
    {
        // Ikona na kafelku dobrana do poradni tam, gdzie biblioteka ma
        // czytelny znak. Reszta dostaje stetoskop — lepszy jeden neutralny
        // symbol niż dziewięć obrazków, których nikt nie rozpozna.
        $names = [
            'Poradnia Kardiologiczna' => 'heart',
            'Poradnia Chorób Metabolicznych' => 'drop',
            'Poradnia Endokrynologiczna' => 'stethoscope',
            'Poradnia Neurologiczna' => 'stethoscope',
            'Poradnia Reumatologiczna' => 'stethoscope',
            'Poradnia Ginekologiczna' => 'female',
            'Poradnia Chorób Płuc – Pulmonologiczna' => 'stethoscope',
            'Poradnia Logopedyczna' => 'speech',
            'Poradnia Medycyny Sportowej' => 'pulse',
        ];

        return $this->block('clinics-grid', [
            'heading' => 'Poradnie specjalistyczne',
            'lead' => 'Wszystkie poradnie przyjmują w Tomaszowie Lubelskim, '
                .'przy ul. Janusza Petera 3, w ramach NFZ.',
            'all_link' => $this->urlLink('Wszystkie poradnie specjalistyczne', '/poradnie-specjalistyczne'),
            'items' => array_map(
                fn (string $name, string $icon): array => [
                    'icon' => $icon,
                    'link' => $this->urlLink($name, '/poradnie-specjalistyczne'),
                ],
                array_keys($names),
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
            ['icon' => 'drop', 'name' => 'Diabetologia'],
            ['icon' => 'stethoscope', 'name' => 'Endokrynologia'],
            ['icon' => 'stethoscope', 'name' => 'Pulmonologia'],
            ['icon' => 'lab', 'name' => 'Nefrologia'],
        ];

        return $this->block('coordinated-care', [
            'label' => 'Opieka koordynowana',
            'heading' => 'Kompleksowa diagnostyka i leczenie chorób przewlekłych w jednym miejscu',
            'lead' => 'Pod opieką lekarza rodzinnego i zespołu specjalistów — '
                .'bez samodzielnego szukania specjalisty.',
            'cta' => $this->urlLink('Opieka koordynowana – jak skorzystać', '/opieka-koordynowana'),
            'items' => $specialities,
        ]);
    }

    /** @return array<string, mixed> */
    private function lab(): array
    {
        return $this->block('lab', [
            'heading' => 'Laboratorium Vilab na miejscu',
            'text' => 'Krew i inne próbki oddasz w budynku przychodni przy '
                .'ul. Janusza Petera 3. Badania na skierowanie lekarza i odpłatnie.',
            'logo' => $this->photo(ClinicPhotosSeeder::VILAB_LOGO),
            'hours_label' => 'Godziny pobrań',
            'hours' => '7:00–9:30',
            'hours_note' => 'Sprawdź, czy Twoje badanie wymaga przyjścia na czczo.',
            'links' => [
                ['link' => $this->urlLink('Jak przygotować się do badań', '/laboratorium-vilab')],
                ['link' => $this->urlLink('Badania i ceny w laboratorium', '/laboratorium-vilab#badania')],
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
            'image' => $this->photo(ClinicPhotosSeeder::SPEECH_THERAPY),
            'text' => [
                'type' => 'doc',
                'content' => [
                    [
                        'type' => 'paragraph',
                        'content' => [[
                            'type' => 'text',
                            'text' => 'Od ponad 20 lat opiekujemy się rodzinami '
                                .'z Tomaszowa Lubelskiego i okolic. Jako pierwsza '
                                .'placówka w powiecie wprowadziliśmy otwartą rejestrację.',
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
                                '9 poradni specjalistycznych w jednym budynku',
                                '4 placówki POZ: Tomaszów Lubelski, Podhorce, Krynice, Jarczów',
                                'Laboratorium Vilab na miejscu',
                            ],
                        ),
                    ],
                    [
                        'type' => 'paragraph',
                        'content' => [[
                            'type' => 'text',
                            'text' => 'Historia i zespół Poradni Rodzinnej',
                            // Odnośnik jako znacznik tekstu — blok text-image nie
                            // ma pola na przycisk, a makieta potrzebuje tu zwykłego
                            // linku w treści, nie kolejnego CTA.
                            'marks' => [[
                                'type' => 'link',
                                'attrs' => ['href' => '/o-nas'],
                            ]],
                        ]],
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
            'hours' => '',
            'accessibility' => 'W rejestracji działa pętla indukcyjna. Możesz też napisać e-mail.',
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink(
                'Napisz e-mail do rejestracji',
                'mailto:rejestracja@poradniarodzinna.eu',
            ),
            'map' => ['media_id' => null, 'alt_override' => null, 'decorative' => true],
            'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3152.867548125718!2d23.41558707693611!3d50.44443738779645!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x4724af1a3c418fd9%3A0x579769123bb9f6fb!2sPoradnia%20Rodzinna%20w%20Tomaszowie%20Lubelskim!5e1!3m2!1spl!2spl!4v1796766836839!5m2!1spl!2spl',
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

    /**
     * Zdjęcie z biblioteki, szukane po tytule.
     *
     * Brak pliku nie jest błędem — blok po prostu wyrenderuje się
     * bez obrazu, zamiast wywracać seeder na świeżej instalacji.
     *
     * @return array<string, mixed>
     */
    private function photo(string $title): array
    {
        return [
            'media_id' => MediaItem::query()->where('title', $title)->value('id'),
            'alt_override' => null,
            'decorative' => false,
        ];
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
