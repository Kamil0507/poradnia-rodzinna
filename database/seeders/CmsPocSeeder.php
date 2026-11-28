<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Media\MediaItem;
use App\Cms\Menus\Menu;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Database\Seeder;

/**
 * Dane demonstracyjne POC.
 *
 * Tworzy bibliotekę mediów oraz strony /, /o-nas i /kontakt wraz z treścią
 * w formacie, jaki zapisuje Filament Builder. Dzięki temu frontend da się
 * zobaczyć przed pierwszym kliknięciem w panelu.
 */
class CmsPocSeeder extends Seeder
{
    public function run(): void
    {
        $heroMedia = $this->media('Zespół Creospace', 'Zespół Creospace przy pracy', '#1f5eff');
        $workshopMedia = $this->media('Warsztat projektowy', 'Warsztat projektowy z klientem', '#0f7a5a');

        $home = Page::query()->updateOrCreate(
            ['slug' => (string) config('cms.home_slug')],
            [
                'title' => 'Strona główna',
                'status' => PageStatus::Published,
                'published_at' => now(),
                ...$this->published([
                    $this->block('hero', [
                        'heading' => 'Projektujemy i budujemy strony, które działają',
                        'lead' => 'Creospace tworzy serwisy firmowe w Laravelu — szybkie, dostępne i bezpieczne.',
                        'variant' => 'default',
                        'image' => $this->image($heroMedia),
                        'cta' => [
                            'type' => 'page',
                            'page_id' => null, // uzupełniane niżej, gdy /o-nas już istnieje
                            'url' => null,
                            'label' => 'Poznaj nas',
                            'new_tab' => false,
                        ],
                    ]),
                ]),
            ],
        );

        $contact = Page::query()->updateOrCreate(
            ['slug' => 'kontakt'],
            [
                'title' => 'Kontakt',
                'status' => PageStatus::Published,
                'published_at' => now(),
                ...$this->published([
                    $this->block('hero', [
                        'heading' => 'Porozmawiajmy o Twoim projekcie',
                        'lead' => 'Napisz, co chcesz osiągnąć. Odpowiadamy w ciągu jednego dnia roboczego.',
                        'variant' => 'centered',
                        'image' => $this->image(null),
                        'cta' => [
                            'type' => 'url',
                            'page_id' => null,
                            'url' => 'mailto:biuro@example.com',
                            'label' => 'Napisz do nas',
                            'new_tab' => false,
                        ],
                    ]),
                    $this->block('contact-form', [
                        'heading' => 'Napisz do nas',
                        'lead' => 'Odpowiadamy w ciągu jednego dnia roboczego.',
                        'button_label' => 'Wyślij wiadomość',
                        'recipient' => null,
                        'success_message' => 'Dziękujemy za wiadomość. '
                            .'Odezwiemy się w ciągu jednego dnia roboczego.',
                    ]),
                ]),
            ],
        );

        $about = Page::query()->updateOrCreate(
            ['slug' => 'o-nas'],
            [
                'title' => 'O nas',
                'status' => PageStatus::Published,
                'published_at' => now(),
                'meta_title' => 'O nas — zespół, który buduje strony w Laravelu',
                'meta_description' => 'Poznaj Creospace: mały zespół projektujący i wdrażający '
                    .'szybkie, dostępne strony firmowe.',
                'og_image_id' => $heroMedia->id,
                ...$this->published([
                    // 1. Hero — dostaje h1, bo jest pierwszy w dokumencie.
                    $this->block('hero', [
                        'heading' => 'O nas',
                        'lead' => 'Jesteśmy małym zespołem, który od kilkunastu lat buduje strony dla firm.',
                        'variant' => 'image_right',
                        'image' => $this->image($heroMedia, altOverride: 'Biuro Creospace'),
                        'cta' => [
                            'type' => 'page',
                            'page_id' => $contact->id,
                            'url' => null,
                            'label' => 'Skontaktuj się',
                            'new_tab' => false,
                        ],
                    ]),

                    // 2. Tekst + zdjęcie — treść z RichEditora jako struktura
                    //    TipTap, renderowana przez sanityzujący renderer.
                    $this->block('text-image', [
                        'heading' => 'Jak pracujemy',
                        'text' => $this->richText(),
                        'image_position' => 'left',
                        'image' => $this->image($workshopMedia),
                    ]),

                    // 3. FAQ — jedyny blok, który dokłada dane strukturalne.
                    $this->block('faq', [
                        'heading' => 'Najczęstsze pytania',
                        'items' => [
                            [
                                'question' => 'Ile trwa wdrożenie strony?',
                                'answer' => $this->paragraph(
                                    'Zwykle od czterech do ośmiu tygodni, zależnie od ilości treści.'
                                ),
                            ],
                            [
                                'question' => 'Czy mogę sam edytować treść?',
                                'answer' => $this->paragraph(
                                    'Tak. Dostajesz panel z gotowymi blokami — dodajesz je, '
                                    .'układasz kolejność i uzupełniasz treść.'
                                ),
                            ],
                        ],
                    ]),

                    // 4. CTA — link do strony przez page_id, nie przez URL.
                    $this->block('cta', [
                        'heading' => 'Potrzebujesz nowej strony?',
                        'lead' => 'Zrobimy wycenę po krótkiej rozmowie.',
                        'link' => [
                            'type' => 'page',
                            'page_id' => $contact->id,
                            'url' => null,
                            'label' => 'Umów rozmowę',
                            'new_tab' => false,
                        ],
                    ]),
                ]),
            ],
        );

        // Dopięcie linku na stronie głównej, gdy /o-nas ma już id.
        $content = $home->content;
        $key = array_key_first($content);
        $content[$key]['data']['cta']['page_id'] = $about->id;
        $home->update([
            'content' => $content,
            'published_content' => $content,
        ]);

        $this->menu($home, $about, $contact);
    }

    /** Menu główne: dwa poziomy, linki przez page_id. */
    private function menu(Page $home, Page $about, Page $contact): void
    {
        Menu::query()->updateOrCreate(
            ['handle' => 'main'],
            [
                'name' => 'Menu główne',
                'items' => [
                    ['link' => $this->menuLink('Start', $home), 'children' => []],
                    [
                        'link' => $this->menuLink('O nas', $about),
                        'children' => [
                            ['link' => $this->menuLink('Jak pracujemy', $about)],
                        ],
                    ],
                    ['link' => $this->menuLink('Kontakt', $contact), 'children' => []],
                ],
            ],
        );
    }

    /** @return array<string, mixed> */
    private function menuLink(string $label, Page $page): array
    {
        return [
            'type' => 'page',
            'page_id' => $page->id,
            'url' => null,
            'label' => $label,
            'new_tab' => false,
        ];
    }

    /**
     * Treść strony w dokładnie takim formacie, w jakim zapisuje ją Filament
     * Builder: LISTA elementów, nie tablica kluczowana UUID-ami.
     *
     * Builder dehydratuje stan przez array_values(), a klucze UUID nadaje
     * dopiero przy hydratacji formularza. Seeder musi produkować ten sam
     * kształt co panel, inaczej testujemy dane, które nigdy nie powstają.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array<string, mixed>>
     */
    private function content(array $blocks): array
    {
        return array_values($blocks);
    }

    /**
     * Strona demonstracyjna od razu opublikowana: szkic i wersja publiczna
     * są identyczne. W panelu rozjeżdżają się dopiero po pierwszej edycji.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<string, mixed>
     */
    private function published(array $blocks): array
    {
        $content = $this->content($blocks);

        return [
            'content' => $content,
            'published_content' => $content,
        ];
    }

    /**
     * Element treści w formacie zapisywanym przez Filament Builder.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function block(string $type, array $data): array
    {
        return [
            'type' => $type,
            'data' => $data,
        ];
    }

    /**
     * Odwołanie do zasobu z biblioteki mediów.
     *
     * W JSON bloku jest tylko identyfikator — żadnych ścieżek do plików.
     *
     * @return array<string, mixed>
     */
    private function image(?MediaItem $item, ?string $altOverride = null, bool $decorative = false): array
    {
        return [
            'media_id' => $item?->id,
            'alt_override' => $altOverride,
            'decorative' => $decorative,
        ];
    }

    /**
     * Pojedynczy akapit w formacie TipTap.
     *
     * @return array<string, mixed>
     */
    private function paragraph(string $text): array
    {
        return [
            'type' => 'doc',
            'content' => [[
                'type' => 'paragraph',
                'content' => [['type' => 'text', 'text' => $text]],
            ]],
        ];
    }

    /**
     * Treść RichEditora w formacie TipTap (RichEditor::json()).
     *
     * @return array<string, mixed>
     */
    private function richText(): array
    {
        return [
            'type' => 'doc',
            'content' => [
                [
                    'type' => 'paragraph',
                    'content' => [[
                        'type' => 'text',
                        'text' => 'Zaczynamy od treści i struktury, a nie od wyglądu. '.
                            'Dopiero gdy wiemy, co strona ma mówić, projektujemy jej układ.',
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
                            'Warsztat i zebranie treści',
                            'Projekt układu i komponentów',
                            'Wdrożenie w Laravelu z panelem dla klienta',
                            'Przekazanie i opieka techniczna',
                        ],
                    ),
                ],
            ],
        ];
    }

    /** Zasób biblioteki mediów z wygenerowanym obrazem zastępczym. */
    private function media(string $title, string $alt, string $hex): MediaItem
    {
        $item = MediaItem::query()->firstOrCreate(
            ['title' => $title],
            ['alt' => $alt],
        );

        if ($item->file() !== null) {
            return $item;
        }

        $item
            ->addMediaFromString($this->placeholderPng($hex))
            ->usingFileName(str($title)->slug()->value().'.png')
            ->toMediaCollection(MediaItem::COLLECTION);

        return $item->refresh();
    }

    /** Prosty obraz zastępczy, żeby POC dało się zobaczyć bez uploadu. */
    private function placeholderPng(string $hex): string
    {
        $width = 1600;
        $height = 1000;

        $image = imagecreatetruecolor($width, $height);

        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        imagefill($image, 0, 0, imagecolorallocate($image, $r, $g, $b));

        imagefilledpolygon(
            $image,
            [0, $height, $width, (int) ($height * 0.45), $width, $height],
            imagecolorallocatealpha($image, 255, 255, 255, 100),
        );

        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
