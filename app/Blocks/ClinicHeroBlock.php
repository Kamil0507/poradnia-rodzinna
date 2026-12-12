<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\LinkField;
use App\Cms\Library\HeroBlock;
use App\Cms\Library\Variants\HeroVariant;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Component;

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
        return 'Baner powitalny';
    }

    public function group(): string
    {
        return 'Bloki Poradni';
    }

    public function schema(): array
    {
        $schema = array_map(
            fn (Component $field): Component => self::narrowLayouts($field),
            parent::schema(),
        );

        // Nadtytuł wchodzi przed nagłówek, ale polem jest zwykły tekst —
        // renderuje się jako <p>, więc nie psuje struktury nagłówków.
        array_unshift($schema, TextInput::make('eyebrow')
            ->label('Mała linijka nad nagłówkiem')
            ->helperText('Drobny napis wersalikami. Zwykle lista miejscowości.')
            ->placeholder('Tomaszów Lubelski · Podhorce · Krynice · Jarczów')
            ->maxLength(120)
            ->columnSpanFull());

        // Kolorowa końcówka nagłówka to OSOBNE pole, a nie znacznik
        // w treści: dzięki temu redakcja nie wstawia do <h1> żadnego HTML-a,
        // a wyróżnienie zawsze ma kolor z systemu projektu.
        $schema[] = TextInput::make('heading_accent')
            ->label('Końcówka nagłówka w kolorze marki')
            ->helperText('Dopisywana na końcu nagłówka i wyświetlana w bordo. '
                .'Na przykład: „dla całej rodziny".')
            ->maxLength(80)
            ->columnSpanFull();

        $schema[] = TextInput::make('image_caption')
            ->label('Podpis na zdjęciu')
            ->helperText('Mała biała plakietka w rogu fotografii. '
                .'Na przykład: „Zdjęcie tymczasowe – sprzed remontu".')
            ->maxLength(80)
            ->columnSpanFull();

        $schema[] = LinkField::make('cta_secondary', 'Drugi przycisk (nieobowiązkowy)');

        $schema[] = TextInput::make('phone_note')
            ->label('Linijka pod przyciskami')
            ->helperText('Zwykle numer do rejestracji. Numer telefonu sam staje się '
                .'odnośnikiem do zadzwonienia. Zostaw puste, żeby jej nie było.')
            ->placeholder('Rejestracja telefoniczna: 84 664 22 49')
            ->maxLength(120)
            ->columnSpanFull();

        return $schema;
    }

    /**
     * Zawęża listę układów do tych, które ta strona naprawdę umie narysować.
     *
     * Biblioteka daje pięć wariantów Hero, ale styl tej realizacji obsługuje
     * dwa. Zostawienie pozostałych w panelu oznacza przyciski, które nic nie
     * zmieniają — a redaktor klika je i słusznie uznaje, że coś jest zepsute.
     *
     * Strona zapisana wcześniej może nadal trzymać jeden z wycofanych
     * układów. Taki stan sprowadzamy przy wczytaniu formularza do układu
     * podstawowego — na froncie i tak wyglądał tak samo, a bez tego zapis
     * istniejącej strony kończyłby się błędem walidacji.
     */
    private static function narrowLayouts(Component $field): Component
    {
        if (! $field instanceof ToggleButtons || $field->getName() !== 'variant') {
            return $field;
        }

        $supported = [HeroVariant::Default->value, HeroVariant::Centered->value];

        return $field
            ->options([
                HeroVariant::Default->value => 'Tekst po lewej',
                HeroVariant::Centered->value => 'Tekst na środku',
            ])
            ->formatStateUsing(fn (mixed $state): string => in_array($state, $supported, true)
                ? $state
                : HeroVariant::Default->value);
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        return [
            ...parent::data($data, $context),
            'eyebrow' => $data->string('eyebrow'),
            'headingAccent' => $data->string('heading_accent'),
            'imageCaption' => $data->string('image_caption'),
            'ctaSecondary' => $data->link('cta_secondary'),
            'phoneNote' => $data->string('phone_note'),
            'phoneNoteNumber' => PhoneNumber::find($data->string('phone_note')),
        ];
    }
}
