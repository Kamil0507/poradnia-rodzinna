<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Cms\Fields\ImageField;
use App\Cms\Settings\SettingsRepository;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Ustawienia globalne serwisu.
 *
 * Strona, nie zasób: ustawienia to jeden dokument, a nie lista rekordów.
 */
class ManageSettings extends Page
{
    protected string $view = 'filament.pages.manage-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Dane kontaktowe i stopka';

    protected static \UnitEnum|string|null $navigationGroup = 'Ustawienia';

    protected static ?string $title = 'Dane kontaktowe i stopka';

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
        $this->form->fill($settings->values());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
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
                            ->helperText('Używane przez Google w wizytówce firmy. Najlepiej kwadratowe.'),

                        ImageField::picker('default_og_image_id', 'Domyślny obraz udostępniania')
                            ->helperText('Obrazek, który pokaże się przy wysłaniu linku do tej witryny — '
                                .'na Facebooku czy w wiadomości. Zalecany prostokąt 1200 na 630 pikseli.'),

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

                Section::make('Pas pod stopką')
                    ->description('Informacja o dofinansowaniu, logotypy partnerów, certyfikaty. '
                        .'Puste pola = pasa nie ma.')
                    ->columns(2)
                    ->schema([
                        Textarea::make('footer_strip_text')
                            ->label('Tekst')
                            ->rows(2)
                            ->maxLength(300)
                            ->columnSpanFull(),

                        TextInput::make('footer_strip_link')
                            ->label('Adres odnośnika')
                            ->placeholder('https://…')
                            ->helperText('Dozwolone są adresy http(s), ścieżki od / oraz kotwice #.')
                            // Reguła jako domknięcie, nie 'regex:…': walidator
                            // rozbija reguły tekstowe po |, a nasze wyrażenie
                            // ma w środku alternatywę.
                            ->rule(static function (string $attribute, mixed $value, Closure $fail): void {
                                if (blank($value)) {
                                    return;
                                }

                                if (preg_match('#^(https?://|/|\#)#i', (string) $value) !== 1) {
                                    $fail('Adres musi zaczynać się od https://, / albo #.');
                                }
                            })
                            ->maxLength(255),

                        TextInput::make('footer_strip_link_label')
                            ->label('Tekst odnośnika')
                            ->maxLength(120),

                        ImageField::picker('footer_strip_image_id', 'Zestawienie logotypów')
                            ->helperText('Jeden plik z całym zestawieniem znaków — tak są publikowane '
                                .'i tylko tak wolno ich używać.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Analityka')
                    ->schema([
                        TextInput::make('analytics_id')
                            ->label('Identyfikator Google Analytics')
                            ->placeholder('G-XXXXXXXXXX')
                            // Identyfikator, nie fragment kodu: pole na dowolny
                            // skrypt byłoby wstrzyknięciem JS-a w każdą podstronę.
                            ->helperText('Sam identyfikator w postaci G-XXXXXXXXXX, nie cały kod. '
                            .'Pola na wklejenie skryptu nie ma i nie będzie — to najkrótsza droga '
                            .'do podstawienia obcego kodu na każdej podstronie.')
                            ->rule('regex:/^G-[A-Z0-9]{4,20}$/')
                            ->maxLength(30),
                    ]),
            ]);
    }

    public function save(SettingsRepository $settings): void
    {
        $settings->save($this->form->getState());

        Notification::make()
            ->title('Ustawienia zapisane')
            ->success()
            ->send();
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
