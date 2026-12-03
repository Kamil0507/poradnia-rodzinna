<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\ImageField;
use App\Cms\Fields\LinkField;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Laboratorium partnera: logo, opis i godziny pobrań.
 *
 * Godziny są zwykłym tekstem, a nie polem czasu — na makiecie to zakres
 * „7:00–9:30", a realne harmonogramy bywają nieregularne („pn.–pt. 7:00–9:30,
 * sob. do 10:00"). Sztywne pole czasu zmusiłoby redakcję do obchodzenia go.
 */
final class LabBlock extends Block
{
    public function type(): string
    {
        return 'lab';
    }

    public function label(): string
    {
        return 'Laboratorium partnera';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedBeaker;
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

            Textarea::make('text')
                ->label('Opis')
                ->rows(3)
                ->maxLength(400)
                ->columnSpanFull(),

            ImageField::make('logo', 'Logo laboratorium'),

            TextInput::make('hours_label')
                ->label('Podpis nad godzinami')
                ->default('Godziny pobrań')
                ->maxLength(60),

            TextInput::make('hours')
                ->label('Godziny')
                ->placeholder('7:00–9:30')
                ->maxLength(80),

            Textarea::make('hours_note')
                ->label('Uwaga pod godzinami')
                ->rows(2)
                ->maxLength(200)
                ->columnSpanFull(),

            Repeater::make('links')
                ->label('Odnośniki')
                ->addActionLabel('Dodaj odnośnik')
                ->grid(2)
                ->itemLabel(fn (array $state): ?string => $state['link']['label'] ?? null)
                ->reorderableWithDragAndDrop()
                ->defaultItems(0)
                ->maxItems(3)
                ->schema([
                    LinkField::make('link', 'Odnośnik', required: true),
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
            'text' => $data->string('text'),
            'logo' => $data->image('logo'),
            'hoursLabel' => $data->string('hours_label'),
            'hours' => $data->string('hours'),
            'hoursNote' => $data->string('hours_note'),
            'links' => $data->items('links')
                ->map(fn (BlockData $item): mixed => $item->link('link'))
                ->filter()
                ->values(),
            'level' => $context->headingLevel(),
        ];
    }
}
