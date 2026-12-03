<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Blocks\BlockRegistry;
use App\Cms\Media\MediaItem;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Database\Seeder;

/**
 * Strona „Przegląd klocków".
 *
 * Jedna strona, na której stoi po jednym egzemplarzu każdego klocka
 * z biblioteki. Redakcja otwiera ją, klika „Podgląd szkicu" i widzi,
 * jak każdy z nich wygląda na żywo — zanim wstawi go u siebie.
 *
 * Zostaje SZKICEM. Odwiedzający nie mają po co jej oglądać, a i tak
 * nie wejdą: strona bez publikacji nie ma publicznego adresu ani wpisu
 * w mapie strony.
 *
 * Kolejność bloków bierzemy z rejestru, więc nowy klocek wchodzi tu sam,
 * gdy tylko dopiszemy dla niego przykładową treść w self::samples().
 */
class BlockShowcaseSeeder extends Seeder
{
    public const SLUG = 'przeglad-klockow';

    public function run(): void
    {
        $samples = $this->samples();

        $content = [];

        foreach (app(BlockRegistry::class)->all() as $block) {
            $type = $block->type();

            if (! array_key_exists($type, $samples)) {
                continue;
            }

            $content[] = ['type' => $type, 'data' => $samples[$type]];
        }

        Page::query()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'title' => 'Przegląd klocków',
                'status' => PageStatus::Draft,
                'published_at' => null,
                'meta_description' => 'Strona robocza: po jednym egzemplarzu każdego klocka.',
                'robots_index' => false,
                'content' => $content,
                'published_content' => null,
            ],
        );
    }

    /**
     * Przykładowa treść dla każdego typu klocka.
     *
     * @return array<string, array<string, mixed>>
     */
    private function samples(): array
    {
        $image = [
            'media_id' => MediaItem::query()->value('id'),
            'alt_override' => null,
            'decorative' => false,
        ];

        return [
            'hero' => [
                'eyebrow' => 'Nadtytuł nad nagłówkiem',
                'heading' => 'Nagłówek banera',
                'heading_accent' => 'z wyróżnioną końcówką',
                'lead' => 'Jedno lub dwa zdania wprowadzenia. Pod spodem mieszczą się '
                    .'dwa przyciski i linijka z numerem telefonu.',
                'variant' => 'default',
                'image' => $image,
                'image_caption' => 'Podpis na zdjęciu',
                'cta' => $this->link('Przycisk główny'),
                'cta_secondary' => $this->link('Przycisk drugi'),
                'phone_note' => 'Linijka pod przyciskami, zwykle numer telefonu',
            ],

            'info-strip' => [
                'items' => [
                    [
                        'icon' => 'phone',
                        'title' => 'Kafel z numerem',
                        'highlight' => '00 000 00 00',
                        'text' => 'Krótkie wyjaśnienie pod wyróżnioną treścią.',
                        'link' => $this->link('Odnośnik kafla'),
                    ],
                    [
                        'icon' => 'heart',
                        'title' => 'Kafel bez wyróżnienia',
                        'highlight' => '',
                        'text' => 'Sam tytuł, opis i odnośnik. Wyróżniona treść jest opcjonalna.',
                        'link' => $this->link('Odnośnik kafla'),
                    ],
                    [
                        'icon' => 'clock',
                        'title' => 'Kafel z godzinami',
                        'highlight' => '7:00–9:30',
                        'text' => 'Tu zmieści się jedno zdanie.',
                        'link' => $this->link('Odnośnik kafla'),
                    ],
                    [
                        'icon' => 'accessibility',
                        'title' => 'Kafel czwarty',
                        'highlight' => '',
                        'text' => 'Pasek mieści cztery kafle. Mniej też zadziała.',
                        'link' => null,
                    ],
                ],
            ],

            'clinics-grid' => [
                'heading' => 'Kafelki z ikoną i nazwą',
                'lead' => 'Pod nagłówkiem mieści się zdanie wprowadzenia, '
                    .'a po prawej przycisk „zobacz wszystkie".',
                'all_link' => $this->link('Zobacz wszystkie'),
                'items' => [
                    ['icon' => 'heart', 'link' => $this->link('Pierwszy kafelek')],
                    ['icon' => 'drop', 'link' => $this->link('Drugi kafelek')],
                    ['icon' => 'stethoscope', 'link' => $this->link('Trzeci kafelek')],
                    ['icon' => 'female', 'link' => $this->link('Czwarty kafelek')],
                    ['icon' => 'speech', 'link' => $this->link('Piąty kafelek')],
                    ['icon' => 'pulse', 'link' => $this->link('Szósty kafelek')],
                ],
            ],

            'locations' => [
                'heading' => 'Karty placówek',
                'lead' => 'Każda karta ma miejscowość, adres, telefon i odnośnik do mapy.',
                'items' => [
                    [
                        'name' => 'Pierwsza miejscowość',
                        'primary' => true,
                        'address' => "ul. Przykładowa 1\n00-000 Miejscowość",
                        'phone' => '00 000 00 00',
                        'map' => $this->link('Mapa dojazdu'),
                    ],
                    [
                        'name' => 'Druga miejscowość',
                        'primary' => false,
                        'address' => "ul. Przykładowa 2\n00-000 Miejscowość",
                        'phone' => '00 000 00 01',
                        'map' => $this->link('Mapa dojazdu'),
                    ],
                ],
            ],

            'coordinated-care' => [
                'label' => 'Nadtytuł sekcji',
                'heading' => 'Wyróżniony box z listą kafelków',
                'lead' => 'Tekst po lewej, kafelki po prawej, przycisk pod tekstem.',
                'cta' => $this->link('Przycisk sekcji'),
                'items' => [
                    ['icon' => 'heart', 'name' => 'Kafelek'],
                    ['icon' => 'drop', 'name' => 'Kafelek'],
                    ['icon' => 'lab', 'name' => 'Kafelek'],
                    ['icon' => 'stethoscope', 'name' => 'Kafelek'],
                ],
            ],

            'lab' => [
                'heading' => 'Karta partnera z boksem godzin',
                'text' => 'Po lewej logo, nagłówek, opis i odnośniki. '
                    .'Po prawej wyróżniony box z jedną liczbą.',
                'logo' => ['media_id' => null, 'alt_override' => null, 'decorative' => false],
                'hours_label' => 'Podpis nad liczbą',
                'hours' => '7:00–9:30',
                'hours_note' => 'Uwaga pod liczbą.',
                'links' => [
                    ['link' => $this->link('Pierwszy odnośnik')],
                    ['link' => $this->link('Drugi odnośnik')],
                ],
            ],

            'text-image' => [
                'heading' => 'Tekst ze zdjęciem',
                'image_position' => 'right',
                'image' => $image,
                'text' => $this->richText(
                    'Akapit tekstu obok zdjęcia. Zdjęcie można przerzucić na lewą stronę.',
                    ['Punkt pierwszy', 'Punkt drugi', 'Punkt trzeci'],
                ),
            ],

            'cta' => [
                'heading' => 'Pasek z zachętą',
                'lead' => 'Jedno zdanie i przycisk po prawej.',
                'link' => $this->link('Przycisk'),
            ],

            'faq' => [
                'heading' => 'Pytania i odpowiedzi',
                'items' => [
                    [
                        'question' => 'Pierwsze pytanie?',
                        'answer' => $this->richText('Odpowiedź rozwija się po kliknięciu w pytanie.'),
                    ],
                    [
                        'question' => 'Drugie pytanie?',
                        'answer' => $this->richText('Ten blok trafia też do wyników Google jako FAQ.'),
                    ],
                ],
            ],

            'contact-form' => [
                'heading' => 'Formularz kontaktowy',
                'lead' => 'Imię, e-mail i wiadomość. Zgłoszenia trafiają do zakładki '
                    .'„Wiadomości z formularza".',
                'button_label' => 'Wyślij wiadomość',
                'recipient' => '',
                'success_message' => 'Dziękujemy za wiadomość.',
            ],

            'contact-details' => [
                'heading' => 'Dane kontaktowe',
                'address' => "ul. Przykładowa 1\n00-000 Miejscowość",
                'phone' => '00 000 00 00',
                'email' => 'przyklad@example.com',
                'hours' => '',
                'accessibility' => 'Wiersz o udogodnieniach dla osób ze szczególnymi potrzebami.',
                'cta' => $this->link('Przycisk główny'),
                'cta_secondary' => $this->link('Przycisk dodatkowy'),
                'map' => ['media_id' => null, 'alt_override' => null, 'decorative' => true],
                'map_link' => $this->link('Odnośnik do nawigacji'),
            ],
        ];
    }

    /**
     * Odnośnik wskazujący samą tę stronę.
     *
     * Przykładowe bloki nie mają dokąd prowadzić, a pusty odnośnik
     * zniknąłby z renderowania i nie dałoby się zobaczyć przycisku.
     *
     * @return array<string, mixed>
     */
    private function link(string $label): array
    {
        return [
            'type' => 'url',
            'page_id' => null,
            'url' => '#',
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
