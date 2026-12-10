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
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Mapa strony złożona z istniejących menu.
 *
 * Redakcja nie przepisuje tu listy stron. Gdyby przepisywała, mapa
 * rozjechałaby się z serwisem przy pierwszej dodanej podstronie —
 * a mapa strony, która kłamie, jest gorsza niż jej brak.
 *
 * Wybiera się tylko, które menu pokazać i pod jakim tytułem.
 * MenuService sam pomija pozycje wskazujące na usunięte strony.
 */
final class SiteMapBlock extends Block
{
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
                        ->required()
                        ->maxLength(120),
                ])
                ->columnSpanFull(),

            Toggle::make('rest')
                ->label('Dołącz pozostałe opublikowane strony')
                ->helperText('Strony, których nie ma w żadnym z wybranych menu — '
                    .'na przykład podstrony poszczególnych poradni. Bez tego mapa '
                    .'pomijałaby część serwisu.')
                ->default(true)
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
                'items' => $this->menus->get($group->string('menu')),
            ])
            ->filter(fn (array $group): bool => $group['items']->isNotEmpty())
            ->values();

        if ($data->bool('rest', true)) {
            $rest = $this->remainingPages($groups);

            if ($rest->isNotEmpty()) {
                $groups->push(['title' => 'Pozostałe strony', 'items' => $rest]);
            }
        }

        return [
            'heading' => $data->string('heading'),
            'groups' => $groups,
            'level' => $context->headingLevel(),
            'groupLevel' => $context->subHeadingLevel(),
        ];
    }

    /**
     * Strony opublikowane, których nie ma w żadnym pokazanym menu.
     *
     * Dziewięć podstron poradni i przygotowanie do USG są osiągalne
     * z siatki albo z odnośnika w treści, a nie z menu — bez tego
     * mapa strony pomijałaby je po cichu.
     *
     * Strona główna wypada z listy: jest pozycją menu głównego.
     *
     * @param  Collection<int, array{title: string, items: Collection<int, MenuNode>}>  $groups
     * @return Collection<int, MenuNode>
     */
    private function remainingPages(Collection $groups): Collection
    {
        $pokazane = $groups
            ->flatMap(fn (array $group): Collection => $group['items'])
            ->map(fn (MenuNode $node): string => $node->href)
            ->all();

        return Page::query()
            ->published()
            ->where('slug', '!=', (string) config('cms.home_slug'))
            ->orderBy('title')
            ->get(['id', 'slug', 'title'])
            ->map(fn (Page $page): ?MenuNode => $this->node($page))
            ->filter()
            ->reject(fn (MenuNode $node): bool => in_array($node->href, $pokazane, true))
            ->values();
    }

    /**
     * Adres bierzemy z LinkResolvera, a nie z url('/'.$slug): to ta sama
     * droga, którą idą pozycje menu, więc porównanie z nimi jest wiarygodne.
     */
    private function node(Page $page): ?MenuNode
    {
        $href = $this->links->href([
            'type' => LinkType::Page->value,
            'page_id' => $page->getKey(),
        ]);

        return $href === null ? null : new MenuNode(
            label: $page->title,
            href: $href,
            newTab: false,
            isActive: false,
        );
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
}
