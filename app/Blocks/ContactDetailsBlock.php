<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Consent\ConsentCategory;
use App\Cms\Consent\ConsentRepository;
use App\Cms\Fields\ImageField;
use App\Cms\Fields\LinkField;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Support\Icons\Heroicon;

/**
 * Dane kontaktowe z mapą dojazdu.
 *
 * Mapa: zrzut ekranu albo osadzona ramka Map Google.
 *
 * Adres ramki przechodzi przez whitelistę hostów — patrz embedUrl().
 * Ramka łączy się z Google przy każdym wejściu na stronę, więc polityka
 * prywatności musi o tym mówić. Wcześniejsza wersja ładowała ją dopiero
 * na kliknięcie; zdjęte na wyraźne życzenie klienta.
 *
 * Zrzut ekranu zostaje obsługiwany i ma pierwszeństwo przed ramką,
 * jeśli ktoś go wgra — obraz z odnośnikiem do nawigacji daje ten sam
 * efekt, nie łącząc odwiedzającego z niczym poza naszym serwerem.
 */
final class ContactDetailsBlock extends Block
{
    public function __construct(
        private readonly ConsentRepository $consent,
    ) {}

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

    public function fixedAnchor(): ?string
    {
        return 'kontakt';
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

            TextInput::make('phone_alt')
                ->label('Drugi telefon')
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

            // Fieldset w tej wersji Filamenta nie ma ->description(),
            // więc wskazówka idzie w etykietę.
            Fieldset::make('Podpisy wierszy — puste pole zostawia podpis domyślny')
                ->columns(3)
                ->schema([
                    TextInput::make('label_address')
                        ->label('Adres')
                        ->placeholder('Adres')
                        ->maxLength(60),

                    TextInput::make('label_phone')
                        ->label('Telefon')
                        ->placeholder('Rejestracja')
                        ->maxLength(60),

                    TextInput::make('label_email')
                        ->label('E-mail')
                        ->placeholder('E-mail')
                        ->maxLength(60),

                    TextInput::make('label_hours')
                        ->label('Godziny')
                        ->placeholder('Godziny przyjęć')
                        ->maxLength(60),

                    TextInput::make('label_accessibility')
                        ->label('Udogodnienia')
                        ->placeholder('Osoby ze szczególnymi potrzebami')
                        ->maxLength(60),
                ])
                ->columnSpanFull(),

            TextInput::make('map_embed')
                ->label('Adres osadzenia mapy')
                ->placeholder('https://www.google.com/maps/embed?pb=...')
                ->helperText('W Mapach Google: Udostępnij → Umieść mapę → skopiuj '
                    .'sam adres z src="...". Przyjmujemy tylko Mapy Google '
                    .'i OpenStreetMap.')
                // Domknięcie zwracające regułę, a nie sama reguła: Filament
                // wywołuje domknięcie podane do ->rule() ze wstrzykiwaniem
                // parametrów i nie umie podać $attribute — zapis strony
                // kończył się wtedy wyjątkiem.
                ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                    if (blank($value)) {
                        return;
                    }

                    if (self::embedUrl((string) $value) === null) {
                        $fail('To nie jest adres osadzenia Map Google ani OpenStreetMap.');
                    }
                })
                ->maxLength(2048)
                ->columnSpanFull(),

            TextInput::make('map_title')
                ->label('Opis mapy dla czytnika ekranu')
                ->helperText('Tytuł osadzonej mapy. Czytnik ekranu odczyta go '
                    .'zamiast samej mapy. Puste = „Mapa dojazdu do przychodni".')
                ->placeholder('Mapa dojazdu do przychodni przy ul. …')
                ->maxLength(160)
                ->columnSpanFull(),

            LinkField::make('map_link', 'Odnośnik do nawigacji'),
        ];
    }

    public function itemLabel(array $state): ?string
    {
        return $state['heading'] ?? null;
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        $phone = $data->string('phone');

        return [
            'heading' => $data->string('heading'),
            'address' => $data->string('address'),
            'phone' => $phone,
            'phoneHref' => PhoneNumber::telHref($phone),
            'phoneAlt' => $data->string('phone_alt'),
            'phoneAltHref' => PhoneNumber::telHref($data->string('phone_alt')),
            'email' => $data->string('email'),
            'hours' => $data->string('hours'),
            'accessibility' => $data->string('accessibility'),
            // Podpisy wierszy. Puste pole wraca do wartości domyślnej — pusty
            // <dt> jest dla czytnika ekranu wierszem bez nazwy.
            'labels' => [
                'address' => $data->string('label_address', 'Adres'),
                'phone' => $data->string('label_phone', 'Rejestracja'),
                'email' => $data->string('label_email', 'E-mail'),
                'hours' => $data->string('label_hours', 'Godziny przyjęć'),
                'accessibility' => $data->string('label_accessibility', 'Osoby ze szczególnymi potrzebami'),
            ],
            'cta' => $data->link('cta'),
            'ctaSecondary' => $data->link('cta_secondary'),
            'map' => $data->image('map'),
            // Whitelist hostów działa TU, nie tylko w walidacji formularza:
            // JSON bloku da się podmienić z pominięciem panelu, a adres
            // wchodzi prosto do src ramki.
            'mapEmbed' => self::embedUrl($data->string('map_embed')),
            // Ramka bez tytułu jest dla czytnika ekranu anonimową „ramką".
            'mapTitle' => $data->string('map_title', 'Mapa dojazdu do przychodni'),
            'mapLink' => $data->link('map_link'),
            // Przy włączonym banerze zgód ramka Google czeka na zgodę na
            // „zewnętrzne media”. Do tego czasu jest zastępnik z odnośnikiem,
            // który działa bez zgody i bez JavaScriptu.
            // Wyjątek: mapa oznaczona w panelu jako niezbędna ładuje się zawsze.
            'mapConsent' => $this->consent->current()->gatesMaps()
                ? ConsentCategory::Media->value
                : null,
            'mapOpenUrl' => self::mapOpenUrl($data),
            'level' => $context->headingLevel(),
        ];
    }

    /**
     * Adres „Otwórz mapę w Google Maps” dla zastępnika ramki: odnośnik do
     * nawigacji z panelu, a bez niego wyszukiwanie adresu w Mapach Google.
     */
    private static function mapOpenUrl(BlockData $data): ?string
    {
        $link = $data->link('map_link');

        if ($link !== null) {
            return $link->href;
        }

        $address = trim((string) preg_replace('/\s+/', ' ', $data->string('address')));

        return $address === ''
            ? null
            : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address);
    }

    /**
     * Adres osadzenia mapy albo null, jeśli to nie jest adres mapy.
     *
     * Pole w panelu wpuszcza dowolny tekst, a jego zawartość trafia do
     * src ramki — bez tej listy wystarczyłoby wkleić cudzą stronę, żeby
     * osadzić ją w witrynie przychodni. Dlatego dwa hosty i nic więcej.
     */
    private static function embedUrl(string $url): ?string
    {
        $url = trim($url);

        if ($url === '') {
            return null;
        }

        $allowed = [
            'https://www.google.com/maps/embed?',
            'https://www.openstreetmap.org/export/embed.html?',
        ];

        foreach ($allowed as $prefix) {
            if (str_starts_with($url, $prefix)) {
                return $url;
            }
        }

        return null;
    }
}
