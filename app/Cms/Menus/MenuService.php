<?php

declare(strict_types=1);

namespace App\Cms\Menus;

use App\Cms\Support\CmsCache;
use App\Cms\Support\LinkResolver;
use Illuminate\Support\Collection;

/**
 * Jedyne wejście frontendu do menu:
 *
 *     app(MenuService::class)->get('main')
 *
 * Zwraca gotowe drzewo MenuNode. Pozycje bez etykiety albo wskazujące
 * na usuniętą stronę są po cichu pomijane — menu z martwym linkiem jest
 * gorsze niż menu krótsze o jedną pozycję.
 *
 * Cache obejmuje rozwiązane adresy, ale NIE stan „bieżąca strona”: ten
 * zależy od adresu żądania i musi być liczony za każdym razem. Gdyby
 * wpadł do cache'u, pierwszy odwiedzający ustaliłby podświetlenie
 * dla wszystkich kolejnych.
 */
final class MenuService
{
    public function __construct(
        private readonly LinkResolver $links,
        private readonly CmsCache $cache,
    ) {}

    /**
     * Celowo bez pamięci podręcznej w polu obiektu.
     *
     * Serwis jest rejestrowany jako scoped, ale instancja potrafi przeżyć
     * dłużej niż jedno żądanie (testy, Octane). Zapamiętane w niej drzewo
     * przebijałoby unieważnienie cache'u — strona pokazywałaby stare menu
     * mimo poprawnego podbicia wersji. Odczyt z cache'u i tak jest tani.
     *
     * @return Collection<int, MenuNode>
     */
    public function get(string $handle): Collection
    {
        return $this->nodes($this->tree($handle));
    }

    /**
     * Drzewo z rozwiązanymi adresami, bez stanu zależnego od żądania.
     *
     * @return array<int, array<string, mixed>>
     */
    private function tree(string $handle): array
    {
        return $this->cache->remember("menu:{$handle}", function () use ($handle): array {
            $menu = Menu::query()->where('handle', $handle)->first();

            return $menu === null
                ? []
                : $this->resolveItems($menu->items ?? []);
        });
    }

    /**
     * @param  array<array-key, mixed>  $items
     * @return array<int, array<string, mixed>>
     */
    private function resolveItems(array $items): array
    {
        $resolved = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $link = $this->links->resolve((array) ($item['link'] ?? []));

            if ($link === null) {
                continue;
            }

            $resolved[] = [
                'label' => $link->label,
                'href' => $link->href,
                'new_tab' => $link->newTab,
                'children' => $this->resolveItems((array) ($item['children'] ?? [])),
            ];
        }

        return $resolved;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, MenuNode>
     */
    private function nodes(array $items): Collection
    {
        return collect($items)
            ->map(fn (array $item): MenuNode => new MenuNode(
                label: (string) $item['label'],
                href: (string) $item['href'],
                newTab: (bool) $item['new_tab'],
                isActive: $this->isActive((string) $item['href']),
                children: $this->nodes((array) $item['children'])->all(),
            ))
            ->values();
    }

    /**
     * Czy adres wskazuje na stronę, którą właśnie oglądamy.
     *
     * Żądanie pobieramy w momencie wywołania, a nie przez konstruktor:
     * serwis jest scoped i jego instancja potrafi przeżyć żądanie,
     * a wtedy wstrzyknięty Request pokazywałby poprzedni adres.
     */
    private function isActive(string $href): bool
    {
        $request = request();
        $parts = parse_url($href);

        // Link zewnętrzny nigdy nie jest „bieżącą stroną”.
        if (isset($parts['host']) && $parts['host'] !== $request->getHost()) {
            return false;
        }

        // Sam odnośnik do kotwicy („#kontakt”) to skok w obrębie tej samej
        // strony, a nie odnośnik do strony. Bez tego warunku całe menu
        // złożone z kotwic ma aria-current="page" na każdej pozycji —
        // czytnik ekranu zapowiada wtedy osiem „bieżących stron”.
        if (! isset($parts['path'])) {
            return false;
        }

        $target = trim($parts['path'], '/');
        $current = trim($request->path(), '/');

        return $target === $current;
    }
}
