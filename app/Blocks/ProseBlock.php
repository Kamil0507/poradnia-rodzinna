<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\LimitedRichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;

/**
 * Sekcja z samą treścią — nagłówek i tekst, bez zdjęcia.
 *
 * Biblioteka miała dotąd „Tekst ze zdjęciem", w którym zdjęcie jest
 * wymagane. Opisy poradni specjalistycznych to kilka akapitów ciągłej
 * prozy medycznej, do której żadne zdjęcie nie pasuje, a wymuszanie go
 * kończyłoby się wstawianiem przypadkowych ilustracji.
 *
 * Szerokość jest wyborem redakcji, bo te dwa przypadki są różne:
 * akapit do czytania chce wąskiej kolumny (ok. 65 znaków), a wstęp
 * pod nagłówkiem strony lepiej wygląda w pełnej szerokości.
 */
final class ProseBlock extends Block
{
    public function type(): string
    {
        return 'prose';
    }

    public function label(): string
    {
        return 'Sekcja tekstowa';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedBars3BottomLeft;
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
                ->maxLength(140)
                ->helperText('Można zostawić pusty — wtedy zostaje sam tekst.')
                ->columnSpanFull(),

            LimitedRichEditor::make('text', 'Treść')
                ->helperText('Akapity i wypunktowania. Pogrubienie i odnośnik '
                    .'zaznaczasz myszką i klikasz ikonę nad polem.')
                ->columnSpanFull(),

            ToggleButtons::make('width')
                ->label('Szerokość kolumny')
                ->options([
                    'narrow' => 'Wąska — do czytania',
                    'wide' => 'Pełna szerokość',
                ])
                ->default('narrow')
                ->inline()
                ->grouped()
                ->required()
                ->columnSpanFull(),

            Toggle::make('in_card')
                ->label('Pokaż w karcie')
                ->helperText('Nagłówek i tekst w jasnej karcie. Do wyróżnienia danych, których się szuka '
                    .'(np. administrator danych, kontakt) albo do oddzielenia równorzędnych części, np. projektów.')
                ->default(false)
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
            'text' => $data->richText('text'),
            'width' => $data->string('width') === 'wide' ? 'wide' : 'narrow',
            'inCard' => $data->bool('in_card'),
            'level' => $context->headingLevel(),
        ];
    }
}
