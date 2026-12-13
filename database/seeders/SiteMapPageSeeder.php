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
            // Tytuły dla pacjenta, nie nazwy menu z panelu. Pozycje z podstronami
            // (Poradnie specjalistyczne, Dla pacjenta) dostają w mapie własne karty.
            'groups' => [
                [
                    'menu' => 'main',
                    'title' => 'Najważniejsze strony',
                    'icon' => 'heart',
                ],
                [
                    'menu' => 'footer-informacje',
                    'title' => 'O poradni i dokumenty',
                    'icon' => 'document',
                ],
                [
                    'menu' => 'pasek-dostepnosci',
                    'title' => 'Dostępność',
                    'icon' => 'accessibility',
                ],
            ],
            // Model stron jest płaski, więc hierarchię wskazujemy wprost —
            // po identyfikatorach, żeby zmiana sluga jej nie rozsypała.
            'attach' => array_values(array_filter([
                $this->attach(SpecialistClinicsPageSeeder::SLUG, [
                    'poradnia-kardiologiczna',
                    'poradnia-chorob-metabolicznych',
                    'poradnia-endokrynologiczna',
                    'poradnia-neurologiczna',
                    'poradnia-reumatologiczna',
                    'poradnia-ginekologiczna',
                    'poradnia-chorob-pluc',
                    'poradnia-logopedyczna',
                    'poradnia-medycyny-sportowej',
                ], 'stethoscope'),
                $this->attach(PatientInfoPageSeeder::SLUG, [UltrasoundPrepPageSeeder::SLUG], 'clipboard'),
            ])),
            'rest' => true,
            'rest_title' => 'Pozostałe strony',
        ]);
    }

    /**
     * Przypięcie w formacie bloku albo null, gdy strony nadrzędnej nie ma.
     *
     * @param  array<int, string>  $slugs
     * @return array{parent: int, pages: array<int, int>, icon: string}|null
     */
    private function attach(string $parentSlug, array $slugs, string $icon): ?array
    {
        $ids = Page::query()->whereIn('slug', [$parentSlug, ...$slugs])->pluck('id', 'slug');

        if (! $ids->has($parentSlug)) {
            return null;
        }

        return [
            'parent' => (int) $ids[$parentSlug],
            'pages' => collect($slugs)
                ->filter(fn (string $slug): bool => $ids->has($slug))
                ->map(fn (string $slug): int => (int) $ids[$slug])
                ->values()
                ->all(),
            'icon' => $icon,
        ];
    }
}
