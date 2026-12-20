<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Cms\Consent\ConsentCategory;
use App\Cms\Consent\ConsentRepository;
use App\Cms\Fields\LinkField;
use App\Cms\Settings\SettingsRepository;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Skrypty śledzące i baner zgód.
 *
 * Ta strona pozwala wkleić dowolny kod na każdą podstronę, więc ma ją
 * wyłącznie administrator. Kod spoza kategorii „niezbędne” trafia na
 * stronę uśpiony i budzi się dopiero po zgodzie odwiedzającego.
 *
 * Zapis idzie do wspólnego magazynu ustawień, ale scala się z resztą:
 * strona zapisuje wyłącznie swoje klucze (ConsentRepository::KEYS),
 * żeby nie skasować danych kontaktowych ani ustawień SEO.
 */
class ManageTracking extends Page
{
    protected string $view = 'filament.pages.manage-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Skrypty i zgody';

    protected static \UnitEnum|string|null $navigationGroup = 'Ustawienia';

    protected static ?string $title = 'Skrypty i zgody';

    protected ?string $subheading = 'Kody śledzące (np. statystyki) i baner z pytaniem o zgodę na cookies. '
        .'Kod spoza kategorii „niezbędne” uruchomi się dopiero po zgodzie odwiedzającego.';

    protected static ?int $navigationSort = 2;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Wklejony tu kod wykonuje się na każdej podstronie — to konfiguracja
     * serwisu z najwyższym ryzykiem, więc tylko administrator. Blokujemy
     * i pozycję w menu, i wejście pod adres strony.
     */
    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(SettingsRepository $settings): void
    {
        $this->form->fill(array_intersect_key($settings->values(), array_flip(ConsentRepository::KEYS)));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Kod w <head>')
                    ->description('Wklejany przed zamknięciem znacznika </head> na każdej podstronie. '
                        .'Tu zwykle trafia kod statystyk. Google Analytics z „Danych kontaktowych i stopki” '
                        .'jest dodawany automatycznie jako „analityczne”.')
                    ->schema([self::scripts('tracking_head')]),

                Section::make('Kod przed </body>')
                    ->description('Wklejany na końcu strony, przed zamknięciem znacznika </body>.')
                    ->schema([self::scripts('tracking_body')]),

                Section::make('Baner zgód')
                    ->columns(2)
                    ->schema([
                        Toggle::make('consent_enabled')
                            ->label('Pokazuj baner zgód')
                            ->helperText('Bez banera odwiedzający nie może wyrazić zgody, więc kod spoza '
                                .'kategorii „niezbędne” nie uruchomi się wcale. Mapy Google wyświetlają '
                                .'się wtedy jak dotąd.')
                            ->columnSpanFull(),

                        Toggle::make('consent_maps_required')
                            ->label('Mapa Google zawsze włączona (niezbędne)')
                            ->helperText('Mapa ładuje się od razu, bez czekania na zgodę, i jest opisana w kategorii '
                                .'„Niezbędne”. Kategoria „Zewnętrzne media” znika wtedy z banera.')
                            ->columnSpanFull(),

                        TextInput::make('consent_version')
                            ->label('Wersja zgody')
                            ->helperText('Zmień (np. na dzisiejszą datę) po dodaniu nowego skryptu albo zmianie '
                                .'polityki — baner zapyta wszystkich ponownie.')
                            ->placeholder('1')
                            ->maxLength(40),

                        TextInput::make('consent_title')
                            ->label('Nagłówek banera')
                            ->placeholder('Szanujemy Twoją prywatność')
                            ->maxLength(120),

                        Textarea::make('consent_text')
                            ->label('Treść banera')
                            ->helperText('Krótko i prostym językiem: po co cookies i że zgodę można zmienić. '
                                .'Puste = tekst domyślny.')
                            ->rows(3)
                            ->maxLength(600)
                            ->columnSpanFull(),

                        TextInput::make('consent_accept_label')
                            ->label('Przycisk akceptacji')
                            ->placeholder('Akceptuję wszystkie')
                            ->maxLength(40),

                        TextInput::make('consent_reject_label')
                            ->label('Przycisk odrzucenia')
                            ->placeholder('Odrzucam')
                            ->maxLength(40),

                        TextInput::make('consent_settings_label')
                            ->label('Przycisk ustawień')
                            ->placeholder('Ustawienia')
                            ->maxLength(40),

                        Fieldset::make('Opisy kategorii — puste pole zostawia opis domyślny')
                            ->statePath('consent_descriptions')
                            ->columns(1)
                            ->schema(array_map(
                                static fn (ConsentCategory $category): Textarea => Textarea::make($category->value)
                                    ->label($category->getLabel())
                                    ->placeholder($category->defaultDescription())
                                    ->rows(2)
                                    ->maxLength(400),
                                ConsentCategory::cases(),
                            ))
                            ->columnSpanFull(),

                        LinkField::make('consent_policy_link', 'Odnośnik do polityki prywatności'),
                    ]),
            ]);
    }

    public function save(SettingsRepository $settings): void
    {
        $own = array_intersect_key($this->form->getState(), array_flip(ConsentRepository::KEYS));

        $settings->save([...$settings->values(), ...$own]);

        Notification::make()
            ->title('Skrypty i zgody zapisane')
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

    private static function scripts(string $name): Repeater
    {
        return Repeater::make($name)
            ->hiddenLabel()
            ->addActionLabel('Dodaj skrypt')
            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
            ->collapsible()
            ->reorderableWithDragAndDrop()
            ->defaultItems(0)
            ->columns(3)
            ->schema([
                TextInput::make('name')
                    ->label('Nazwa')
                    ->helperText('Dla siebie, np. „Google Tag Manager”.')
                    ->required()
                    ->maxLength(80),

                Select::make('category')
                    ->label('Kategoria zgody')
                    ->options(ConsentCategory::class)
                    ->default(ConsentCategory::Analytics->value)
                    ->helperText('„Niezbędne” uruchamia się zawsze, bez pytania. Wybieraj tylko dla kodu, '
                        .'bez którego strona nie działa.')
                    ->required(),

                Toggle::make('active')
                    ->label('Aktywny')
                    ->default(true)
                    ->inline(false),

                Textarea::make('code')
                    ->label('Kod')
                    ->helperText('Kod źródłowy wklejony od dostawcy, razem ze znacznikami <script>.')
                    ->rows(8)
                    ->extraInputAttributes(['class' => 'font-mono', 'spellcheck' => 'false'])
                    ->required()
                    ->maxLength(20000)
                    ->columnSpanFull(),
            ]);
    }
}
