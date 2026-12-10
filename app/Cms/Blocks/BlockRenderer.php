<?php

declare(strict_types=1);

namespace App\Cms\Blocks;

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

        $total = $items->count();

        return $items
            ->map(function (array $item, int $index) use ($total, $page): RenderedBlock {
                $definition = $this->registry->get($item['type']);

                $data = new BlockData(
                    $definition->migrate((array) ($item['data'] ?? [])),
                    $this->links,
                    $this->media,
                );

                $context = new BlockContext($index, $total, $page);

                return new RenderedBlock(
                    type: $definition->type(),
                    view: $this->resolveView($definition),
                    // headingId dokladamy tutaj, a nie w kazdym bloku
                    // z osobna: zalezy wylacznie od pozycji na stronie.
                    data: [
                        ...$definition->data($data, $context),
                        'headingId' => $context->headingId(),
                    ],
                    schema: $definition->schemaOrg($data, $context),
                );
            })
            ->values();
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
