<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Menus\Menu;
use App\Cms\Menus\MenuService;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_serwis_zwraca_drzewo_dwupoziomowe(): void
    {
        $about = $this->page('o-nas');
        $contact = $this->page('kontakt');

        $this->menu([
            [
                'link' => $this->link('O nas', $about),
                'children' => [
                    ['link' => $this->link('Kontakt', $contact)],
                ],
            ],
        ]);

        $items = app(MenuService::class)->get('main');

        $this->assertCount(1, $items);
        $this->assertSame('O nas', $items->first()->label);
        $this->assertSame(url('/o-nas'), $items->first()->href);
        $this->assertTrue($items->first()->hasChildren());
        $this->assertSame('Kontakt', $items->first()->children[0]->label);
    }

    public function test_nieistniejace_menu_zwraca_pusta_kolekcje(): void
    {
        $this->assertTrue(app(MenuService::class)->get('nie-ma-takiego')->isEmpty());
    }

    public function test_pozycja_wskazujaca_usunieta_strone_jest_pomijana(): void
    {
        $about = $this->page('o-nas');

        $this->menu([
            ['link' => $this->link('O nas', $about)],
            ['link' => ['type' => 'page', 'page_id' => 999999, 'label' => 'Nie ma mnie']],
        ]);

        $items = app(MenuService::class)->get('main');

        // Menu krótsze o jedną pozycję jest lepsze niż menu z martwym linkiem.
        $this->assertCount(1, $items);
        $this->assertSame('O nas', $items->first()->label);
    }

    public function test_pozycja_bez_etykiety_jest_pomijana(): void
    {
        $about = $this->page('o-nas');

        $this->menu([
            ['link' => ['type' => 'page', 'page_id' => $about->id, 'label' => '  ']],
        ]);

        $this->assertTrue(app(MenuService::class)->get('main')->isEmpty());
    }

    public function test_niebezpieczny_adres_w_menu_jest_odrzucany(): void
    {
        $this->menu([
            ['link' => ['type' => 'url', 'url' => 'javascript:alert(1)', 'label' => 'Klik']],
        ]);

        $this->assertTrue(app(MenuService::class)->get('main')->isEmpty());
    }

    public function test_nawigacja_oznacza_biezaca_strone(): void
    {
        $about = $this->page('o-nas');
        $contact = $this->page('kontakt');

        $this->menu([
            ['link' => $this->link('O nas', $about)],
            ['link' => $this->link('Kontakt', $contact)],
        ]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringContainsString('aria-label="Menu główne"', $html);
        $this->assertStringContainsString('aria-current="page"', $this->mainNav($html));
        $this->assertSame(1, substr_count($this->mainNav($html), 'aria-current="page"'));
    }

    public function test_rodzic_biezacej_podstrony_jest_podswietlony(): void
    {
        $about = $this->page('o-nas');
        $contact = $this->page('kontakt');

        $this->menu([
            [
                'link' => $this->link('O firmie', $about),
                'children' => [['link' => $this->link('Kontakt', $contact)]],
            ],
        ]);

        $html = $this->get('/kontakt')->assertOk()->getContent();

        // Rodzic jest w „ścieżce bieżącej” (podświetlony), ale aria-current
        // należy wyłącznie do pozycji, którą faktycznie oglądamy.
        $this->assertMatchesRegularExpression(
            '/class="nav__link is-current"[^>]*>O firmie</',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/aria-current="page"[^>]*>Kontakt</',
            $html,
        );
        $this->assertSame(1, substr_count($this->mainNav($html), 'aria-current="page"'));
    }

    /**
     * Menu jednostronicowe składa się z kotwic. Gdyby każda z nich liczyła
     * się jako bieżąca strona, czytnik ekranu zapowiadałby osiem
     * „bieżących stron" naraz, a w nagłówku podświetlona byłaby cała lista.
     */
    public function test_kotwica_nie_jest_biezaca_strona(): void
    {
        $this->page('o-nas');

        $this->menu([
            ['link' => ['type' => 'url', 'url' => '#kontakt', 'label' => 'Kontakt']],
            ['link' => ['type' => 'url', 'url' => '#opieka', 'label' => 'Opieka']],
        ]);

        $items = app(MenuService::class)->get('main');

        $this->assertCount(2, $items);
        $this->assertFalse($items[0]->isActive);
        $this->assertFalse($items[1]->isActive);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringNotContainsString('aria-current="page"', $this->mainNav($html));
    }

    public function test_odnosnik_do_strony_glownej_jest_oznaczany_na_stronie_glownej(): void
    {
        Page::query()->create([
            'title' => 'Start',
            'slug' => (string) config('cms.home_slug'),
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => [[
                'type' => 'hero',
                'data' => ['heading' => 'Start', 'variant' => 'default'],
            ]],
        ]);

        $this->menu([
            ['link' => ['type' => 'url', 'url' => '/', 'label' => 'Strona główna']],
        ]);

        // Ścieżka „/" to adres strony, a nie skok w obrębie dokumentu —
        // ten przypadek musi nadal działać po wyłączeniu kotwic.
        $this->assertTrue(app(MenuService::class)->get('main')->first()->isActive);
    }

    /**
     * Bieżącą stronę oznaczamy raz w nawigacji, nie w każdej.
     *
     * Ten sam adres bywa w menu głównym, w pasku dostępności i w stopce.
     * Z aria-current wszędzie czytnik ekranu ogłaszałby „bieżąca strona"
     * trzy razy na jednym ekranie. Podświetlenie wizualne zostaje.
     */
    public function test_stopka_nie_powtarza_oznaczenia_biezacej_strony(): void
    {
        $about = $this->page('o-nas');

        $this->menu([['link' => $this->link('O nas', $about)]]);

        Menu::query()->create([
            'name' => 'Na skróty',
            'handle' => 'footer-skroty',
            'items' => [['link' => $this->link('O nas', $about)]],
        ]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        // Raz w menu głównym, raz w ścieżce nawigacji — i tyle.
        $this->assertSame(2, substr_count($html, 'aria-current="page"'));
        $this->assertSame(1, substr_count($this->mainNav($html), 'aria-current="page"'));

        // W stopce zostaje sama klasa, żeby widać było, gdzie jesteśmy.
        $this->assertStringContainsString('nav-column__link is-current', $html);
    }

    public function test_stopka_renderuje_menu_jako_kolumne_linkow(): void
    {
        $about = $this->page('o-nas');

        Menu::query()->create([
            'name' => 'Na skróty',
            'handle' => 'footer-skroty',
            'items' => [['link' => $this->link('Poradnie', $about)]],
        ]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        // Ten sam serwis menu, inny układ — bez duplikowania logiki.
        $this->assertStringContainsString('class="nav-column"', $html);
        $this->assertStringContainsString('class="nav-column__title" id="nav-footer-skroty-tytul">Na skróty<', $html);
        $this->assertStringContainsString('>Poradnie</a>', $html);
    }

    public function test_tytul_kolumny_w_stopce_to_nazwa_menu_z_panelu(): void
    {
        $about = $this->page('o-nas');

        Menu::query()->create([
            'name' => 'Szybkie linki',
            'handle' => 'footer-skroty',
            'items' => [['link' => $this->link('Poradnie', $about)]],
        ]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringContainsString('id="nav-footer-skroty-tytul">Szybkie linki<', $html);
    }

    /**
     * Nazwa landmarku pochodzi z widocznego tytułu, a nie z kopii
     * w aria-label, która mogłaby się z nim rozjechać.
     */
    public function test_kolumna_w_stopce_bierze_nazwe_z_widocznego_tytulu(): void
    {
        $about = $this->page('o-nas');

        Menu::query()->create([
            'name' => 'Na skróty',
            'handle' => 'footer-skroty',
            'items' => [['link' => $this->link('Poradnie', $about)]],
        ]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringContainsString('<nav class="nav-column" aria-labelledby="nav-footer-skroty-tytul">', $html);
        $this->assertStringContainsString('id="nav-footer-skroty-tytul"', $html);
    }

    public function test_pozycja_otwierana_w_nowej_karcie_zapowiada_to_czytnikowi(): void
    {
        $about = $this->page('o-nas');

        $this->menu([
            ['link' => ['type' => 'url', 'url' => 'https://example.com', 'label' => 'Rejestracja online', 'new_tab' => true]],
            ['link' => $this->link('O nas', $about)],
        ]);

        $nav = $this->mainNav($this->get('/o-nas')->assertOk()->getContent());

        $this->assertStringContainsString('Rejestracja online<span class="sr-only"> (otwiera się w nowej karcie)</span></a>', $nav);
        $this->assertSame(1, substr_count($nav, 'otwiera się w nowej karcie'));
    }

    public function test_brak_menu_nie_renderuje_pustej_nawigacji(): void
    {
        $this->page('o-nas');

        $html = $this->get('/o-nas')->assertOk()->getContent();

        // Ścieżka nawigacji też jest <nav>, więc pytamy wprost o menu.
        $this->assertStringNotContainsString('class="nav"', $html);
    }

    /**
     * Sam komponent menu, bez reszty strony.
     *
     * Podstrony mają też ścieżkę nawigacji, a jej ostatni element nosi
     * aria-current="page" — tak mówi wzorzec breadcrumbs z WAI-ARIA.
     * Liczenie tego atrybutu w całym dokumencie mierzyłoby więc dwie
     * różne rzeczy naraz.
     */
    private function mainNav(string $html): string
    {
        $start = strpos($html, '<nav class="nav"');

        if ($start === false) {
            return '';
        }

        $end = strpos($html, '</nav>', $start);

        return substr($html, $start, $end === false ? null : $end - $start);
    }

    /** @param array<int, array<string, mixed>> $items */
    private function menu(array $items): Menu
    {
        return Menu::query()->create([
            'name' => 'Menu główne',
            'handle' => 'main',
            'items' => $items,
        ]);
    }

    /** @return array<string, mixed> */
    private function link(string $label, Page $page): array
    {
        return [
            'type' => 'page',
            'page_id' => $page->id,
            'url' => null,
            'label' => $label,
            'new_tab' => false,
        ];
    }

    private function page(string $slug): Page
    {
        return Page::query()->create([
            'title' => ucfirst($slug),
            'slug' => $slug,
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => [[
                'type' => 'hero',
                'data' => ['heading' => ucfirst($slug), 'variant' => 'default'],
            ]],
        ]);
    }
}
