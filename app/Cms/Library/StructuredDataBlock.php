<?php

declare(strict_types=1);

namespace App\Cms\Library;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Seo\MedicalSpecialty;
use App\Cms\Settings\SettingsRepository;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * Dane strukturalne strony (JSON-LD) — klocek, który nic nie pokazuje.
 *
 * DLACZEGO KLOCEK, A NIE POLE W SEKCJI SEO STRONY. Tabela pages nie ma
 * kolumny na typ strony ani na własny JSON-LD, a zadanie wyklucza migrację.
 * Klocek przechowuje się w treści strony, więc:
 *  - podlega szkicowi i publikacji jak cała reszta (content → published_content):
 *    poprawka JSON-LD nie trafia do Google, zanim redakcja ją opublikuje,
 *  - kopiuje się razem ze stroną (cloneable) i znika razem z nią,
 *  - ma walidację pól Filamenta jak każdy klocek.
 * Ustawienia z kluczem „id strony” byłyby osieroconym zapisem bez szkicu
 * i bez historii.
 *
 * Klocek nie renderuje treści (rendersContent() = false), więc nie zabiera
 * pozycji nagłówkom: strona z tym klockiem na początku dalej ma h1 w bloku,
 * który widać.
 */
final class StructuredDataBlock extends Block
{
    public const TYPE = 'structured-data';

    /**
     * Typ strony w panelu → @type węzła WebPage.
     *
     * „Podstrona poradni” to MedicalWebPage plus osobny węzeł MedicalClinic
     * powiązany z organizacją — patrz StructuredData.
     */
    public const PAGE_TYPES = [
        'webpage' => 'Zwykła strona (WebPage)',
        'about' => 'O nas (AboutPage)',
        'contact' => 'Kontakt (ContactPage)',
        'collection' => 'Spis lub lista (CollectionPage)',
        'medical' => 'Strona z informacją medyczną (MedicalWebPage)',
        'clinic' => 'Podstrona poradni specjalistycznej',
    ];

    public function type(): string
    {
        return self::TYPE;
    }

    public function label(): string
    {
        return 'Dane strukturalne (JSON-LD)';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedCodeBracket;
    }

    public function group(): string
    {
        return 'Ustawienia strony';
    }

    public function maxItems(): int
    {
        return 1;
    }

    public function rendersContent(): bool
    {
        return false;
    }

    public function schema(): array
    {
        return [
            Select::make('page_type')
                ->label('Typ strony dla wyszukiwarek')
                ->helperText('Nic nie zmienia na stronie. Mówi Google i asystentom AI, czym ta '
                    .'strona jest. Zostaw „Zwykła strona”, jeśli nie masz pewności.')
                ->options(self::PAGE_TYPES)
                ->default('webpage')
                ->selectablePlaceholder(false)
                ->live()
                ->native(false)
                ->columnSpanFull(),

            TextInput::make('clinic_name')
                ->label('Nazwa poradni')
                ->helperText('Puste = tytuł strony.')
                ->placeholder('Poradnia Kardiologiczna')
                ->maxLength(160)
                ->visible(fn (Get $get): bool => $get('page_type') === 'clinic'),

            Select::make('clinic_specialties')
                ->label('Specjalność według słownika schema.org')
                ->helperText('Tylko pozycje ze słownika. Jeśli żadna nie pasuje, zostaw puste — '
                    .'lepszy brak niż naciągana specjalność.')
                ->options(MedicalSpecialty::class)
                ->multiple()
                ->native(false)
                ->visible(fn (Get $get): bool => $get('page_type') === 'clinic'),

            Select::make('clinic_location')
                ->label('Gdzie przyjmuje')
                ->helperText('Lista placówek z Ustawień → SEO i dane strukturalne.')
                ->options(fn (): array => collect(app(SettingsRepository::class)->structuredData()->locations)
                    ->mapWithKeys(fn (array $location): array => [$location['name'] => $location['name']])
                    ->all())
                ->native(false)
                ->visible(fn (Get $get): bool => $get('page_type') === 'clinic'),

            TextInput::make('clinic_telephone')
                ->label('Telefon do poradni')
                ->helperText('Puste = telefon placówki albo organizacji.')
                ->tel()
                ->maxLength(40)
                ->visible(fn (Get $get): bool => $get('page_type') === 'clinic'),

            TagsInput::make('clinic_services')
                ->label('Badania i zabiegi wykonywane w poradni')
                ->helperText('Po jednym na pozycję, np. „EKG”, „Holter”, „Echo serca”. '
                    .'Zatwierdzasz Enterem.')
                ->visible(fn (Get $get): bool => $get('page_type') === 'clinic')
                ->columnSpanFull(),

            Textarea::make('extra_json')
                ->label('Dodatkowy JSON-LD (dla zaawansowanych)')
                ->helperText('Obiekt albo lista obiektów JSON, każdy z polem „@type”. Trafią do '
                    .'wspólnego grafu strony. Zostaw puste, jeśli nie wiesz, co to jest.')
                ->rows(6)
                ->maxLength(10000)
                ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                    if (blank($value)) {
                        return;
                    }

                    if (self::extraNodes((string) $value) === null) {
                        $fail('To nie jest poprawny JSON-LD. Wpisz obiekt {…} albo listę [{…}, {…}], '
                            .'a w każdym obiekcie pole „@type”.');
                    }
                })
                ->columnSpanFull(),
        ];
    }

    public function itemLabel(array $state): ?string
    {
        return self::PAGE_TYPES[$state['page_type'] ?? ''] ?? null;
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        $pageType = $data->string('page_type');

        return [
            'pageType' => array_key_exists($pageType, self::PAGE_TYPES) ? $pageType : 'webpage',
            'clinicName' => $data->string('clinic_name'),
            'clinicSpecialties' => MedicalSpecialty::urls($data->get('clinic_specialties')),
            'clinicLocation' => $data->string('clinic_location'),
            'clinicTelephone' => $data->string('clinic_telephone'),
            'clinicServices' => collect((array) $data->get('clinic_services', []))
                ->filter(fn (mixed $service): bool => is_string($service) && trim($service) !== '')
                ->map(fn (string $service): string => trim($service))
                ->unique()
                ->values()
                ->all(),
            'extraNodes' => self::extraNodes($data->string('extra_json')) ?? [],
        ];
    }

    /**
     * Węzły z pola „Dodatkowy JSON-LD” albo null, gdy treść nie jest poprawna.
     *
     * Przyjmuje obiekt, listę obiektów albo cały dokument z @graph. @context
     * zdejmujemy, bo graf strony ma własny.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public static function extraNodes(string $json): ?array
    {
        if (trim($json) === '') {
            return [];
        }

        try {
            $decoded = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if (! is_array($decoded)) {
            return null;
        }

        if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
            $decoded = $decoded['@graph'];
        } elseif (! array_is_list($decoded)) {
            $decoded = [$decoded];
        }

        $nodes = [];

        foreach ($decoded as $node) {
            if (! is_array($node) || array_is_list($node) || ! is_string($node['@type'] ?? null)) {
                return null;
            }

            unset($node['@context']);
            $nodes[] = $node;
        }

        return $nodes === [] ? null : $nodes;
    }
}
