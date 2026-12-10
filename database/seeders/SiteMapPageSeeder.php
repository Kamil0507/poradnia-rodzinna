<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\Concerns\BuildsPageContent;
use Illuminate\Database\Seeder;

/**
 * Mapa strony — wymóg dostępności i zwykła wygoda.
 *
 * Nie wypisujemy tu listy podstron z ręki. Klocek „Mapa strony" czyta
 * istniejące menu, więc nowa podstrona pojawia się tutaj sama, gdy
 * redakcja doda ją do menu. Mapa przepisana ręcznie rozjechałaby się
 * z serwisem przy pierwszej zmianie.
 *
 * Jest też drugie wyjście z tej strony: nie indeksujemy jej, bo robot
 * i tak dostaje sitemap.xml, a w wynikach wyszukiwania lista odnośników
 * konkuruje z prawdziwymi stronami.
 */
class SiteMapPageSeeder extends Seeder
{
    use BuildsPageContent;

    public const SLUG = 'mapa-strony';

    public function run(): void
    {
        $content = [
            $this->header(),
            $this->map(),
        ];

        Page::query()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'title' => 'Mapa strony',
                'status' => PageStatus::Published,
                'published_at' => now()->subDay(),
                'robots_index' => false,
                'meta_title' => 'Mapa strony',
                'meta_description' => 'Spis wszystkich stron serwisu Poradni Rodzinnej '
                    .'w Tomaszowie Lubelskim.',
                'content' => $content,
                'published_content' => $content,
            ],
        );
    }

    /** @return array<string, mixed> */
    private function header(): array
    {
        return $this->block('page-header', [
            'eyebrow' => 'Nawigacja',
            'heading' => 'Mapa strony',
            'lead' => 'Spis wszystkich stron serwisu w jednym miejscu — '
                .'na wypadek gdyby czegoś nie dało się znaleźć w menu.',
        ]);
    }

    /** @return array<string, mixed> */
    private function map(): array
    {
        return $this->block('site-map', [
            'heading' => 'Wszystkie strony serwisu',
            'groups' => [
                [
                    'menu' => 'main',
                    'title' => 'Menu główne',
                ],
                [
                    'menu' => 'footer-informacje',
                    'title' => 'Informacje',
                ],
                [
                    'menu' => 'pasek-dostepnosci',
                    'title' => 'Dostępność',
                ],
            ],
        ]);
    }
}
