<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Kroki — „co się dzieje po kolei".
 *
 * Numer nadaje widok, a nie redakcja: po przestawieniu kroków
 * przeciąganiem numeracja sama się poprawia, więc nie da się zostawić
 * dwóch „kroków 2".
 */
final class StepsBlock extends Block
{
    /**
     * Sekcja ma staly identyfikator, bo przyciski w naglowkach stron
     * prowadza do niej kotwica (#kroki). Ta sama konwencja co
     * w ContactFormBlock.
     */
    public const ANCHOR = 'kroki';

    public function type(): string
    {
        return 'steps';
    }

    public function label(): string
    {
        return 'Kroki po kolei';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedListBullet;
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
        return self::ANCHOR;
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

            Repeater::make('items')
                ->label('Kroki')
                ->helperText('Numery dopisujemy sami, według kolejności.')
                ->addActionLabel('Dodaj krok')
                ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->collapsible()
                ->collapsed()
                ->reorderableWithDragAndDrop()
                ->minItems(1)
                ->defaultItems(1)
                ->grid(3)
                ->schema([
                    TextInput::make('title')
                        ->label('Nazwa kroku')
                        ->required()
                        ->maxLength(120),

                    Textarea::make('text')
                        ->label('Opis')
                        ->rows(3)
                        ->maxLength(400),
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
            'items' => $data->items('items')
                ->map(fn (BlockData $item): array => [
                    'title' => $item->string('title'),
                    'text' => $item->string('text'),
                ])
                ->filter(fn (array $item): bool => $item['title'] !== '')
                ->values(),
            'level' => $context->headingLevel(),
            'stepLevel' => $context->subHeadingLevel(),
        ];
    }
}
