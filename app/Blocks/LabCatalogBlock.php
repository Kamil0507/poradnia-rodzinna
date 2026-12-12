<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\LinkField;
use App\Lab\LabCategory;
use App\Lab\LabTest;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;

/**
 * Katalog badań laboratoryjnych.
 *
 * Blok nie trzyma badań — wyświetla listę prowadzoną w zakładce
 * „Katalog badań". Dzięki temu ta sama lista może stać na kilku
 * podstronach i nie trzeba jej nigdzie przepisywać.
 *
 * Filtrowanie i szukanie dzieje się w przeglądarce, na już wysłanej
 * liście: bez przeładowania, bez zapytań do serwera i — co ważniejsze —
 * bez JS-a lista nadal jest w całości widoczna, tylko bez filtrów.
 */
final class LabCatalogBlock extends Block
{
    public function type(): string
    {
        return 'lab-catalog';
    }

    public function label(): string
    {
        return 'Katalog badań';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedBeaker;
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
        return 'badania';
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
                ->maxLength(400)
                ->columnSpanFull(),

            TextInput::make('search_label')
                ->label('Podpis nad wyszukiwarką')
                ->default('Wyszukaj badanie')
                ->required()
                ->maxLength(80),

            TextInput::make('search_placeholder')
                ->label('Przykład w polu wyszukiwania')
                ->placeholder('np. morfologia, TSH, witamina D')
                ->maxLength(120),

            Toggle::make('show_popular')
                ->label('Zacznij od „Najczęściej wybierane"')
                ->helperText('Wyłączone = od razu cała lista.')
                ->default(true),

            Textarea::make('note')
                ->label('Uwaga pod listą')
                ->helperText('Na przykład informacja, że na skierowanie badania są bezpłatne.')
                ->rows(3)
                ->maxLength(500)
                ->columnSpanFull(),

            LinkField::make('price_list', 'Odnośnik do cennika'),
        ];
    }

    public function itemLabel(array $state): ?string
    {
        return $state['heading'] ?? null;
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        $tests = LabTest::query()->ordered()->get();

        return [
            'heading' => $data->string('heading'),
            'lead' => $data->string('lead'),
            'searchLabel' => $data->string('search_label', 'Wyszukaj badanie'),
            'searchPlaceholder' => $data->string('search_placeholder'),
            'showPopular' => $data->bool('show_popular', true) && $tests->contains('popular', true),
            'note' => $data->string('note'),
            'priceList' => $data->link('price_list'),
            'tests' => $tests,
            // Tylko te grupy, w których coś jest — pusty filtr prowadzi
            // do pustej listy i wygląda jak awaria.
            'categories' => collect(LabCategory::cases())
                ->filter(fn (LabCategory $category): bool => $tests->contains('category', $category))
                ->values(),
            'level' => $context->headingLevel(),
        ];
    }
}
