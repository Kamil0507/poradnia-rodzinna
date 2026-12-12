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
 *
 * Etykiety i podpowiedzi pisane są dla rejestracji przychodni, nie dla
 * programisty: zamiast „slug" jest „adres strony", zamiast „SEO" jest
 * „co widać w Google". Każda podpowiedź mówi, GDZIE na stronie dana
 * rzecz się pokaże.
 */
class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            // Jedna kolumna sekcji. Domyślnie Filament stawiał je obok
            // siebie i edytor bloków dostawał połowę ekranu — kafle
            // układały się w wąski słupek, choć na stronie stoją w rzędzie.
            ->columns(1)
            ->components([
                Section::make('Nazwa i adres')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('Tytuł strony')
                            ->helperText('Widać go na karcie przeglądarki i w wynikach Google.')
                            ->required()
                            ->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set): void {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),

                        TextInput::make('slug')
                            ->label('Adres strony')
                            // Prefiks pokazuje adres w całości, więc nie trzeba
                            // sobie wyobrażać, co się z tego poskłada.
                            ->prefix(rtrim((string) config('app.url'), '/').'/')
                            ->required()
                            ->maxLength(160)
                            ->unique(ignoreRecord: true)
                            ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->validationMessages([
                                'regex' => 'Adres może mieć tylko małe litery bez polskich znaków, '
                                    .'cyfry i myślniki. Na przykład: cennik-badan.',
                                'unique' => 'Inna strona ma już taki adres. Wybierz inny.',
                            ])
                            // Zmiana adresu strony głównej zepsułaby całą witrynę,
                            // więc tego pola po prostu nie da się tu ruszyć.
                            ->disabled(fn (?Page $record): bool => self::isHome($record))
                            ->dehydrated(fn (?Page $record): bool => ! self::isHome($record))
                            ->helperText(fn (?Page $record): string => self::isHome($record)
                                ? 'To jest strona główna — jej adresu nie zmieniamy.'
                                : 'Po zmianie adresu stary odnośnik przestawiamy na nowy automatycznie, '
                                    .'więc linki z Google i z wizytówek nadal działają.'),

                        ToggleButtons::make('status')
                            ->label('Kto widzi tę stronę')
                            ->options(PageStatus::class)
                            ->helperText('Szkic widzisz tylko Ty w panelu. Opublikowana jest dostępna '
                                .'dla wszystkich pod swoim adresem.')
                            ->default(PageStatus::Draft->value)
                            ->inline()
                            ->grouped()
                            ->required(),

                        DateTimePicker::make('published_at')
                            ->label('Pokaż dopiero od')
                            ->seconds(false)
                            ->helperText('Zostaw puste, żeby strona była widoczna od razu. '
                                .'Data w przyszłości = strona pojawi się sama tego dnia.'),
                    ]),

                Section::make('Treść strony')
                    ->columnSpanFull()
                    ->description('Strona składa się z klocków. Dodaj klocek, wpisz tekst, '
                        .'wybierz zdjęcie. Kolejność zmieniasz przeciągając za uchwyt po lewej. '
                        .'Zapis nie zmienia jeszcze tego, co widzą odwiedzający — do tego służy '
                        .'zielony przycisk „Opublikuj zmiany" na górze.')
                    ->schema([
                        Builder::make('content')
                            ->hiddenLabel()
                            // Jedyne źródło prawdy: config/cms.php → BlockRegistry.
                            ->blocks(app(BlockRegistry::class)->toFilamentBlocks())
                            ->addActionLabel('Dodaj klocek')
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

                Section::make('Co widać w Google i na Facebooku')
                    ->columnSpanFull()
                    ->description('Wszystko tu jest opcjonalne. Puste pola uzupełniamy sami '
                        .'na podstawie tytułu i treści strony — jeśli nie masz pewności, '
                        .'nie wypełniaj. Typ strony dla wyszukiwarek, dane poradni i własny '
                        .'JSON-LD ustawisz klockiem „Dane strukturalne (JSON-LD)” w treści strony.')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        TextInput::make('meta_title')
                            ->label('Nagłówek w wynikach Google')
                            ->placeholder(fn (?Page $record): string => $record?->title ?? 'Tytuł strony')
                            ->helperText('Puste = tytuł strony. Najlepiej zmieścić się w 60 znakach.')
                            ->maxLength(160),

                        Textarea::make('meta_description')
                            ->label('Opis pod nagłówkiem w Google')
                            ->helperText('Dwa–trzy zdania zachęty, najlepiej 120–160 znaków.')
                            ->rows(2)
                            ->maxLength(320),

                        TextInput::make('og_title')
                            ->label('Nagłówek przy wysłaniu linku')
                            ->helperText('Co się pokaże, gdy ktoś wklei link na Facebooka '
                                .'albo wyśle go w wiadomości. Puste = nagłówek z Google.')
                            ->maxLength(160),

                        ImageField::picker('og_image_id', 'Obrazek przy wysłaniu linku')
                            ->helperText('Najlepszy kształt to prostokąt 1200 na 630 pikseli.'),

                        Textarea::make('og_description')
                            ->label('Opis przy wysłaniu linku')
                            ->helperText('Puste = opis z Google.')
                            ->rows(2)
                            ->maxLength(320),

                        TextInput::make('canonical_url')
                            ->label('Adres oryginału tej treści')
                            ->placeholder(fn (?Page $record): string => $record?->url() ?? '')
                            ->helperText('Wypełnij tylko wtedy, gdy ta sama treść jest już '
                                .'pod innym adresem i to tamten ma się liczyć w Google. '
                                .'Zwykle zostaw puste.')
                            ->url()
                            ->maxLength(255),

                        Toggle::make('robots_index')
                            ->label('Pozwól Google pokazywać tę stronę')
                            ->helperText('Wyłącz dla stron, które mają istnieć, ale nie mają się '
                                .'wyświetlać w wyszukiwarce. Znikną też z mapy strony.')
                            ->default(true),

                        Toggle::make('robots_follow')
                            ->label('Pozwól Google chodzić po odnośnikach z tej strony')
                            ->helperText('Prawie zawsze zostaje włączone.')
                            ->default(true),
                    ]),
            ]);
    }

    private static function isHome(?Page $record): bool
    {
        return $record !== null && $record->slug === (string) config('cms.home_slug');
    }
}
