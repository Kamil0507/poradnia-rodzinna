<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Cms\Fields\ImageField;
use App\Cms\Seo\MedicalSpecialty;
use App\Cms\Settings\SettingsRepository;
use App\Cms\Settings\SiteSettings;
use App\Cms\Settings\StructuredDataSettings;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Ustawienia globalne serwisu.
 *
 * Strona, nie zasób: ustawienia to jeden dokument, a nie lista rekordów.
 */
class ManageSettings extends Page
{
    protected string $view = 'filament.pages.manage-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Dane serwisu, SEO i AI';

    protected static \UnitEnum|string|null $navigationGroup = 'Ustawienia';

    protected static ?string $title = 'Dane serwisu, SEO i AI';

    protected ?string $subheading = 'Te dane pokazują się na każdej podstronie: w górnym pasku, '
        .'w nagłówku i w stopce. Zmiana tutaj działa od razu na całej stronie.';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Ustawienia to konfiguracja serwisu, nie treść — redaktor ich nie widzi.
     *
     * Blokujemy zarówno pozycję w menu, jak i wejście pod adres strony:
     * ukrycie linku nie jest kontrolą dostępu.
     */
    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(SettingsRepository $settings): void
    {
        // Wartości domyślne pól dodanych po pierwszym zapisie ustawień.
        // fill() z gotową tablicą nie bierze ->default() pól, których klucza
        // brak — przełącznik robotów AI pokazałby „wyłączony” i pierwszy
        // zapis po cichu zablokowałby asystentów AI.
        $this->form->fill([
            'ai_bots_allowed' => true,
            'org_type' => 'MedicalClinic',
            // Pas sprzed zamiany na listę: dawne pola footer_strip_* jako
            // pierwsza pozycja, żeby redakcja zobaczyła to, co jest na stronie.
            'funding_items' => self::legacyFundingItems($settings->values()),
            ...$settings->values(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Projekty unijne (pas nad stopką)')
                    ->description('Zestawienie znaków, klauzula i odnośnik do opisu projektu. '
                        .'Każdy projekt to osobna pozycja, pokazana na wszystkich stronach. '
                        .'Brak pozycji = pasa nie ma.')
                    ->schema([
                        Repeater::make('funding_items')
                            ->hiddenLabel()
                            ->addActionLabel('Dodaj projekt')
                            ->itemLabel(fn (array $state): ?string => filled($state['text'] ?? null)
                                ? Str::limit((string) $state['text'], 60)
                                : null)
                            ->reorderableWithDragAndDrop()
                            ->collapsible()
                            ->defaultItems(0)
                            ->columns(2)
                            ->schema([
                                ImageField::picker('image_id', 'Zestawienie logotypów')
                                    ->helperText('Jeden plik z całym zestawieniem znaków (np. FE + barwy RP + UE) '
                                        .'w oryginalnych kolorach: tak są publikowane i tylko tak wolno ich używać. '
                                        .'Opis alternatywny bierzemy z biblioteki mediów.')
                                    ->columnSpanFull(),

                                Textarea::make('text')
                                    ->label('Opis projektu')
                                    ->helperText('Klauzula i krótki opis, np. „… jest Grantobiorcą projektu …”. '
                                        .'Nowa linia w polu = nowa linia na stronie.')
                                    ->rows(5)
                                    ->autosize()
                                    ->maxLength(2000)
                                    ->columnSpanFull(),

                                TextInput::make('link')
                                    ->label('Adres odnośnika')
                                    ->placeholder('/postepowania-i-projekty')
                                    ->helperText('Dozwolone są adresy http(s), ścieżki od / oraz kotwice #.')
                                    // Reguła jako domknięcie, nie 'regex:…': walidator
                                    // rozbija reguły tekstowe po |, a nasze wyrażenie
                                    // ma w środku alternatywę. Domknięcie zwraca regułę, bo
                                    // domknięcie podane wprost Filament wywołuje sam i nie
                                    // umie wstrzyknąć mu $attribute — zapis kończył się błędem.
                                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                                        if (blank($value)) {
                                            return;
                                        }

                                        if (preg_match('#^(https?://|/|\#)#i', (string) $value) !== 1) {
                                            $fail('Adres musi zaczynać się od https://, / albo #.');
                                        }
                                    })
                                    ->maxLength(255),

                                TextInput::make('link_label')
                                    ->label('Tekst odnośnika')
                                    ->placeholder('Więcej o projekcie')
                                    ->maxLength(120),
                            ])
                            ->columnSpanFull(),
                    ]),

                Section::make('Dane serwisu')
                    ->columns(2)
                    ->schema([
                        TextInput::make('site_name')
                            ->label('Nazwa serwisu')
                            ->helperText('Napis obok znaku graficznego w nagłówku i w stopce. '
                                .'Wchodzi też do tytułu karty w przeglądarce.')
                            ->maxLength(120),

                        TextInput::make('legal_name')
                            ->label('Pełna nazwa podmiotu')
                            ->helperText('Nazwa spółki w stopce. Puste = nie pokazujemy jej wcale.')
                            ->maxLength(200),

                        ImageField::picker('logo_id', 'Logo firmy')
                            ->helperText('Używane przez Google w wizytówce firmy (plik rastrowy, co najmniej '
                                .'112 na 112 pikseli, najlepiej na białym tle). Puste = logo Poradni '
                                .'zapisane w serwisie.'),

                        TextInput::make('header_cta_label')
                            ->label('Napis na przycisku w nagłówku')
                            ->helperText('Przycisk dzwoni pod numer rejestracji. '
                                .'Puste = „Zadzwoń do rejestracji". Żeby go ukryć, '
                                .'usuń numer telefonu niżej.')
                            ->maxLength(60),

                        TextInput::make('footer_contact_title')
                            ->label('Tytuł kolumny kontaktowej w stopce')
                            ->helperText('Pozostałe kolumny biorą tytuł z nazwy menu. '
                                .'Puste = „Rejestracja".')
                            ->maxLength(60),

                        Textarea::make('footer_note')
                            ->label('Tekst w stopce')
                            ->rows(2)
                            ->maxLength(240)
                            ->columnSpanFull(),
                    ]),

                Section::make('Kontakt')
                    ->columns(2)
                    ->schema([
                        TextInput::make('contact_email')
                            ->label('E-mail')
                            ->helperText('Na ten adres przychodzą wiadomości z formularza na stronie.')
                            ->email()
                            ->maxLength(180),

                        TextInput::make('contact_phone')
                            ->label('Telefon')
                            ->tel()
                            ->maxLength(40),

                        TextInput::make('contact_phone_alt')
                            ->label('Drugi telefon')
                            ->helperText('Pokazuje się obok pierwszego w pasku nad nagłówkiem i w stopce. Przycisk „Zadzwoń” wybiera pierwszy numer.')
                            ->tel()
                            ->maxLength(40),

                        Textarea::make('address')
                            ->label('Adres')
                            ->rows(3)
                            ->maxLength(240)
                            ->columnSpanFull(),
                    ]),

                Section::make('Social media')
                    ->schema([
                        Repeater::make('socials')
                            ->hiddenLabel()
                            ->addActionLabel('Dodaj profil')
                            ->itemLabel(fn (array $state): ?string => $state['platform'] ?? null)
                            ->reorderableWithDragAndDrop()
                            ->defaultItems(0)
                            ->columns(2)
                            ->schema([
                                TextInput::make('platform')
                                    ->label('Nazwa')
                                    ->placeholder('Facebook')
                                    ->required()
                                    ->maxLength(40),

                                TextInput::make('url')
                                    ->label('Adres profilu')
                                    ->placeholder('https://…')
                                    ->url()
                                    ->required()
                                    ->rule('starts_with:https://')
                                    ->maxLength(255),
                            ])
                            ->columnSpanFull(),
                    ]),

                Section::make('Wyszukiwarki (SEO)')
                    ->description('Jak serwis wygląda w Google i przy wysłaniu linku. '
                        .'Pola strony w panelu stron mają pierwszeństwo przed tymi.')
                    ->collapsible()
                    ->columns(2)
                    ->schema([
                        TextInput::make('seo_title_pattern')
                            ->label('Wzór tytułu karty')
                            ->helperText('{tytuł} to tytuł strony, {nazwa} to nazwa serwisu. '
                                .'Puste = „{tytuł} — {nazwa}”. Strona główna dostaje samą nazwę.')
                            ->placeholder(SiteSettings::DEFAULT_TITLE_PATTERN)
                            // Domknięcie zwracające regułę: Filament wywołuje domknięcie
                            // podane wprost i nie umie wstrzyknąć mu $attribute.
                            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                                if (filled($value) && ! str_contains((string) $value, '{tytuł}')) {
                                    $fail('Wzór musi zawierać {tytuł} — inaczej wszystkie strony miałyby ten sam tytuł.');
                                }
                            })
                            ->maxLength(80),

                        ImageField::picker('default_og_image_id', 'Domyślny obraz udostępniania')
                            ->helperText('Obrazek przy wysłaniu linku do strony, która nie ma własnego — '
                                .'na Facebooku czy w wiadomości. Prostokąt 1200 na 630 pikseli. '
                                .'Puste = kafel z logo Poradni na białym tle.'),

                        Textarea::make('seo_default_description')
                            ->label('Domyślny opis w Google')
                            ->helperText('Dla stron bez własnego opisu. Dwa zdania: kto, gdzie, jak się '
                                .'umówić. Najlepiej 120–160 znaków.')
                            ->rows(2)
                            ->maxLength(300)
                            ->columnSpanFull(),
                    ]),

                Section::make('Organizacja w danych strukturalnych')
                    ->description('Dane, z których Google i asystenci AI dowiadują się, czym jest '
                        .'Poradnia. Nie pokazują się na stronie. Puste pole = nie podajemy go wcale; '
                        .'nazwa, telefon i e-mail spadają do danych kontaktowych wyżej.')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        Select::make('org_type')
                            ->label('Rodzaj podmiotu')
                            ->options(StructuredDataSettings::TYPES)
                            ->default('MedicalClinic')
                            ->selectablePlaceholder(false)
                            ->native(false),

                        Select::make('org_accepting_new_patients')
                            ->label('Czy przyjmujecie nowych pacjentów?')
                            ->options(['yes' => 'Tak', 'no' => 'Nie'])
                            ->placeholder('Nie podajemy')
                            ->native(false),

                        TextInput::make('org_name')
                            ->label('Nazwa')
                            ->helperText('Puste = nazwa serwisu.')
                            ->maxLength(200),

                        TextInput::make('org_legal_name')
                            ->label('Pełna nazwa prawna')
                            ->helperText('Jak w KRS. Puste = pełna nazwa podmiotu z danych serwisu.')
                            ->maxLength(250),

                        TextInput::make('org_nip')
                            ->label('NIP')
                            ->placeholder('921-176-67-55')
                            ->rule(fn (): Closure => self::digitsRule('NIP', [10], nip: true))
                            ->maxLength(20),

                        TextInput::make('org_regon')
                            ->label('REGON')
                            ->rule(fn (): Closure => self::digitsRule('REGON', [9, 14]))
                            ->maxLength(20),

                        TextInput::make('org_krs')
                            ->label('KRS')
                            ->rule(fn (): Closure => self::digitsRule('KRS', [10]))
                            ->maxLength(20),

                        TextInput::make('org_rpwdl')
                            ->label('Numer księgi rejestrowej RPWDL')
                            ->helperText('Rejestr podmiotów wykonujących działalność leczniczą.')
                            ->maxLength(40),

                        TextInput::make('org_telephone')
                            ->label('Telefon rejestracji')
                            ->helperText('Puste = telefon z danych kontaktowych.')
                            ->tel()
                            ->maxLength(40),

                        TextInput::make('org_email')
                            ->label('E-mail')
                            ->helperText('Puste = e-mail z danych kontaktowych.')
                            ->email()
                            ->maxLength(180),

                        TextInput::make('org_street')
                            ->label('Siedziba: ulica i numer')
                            ->placeholder('ul. Janusza Petera 3')
                            ->maxLength(160),

                        TextInput::make('org_postal_code')
                            ->label('Kod pocztowy')
                            ->placeholder('22-600')
                            ->rule('regex:/^\d{2}-\d{3}$/')
                            ->maxLength(6),

                        TextInput::make('org_city')
                            ->label('Miejscowość')
                            ->maxLength(120),

                        TextInput::make('org_region')
                            ->label('Województwo')
                            ->placeholder('lubelskie')
                            ->maxLength(60),

                        Select::make('org_specialties')
                            ->label('Specjalności (słownik schema.org)')
                            ->helperText('Tylko pozycje ze słownika. Specjalności poradni ustawia się na '
                                .'ich podstronach klockiem „Dane strukturalne”.')
                            ->options(MedicalSpecialty::class)
                            ->multiple()
                            ->native(false)
                            ->columnSpanFull(),

                        TagsInput::make('org_area_served')
                            ->label('Obszar działania')
                            ->helperText('Miejscowości lub gminy, po jednej. Zatwierdzasz Enterem.')
                            ->placeholder('Tomaszów Lubelski')
                            ->columnSpanFull(),

                        Repeater::make('org_same_as')
                            ->label('Profile podmiotu w innych serwisach (sameAs)')
                            ->helperText('Np. wpis w RPWDL, NFZ „Gdzie się leczyć”. Profile społecznościowe '
                                .'z sekcji wyżej dochodzą same. Wizytówki Google wpisz przy placówce.')
                            ->addActionLabel('Dodaj adres')
                            ->defaultItems(0)
                            ->simple(
                                TextInput::make('url')
                                    ->placeholder('https://…')
                                    ->url()
                                    ->required()
                                    ->maxLength(300),
                            )
                            ->columnSpanFull(),
                    ]),

                Section::make('Placówki')
                    ->description('Każda placówka trafia do danych strukturalnych jako osobne miejsce '
                        .'z adresem, telefonem i mapą. Pierwsza na liście to siedziba.')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Repeater::make('locations')
                            ->hiddenLabel()
                            ->addActionLabel('Dodaj placówkę')
                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                            ->collapsible()
                            ->collapsed()
                            ->reorderableWithDragAndDrop()
                            ->defaultItems(0)
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nazwa')
                                    ->placeholder('Poradnia Rodzinna — Tomaszów Lubelski')
                                    ->required()
                                    ->maxLength(160)
                                    ->columnSpanFull(),

                                TextInput::make('street')
                                    ->label('Ulica i numer')
                                    ->maxLength(160),

                                TextInput::make('postal_code')
                                    ->label('Kod pocztowy')
                                    ->rule('regex:/^\d{2}-\d{3}$/')
                                    ->maxLength(6),

                                TextInput::make('city')
                                    ->label('Miejscowość')
                                    ->maxLength(120),

                                TextInput::make('region')
                                    ->label('Województwo')
                                    ->maxLength(60),

                                TextInput::make('latitude')
                                    ->label('Szerokość geograficzna')
                                    ->helperText('Z Map Google: prawy klik na pinezce, pierwsza liczba.')
                                    ->numeric()
                                    ->minValue(-90)
                                    ->maxValue(90),

                                TextInput::make('longitude')
                                    ->label('Długość geograficzna')
                                    ->helperText('Druga liczba z Map Google.')
                                    ->numeric()
                                    ->minValue(-180)
                                    ->maxValue(180),

                                TextInput::make('telephone')
                                    ->label('Telefon')
                                    ->tel()
                                    ->maxLength(40),

                                TextInput::make('email')
                                    ->label('E-mail')
                                    ->email()
                                    ->maxLength(180),

                                TextInput::make('map_url')
                                    ->label('Wizytówka w Mapach Google')
                                    ->helperText('Adres wizytówki placówki (hasMap), np. https://www.google.com/maps?cid=…')
                                    ->url()
                                    ->maxLength(300)
                                    ->columnSpanFull(),

                                Repeater::make('hours')
                                    ->label('Godziny otwarcia')
                                    ->helperText('Puste lepsze niż błędne — Google pokazuje je w wynikach.')
                                    ->addActionLabel('Dodaj godziny')
                                    ->defaultItems(0)
                                    ->columns(3)
                                    ->schema([
                                        Select::make('days')
                                            ->label('Dni')
                                            ->options(StructuredDataSettings::DAYS)
                                            ->multiple()
                                            ->required()
                                            ->native(false),

                                        TimePicker::make('opens')
                                            ->label('Od')
                                            ->seconds(false)
                                            ->required(),

                                        TimePicker::make('closes')
                                            ->label('Do')
                                            ->seconds(false)
                                            ->required(),
                                    ])
                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull(),
                    ]),

                Section::make('Asystenci AI (GEO)')
                    ->description('Jak serwis widzą ChatGPT, Claude, Perplexity i Gemini.')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Toggle::make('ai_bots_allowed')
                            ->label('Pozwól robotom AI czytać serwis (GPTBot, ClaudeBot, PerplexityBot, Google-Extended)')
                            ->helperText('Wyłączenie dopisuje zakaz dla tych robotów w robots.txt. '
                                .'Gdy serwis ma wyłączone indeksowanie, roboty i tak widzą „noindex”.')
                            ->default(true),

                        Textarea::make('llms_intro')
                            ->label('Własny tekst w llms.txt')
                            ->helperText('Plik '.url('/llms.txt').' składa się sam z danych powyżej '
                                .'i opublikowanych stron. Tu możesz dopisać akapit dla asystentów AI, '
                                .'np. jak się zapisać albo czego placówka nie robi.')
                            ->rows(4)
                            ->maxLength(2000),
                    ]),

                Section::make('Analityka')
                    ->schema([
                        TextInput::make('analytics_id')
                            ->label('Identyfikator Google Analytics')
                            ->placeholder('G-XXXXXXXXXX')
                            // Identyfikator, nie fragment kodu: pole na dowolny
                            // skrypt byłoby wstrzyknięciem JS-a w każdą podstronę.
                            ->helperText('Sam identyfikator w postaci G-XXXXXXXXXX, nie cały kod. '
                            .'Statystyki uruchomią się dopiero po zgodzie odwiedzającego '
                            .'(Ustawienia → Skrypty i zgody).')
                            ->rule('regex:/^G-[A-Z0-9]{4,20}$/')
                            ->maxLength(30),
                    ]),
            ]);
    }

    public function save(SettingsRepository $settings): void
    {
        // Scalanie, a nie podmiana: w tym samym wierszu ustawień zapisuje
        // też strona „Skrypty i zgody”. Zapis samego stanu tego formularza
        // skasowałby jej klucze.
        $settings->save([...$settings->values(), ...$this->form->getState()]);

        Notification::make()
            ->title('Ustawienia zapisane')
            ->success()
            ->send();
    }

    /**
     * Dawny pojedynczy pas (footer_strip_*) jako pierwsza pozycja listy.
     *
     * @param  array<string, mixed>  $values
     * @return list<array{text: string, link: string, link_label: string, image_id: int|null}>
     */
    private static function legacyFundingItems(array $values): array
    {
        $text = trim((string) ($values['footer_strip_text'] ?? ''));
        $image = is_numeric($values['footer_strip_image_id'] ?? null) ? (int) $values['footer_strip_image_id'] : null;

        if ($text === '' && $image === null) {
            return [];
        }

        return [[
            'text' => $text,
            'link' => (string) ($values['footer_strip_link'] ?? ''),
            'link_label' => (string) ($values['footer_strip_link_label'] ?? ''),
            'image_id' => $image,
        ]];
    }

    /**
     * Numer rejestrowy: same cyfry o dozwolonej długości (kreski i spacje
     * redakcja może wpisać, bo tak numery są drukowane). NIP dodatkowo
     * przechodzi sumę kontrolną — literówka w NIP-ie w danych dla Google
     * to fałszywa informacja o podmiocie.
     *
     * @param  array<int, int>  $lengths
     */
    private static function digitsRule(string $name, array $lengths, bool $nip = false): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($name, $lengths, $nip): void {
            if (blank($value)) {
                return;
            }

            $digits = preg_replace('/[\s-]/', '', (string) $value) ?? '';

            if (preg_match('/^\d+$/', $digits) !== 1 || ! in_array(strlen($digits), $lengths, true)) {
                $fail("{$name} ma ".implode(' albo ', $lengths).' cyfr.');

                return;
            }

            if ($nip) {
                $weights = [6, 5, 7, 2, 3, 4, 5, 6, 7];
                $sum = 0;

                foreach ($weights as $index => $weight) {
                    $sum += $weight * (int) $digits[$index];
                }

                if ($sum % 11 !== (int) $digits[9]) {
                    $fail('Ten NIP ma błędną cyfrę kontrolną. Sprawdź, czy nie ma literówki.');
                }
            }
        };
    }

    /** @return array<int, Action> */
    public function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Zapisz zmiany')
                ->submit('save'),
        ];
    }
}
