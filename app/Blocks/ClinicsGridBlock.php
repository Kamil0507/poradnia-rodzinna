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
 * Siatka poradni specjalistycznych.
 *
 * Z uwag do makiety: CAŁY kafel jest linkiem, nie sama nazwa. Dlatego
 * odnośnik jest wymagany dla każdej pozycji — kafel bez celu byłby
 * pułapką dla klikającego.
 */
final class ClinicsGridBlock extends Block
{
    public function type(): string
    {
        return 'clinics-grid';
    }

    public function label(): string
    {
        return 'Kafelki poradni';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedRectangleGroup;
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

            LinkField::make('all_link', 'Odnośnik „zobacz wszystkie”'),

            Repeater::make('items')
                ->label('Poradnie')
                ->addActionLabel('Dodaj poradnię')
                ->grid(3)
                ->itemLabel(fn (array $state): ?string => $state['link']['label'] ?? null)
                ->collapsible()
                ->collapsed()
                ->reorderableWithDragAndDrop()
                ->minItems(1)
                ->defaultItems(1)
                ->schema([
                    Select::make('icon')
                        ->label('Ikona')
                        ->options(Icon::class)
                        ->default(Icon::Stethoscope->value)
                        ->selectablePlaceholder(false)
                        ->required(),

                    // Cały kafel jest linkiem, więc odnośnik jest obowiązkowy.
                    LinkField::make('link', 'Poradnia', required: true),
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
            'allLink' => $data->link('all_link'),
            'items' => $data->items('items')
                ->map(fn (BlockData $item): array => [
                    'icon' => $item->enum('icon', Icon::class, Icon::Stethoscope),
                    'link' => $item->link('link'),
                ])
                ->filter(fn (array $item): bool => $item['link'] !== null)
                ->values(),
            'level' => $context->headingLevel(),
        ];
    }
}
