<?php

declare(strict_types=1);

namespace App\Cms\Library;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\ImageField;
use App\Cms\Fields\LimitedRichEditor;
use App\Cms\Library\Variants\ImagePosition;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;

class TextImageBlock extends Block
{
    public function type(): string
    {
        return 'text-image';
    }

    public function label(): string
    {
        return 'Tekst + zdjęcie';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedRectangleGroup;
    }

    public function schema(): array
    {
        return [
            TextInput::make('heading')
                ->label('Nagłówek')
                ->required()
                ->maxLength(140)
                ->columnSpanFull(),

            LimitedRichEditor::make('text', 'Treść')
                ->columnSpanFull(),

            ToggleButtons::make('image_position')
                ->label('Układ')
                ->options(ImagePosition::class)
                ->default(ImagePosition::Right->value)
                ->inline()
                ->grouped()
                ->required()
                ->columnSpanFull(),

            ImageField::make('image', 'Zdjęcie', required: true),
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
            'text' => $data->richText('text'),
            'image' => $data->image('image'),
            'position' => $data->enum('image_position', ImagePosition::class, ImagePosition::Right),
            'level' => $context->headingLevel(),
        ];
    }
}
