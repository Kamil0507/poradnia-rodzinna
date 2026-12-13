<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Menus\Menu;
use App\Cms\Menus\MenuNode;
use App\Cms\Menus\MenuService;
use App\Cms\Pages\Page;
use App\Cms\Support\LinkResolver;
use App\Cms\Support\LinkType;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Mapa strony złożona z istniejących menu.
 *
 * Redakcja nie przepisuje tu listy stron. Gdyby przepisywała, mapa
 * rozjechałaby się z serwisem przy pierwszej dodanej podstronie —
 * a mapa strony, która kłamie, jest gorsza niż jej brak.
 *
 * Wybiera się tylko:
 *  - które menu pokazać i pod jakim tytułem (każde menu to jedna grupa),
 *  - które strony przypiąć pod inną stronę. Model stron jest płaski,
 *    więc hierarchię („dziewięć poradni pod Poradniami specjalistycznymi")
 *    trzeba wskazać wprost. Wskazanie idzie po identyfikatorze strony,
 *    nie po slugu, więc przetrwa jego zmianę.
 *
 * Reszta dzieje się sama:
 *  - każda strona pojawia się w mapie raz, w pierwszym właściwym miejscu
 *    (przypięta pod swoją stronę nadrzędną, inaczej w pierwszej grupie,
 *    w której występuje),
 *  - opublikowana strona spoza menu trafia do „Pozostałych stron”,
 *  - szkic nie pojawia się nigdzie — LinkResolver nie daje mu adresu.
 */
final class SiteMapBlock extends Block
{
    /** Od tylu pozycji karta zajmuje dwie kolumny siatki, a lista łamie się na dwie. */
    private const WIDE_CARD_ITEMS = 8;

    public function __construct(
        private readonly MenuService $menus,
        private readonly LinkResolver $links,
    ) {}

    public function type(): string
    {
        return 'site-map';
    }

    public function label(): string
    {
        return 'Mapa strony';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedMap;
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

            Repeater::make('groups')
                ->label('Grupy odnośników')
                ->addActionLabel('Dodaj grupę')
                ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->reorderableWithDragAndDrop()
                ->minItems(1)
                ->defaultItems(1)
                ->schema([
                    Select::make('menu')
                        ->label('Które menu pokazać')
                        ->options(fn (): array => $this->menuOptions())
                        ->required()
                        ->native(false),

                    TextInput::make('title')
                        ->label('Tytuł grupy')
                        ->helperText('Nazwa dla pacjenta, nie nazwa menu w panelu: '
                            .'„Najważniejsze strony”, a nie „Menu główne”.')
                        ->required()
                        ->maxLength(120),

                    Select::make('icon')
                        ->label('Ikona grupy')
                        ->options(Icon::class)
                        ->default(Icon::Document->value),
                ])
                ->columns(3)
                ->columnSpanFull(),

            Repeater::make('attach')
                ->label('Strony przypięte pod inną stronę')
                ->helperText('Na przykład podstrony poradni pod „Poradnie specjalistyczne”. '
                    .'Przypięte strony pokazują się w mapie jako lista pod stroną nadrzędną, '
                    .'gdziekolwiek ta strona w mapie wystąpi. Szkice pojawią się same po publikacji.')
                ->addActionLabel('Przypnij strony')
                ->itemLabel(fn (array $state): ?string => $this->pageOptions()[(int) ($state['parent'] ?? 0)] ?? null)
                ->collapsible()
                ->defaultItems(0)
                ->schema([
                    Select::make('parent')
                        ->label('Strona nadrzędna')
                        ->options(fn (): array => $this->pageOptions())
                        ->searchable()
                        ->required(),

                    Select::make('pages')
                        ->label('Strony pod nią')
                        ->options(fn (): array => $this->pageOptions())
                        ->multiple()
                        ->searchable()
                        ->required(),

                    Select::make('icon')
                        ->label('Ikona karty tej strony')
                        ->helperText('Strona z przypiętymi podstronami dostaje w mapie własną kartę.')
                        ->options(Icon::class)
                        ->default(Icon::Document->value),
                ])
                ->columnSpanFull(),

            Toggle::make('rest')
                ->label('Dołącz pozostałe opublikowane strony')
                ->helperText('Strony, których nie ma w żadnym z wybranych menu ani wśród '
                    .'przypiętych. Bez tego mapa pomijałaby część serwisu.')
                ->default(true)
                ->live()
                ->columnSpanFull(),

            TextInput::make('rest_title')
                ->label('Tytuł grupy pozostałych stron')
                ->placeholder('Pozostałe strony')
                ->maxLength(120)
                ->visible(fn (Get $get): bool => (bool) $get('rest'))
                ->columnSpanFull(),
        ];
    }

    public function itemLabel(array $state): ?string
    {
        return $state['heading'] ?? null;
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        $groups = $data->items('groups')
            ->map(fn (BlockData $group): array => [
                'title' => $group->string('title'),
                'icon' => $group->enum('icon', Icon::class, Icon::Document),
                'items' => $this->menus->get($group->string('menu')),
            ])
            ->values();

        $rest = $data->bool('rest', true) ? $this->publishedPages() : collect();

        // Przypięcia liczą się tylko wtedy, gdy strona nadrzędna w ogóle
        // jest w mapie. Inaczej przypięte strony zniknęłyby razem z nią.
        $present = $groups
            ->flatMap(fn (array $group): array => $this->flatten($group['items']->all()))
            ->merge($rest)
            ->map(fn (MenuNode $node): string => self::key($node->href))
            ->flip();

        $attached = $this->attachments($data)
            ->filter(fn (array $children, string $parent): bool => $present->has($parent));

        $reserved = $attached
            ->flatten(1)
            ->map(fn (MenuNode $node): string => self::key($node->href))
            ->flip();

        // Zwykła pętla, nie map(): $seen musi przechodzić z grupy do grupy,
        // a funkcja strzałkowa dostałaby jego kopię.
        $seen = [];
        $cards = [];
        $restGroup = [
            'title' => $data->string('rest_title', 'Pozostałe strony'),
            'icon' => Icon::Document,
            'items' => $rest,
        ];
        $icons = $this->attachmentIcons($data);

        foreach ([...$groups->all(), $restGroup] as $group) {
            $items = $this->place($group['items']->all(), $attached, $reserved, $seen);

            array_push($cards, ...$this->cards($group, $items, $icons));
        }

        return [
            'heading' => $data->string('heading'),
            'cards' => $cards,
            'level' => $context->headingLevel(),
            'groupLevel' => $context->subHeadingLevel(),
        ];
    }

    /**
     * Karty mapy z jednej grupy, według treści, a nie według menu.
     *
     * Pozycja, która ma podstrony (np. „Poradnie specjalistyczne” z dziewięcioma
     * poradniami), dostaje własną kartę, a jej tytuł jest odnośnikiem do niej.
     * Pozostałe pozycje grupy zostają razem w karcie z tytułem grupy z panelu.
     * Dzięki temu jedna karta nie rośnie na całą wysokość strony.
     *
     * @param  array{title: string, icon: Icon}  $group
     * @param  array<int, MenuNode>  $items
     * @param  array<string, Icon>  $icons  klucz adresu strony nadrzędnej => ikona
     * @return array<int, array{title: string, href: ?string, current: bool, icon: Icon, items: array<int, MenuNode>, wide: bool}>
     */
    private function cards(array $group, array $items, array $icons): array
    {
        $flat = array_values(array_filter($items, fn (MenuNode $item): bool => ! $item->hasChildren()));
        $sections = array_values(array_filter($items, fn (MenuNode $item): bool => $item->hasChildren()));
        $cards = [];

        if ($flat !== []) {
            $cards[] = $this->card($group['title'], null, false, $group['icon'], $flat);
        }

        foreach ($sections as $section) {
            $cards[] = $this->card(
                $section->label,
                $section->href,
                $section->isActive,
                $icons[self::key($section->href)] ?? $group['icon'],
                $section->children,
            );
        }

        return $cards;
    }

    /**
     * @param  array<int, MenuNode>  $items
     * @return array{title: string, href: ?string, current: bool, icon: Icon, items: array<int, MenuNode>, wide: bool}
     */
    private function card(string $title, ?string $href, bool $current, Icon $icon, array $items): array
    {
        return [
            'title' => $title,
            'href' => $href,
            'current' => $current,
            'icon' => $icon,
            'items' => $items,
            'wide' => count($items) >= self::WIDE_CARD_ITEMS,
        ];
    }

    /**
     * Ikony kart stron nadrzędnych z przypięć.
     *
     * @return array<string, Icon>
     */
    private function attachmentIcons(BlockData $data): array
    {
        $icons = [];

        foreach ($data->items('attach') as $item) {
            $parent = $this->node($item->int('parent'));

            if ($parent !== null) {
                $icons[self::key($parent->href)] ??= $item->enum('icon', Icon::class, Icon::Document);
            }
        }

        return $icons;
    }

    /**
     * Pozycje do pokazania, bez powtórzeń w obrębie całej mapy.
     *
     * Strona przypięta pod inną nie pojawia się nigdzie indziej. Pozostałe
     * zajmują pierwsze miejsce, w którym wystąpią — kolejność grup w panelu
     * decyduje więc o tym, gdzie trafi strona obecna w dwóch menu.
     *
     * @param  array<int, MenuNode>  $nodes
     * @param  Collection<string, array<int, MenuNode>>  $attached
     * @param  Collection<string, int>  $reserved
     * @param  array<string, true>  $seen
     * @return array<int, MenuNode>
     */
    private function place(array $nodes, Collection $attached, Collection $reserved, array &$seen, bool $asAttached = false): array
    {
        $placed = [];

        foreach ($nodes as $node) {
            $key = self::key($node->href);

            if (isset($seen[$key]) || (! $asAttached && $reserved->has($key))) {
                continue;
            }

            $seen[$key] = true;

            $children = $this->place($node->children, $attached, $reserved, $seen);

            // Przypięte strony nie dostają już własnych przypiętych — jeden
            // poziom wystarcza, a wykluczamy w ten sposób pętle.
            if (! $asAttached && $attached->has($key)) {
                $children = [
                    ...$children,
                    ...$this->place($attached->get($key), $attached, $reserved, $seen, asAttached: true),
                ];
            }

            $placed[] = new MenuNode(
                label: $node->label,
                href: $node->href,
                newTab: $node->newTab,
                isActive: $node->isActive,
                children: $children,
            );
        }

        return $placed;
    }

    /**
     * Przypięcia z panelu: klucz adresu strony nadrzędnej => strony pod nią.
     *
     * Strona nieopublikowana (nadrzędna albo przypięta) nie ma adresu
     * i po prostu wypada — wraca sama w dniu publikacji.
     *
     * @return Collection<string, array<int, MenuNode>>
     */
    private function attachments(BlockData $data): Collection
    {
        $result = collect();

        foreach ($data->items('attach') as $item) {
            $parent = $this->node($item->int('parent'));

            if ($parent === null) {
                continue;
            }

            $children = collect((array) $item->get('pages', []))
                ->map(fn (mixed $id): ?MenuNode => is_numeric($id) ? $this->node((int) $id) : null)
                ->filter()
                ->values()
                ->all();

            $key = self::key($parent->href);
            $result->put($key, [...$result->get($key, []), ...$children]);
        }

        return $result;
    }

    /**
     * Wszystkie opublikowane strony poza główną (ta jest w menu głównym
     * jako „Strona główna”). Te, które już są w mapie, odsieje place().
     *
     * @return Collection<int, MenuNode>
     */
    private function publishedPages(): Collection
    {
        return Page::query()
            ->published()
            ->where('slug', '!=', (string) config('cms.home_slug'))
            ->orderBy('title')
            ->get(['id', 'title'])
            ->map(fn (Page $page): ?MenuNode => $this->pageNode($page))
            ->filter()
            ->values();
    }

    private function node(int $pageId): ?MenuNode
    {
        $page = Page::query()->published()->find($pageId, ['id', 'title']);

        return $page === null ? null : $this->pageNode($page);
    }

    /**
     * Adres bierzemy z LinkResolvera, a nie z url('/'.$slug): to ta sama
     * droga, którą idą pozycje menu, więc porównanie z nimi jest wiarygodne.
     */
    private function pageNode(Page $page): ?MenuNode
    {
        $href = $this->links->href([
            'type' => LinkType::Page->value,
            'page_id' => $page->getKey(),
        ]);

        return $href === null ? null : new MenuNode(
            label: $page->title,
            href: $href,
            newTab: false,
            isActive: self::isCurrent($href),
        );
    }

    /**
     * @param  array<int, MenuNode>  $nodes
     * @return array<int, MenuNode>
     */
    private function flatten(array $nodes): array
    {
        $flat = [];

        foreach ($nodes as $node) {
            $flat[] = $node;
            array_push($flat, ...$this->flatten($node->children));
        }

        return $flat;
    }

    /**
     * Klucz porównania adresów. Menu trzyma adresy raz bezwzględne
     * („https://…/kontakt”), raz względne („/kontakt”) — dla mapy to ten
     * sam cel. Kotwica zostaje w kluczu: „/dla-pacjenta#etr” to inne
     * miejsce niż sama strona.
     */
    private static function key(string $href): string
    {
        $parts = parse_url($href);

        if ($parts === false) {
            return $href;
        }

        if (isset($parts['host']) && $parts['host'] !== request()->getHost()) {
            return $href;
        }

        return '/'.trim($parts['path'] ?? '', '/')
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    /** Ta sama reguła co w MenuService: ścieżka adresu = ścieżka żądania. */
    private static function isCurrent(string $href): bool
    {
        $path = parse_url($href, PHP_URL_PATH);

        return is_string($path) && trim($path, '/') === trim(request()->path(), '/');
    }

    /**
     * Uchwyty menu wprost z bazy — żeby lista w panelu nie wymagała
     * pamiętania, jak nazywa się menu stopki.
     *
     * @return array<string, string>
     */
    private function menuOptions(): array
    {
        return Menu::query()
            ->orderBy('handle')
            ->pluck('name', 'handle')
            ->all();
    }

    /**
     * Wszystkie strony, także szkice: redakcja może przypiąć dokument,
     * który dopiero opublikuje.
     *
     * @return array<int, string>
     */
    private function pageOptions(): array
    {
        return Page::query()
            ->orderBy('title')
            ->pluck('title', 'id')
            ->all();
    }
}
