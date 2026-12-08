<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\ImageField;
use App\Cms\Fields\LinkField;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Support\Icons\Heroicon;

/**
 * Dane kontaktowe z mapą dojazdu.
 *
 * Mapa to obraz plus odnośnik do nawigacji, a NIE osadzona ramka Google.
 * Iframe z map.google.com ładuje skrypty i ciasteczka strony trzeciej,
 * zanim odwiedzający cokolwiek kliknie — to wymaga zgody i banera, których
 * ta strona świadomie nie ma. Zrzut mapy z linkiem daje ten sam efekt
 * bez wpuszczania Google na stronę.
 */
final class ContactDetailsBlock extends Block
{
    public function type(): string
    {
        return 'contact-details';
    }

    public function label(): string
    {
        return 'Dane kontaktowe';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedMapPin;
    }

    public function group(): string
    {
        return 'Bloki Poradni';
    }

    public function maxItems(): ?int
    {
        return 1;
    }

    public function schema(): array
    {
        return [
            TextInput::make('heading')
                ->label('Nagłówek')
                ->required()
                ->maxLength(140)
                ->columnSpanFull(),

            Textarea::make('address')
                ->label('Adres')
                ->rows(2)
                ->maxLength(200),

            TextInput::make('phone')
                ->label('Telefon')
                ->tel()
                ->maxLength(40),

            TextInput::make('email')
                ->label('E-mail')
                ->email()
                ->maxLength(180),

            Textarea::make('hours')
                ->label('Godziny przyjęć')
                ->rows(2)
                ->maxLength(200),

            // Osobny wiersz, a nie dopisek do godzin: informacja o pętli
            // indukcyjnej czy podjeździe to pierwsza rzecz, której szuka
            // część pacjentów, i ma być do znalezienia bez czytania reszty.
            Textarea::make('accessibility')
                ->label('Udogodnienia dla osób ze szczególnymi potrzebami')
                ->placeholder('W rejestracji działa pętla indukcyjna.')
                ->rows(2)
                ->maxLength(300)
                ->columnSpanFull(),

            LinkField::make('cta', 'Przycisk główny'),
            LinkField::make('cta_secondary', 'Przycisk dodatkowy'),

            ImageField::make('map', 'Mapa dojazdu (zrzut ekranu)'),

            Fieldset::make('Mapa klikalna (zamiast zrzutu)')
                ->columns(3)
                ->schema([
                    TextInput::make('map_lat')
                        ->label('Szerokość geograficzna')
                        ->placeholder('50.444446')
                        ->helperText('Z Map Google: prawy przycisk na pinezce, '
                            .'pierwsza liczba.')
                        ->numeric()
                        ->minValue(-90)
                        ->maxValue(90),

                    TextInput::make('map_lng')
                        ->label('Długość geograficzna')
                        ->placeholder('23.418302')
                        ->helperText('Druga liczba z tej samej pary.')
                        ->numeric()
                        ->minValue(-180)
                        ->maxValue(180),

                    Select::make('map_zoom')
                        ->label('Przybliżenie')
                        ->options([
                            'close' => 'Blisko – widać budynek',
                            'street' => 'Średnio – widać sąsiednie ulice',
                            'area' => 'Daleko – widać dzielnicę',
                        ])
                        ->default('street')
                        ->native(false),
                ])
                ->columnSpanFull(),

            LinkField::make('map_link', 'Odnośnik do nawigacji'),
        ];
    }

    public function itemLabel(array $state): ?string
    {
        return $state['heading'] ?? null;
    }

    /**
     * Wycinek mapy wokół punktu albo null.
     *
     * OpenStreetMap, nie Google: osadzona mapa Google ładuje skrypty
     * i ciasteczka śledzące, więc nawet za kliknięciem wymagałaby zgody
     * i banera. OSM nie profiluje odwiedzających.
     *
     * @return array{lat: float, lng: float, bbox: string}|null
     */
    private static function mapFrame(BlockData $data): ?array
    {
        $lat = $data->get('map_lat');
        $lng = $data->get('map_lng');

        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }

        $lat = (float) $lat;
        $lng = (float) $lng;

        $span = match ($data->string('map_zoom', 'street')) {
            'close' => 0.0018,
            'area' => 0.012,
            default => 0.005,
        };

        // Południk zwęża się ku biegunom, więc bez tej korekty wycinek
        // w Polsce wychodziłby spłaszczony.
        $lngSpan = $span / max(cos(deg2rad($lat)), 0.01);

        return [
            'lat' => $lat,
            'lng' => $lng,
            'bbox' => implode(',', [
                round($lng - $lngSpan, 6),
                round($lat - $span, 6),
                round($lng + $lngSpan, 6),
                round($lat + $span, 6),
            ]),
        ];
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        $phone = $data->string('phone');

        return [
            'heading' => $data->string('heading'),
            'address' => $data->string('address'),
            'phone' => $phone,
            'phoneHref' => $phone === '' ? null : 'tel:'.preg_replace('/\s+/', '', $phone),
            'email' => $data->string('email'),
            'hours' => $data->string('hours'),
            'accessibility' => $data->string('accessibility'),
            'cta' => $data->link('cta'),
            'ctaSecondary' => $data->link('cta_secondary'),
            'map' => $data->image('map'),
            // Współrzędne liczymy od razu na gotowy wycinek mapy. Widok
            // nie powinien robić arytmetyki, a przy okazji sprawdzamy, czy
            // redakcja wpisała obie liczby — jedna sama nic nie znaczy.
            'mapFrame' => self::mapFrame($data),
            'mapLink' => $data->link('map_link'),
            'level' => $context->headingLevel(),
        ];
    }
}
