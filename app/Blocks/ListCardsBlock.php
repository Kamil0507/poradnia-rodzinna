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
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;

/**
 * Karty z wypunktowaniem — obszar, a pod nim lista rzeczy, które obejmuje.
 *
 * Pozycje listy wpisuje się po jednej w linii, a nie w zagnieżdżonym
 * repeaterze: przy pięciu kartach po cztery pozycje redakcja klikałaby
 * dwadzieścia razy „dodaj", zamiast wpisać tekst z klawiatury.
 */
final class ListCardsBlock extends Block
{
    public function type(): string
    {
        return 'list-cards';
    }

    public function label(): string
    {
        return 'Karty z wypunktowaniem';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedRectangleStack;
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

            Toggle::make('as_steps')
                ->label('Pokaż jako kolejne etapy')
                ->helperText('Karty dostają numery 1, 2, 3… i czytnik ekranu ogłasza je jako '
                    .'listę po kolei. Włącz, gdy kolejność ma znaczenie, np. przygotowanie do badania.')
                ->default(false)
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
                ->grid(2)
                ->schema([
                    Select::make('icon')
                        ->label('Ikona')
                        ->options(Icon::class)
                        ->native(false),

                    TextInput::make('title')
                        ->label('Nazwa')
                        ->required()
                        ->maxLength(120),

                    Textarea::make('bullets')
                        ->label('Pozycje listy')
                        ->helperText('Po jednej w linii. Puste linie pomijamy.')
                        ->rows(4)
                        ->maxLength(600)
                        ->columnSpanFull(),

                    Textarea::make('note')
                        ->label('Uwaga pod listą')
                        ->rows(2)
                        ->maxLength(240)
                        ->columnSpanFull(),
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
        $items = $data->items('items')
            ->map(fn (BlockData $item): array => [
                'icon' => $item->enum('icon', Icon::class),
                'title' => $item->string('title'),
                'bullets' => self::lines($item->string('bullets')),
                'note' => $item->string('note'),
            ])
            ->filter(fn (array $item): bool => $item['title'] !== '')
            ->values();

        return [
            'heading' => $data->string('heading'),
            'lead' => $data->string('lead'),
            'items' => $items,
            'asSteps' => $data->bool('as_steps'),
            'columns' => self::columns($items->count()),
            'level' => $context->headingLevel(),
            'cardLevel' => $context->subHeadingLevel(),
        ];
    }

    /**
     * Liczba kolumn na szerokim ekranie, dobrana tak, żeby nie zostawała
     * samotna karta w ostatnim rzędzie: cztery karty to 2×2, a nie 3+1,
     * siedem to 4+3, a nie 3+3+1. Jedna karta zajmuje całą szerokość (jej
     * punkty idą wtedy w dwóch kolumnach), zamiast stać w jednej trzeciej
     * z pustką obok. Ta sama reguła co .grid-balanced w CSS.
     */
    private static function columns(int $count): int
    {
        return match (true) {
            $count <= 1 => 1,
            $count === 2, $count === 4 => 2,
            $count > 4 && $count % 3 === 1 => 4,
            default => 3,
        };
    }

    /**
     * Tekst z pola wielolinijkowego na listę pozycji.
     *
     * Podział idzie przez explode, a nie przez wyrażenie regularne.
     * Wcześniejszy wzorzec /\R/ dopasowywał — bez modyfikatora /u —
     * także pojedynczy bajt 0x85 (NEL), a to drugi bajt litery „ą”
     * w UTF-8. Każde „ą” w wypunktowaniu pękało wtedy na pół i na
     * stronie zostawał romb ze znakiem zapytania.
     *
     * @return array<int, string>
     */
    private static function lines(string $text): array
    {
        $linie = explode("\n", str_replace("\r\n", "\n", str_replace("\r", "\n", $text)));

        return array_values(array_filter(array_map(
            static fn (string $line): string => trim($line),
            $linie,
        ), static fn (string $line): bool => $line !== ''));
    }
}
