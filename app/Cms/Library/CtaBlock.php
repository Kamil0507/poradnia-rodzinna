<?php

declare(strict_types=1);

namespace App\Cms\Library;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\LinkField;
use App\Cms\Library\Variants\PanelTone;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;

class CtaBlock extends Block
{
    public function type(): string
    {
        return 'cta';
    }

    public function label(): string
    {
        return 'Zachęta z przyciskiem';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedMegaphone;
    }

    public function group(): string
    {
        return 'Bloki uniwersalne';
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
                ->label('Tekst uzupełniający')
                ->rows(2)
                ->maxLength(240)
                ->columnSpanFull(),

            ToggleButtons::make('tone')
                ->label('Tło boksu')
                ->options(PanelTone::class)
                ->default(PanelTone::Light->value)
                ->inline()
                ->grouped()
                ->required()
                ->columnSpanFull(),

            LinkField::make('link', 'Przycisk', required: true),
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
            // Numer w napisie przycisku nie łamie się w środku — twarde
            // spacje dokłada BlockRenderer dla danych wszystkich bloków.
            'link' => $data->link('link'),
            'tone' => $data->enum('tone', PanelTone::class, PanelTone::Light),
            'level' => $context->headingLevel(),
        ];
    }
}
