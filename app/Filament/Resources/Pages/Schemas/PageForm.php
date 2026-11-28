<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Schemas;

use App\Cms\Blocks\BlockRegistry;
use App\Cms\Fields\ImageField;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Formularz strony.
 *
 * ZASADA: w tym pliku nie ma ANI JEDNEGO pola należącego do bloku.
 * Lista bloków przychodzi z BlockRegistry, czyli z config/cms.php.
 * Dodanie bloku nie wymaga tknięcia tej klasy.
 */
class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Strona')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Tytuł')
                            ->required()
                            ->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set): void {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),

                        TextInput::make('slug')
                            ->label('Adres (slug)')
                            ->required()
                            ->maxLength(160)
                            ->unique(ignoreRecord: true)
                            ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->helperText('Tylko małe litery, cyfry i myślniki. Np. o-nas → /o-nas'),

                        ToggleButtons::make('status')
                            ->label('Status')
                            ->options(PageStatus::class)
                            ->default(PageStatus::Draft->value)
                            ->inline()
                            ->grouped()
                            ->required(),

                        DateTimePicker::make('published_at')
                            ->label('Data publikacji')
                            ->seconds(false)
                            ->helperText('Puste = widoczna od razu po opublikowaniu. Data w przyszłości = strona pojawi się sama.'),
                    ]),

                Section::make('SEO')
                    ->description('Wszystko opcjonalne — puste pola mają sensowne wartości domyślne.')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        TextInput::make('meta_title')
                            ->label('Tytuł w wyszukiwarce')
                            ->placeholder(fn (?Page $record): string => $record?->title ?? 'Tytuł strony')
                            ->helperText('Puste = tytuł strony. Najlepiej do 60 znaków.')
                            ->maxLength(160),

                        TextInput::make('canonical_url')
                            ->label('Adres kanoniczny')
                            ->placeholder(fn (?Page $record): string => $record?->url() ?? '')
                            ->helperText('Puste = adres tej strony. Wypełnij tylko przy zduplikowanej treści.')
                            ->url()
                            ->maxLength(255),

                        Textarea::make('meta_description')
                            ->label('Opis w wyszukiwarce')
                            ->helperText('Najlepiej 120–160 znaków.')
                            ->rows(2)
                            ->maxLength(320)
                            ->columnSpanFull(),

                        Toggle::make('robots_index')
                            ->label('Pozwól indeksować')
                            ->helperText('Wyłączone = noindex. Strona zniknie też z sitemap.xml.')
                            ->default(true),

                        Toggle::make('robots_follow')
                            ->label('Pozwól podążać za linkami')
                            ->default(true),

                        TextInput::make('og_title')
                            ->label('Tytuł przy udostępnianiu')
                            ->helperText('Puste = tytuł w wyszukiwarce.')
                            ->maxLength(160),

                        ImageField::picker('og_image_id', 'Obraz przy udostępnianiu')
                            ->helperText('Zalecane 1200×630 px.'),

                        Textarea::make('og_description')
                            ->label('Opis przy udostępnianiu')
                            ->helperText('Puste = opis w wyszukiwarce.')
                            ->rows(2)
                            ->maxLength(320)
                            ->columnSpanFull(),
                    ]),

                Section::make('Treść')
                    ->description('Dodaj blok, wybierz układ, uzupełnij treść. Kolejność zmieniasz przeciąganiem. Zapis tworzy wersję roboczą — odwiedzający zobaczą ją dopiero po „Opublikuj zmiany".')
                    ->schema([
                        Builder::make('content')
                            ->hiddenLabel()
                            // Jedyne źródło prawdy: config/cms.php → BlockRegistry.
                            ->blocks(app(BlockRegistry::class)->toFilamentBlocks())
                            ->addActionLabel('Dodaj blok')
                            ->blockNumbers(false)
                            ->blockPickerColumns(2)
                            ->blockPickerWidth('xl')
                            ->collapsible()
                            // Zwinięte domyślnie: strona z 30 blokami ma pozostać
                            // używalna w Livewire.
                            ->collapsed()
                            ->cloneable()
                            ->reorderableWithDragAndDrop()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
