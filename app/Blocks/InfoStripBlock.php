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
 * Pasek najważniejszych informacji pod hero.
 *
 * Na makiecie: rejestracja, opieka koordynowana, laboratorium i dostępność
 * placówek — cztery kafle z ikoną, krótkim opisem i odnośnikiem.
 *
 * Blok projektowy, nie biblioteczny: układ „karta nachodząca na hero"
 * jest rozwiązaniem tej realizacji, a nie wzorcem dla każdej strony.
 */
final class InfoStripBlock extends Block
{
    public function type(): string
    {
        return 'info-strip';
    }

    public function label(): string
    {
        return 'Pasek czterech kafelków';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedSquares2x2;
    }

    public function group(): string
    {
        return 'Bloki Poradni';
    }

    public function maxItems(): ?int
    {
        return 1;
    }

    public function schema(): array
    {
        return [
            Repeater::make('items')
                ->hiddenLabel()
                ->addActionLabel('Dodaj kafel')
                // Kafle leżą obok siebie, tak jak na stronie.
                ->grid(2)
                ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->collapsible()
                ->collapsed()
                ->reorderableWithDragAndDrop()
                ->minItems(1)
                // Cztery kafle mieszczą się w rzędzie; więcej rozsypuje układ.
                ->maxItems(4)
                ->defaultItems(1)
                ->schema([
                    Select::make('icon')
                        ->label('Ikona')
                        ->options(Icon::class)
                        ->default(Icon::Phone->value)
                        ->selectablePlaceholder(false)
                        ->required(),

                    TextInput::make('title')
                        ->label('Tytuł')
                        ->required()
                        ->maxLength(60),

                    TextInput::make('highlight')
                        ->label('Wyróżniona treść')
                        ->helperText('Numer telefonu albo godziny. Opcjonalne. Numer telefonu '
                            .'sam staje się odnośnikiem do zadzwonienia.')
                        ->maxLength(60),

                    Textarea::make('text')
                        ->label('Opis')
                        ->rows(2)
                        ->maxLength(200)
                        ->columnSpanFull(),

                    LinkField::make('link', 'Odnośnik'),
                ])
                ->columnSpanFull(),
        ];
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        return [
            'items' => $data->items('items')
                ->map(fn (BlockData $item): array => [
                    'icon' => $item->enum('icon', Icon::class, Icon::Phone),
                    'title' => $item->string('title'),
                    'highlight' => $item->string('highlight'),
                    'highlightPhone' => PhoneNumber::find($item->string('highlight')),
                    'text' => $item->string('text'),
                    'link' => $item->link('link'),
                ])
                ->filter(fn (array $item): bool => $item['title'] !== '')
                ->values(),
        ];
    }
}
