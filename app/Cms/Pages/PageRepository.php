<?php

declare(strict_types=1);

namespace App\Cms\Pages;

use App\Cms\Support\CmsCache;

/**
 * Jedyne wejście frontendu do stron.
 *
 * Nieznalezione adresy celowo NIE trafiają do cache'u: inaczej skan katalogów
 * przez bota zapchałby magazyn tysiącami pustych wpisów. Zapytanie po
 * unikalnym indeksie slug jest tanie, a 404 i tak nie jest ścieżką
 * gorącą na stronie firmowej.
 */
final class PageRepository
{
    public function __construct(
        private readonly CmsCache $cache,
    ) {}

    public function findPublished(string $slug): ?Page
    {
        $key = "page:{$slug}";

        $cached = $this->cache->remember($key, fn (): ?array => $this->attributesFor($slug));

        // Brak strony. Poprawny wynik, nie awaria.
        if ($cached === null) {
            return null;
        }

        if ($this->isUsable($cached)) {
            return $this->hydrate($cached);
        }

        // Wpis w nieoczekiwanym kształcie: wyrzucamy go i pytamy bazę,
        // zamiast udawać, że strony nie ma.
        $this->cache->forget($key);

        $fresh = $this->attributesFor($slug);

        return $fresh === null ? null : $this->hydrate($fresh);
    }

    /**
     * Cache trzyma SUROWE ATRYBUTY, nigdy obiektu modelu.
     *
     * Zserializowany model wiąże zawartość cache'u z definicją klasy PHP.
     * Wystarczy wdrożenie zmieniające model i przy odczycie dostajemy
     * __PHP_Incomplete_Class, czyli pięćsetkę na stronie publicznej zamiast
     * zwykłego chybienia cache'u. Tablica skalarów tego problemu nie ma.
     *
     * @return array<string, mixed>|null
     */
    private function attributesFor(string $slug): ?array
    {
        return Page::query()
            ->published()
            ->where('slug', $slug)
            ->first()
            ?->getAttributes();
    }

    private function isUsable(mixed $attributes): bool
    {
        return is_array($attributes) && isset($attributes['slug']);
    }

    /** @param array<string, mixed> $attributes */
    private function hydrate(array $attributes): Page
    {
        return (new Page)->newFromBuilder($attributes);
    }
}
