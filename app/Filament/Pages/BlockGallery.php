<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockRegistry;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * Przegląd klocków — ściągawka redakcji.
 *
 * Zakładka w panelu, a nie podstrona serwisu: to materiał dla osoby,
 * która prowadzi treść, a nie dla pacjenta. Jako strona w CMS-ie
 * zaśmiecałaby listę stron i mapę serwisu, a przy nieuwadze dałoby się
 * ją opublikować.
 *
 * Lista bierze się z rejestru bloków, więc nowy klocek pojawia się tu
 * sam, bez dotykania tej klasy.
 */
class BlockGallery extends Page
{
    protected string $view = 'filament.pages.block-gallery';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Przegląd klocków';

    protected static UnitEnum|string|null $navigationGroup = 'Treść strony';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Przegląd klocków';

    protected ?string $subheading = 'Wszystko, co można wstawić na stronę. Szkic pokazuje układ: '
        .'gdzie jest zdjęcie, ile jest kafelków, co stoi obok czego.';

    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    /**
     * Klocki pogrupowane tak samo jak w liście „Dodaj klocek".
     *
     * @return Collection<string, Collection<int, array<string, mixed>>>
     */
    public function getGroups(): Collection
    {
        return collect(app(BlockRegistry::class)->all())
            ->map(fn (Block $block): array => [
                'type' => $block->type(),
                'label' => $block->label(),
                'group' => $block->group(),
                'preview' => $this->previewView($block),
                'once' => $block->maxItems() === 1,
            ])
            ->groupBy('group');
    }

    /**
     * Widok ze szkicem układu: najpierw wersja projektu, potem biblioteki.
     *
     * Ta sama kaskada co przy widokach frontu i przy podpowiedziach
     * w liście klocków.
     */
    private function previewView(Block $block): ?string
    {
        $view = $block->previewView();
        $core = (string) config('cms.views_namespace', 'cms').'::'.$view;

        return match (true) {
            view()->exists($view) => $view,
            view()->exists($core) => $core,
            default => null,
        };
    }
}
