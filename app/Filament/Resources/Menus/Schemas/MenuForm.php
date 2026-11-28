<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus\Schemas;

use App\Cms\Fields\LinkField;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Edytor menu.
 *
 * Repeater zamiast własnego edytora drzewa: przeciąganie, dodawanie
 * i usuwanie dostajemy z Filamenta, a dwa poziomy odwzorowuje zwykły
 * Repeater w Repeaterze. Pozycje korzystają z tego samego LinkField
 * co bloki, więc link do strony to page_id, a nie wklejony URL.
 */
class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Menu')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nazwa')
                            ->required()
                            ->maxLength(120),

                        TextInput::make('handle')
                            ->label('Identyfikator')
                            ->helperText('Używany w kodzie szablonu, np. main albo footer.')
                            ->required()
                            ->maxLength(60)
                            ->unique(ignoreRecord: true)
                            ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            // Zmiana identyfikatora po wdrożeniu odpina menu
                            // od szablonu, więc ustawiamy go tylko raz.
                            ->disabledOn('edit')
                            ->dehydrated(),
                    ]),

                Section::make('Pozycje')
                    ->description('Przeciągnij, żeby zmienić kolejność. Pozycja może mieć podpozycje.')
                    ->schema([
                        Repeater::make('items')
                            ->hiddenLabel()
                            ->addActionLabel('Dodaj pozycję')
                            ->itemLabel(fn (array $state): ?string => $state['link']['label'] ?? null)
                            ->collapsible()
                            ->collapsed()
                            ->reorderableWithDragAndDrop()
                            ->defaultItems(0)
                            ->schema([
                                LinkField::make('link', 'Odnośnik', required: true),

                                Repeater::make('children')
                                    ->label('Podpozycje')
                                    ->addActionLabel('Dodaj podpozycję')
                                    ->itemLabel(fn (array $state): ?string => $state['link']['label'] ?? null)
                                    ->collapsible()
                                    ->collapsed()
                                    ->reorderableWithDragAndDrop()
                                    ->defaultItems(0)
                                    ->schema([
                                        LinkField::make('link', 'Odnośnik', required: true),
                                    ]),
                            ])
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
