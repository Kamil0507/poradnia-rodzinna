<?php

declare(strict_types=1);

namespace App\Filament\Resources\LabTests;

use App\Filament\Resources\LabTests\Pages\ManageLabTests;
use App\Lab\LabCategory;
use App\Lab\LabTest;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Katalog badań laboratorium.
 *
 * Zasób, a nie pole w bloku: badań jest ponad sto, więc repeater byłby
 * nie do użycia. Blok „Katalog badań" tylko je wyświetla — treść prowadzi
 * się tutaj, jedną listą dla całego serwisu.
 */
class LabTestResource extends Resource
{
    protected static ?string $model = LabTest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Katalog badań';

    protected static UnitEnum|string|null $navigationGroup = 'Treść strony';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'badanie';

    protected static ?string $pluralModelLabel = 'Badania';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')
                    ->label('Nazwa badania')
                    ->helperText('Tak, jak pacjent zobaczy ją na skierowaniu.')
                    ->required()
                    ->maxLength(160)
                    ->columnSpanFull(),

                Select::make('category')
                    ->label('Grupa')
                    ->helperText('Po grupach pacjent filtruje listę na stronie.')
                    ->options(LabCategory::class)
                    ->native(false)
                    ->required(),

                TextInput::make('material')
                    ->label('Materiał')
                    ->placeholder('krew, mocz, osocze…')
                    ->maxLength(80),

                TextInput::make('turnaround')
                    ->label('Czas oczekiwania na wynik')
                    ->placeholder('1 dzień roboczy')
                    ->maxLength(80),

                TextInput::make('price')
                    ->label('Cena bez skierowania')
                    ->helperText('Puste = na stronie pokaże się „cena wkrótce". '
                        .'Zero oznaczałoby badanie za darmo.')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(99999)
                    ->suffix('zł'),

                Toggle::make('popular')
                    ->label('Pokaż w „Najczęściej wybierane"')
                    ->default(false),

                TextInput::make('position')
                    ->label('Kolejność')
                    ->helperText('Mniejsza liczba = wyżej. Przy równych decyduje alfabet.')
                    ->numeric()
                    ->default(0)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->columns([
                TextColumn::make('name')
                    ->label('Badanie')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('category')
                    ->label('Grupa')
                    ->badge()
                    ->sortable(),

                TextColumn::make('material')
                    ->label('Materiał')
                    ->toggleable(),

                TextColumn::make('turnaround')
                    ->label('Czas oczekiwania')
                    ->toggleable(),

                TextColumn::make('price')
                    ->label('Cena')
                    ->placeholder('wkrótce')
                    ->suffix(' zł')
                    ->sortable(),

                IconColumn::make('popular')
                    ->label('Popularne')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Grupa')
                    ->options(LabCategory::class),

                TernaryFilter::make('popular')
                    ->label('Najczęściej wybierane'),
            ]);
    }

    public static function getPages(): array
    {
        // Jedna strona z listą i modalami: badanie to pięć pól, więc osobny
        // ekran edycji byłby tylko dodatkowym kliknięciem.
        return [
            'index' => ManageLabTests::route('/'),
        ];
    }
}
