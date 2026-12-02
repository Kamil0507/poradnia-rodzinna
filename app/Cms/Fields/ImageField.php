<?php

declare(strict_types=1);

namespace App\Cms\Fields;

use App\Cms\Media\MediaItem;
use App\Cms\Media\MediaLibraryTable;
use App\Cms\Media\MediaResolver;
use Filament\Forms\Components\ModalTableSelect;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Wybór obrazu z biblioteki mediów — jedno pole współdzielone przez bloki.
 *
 * Blok pisze tylko ImageField::make('image'). Nie wie nic o Spatie Media
 * Library, dysku, konwersjach ani ścieżkach — i dlatego zmiana sposobu
 * przechowywania plików nie dotyka ani jednej definicji bloku.
 *
 * Kształt w JSON:
 *   "image": { "media_id": 12, "alt_override": null, "decorative": false }
 *
 * W JSON nie ma ŻADNEJ ścieżki do pliku. Konsekwencje:
 *  - podmiana pliku w bibliotece działa wszędzie naraz,
 *  - ALT jest w jednym miejscu (rekord biblioteki), a nie przepisywany,
 *  - ten sam plik użyty 10 razy to jeden rekord, nie 10 kopii,
 *  - nie da się podstawić ścieżki do cudzego pliku, bo nie ma gdzie.
 *
 * Dostępność jest wymuszona strukturalnie: ALT jest wymagany przy dodawaniu
 * pliku do biblioteki, a tutaj można go tylko nadpisać albo jawnie uznać
 * obraz za dekoracyjny (wtedy renderuje się alt="").
 */
final class ImageField
{
    public static function make(
        string $name = 'image',
        string $label = 'Zdjęcie',
        bool $required = false,
    ): Component {
        return Fieldset::make($label)
            ->statePath($name)
            ->columns(1)
            ->schema([
                ModalTableSelect::make('media_id')
                    ->label('Zdjęcie')
                    ->helperText('Wybierasz z plików już wgranych w zakładce '
                        .'„Zdjęcia i pliki". Nowe zdjęcie najpierw wgraj tam.')
                    ->tableConfiguration(MediaLibraryTable::class)
                    ->getSelectedRecordUsing(fn (mixed $state): ?MediaItem => self::find($state))
                    ->getOptionLabelUsing(fn (mixed $value): ?string => self::find($value)?->title)
                    ->required($required)
                    ->live(),

                Toggle::make('decorative')
                    ->label('To tylko ozdoba')
                    ->helperText('Włącz, jeśli zdjęcie niczego nie mówi i służy samej urodzie '
                        .'strony. Program czytający stronę osobie niewidomej je wtedy pominie, '
                        .'zamiast opisywać obrazek bez znaczenia.')
                    ->default(false)
                    ->live(),

                TextInput::make('alt_override')
                    ->label('Inny opis niż w bibliotece')
                    ->helperText(fn (Get $get): string => self::altHint($get))
                    ->maxLength(180)
                    ->disabled(fn (Get $get): bool => (bool) $get('decorative')),
            ]);
    }

    /**
     * Sam wybór pliku, bez ALT-u i flagi dekoracyjności.
     *
     * Do miejsc, gdzie obraz nie jest treścią strony i nie ma własnego
     * opisu alternatywnego — na przykład obrazek Open Graph.
     */
    public static function picker(string $name, string $label): ModalTableSelect
    {
        return ModalTableSelect::make($name)
            ->label($label)
            ->tableConfiguration(MediaLibraryTable::class)
            ->getSelectedRecordUsing(fn (mixed $state): ?MediaItem => self::find($state))
            ->getOptionLabelUsing(fn (mixed $value): ?string => self::find($value)?->title);
    }

    private static function find(mixed $id): ?MediaItem
    {
        return is_numeric($id)
            ? app(MediaResolver::class)->find((int) $id)
            : null;
    }

    private static function altHint(Get $get): string
    {
        if ($get('decorative')) {
            return 'Zdjęcie oznaczone jako ozdoba nie potrzebuje opisu.';
        }

        $alt = self::find($get('media_id'))?->alt;

        return filled($alt)
            ? "Zostaw puste, a użyjemy opisu z biblioteki: „{$alt}”."
            : 'Zostaw puste, a użyjemy opisu wpisanego przy wgrywaniu pliku.';
    }
}
