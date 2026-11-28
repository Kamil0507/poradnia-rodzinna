<?php

declare(strict_types=1);

namespace App\Cms\Support;

use App\Cms\Pages\Page;

/**
 * Zamienia dane z panelu na gotowy, BEZPIECZNY link.
 *
 * Dwie rzeczy, które tu załatwiamy:
 *  1. link do strony trzymamy jako page_id, nie jako URL — zmiana sluga
 *     nie psuje linków na innych stronach,
 *  2. whitelist schematów — administrator nie wstrzyknie `javascript:`.
 *
 * Celowo BEZ pamięci podręcznej slugów w polu obiektu: serwis jest scoped,
 * ale jego instancja potrafi przeżyć żądanie (testy, Octane), a zapamiętany
 * slug przebijałby zmianę adresu strony. Największy konsument linków — menu —
 * i tak jest cache'owany po stronie CmsCache, więc nie ma czego ratować.
 */
final class LinkResolver
{
    /** @param array<string, mixed> $data */
    public function resolve(array $data): ?LinkData
    {
        $label = trim((string) ($data['label'] ?? ''));

        if ($label === '') {
            return null;
        }

        $href = $this->href($data);

        if ($href === null) {
            return null;
        }

        return new LinkData(
            label: $label,
            href: $href,
            newTab: (bool) ($data['new_tab'] ?? false),
        );
    }

    /**
     * Sam adres, bez etykiety.
     *
     * Używają tego przekierowania, które mają cel, ale nie mają treści
     * przycisku — a i tak muszą przechodzić przez tę samą whitelistę
     * schematów i to samo rozwiązywanie page_id.
     *
     * @param  array<string, mixed>  $data
     */
    public function href(array $data): ?string
    {
        return match ($data['type'] ?? LinkType::Url->value) {
            LinkType::Page->value => $this->pageUrl($data['page_id'] ?? null),
            default => $this->safeUrl($data['url'] ?? null),
        };
    }

    private function pageUrl(mixed $id): ?string
    {
        if (! is_numeric($id)) {
            return null;
        }

        $slug = Page::query()->whereKey((int) $id)->value('slug');

        if ($slug === null) {
            return null;
        }

        return $slug === (string) config('cms.home_slug')
            ? url('/')
            : url('/'.$slug);
    }

    private function safeUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $url = trim($url);

        if ($url === '') {
            return null;
        }

        // Whitelist: http(s), mailto, tel, ścieżka wewnętrzna, kotwica.
        // Wszystko inne (javascript:, data:, vbscript:) odrzucamy.
        return preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $url) === 1
            ? $url
            : null;
    }
}
