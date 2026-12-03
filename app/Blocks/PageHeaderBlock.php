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
use Filament\Schemas\Components\Fieldset;
use Filament\Support\Icons\Heroicon;

/**
 * Nagłówek podstrony.
 *
 * To, co na podstronie zastępuje baner ze strony głównej: nadtytuł,
 * H1, zdanie wprowadzenia, plakietki z warunkami („NFZ", „bez
 * skierowania") i dwa przyciski. Bez zdjęcia — podstrony w makietach
 * A3 zaczynają się tekstem na białym.
 *
 * Jeden na stronę, bo to nagłówek dokumentu, a nie sekcja.
 *
 * Blok siedzi w katalogu projektu, nie w bibliotece, z jednego powodu:
 * plakietki wybierają ikonę z enuma App\Blocks\Icon, a rdzeń CMS-a nie
 * może zależeć od niczego z App\. Przy wydzielaniu paczki trzeba będzie
 * najpierw przenieść listę ikon do konfiguracji.
 */
final class PageHeaderBlock extends Block
{
    public function type(): string
    {
        return 'page-header';
    }

    public function label(): string
    {
        return 'Nagłówek podstrony';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedBars3CenterLeft;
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
            TextInput::make('eyebrow')
                ->label('Mała linijka nad nagłówkiem')
                ->helperText('Drobny napis wersalikami. Można zostawić puste.')
                ->maxLength(120)
                ->columnSpanFull(),

            TextInput::make('heading')
                ->label('Nagłówek')
                ->helperText('Największy napis na podstronie. Jeden na stronę.')
                ->required()
                ->maxLength(140)
                ->columnSpanFull(),

            Textarea::make('lead')
                ->label('Tekst pod nagłówkiem')
                ->rows(3)
                ->maxLength(400)
                ->columnSpanFull(),

            Repeater::make('badges')
                ->label('Plakietki')
                ->helperText('Krótkie warunki, na przykład „NFZ" albo „bez skierowania".')
                ->addActionLabel('Dodaj plakietkę')
                ->itemLabel(fn (array $state): ?string => $state['text'] ?? null)
                ->reorderableWithDragAndDrop()
                ->defaultItems(0)
                ->grid(2)
                ->columns(2)
                ->schema([
                    Select::make('icon')
                        ->label('Ikona (opcjonalna)')
                        ->options(Icon::class)
                        ->native(false),

                    TextInput::make('text')
                        ->label('Treść')
                        ->required()
                        ->maxLength(80),
                ])
                ->columnSpanFull(),

            LinkField::make('cta', 'Przycisk główny'),
            LinkField::make('cta_secondary', 'Przycisk dodatkowy'),

            Fieldset::make('Diagram obok nagłówka (opcjonalny)')
                ->columns(2)
                ->schema([
                    TextInput::make('ring_center')
                        ->label('Napis w środku koła')
                        ->placeholder('Lekarz rodzinny')
                        ->maxLength(60),

                    TextInput::make('ring_center_note')
                        ->label('Drugi wiersz w środku')
                        ->placeholder('plan opieki IPOM')
                        ->maxLength(60),

                    Textarea::make('ring_alt')
                        ->label('Opis diagramu dla osób niewidomych')
                        ->helperText('Jedno zdanie o tym, co diagram pokazuje. Bez niego '
                            .'diagram się nie wyświetli — obrazek bez opisu jest dla '
                            .'czytnika ekranu ścianą milczenia.')
                        ->rows(2)
                        ->maxLength(300)
                        ->columnSpanFull(),

                    Repeater::make('ring')
                        ->label('Punkty dookoła')
                        ->helperText('Rozkładają się równo na okręgu. Najlepiej wygląda '
                            .'od trzech do sześciu.')
                        ->addActionLabel('Dodaj punkt')
                        ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                        ->reorderableWithDragAndDrop()
                        ->defaultItems(0)
                        ->maxItems(8)
                        ->grid(2)
                        ->columns(2)
                        ->schema([
                            Select::make('icon')
                                ->label('Ikona')
                                ->options(Icon::class)
                                ->native(false),

                            TextInput::make('name')
                                ->label('Nazwa')
                                ->required()
                                ->maxLength(60),
                        ])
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
        return [
            'eyebrow' => $data->string('eyebrow'),
            'heading' => $data->string('heading'),
            'lead' => $data->string('lead'),
            'badges' => $data->items('badges')
                ->map(fn (BlockData $item): array => [
                    'icon' => $item->enum('icon', Icon::class, null),
                    'text' => $item->string('text'),
                ])
                ->filter(fn (array $item): bool => $item['text'] !== '')
                ->values(),
            'cta' => $data->link('cta'),
            'ctaSecondary' => $data->link('cta_secondary'),
            'ringCenter' => $data->string('ring_center'),
            'ringCenterNote' => $data->string('ring_center_note'),
            // Diagram bez opisu alternatywnego w ogóle się nie renderuje.
            // Lepiej, żeby redakcja zobaczyła brak obrazka i uzupełniła opis,
            // niż żeby część odwiedzających dostała treść, której nie widzi.
            'ringAlt' => $data->string('ring_alt'),
            'ring' => $data->string('ring_alt') === ''
                ? collect()
                : $data->items('ring')
                    ->map(fn (BlockData $item): array => [
                        'icon' => $item->enum('icon', Icon::class),
                        'name' => $item->string('name'),
                    ])
                    ->filter(fn (array $item): bool => $item['name'] !== '')
                    ->values(),
            'level' => $context->headingLevel(),
        ];
    }
}
