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
        return $this->cache->remember(
            "page:{$slug}",
            fn (): ?Page => Page::query()
                ->published()
                ->where('slug', $slug)
                ->first(),
        );
    }
}
