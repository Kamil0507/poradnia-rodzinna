<?php

declare(strict_types=1);

namespace App\Cms\Fields;

use App\Cms\Pages\Page;
use App\Cms\Support\LinkType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Link / przycisk jako jedno pole współdzielone.
 *
 * Dwie decyzje architektoniczne zamknięte w tym pliku:
 *
 *  1. Link do strony wewnętrznej to page_id, NIE adres URL. Zmiana sluga
 *     nie zostawia martwych linków na innych stronach.
 *  2. Etykieta jest wymagana (WCAG: przycisk musi mieć dostępną nazwę).
 *
 * Kształt w JSON:
 *   "cta": { "type": "page", "page_id": 7, "url": null,
 *            "label": "Poznaj nas", "new_tab": false }
 */
final class LinkField
{
    public static function make(
        string $name = 'link',
        string $label = 'Przycisk',
        bool $required = false,
    ): Component {
        return Fieldset::make($label)
            ->statePath($name)
            ->columns(2)
            ->schema([
                TextInput::make('label')
                    ->label('Napis na przycisku')
                    ->helperText('Napisz, co się stanie po kliknięciu: „Zadzwoń do rejestracji", '
                        .'a nie „więcej". Osoba niewidoma usłyszy sam ten napis, bez reszty strony.')
                    ->maxLength(60)
                    ->required($required)
                    ->columnSpanFull(),

                ToggleButtons::make('type')
                    ->label('Dokąd prowadzi')
                    ->options(LinkType::class)
                    ->default(LinkType::Page->value)
                    ->inline()
                    ->grouped()
                    ->live()
                    ->columnSpanFull(),

                Select::make('page_id')
                    ->label('Która podstrona')
                    ->helperText('Wybierasz stronę z listy, a nie wpisujesz adresu — dzięki temu '
                        .'odnośnik działa nawet po zmianie adresu tamtej strony.')
                    ->options(fn (): array => Page::query()
                        ->orderBy('title')
                        ->pluck('title', 'id')
                        ->all())
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->visible(fn (Get $get): bool => self::isType($get, LinkType::Page))
                    ->required(fn (Get $get): bool => $required && self::isType($get, LinkType::Page)),

                TextInput::make('url')
                    ->label('Adres')
                    ->placeholder('https://…')
                    ->helperText('Adres cudzej strony (https://…), e-mail (mailto:biuro@…), '
                        .'telefon (tel:846642249) albo miejsce na tej samej stronie (#kontakt).')
                    ->maxLength(2048)
                    ->visible(fn (Get $get): bool => self::isType($get, LinkType::Url))
                    ->required(fn (Get $get): bool => $required && self::isType($get, LinkType::Url)),

                Toggle::make('new_tab')
                    ->label('Otwórz w nowej karcie przeglądarki')
                    ->helperText('Włącz dla cudzych stron. Dla własnych podstron zostaw wyłączone — '
                        .'niespodziewane nowe karty mylą i utrudniają powrót.')
                    ->default(false)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Porównanie wybranego celu linku.
     *
     * UWAGA — pole z ->options(Enum::class) ma w Filamencie EnumStateCast:
     * $get() zwraca INSTANCJĘ enuma, a nie string (dehydratacja wraca do
     * stringa, więc w JSON jest nadal 'page'). Naiwne porównanie
     * $get('type') === LinkType::Page->value jest zawsze fałszywe, pole
     * zależne nigdy się nie pokazuje i — jako ukryte — nie jest zapisywane.
     * Efekt: po zapisie w panelu z linku znika page_id.
     */
    private static function isType(Get $get, LinkType $type): bool
    {
        $value = $get('type');

        return $value instanceof LinkType
            ? $value === $type
            : $value === $type->value;
    }
}
