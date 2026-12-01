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
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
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
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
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
        $this->assertStringContainsString('class="nav-column__title">Na skróty<', $html);
        $this->assertStringContainsString('>Poradnie</a>', $html);
    }

    public function test_brak_menu_nie_renderuje_pustej_nawigacji(): void
    {
        $this->page('o-nas');

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringNotContainsString('<nav', $html);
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
