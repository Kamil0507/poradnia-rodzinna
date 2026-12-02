<?php

declare(strict_types=1);

namespace App\Cms\Library;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\ImageField;
use App\Cms\Fields\LinkField;
use App\Cms\Library\Variants\HeroVariant;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;

class HeroBlock extends Block
{
    public function type(): string
    {
        return 'hero';
    }

    public function label(): string
    {
        return 'Baner powitalny';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedSparkles;
    }

    public function group(): string
    {
        return 'Bloki uniwersalne';
    }

    /** Jeden baner na stronę — to nagłówek dokumentu, nie sekcja. */
    public function maxItems(): ?int
    {
        return 1;
    }

    public function schema(): array
    {
        return [
            // TextInput, nie RichEditor: nagłówek to tekst, nie formatowanie.
            TextInput::make('heading')
                ->label('Nagłówek')
                ->helperText('Największy napis na stronie. Jeden na stronę.')
                ->required()
                ->maxLength(120)
                ->columnSpanFull(),

            // Textarea, nie RichEditor: lead ma być jednym akapitem.
            Textarea::make('lead')
                ->label('Tekst pod nagłówkiem')
                ->helperText('Jedno, dwa zdania. Dłuższy opis daj w osobnym klocku.')
                ->rows(3)
                ->maxLength(320)
                ->columnSpanFull(),

            ToggleButtons::make('variant')
                ->label('Układ banera')
                ->options(HeroVariant::class)
                ->default(HeroVariant::Default->value)
                ->inline()
                ->grouped()
                ->required()
                ->columnSpanFull(),

            ImageField::make('image', 'Zdjęcie'),

            LinkField::make('cta', 'Przycisk (opcjonalny)'),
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
            'image' => $data->image('image'),
            'cta' => $data->link('cta'),
            'variant' => $data->enum('variant', HeroVariant::class, HeroVariant::Default),
            // Poziom nagłówka wynika z pozycji bloku, nie z pola w panelu.
            'level' => $context->headingLevel(),
        ];
    }
}
