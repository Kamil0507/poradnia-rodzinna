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
 * Sekcja opieki koordynowanej: wyróżniony box z listą specjalizacji.
 *
 * Etykieta nad nagłówkiem jest osobnym polem, a nie nagłówkiem niższego
 * poziomu — wizualnie wygląda jak nadtytuł, ale semantycznie to zwykły
 * tekst, więc nie psuje struktury dokumentu.
 */
final class CoordinatedCareBlock extends Block
{
    public function type(): string
    {
        return 'coordinated-care';
    }

    public function label(): string
    {
        return 'Opieka koordynowana';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedHeart;
    }

    public function group(): string
    {
        return 'Bloki Poradni';
    }

    public function schema(): array
    {
        return [
            TextInput::make('label')
                ->label('Etykieta nad nagłówkiem')
                ->placeholder('OPIEKA KOORDYNOWANA')
                ->maxLength(60),

            TextInput::make('heading')
                ->label('Nagłówek')
                ->required()
                ->maxLength(160)
                ->columnSpanFull(),

            Textarea::make('lead')
                ->label('Tekst pod nagłówkiem')
                ->rows(2)
                ->maxLength(300)
                ->columnSpanFull(),

            LinkField::make('cta', 'Przycisk'),

            Repeater::make('items')
                ->label('Specjalizacje')
                ->addActionLabel('Dodaj specjalizację')
                ->grid(3)
                ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                ->reorderableWithDragAndDrop()
                ->defaultItems(0)
                ->columns(2)
                ->schema([
                    Select::make('icon')
                        ->label('Ikona')
                        ->options(Icon::class)
                        ->default(Icon::Heart->value)
                        ->selectablePlaceholder(false)
                        ->required(),

                    TextInput::make('name')
                        ->label('Nazwa')
                        ->required()
                        ->maxLength(60),
                ])
                ->columnSpanFull(),
        ];
    }

    public function itemLabel(array $state): ?string
    {
        return $state['heading'] ?? null;
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        return [
            'label' => $data->string('label'),
            'heading' => $data->string('heading'),
            'lead' => $data->string('lead'),
            'cta' => $data->link('cta'),
            'items' => $data->items('items')
                ->map(fn (BlockData $item): array => [
                    'icon' => $item->enum('icon', Icon::class, Icon::Heart),
                    'name' => $item->string('name'),
                ])
                ->filter(fn (array $item): bool => $item['name'] !== '')
                ->values(),
            'level' => $context->headingLevel(),
        ];
    }
}
