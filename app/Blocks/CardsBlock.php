<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Karty z ikoną — rząd krótkich korzyści albo cech.
 *
 * Nad kartami mieści się rząd plakietek (na makiecie: skład zespołu).
 * Plakietki to tekst, nie odnośniki — gdyby były klikalne, musiałyby
 * mieć cel, a tu nie ma dokąd prowadzić.
 */
final class CardsBlock extends Block
{
    public function type(): string
    {
        return 'cards';
    }

    public function label(): string
    {
        return 'Karty z ikoną';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedSquares2x2;
    }

    public function group(): string
    {
        return 'Bloki Poradni';
    }

    public function schema(): array
    {
        return [
            TextInput::make('heading')
                ->label('Nagłówek')
                ->required()
                ->maxLength(140)
                ->columnSpanFull(),

            Textarea::make('lead')
                ->label('Tekst pod nagłówkiem')
                ->rows(2)
                ->maxLength(300)
                ->columnSpanFull(),

            Repeater::make('badges')
                ->label('Plakietki obok nagłówka')
                ->addActionLabel('Dodaj plakietkę')
                ->itemLabel(fn (array $state): ?string => $state['text'] ?? null)
                ->reorderableWithDragAndDrop()
                ->defaultItems(0)
                ->grid(3)
                ->schema([
                    TextInput::make('text')
                        ->label('Treść')
                        ->required()
                        ->maxLength(60),
                ])
                ->columnSpanFull(),

            Repeater::make('items')
                ->label('Karty')
                ->addActionLabel('Dodaj kartę')
                ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->collapsible()
                ->collapsed()
                ->reorderableWithDragAndDrop()
                ->minItems(1)
                ->defaultItems(1)
                ->grid(3)
                ->schema([
                    Select::make('icon')
                        ->label('Ikona')
                        ->options(Icon::class)
                        ->native(false),

                    TextInput::make('title')
                        ->label('Nazwa')
                        ->required()
                        ->maxLength(120),

                    Textarea::make('text')
                        ->label('Opis')
                        ->rows(3)
                        ->maxLength(300),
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
            'heading' => $data->string('heading'),
            'lead' => $data->string('lead'),
            'badges' => $data->items('badges')
                ->map(fn (BlockData $item): string => $item->string('text'))
                ->filter(fn (string $text): bool => $text !== '')
                ->values(),
            'items' => $data->items('items')
                ->map(fn (BlockData $item): array => [
                    'icon' => $item->enum('icon', Icon::class),
                    'title' => $item->string('title'),
                    'text' => $item->string('text'),
                ])
                ->filter(fn (array $item): bool => $item['title'] !== '')
                ->values(),
            'level' => $context->headingLevel(),
            'cardLevel' => $context->subHeadingLevel(),
        ];
    }
}
