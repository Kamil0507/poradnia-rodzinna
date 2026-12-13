<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\LimitedRichEditor;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Deklaracja dostępności zgodna z Warunkami technicznymi publikacji
 * oraz strukturą dokumentu elektronicznego deklaracji dostępności (wersja 2.0).
 *
 * Redakcja wpisuje wyłącznie dane: nazwę podmiotu, daty, kontakt, opisy.
 * Wszystko, co wzór każe odwzorować wiernie — tytuły sekcji, zdanie
 * o stanie zgodności, zdanie wstępne, identyfikatory a11y-*, zapis dat
 * w <time datetime="RRRR-MM-DD"> — składa szablon. Dzięki temu deklaracja
 * nie rozjedzie się ze wzorem przy pierwszej poprawce w panelu, a narzędzia
 * monitorujące (np. ministerialny walidator) znajdą każdy element.
 *
 * Blok jest pomyślany jako jedyny na stronie: wtedy tytuł dostaje h1,
 * sekcje h2, podsekcje h3 — dokładnie tak, jak wymaga tabela struktury.
 */
final class AccessibilityStatementBlock extends Block
{
    /** Odmiana miesięcy w dopełniaczu — „5 lutego 2020 r.", zgodnie ze wzorem. */
    private const MONTHS = [
        1 => 'stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca',
        'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia',
    ];

    /** Brzmienie „[niezgodności i wyłączeń]" ze wzoru zdania o stanie zgodności. */
    private const REASONS = [
        'both' => 'niezgodności i wyłączeń',
        'nonconformities' => 'niezgodności',
        'exclusions' => 'wyłączeń',
    ];

    private const METHODS = [
        'self' => 'Samoocena',
        'external' => 'Badanie przez podmiot zewnętrzny',
        'contractor' => 'Oświadczenie wykonawcy strony',
    ];

    public function type(): string
    {
        return 'accessibility-statement';
    }

    public function label(): string
    {
        return 'Deklaracja dostępności';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedCheckBadge;
    }

    public function group(): string
    {
        return 'Bloki Poradni';
    }

    public function maxItems(): int
    {
        return 1;
    }

    public function schema(): array
    {
        return [
            Section::make('Wstęp i daty strony')
                ->description('Zdanie wstępne składa się samo ze wzoru — tu podajesz tylko dane.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('entity')
                        ->label('Nazwa podmiotu')
                        ->required()
                        ->maxLength(200)
                        ->columnSpanFull(),

                    TextInput::make('site_url')
                        ->label('Adres strony, której dotyczy deklaracja')
                        ->required()
                        ->url()
                        ->maxLength(200),

                    TextInput::make('site_label')
                        ->label('Tekst odnośnika do strony')
                        ->helperText('Np. poradniarodzinna.eu. Puste — pokaże się sam adres.')
                        ->maxLength(120),

                    DatePicker::make('published_on')
                        ->label('Data publikacji strony')
                        ->required(),

                    DatePicker::make('updated_on')
                        ->label('Data ostatniej istotnej aktualizacji')
                        ->helperText('Jeśli strony nie przebudowywano, wpisz datę publikacji.')
                        ->required(),
                ]),

            Section::make('Stan dostępności cyfrowej')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('status')
                        ->label('Stan zgodności')
                        ->options(ComplianceStatus::class)
                        ->default(ComplianceStatus::Partial->value)
                        ->required()
                        ->native(false),

                    Select::make('status_reason')
                        ->label('Z powodu')
                        ->helperText('Dotyczy tylko stanu „częściowo zgodna" i „niezgodna".')
                        ->options(self::REASONS)
                        ->default('both')
                        ->native(false),

                    LimitedRichEditor::make('nonconformities', 'Niezgodność z załącznikiem')
                        ->helperText('Co jest niedostępne, na której podstronie, jak to obejść.')
                        ->columnSpanFull(),

                    LimitedRichEditor::make('exclusions', 'Treści nieobjęte przepisami')
                        ->helperText('Wyłączenia z art. 3 ustawy, np. mapy, multimedia na żywo.')
                        ->columnSpanFull(),

                    Textarea::make('excessive_costs')
                        ->label('Nadmierne koszty')
                        ->helperText('Tylko gdy podmiot przeprowadził ocenę z art. 8 ustawy.')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull(),

                    TextInput::make('cost_assessment_label')
                        ->label('Tytuł dokumentu z oceną nadmiernych kosztów')
                        ->maxLength(200),

                    TextInput::make('cost_assessment_url')
                        ->label('Adres dokumentu z oceną')
                        ->url()
                        ->maxLength(300),
                ]),

            Section::make('Przygotowanie deklaracji')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    DatePicker::make('prepared_on')
                        ->label('Data sporządzenia deklaracji')
                        ->required(),

                    DatePicker::make('reviewed_on')
                        ->label('Data ostatniego przeglądu deklaracji')
                        ->helperText('Przegląd co roku, do 31 marca. Puste przed pierwszym przeglądem.'),

                    Select::make('method')
                        ->label('Podstawa oceny')
                        ->options(self::METHODS)
                        ->default('self')
                        ->required()
                        ->native(false),

                    TextInput::make('assessor')
                        ->label('Nazwa podmiotu badającego')
                        ->helperText('Wymagana przy badaniu przez podmiot zewnętrzny.')
                        ->maxLength(200),

                    LimitedRichEditor::make('method_details', 'Szczegóły oceny')
                        ->helperText('Np. zastosowane narzędzia i lista kontrolna.')
                        ->columnSpanFull(),

                    TextInput::make('report_label')
                        ->label('Tytuł raportu z badania')
                        ->maxLength(200),

                    TextInput::make('report_url')
                        ->label('Adres raportu z badania')
                        ->url()
                        ->maxLength(300),
                ]),

            Section::make('Informacje dodatkowe')
                ->columnSpanFull()
                ->collapsed()
                ->schema([
                    LimitedRichEditor::make('extras', 'Udogodnienia, ograniczenia i inne informacje')
                        ->helperText('Sekcja dobrowolna. Puste — nie pojawi się na stronie.'),

                    Textarea::make('shortcuts')
                        ->label('Skróty klawiszowe')
                        ->default('Na stronie działają standardowe skróty klawiszowe przeglądarki '
                            .'i systemu operacyjnego. Nie dodaliśmy własnych skrótów.')
                        ->rows(2)
                        ->maxLength(500),
                ]),

            Section::make('Informacje zwrotne i skargi')
                ->description('Opis procedury żądania i skargi składa się sam ze wzoru.')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('contact_name')
                        ->label('Osoba lub komórka do kontaktu')
                        ->helperText('W dopełniaczu: „zgłosić do Jana Kowalskiego".')
                        ->required()
                        ->maxLength(150),

                    TextInput::make('contact_email')
                        ->label('E-mail')
                        ->email()
                        ->required()
                        ->maxLength(150),

                    TextInput::make('contact_phone')
                        ->label('Telefon')
                        ->tel()
                        ->required()
                        ->maxLength(30),

                    LimitedRichEditor::make('complaint_recipient', 'Do kogo składać skargę')
                        ->helperText('Imię i nazwisko lub funkcja, adres, e-mail — po jednej '
                            .'pozycji w wypunktowaniu.')
                        ->required()
                        ->columnSpanFull(),
                ]),

            Section::make('Pozostałe informacje')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('apps')
                        ->label('Aplikacje mobilne')
                        ->helperText('Tylko gdy podmiot udostępnia aplikacje. Puste — podsekcja się nie pojawi.')
                        ->addActionLabel('Dodaj aplikację')
                        ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                        ->collapsible()
                        ->defaultItems(0)
                        ->schema([
                            TextInput::make('name')->label('Nazwa aplikacji')->required()->maxLength(120),
                            TextInput::make('url')->label('Adres pobrania')->url()->required()->maxLength(300),
                            TextInput::make('statement_url')->label('Adres deklaracji aplikacji')->url()->maxLength(300),
                        ]),

                    Repeater::make('buildings')
                        ->label('Dostępność architektoniczna — budynki')
                        ->helperText('Pierwszy budynek to siedziba główna.')
                        ->addActionLabel('Dodaj budynek')
                        ->itemLabel(fn (array $state): ?string => $state['heading'] ?? null)
                        ->collapsible()
                        ->collapsed()
                        ->reorderableWithDragAndDrop()
                        ->minItems(1)
                        ->defaultItems(1)
                        ->schema([
                            TextInput::make('heading')
                                ->label('Nazwa i adres')
                                ->helperText('Np. Siedziba główna — ul. Janusza Petera 3, 22-600 Tomaszów Lubelski')
                                ->required()
                                ->maxLength(200),

                            LimitedRichEditor::make('description', 'Opis dostępności')
                                ->required(),
                        ]),

                    TextInput::make('architecture_label')
                        ->label('Tekst odnośnika do szczegółowego opisu budynku')
                        ->maxLength(200),

                    TextInput::make('architecture_url')
                        ->label('Adres szczegółowego opisu budynku')
                        ->url()
                        ->maxLength(300),

                    LimitedRichEditor::make('communication', 'Dostępność komunikacyjno-informacyjna')
                        ->helperText('Obowiązkowo: czy można skorzystać z tłumacza polskiego języka '
                            .'migowego (na miejscu lub online).')
                        ->required(),
                ]),
        ];
    }

    public function itemLabel(array $state): ?string
    {
        return $state['entity'] ?? null;
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        $status = $data->enum('status', ComplianceStatus::class, ComplianceStatus::Partial);
        $reason = self::REASONS[$data->string('status_reason')] ?? self::REASONS['both'];
        // Adres strony jest obowiązkowym elementem wzoru (a11y-url). Gdy pola
        // brak albo nie jest adresem http(s), deklaracja mówi o serwisie,
        // na którym ją opublikowano — zamiast odnośnika z pustym href.
        $siteUrl = $this->safeUrl($data->string('site_url')) ?: url('/');
        $phone = $data->string('contact_phone');
        $showUnavailable = $status !== ComplianceStatus::Full
            || $data->richText('nonconformities') !== null
            || $data->richText('exclusions') !== null
            || $data->string('excessive_costs') !== '';

        return [
            'entity' => $data->string('entity'),
            'siteUrl' => $siteUrl,
            'siteLabel' => $data->string('site_label') ?: preg_replace('#^https?://#', '', $siteUrl),
            'publishedOn' => $this->date($data->string('published_on')),
            'updatedOn' => $this->date($data->string('updated_on')),

            'status' => $status,
            'statusStatement' => $status->statement($reason),
            'nonconformities' => $data->richText('nonconformities'),
            'exclusions' => $data->richText('exclusions'),
            'excessiveCosts' => $data->string('excessive_costs'),
            'costAssessment' => $this->link($data->string('cost_assessment_label'), $data->string('cost_assessment_url')),

            'preparedOn' => $this->date($data->string('prepared_on')),
            'reviewedOn' => $this->date($data->string('reviewed_on')),
            'methodStatement' => $this->methodStatement($data->string('method'), $data->string('assessor')),
            'methodDetails' => $data->richText('method_details'),
            'report' => $this->link($data->string('report_label'), $data->string('report_url')),

            'extras' => $data->richText('extras'),
            'shortcuts' => $data->string('shortcuts'),

            'contactName' => $data->string('contact_name'),
            'contactEmail' => $data->string('contact_email'),
            'contactPhone' => $phone,
            'contactPhoneHref' => PhoneNumber::telHref($phone),
            'complaintRecipient' => $data->richText('complaint_recipient'),

            'apps' => $data->items('apps')
                ->map(fn (BlockData $item): array => [
                    'name' => $item->string('name'),
                    'url' => $this->safeUrl($item->string('url')),
                    'statementUrl' => $this->safeUrl($item->string('statement_url')),
                ])
                ->filter(fn (array $app): bool => $app['name'] !== '' && $app['url'] !== '')
                ->values(),
            'buildings' => $data->items('buildings')
                ->map(fn (BlockData $item): array => [
                    'heading' => $item->string('heading'),
                    'description' => $item->richText('description'),
                ])
                ->filter(fn (array $building): bool => $building['heading'] !== '' || $building['description'] !== null)
                ->values(),
            'architectureLink' => $this->link($data->string('architecture_label'), $data->string('architecture_url')),
            'communication' => $data->richText('communication'),

            'tags' => $this->headingTags($context),
            'showUnavailable' => $showUnavailable,
            'outline' => $this->outline($showUnavailable, $data->richText('extras') !== null, $data->string('shortcuts') !== ''),
        ];
    }

    /**
     * Poziomy nagłówków liczone od pozycji bloku.
     *
     * Wzór wymaga hierarchii: tytuł → sekcje → podsekcje (Pozostałe
     * informacje → Dostępność architektoniczna) → budynki. Komponent
     * x-ui.heading kończy się na h4, a tu przy bloku nie na początku
     * strony potrzeba h5 — stąd własna, równie zamknięta lista tagów.
     *
     * @return array{title: string, section: string, subsection: string, item: string}
     */
    /**
     * Sekcje deklaracji do spisu treści „Na tej stronie” — w kolejności
     * i z warunkami widoku. Identyfikatory nagłówków są stałe; sekcja
     * procedury ma swój identyfikator ze wzoru (a11y-procedura-naglowek).
     *
     * @return array<int, array{id: string, title: string}>
     */
    private function outline(bool $showUnavailable, bool $hasExtras, bool $hasShortcuts): array
    {
        return array_values(array_filter([
            ['id' => 'stan-dostepnosci', 'title' => 'Stan dostępności cyfrowej'],
            $showUnavailable ? ['id' => 'niedostepne-tresci', 'title' => 'Niedostępne treści'] : null,
            ['id' => 'przygotowanie-deklaracji', 'title' => 'Przygotowanie deklaracji dostępności'],
            $hasExtras ? ['id' => 'udogodnienia', 'title' => 'Udogodnienia, ograniczenia i inne informacje'] : null,
            $hasShortcuts ? ['id' => 'skroty-klawiszowe', 'title' => 'Skróty klawiszowe'] : null,
            ['id' => 'informacje-zwrotne', 'title' => 'Informacje zwrotne i dane kontaktowe'],
            ['id' => 'a11y-procedura-naglowek', 'title' => 'Obsługa wniosków i skarg związanych z dostępnością'],
            ['id' => 'pozostale-informacje', 'title' => 'Pozostałe informacje'],
        ]));
    }

    private function headingTags(BlockContext $context): array
    {
        $base = $context->isFirst() ? 1 : 2;

        return [
            'title' => 'h'.$base,
            'section' => 'h'.($base + 1),
            'subsection' => 'h'.($base + 2),
            'item' => 'h'.min($base + 3, 6),
        ];
    }

    /**
     * Data w obu zapisach wymaganych przez wzór.
     *
     * @return array{iso: string, text: string}|null
     */
    private function date(string $value): ?array
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value) !== 1) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', substr($value, 0, 10));
        } catch (Throwable) {
            return null;
        }

        if ($date === null || $date->format('Y-m-d') !== substr($value, 0, 10)) {
            return null;
        }

        return [
            'iso' => $date->format('Y-m-d'),
            'text' => $date->day.' '.self::MONTHS[$date->month].' '.$date->year.' r.',
        ];
    }

    private function methodStatement(string $method, string $assessor): string
    {
        return match ($method) {
            'external' => 'Deklarację sporządzono na podstawie badania przeprowadzonego przez '
                .'podmiot zewnętrzny'.($assessor !== '' ? ' '.$assessor : '').'.',
            'contractor' => 'Deklarację sporządzono na podstawie oświadczenia wykonawcy strony '
                .'internetowej lub aplikacji mobilnej o zgodności z wymaganiami standardu dostępności.',
            default => 'Deklarację sporządzono na podstawie samooceny przeprowadzonej przez podmiot publiczny.',
        };
    }

    /**
     * Odnośnik tylko z adresem http(s) — do atrybutu href nie trafi javascript:.
     *
     * @return array{label: string, url: string}|null
     */
    private function link(string $label, string $url): ?array
    {
        $url = $this->safeUrl($url);

        if ($url === '') {
            return null;
        }

        return ['label' => $label !== '' ? $label : $url, 'url' => $url];
    }

    private function safeUrl(string $url): string
    {
        return preg_match('#^https?://#i', $url) === 1 && filter_var($url, FILTER_VALIDATE_URL) !== false
            ? $url
            : '';
    }
}
