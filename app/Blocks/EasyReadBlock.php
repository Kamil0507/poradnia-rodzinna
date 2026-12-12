<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\LinkField;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Tekst łatwy do czytania (ETR).
 *
 * Ustawa o dostępności cyfrowej wymaga od podmiotów publicznych
 * informacji w tekście łatwym do czytania i zrozumienia. Ten blok
 * daje jej stałe miejsce: krótkie zdania, po jednym w wierszu,
 * każde z ikoną, plus odnośnik do pozostałych tekstów ETR.
 *
 * Pole na zdanie jest KRÓTKIE i bez formatowania celowo. Tekst łatwy
 * do czytania ma mieć jedno zdanie w wierszu, bez pogrubień i list
 * zagnieżdżonych — gdyby to był RichEditor, pierwsza wklejona z Worda
 * treść zniszczyłaby cały sens tej sekcji.
 */
final class EasyReadBlock extends Block
{
    public function type(): string
    {
        return 'easy-read';
    }

    public function label(): string
    {
        return 'Tekst łatwy do czytania';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedChatBubbleBottomCenterText;
    }

    public function group(): string
    {
        return 'Bloki Poradni';
    }

    public function maxItems(): ?int
    {
        return 1;
    }

    public function fixedAnchor(): ?string
    {
        return 'etr';
    }

    public function schema(): array
    {
        return [
            TextInput::make('heading')
                ->label('Nagłówek')
                ->required()
                ->maxLength(140)
                ->columnSpanFull(),

            Repeater::make('items')
                ->label('Zdania')
                ->helperText('Jedno krótkie zdanie na wiersz. Bez skrótów i zdań '
                    .'złożonych — ten blok czytają osoby z trudnościami w czytaniu.')
                ->addActionLabel('Dodaj zdanie')
                ->itemLabel(fn (array $state): ?string => $state['text'] ?? null)
                ->reorderableWithDragAndDrop()
                ->minItems(1)
                ->defaultItems(1)
                ->columns(4)
                ->schema([
                    Select::make('icon')
                        ->label('Ikona')
                        ->options(Icon::class)
                        ->native(false),

                    Textarea::make('text')
                        ->label('Zdanie')
                        ->rows(2)
                        ->required()
                        ->maxLength(200)
                        ->columnSpan(3),
                ])
                ->columnSpanFull(),

            LinkField::make('link', 'Odnośnik pod zdaniami'),
        ];
    }

    public function itemLabel(array $state): ?string
    {
        return $state['heading'] ?? null;
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        return [
            'heading' => $data->string('heading'),
            'items' => $data->items('items')
                ->map(fn (BlockData $item): array => [
                    'icon' => $item->enum('icon', Icon::class),
                    'text' => $item->string('text'),
                ])
                ->filter(fn (array $item): bool => $item['text'] !== '')
                ->values(),
            'link' => $data->link('link'),
            'level' => $context->headingLevel(),
        ];
    }
}
