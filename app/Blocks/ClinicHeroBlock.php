<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\LinkField;
use App\Cms\Library\HeroBlock;
use Filament\Forms\Components\TextInput;

/**
 * Hero dla realizacji „Poradnia Rodzinna".
 *
 * Makieta wymaga dwóch przycisków i linii z telefonem do rejestracji,
 * czego core'owy HeroBlock nie ma — i słusznie, bo to potrzeba tego
 * konkretnego klienta, nie każdej strony firmowej.
 *
 * Zamiast dokładać pola do biblioteki, projekt podmienia blok pod tym
 * samym typem 'hero': wystarczy jedna linia w config/cms.php. Reszta
 * pól, walidacja i dostępność pochodzą z klasy bazowej.
 */
final class ClinicHeroBlock extends HeroBlock
{
    public function label(): string
    {
        return 'Hero (Poradnia)';
    }

    public function schema(): array
    {
        $schema = parent::schema();

        // Nadtytuł wchodzi przed nagłówek, ale polem jest zwykły tekst —
        // renderuje się jako <p>, więc nie psuje struktury nagłówków.
        array_unshift($schema, TextInput::make('eyebrow')
            ->label('Nadtytuł nad nagłówkiem')
            ->placeholder('Tomaszów Lubelski · Podhorce · Krynice · Jarczów')
            ->maxLength(120)
            ->columnSpanFull());

        $schema[] = TextInput::make('image_caption')
            ->label('Podpis na zdjęciu')
            ->helperText('Widoczny w rogu fotografii. Na przykład: „Zdjęcie tymczasowe – sprzed remontu".')
            ->maxLength(80)
            ->columnSpanFull();

        $schema[] = LinkField::make('cta_secondary', 'Drugi przycisk (opcjonalny)');

        $schema[] = TextInput::make('phone_note')
            ->label('Linia z telefonem pod przyciskami')
            ->placeholder('Rejestracja telefoniczna · 84 664 22 49')
            ->maxLength(120)
            ->columnSpanFull();

        return $schema;
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        return [
            ...parent::data($data, $context),
            'eyebrow' => $data->string('eyebrow'),
            'imageCaption' => $data->string('image_caption'),
            'ctaSecondary' => $data->link('cta_secondary'),
            'phoneNote' => $data->string('phone_note'),
        ];
    }
}
