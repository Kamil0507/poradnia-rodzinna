<?php

declare(strict_types=1);

namespace App\Cms\Pages;

use App\Cms\Support\CmsCache;

/**
 * Hierarchia stron — jedno źródło dla okruszków, danych strukturalnych
 * i podświetlenia rodzica w menu.
 *
 * Model stron jest płaski. Hierarchię redakcja wskazuje w bloku „Mapa
 * strony” (pole „Strony przypięte pod inną stronę”), po identyfikatorach
 * stron. Ta klasa czyta to samo ustawienie, więc mapa strony, okruszki
 * i menu nie mogą się ze sobą rozjechać.
 *
 * Liczą się tylko strony opublikowane. Strona przypięta pod dwie różne
 * strony należy do pierwszej. Pętla (A pod B, B pod A) jest przerywana,
 * a strona główna nigdy nie jest rodzicem — okruszki i tak od niej
 * zaczynają.
 */
final class PageHierarchy
{
    /** Ochrona przed zbyt głęboką albo zapętloną konfiguracją. */
    private const MAX_DEPTH = 5;

    public function __construct(
        private readonly CmsCache $cache,
    ) {}

    /**
     * Przodkowie strony od najwyższego do bezpośredniego rodzica,
     * bez strony głównej i bez samej strony.
     *
     * @return array<int, array{slug: string, label: string, url: string}>
     */
    public function ancestors(string $slug): array
    {
        $map = $this->map();
        $ancestors = [];
        $seen = [$slug => true];
        $current = $slug;

        for ($depth = 0; $depth < self::MAX_DEPTH; $depth++) {
            $parent = $map['parents'][$current] ?? null;

            if ($parent === null || isset($seen[$parent])) {
                break;
            }

            $seen[$parent] = true;
            array_unshift($ancestors, [
                'slug' => $parent,
                'label' => $map['titles'][$parent],
                'url' => url('/'.$parent),
            ]);
            $current = $parent;
        }

        return $ancestors;
    }

    /** Bezpośredni rodzic strony albo null. */
    public function parentOf(Page $page): ?Page
    {
        $parent = $this->map()['parents'][$page->slug] ?? null;

        return $parent === null ? null : Page::query()->published()->where('slug', $parent)->first();
    }

    /**
     * Przypięcia z opublikowanych bloków mapy strony, po slugach.
     *
     * Trzymane w cache CMS-a: każdy zapis strony go unieważnia, więc nowe
     * przypięcie albo zmiana sluga działają od razu.
     *
     * @return array{parents: array<string, string>, titles: array<string, string>}
     */
    private function map(): array
    {
        return $this->cache->remember('page-hierarchy', function (): array {
            $homeSlug = (string) config('cms.home_slug');

            $published = Page::query()
                ->published()
                ->get(['id', 'slug', 'title']);

            $slugs = $published->pluck('slug', 'id')->all();
            $titles = $published->pluck('title', 'slug')->all();
            $parents = [];

            $maps = Page::query()
                ->published()
                ->where('published_content', 'like', '%"site-map"%')
                ->orderBy('id')
                ->get(['id', 'published_content']);

            foreach ($maps as $mapPage) {
                foreach ((array) $mapPage->published_content as $block) {
                    if (($block['type'] ?? null) !== 'site-map') {
                        continue;
                    }

                    foreach ((array) ($block['data']['attach'] ?? []) as $attach) {
                        $parent = $slugs[(int) ($attach['parent'] ?? 0)] ?? null;

                        if ($parent === null || $parent === $homeSlug) {
                            continue;
                        }

                        foreach ((array) ($attach['pages'] ?? []) as $childId) {
                            $child = $slugs[(int) $childId] ?? null;

                            if ($child !== null && $child !== $parent) {
                                $parents[$child] ??= $parent;
                            }
                        }
                    }
                }
            }

            return ['parents' => $parents, 'titles' => $titles];
        });
    }
}
