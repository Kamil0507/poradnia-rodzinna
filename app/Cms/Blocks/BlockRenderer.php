<?php

declare(strict_types=1);

namespace App\Cms\Blocks;

use App\Blocks\PhoneNumber;
use App\Cms\Media\MediaResolver;
use App\Cms\Pages\Page;
use App\Cms\Support\LinkResolver;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Zamienia surowy JSON strony na liste par: widok + dane.
 *
 * Nie zna zadnego konkretnego bloku. Przyjmuje tablice, nie model -
 * dzieki temu dodanie kolumny published_content (szkic / podglad)
 * nie wymaga zmian w tej klasie.
 */
final class BlockRenderer
{
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly ViewFactory $views,
        private readonly LinkResolver $links,
        private readonly MediaResolver $media,
        private readonly BlockAnchor $anchors,
    ) {}

    /**
     * @param  array<array-key, mixed>|null  $content
     * @return Collection<int, RenderedBlock>
     */
    public function prepare(?array $content, ?Page $page = null): Collection
    {
        $items = collect($content ?? [])
            ->values()
            ->filter(fn (mixed $item): bool => is_array($item) && is_string($item['type'] ?? null))
            ->filter(fn (array $item): bool => $this->registry->has($item['type'])
                || $this->handleUnknown($item['type']))
            ->values();

        // Pozycję w dokumencie liczymy tylko wśród bloków, które coś
        // pokazują — inaczej klocek danych strukturalnych na początku
        // strony zabrałby h1 widocznemu nagłówkowi.
        $total = $items->filter(fn (array $item): bool => $this->registry->get($item['type'])->rendersContent())->count();
        $position = 0;
        $usedAnchors = [];

        return $items
            ->map(function (array $item) use ($total, $page, &$usedAnchors, &$position): RenderedBlock {
                $definition = $this->registry->get($item['type']);

                $data = new BlockData(
                    $definition->migrate((array) ($item['data'] ?? [])),
                    $this->links,
                    $this->media,
                );

                $context = new BlockContext(min($position, max($total - 1, 0)), max($total, 1), $page);

                if ($definition->rendersContent()) {
                    $position++;
                }

                return new RenderedBlock(
                    type: $definition->type(),
                    view: $this->resolveView($definition),
                    // headingId dokladamy tutaj, a nie w kazdym bloku
                    // z osobna: zalezy wylacznie od pozycji na stronie.
                    // Numery telefonów w tekstach bloków nie łamią się
                    // w środku wiersza. Tylko dane widoku — JSON-LD
                    // (schema) dostaje tekst bez zmian.
                    data: PhoneNumber::keepTogetherIn([
                        ...$definition->data($data, $context),
                        'headingId' => $context->headingId(),
                    ]),
                    schema: $definition->schemaOrg($data, $context),
                    anchor: $this->anchorFor($definition, $item, $usedAnchors),
                );
            })
            ->values();
    }

    /**
     * Kotwica wpisana przez redakcję, o ile wolno jej użyć.
     *
     * Panel waliduje to samo, ale JSON strony da się zmienić z pominięciem
     * panelu, a zła wartość trafiłaby prosto do atrybutu id. Druga sekcja
     * z tą samą kotwicą jej nie dostaje — powtórzony identyfikator rozstraja
     * każde powiązanie, bo przeglądarka bierze pod uwagę tylko pierwszy.
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, true>  $usedAnchors
     */
    private function anchorFor(Block $definition, array $item, array &$usedAnchors): ?string
    {
        $anchor = $item['data'][BlockAnchor::FIELD] ?? null;

        if ($definition->fixedAnchor() !== null
            || ! is_string($anchor)
            || isset($usedAnchors[$anchor])
            || ! $this->anchors->isUsable($anchor)) {
            return null;
        }

        $usedAnchors[$anchor] = true;

        return $anchor;
    }

    /**
     * Kaskada widokow: projekt wygrywa z core.
     *
     *   blocks.hero        -> resources/views/blocks/hero.blade.php      (projekt)
     *   cms::blocks.hero   -> resources/views/cms/blocks/hero.blade.php  (core)
     */
    private function resolveView(Block $block): string
    {
        $projectView = $block->view();

        if ($this->views->exists($projectView)) {
            return $projectView;
        }

        return config('cms.views_namespace', 'cms').'::'.$projectView;
    }

    /**
     * Blok wylaczony w configu albo literowka w typie.
     *
     * Lokalnie krzyczymy, na produkcji logujemy i pomijamy - strona klienta
     * nie moze sie wywalic z powodu jednego osieroconego bloku.
     */
    private function handleUnknown(string $type): bool
    {
        if (app()->environment('local', 'testing')) {
            throw UnknownBlockException::forType($type);
        }

        Log::warning('CMS: pomijam nieznany typ bloku.', ['type' => $type]);

        return false;
    }
}
