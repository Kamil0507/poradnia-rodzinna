<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Menus\Menu;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Support\CmsCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Cache treści i jego unieważnianie.
 */
final class CacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_druga_wizyta_nie_odpytuje_bazy_o_strone(): void
    {
        $this->page('o-nas', 'Pierwsza treść');

        $this->get('/o-nas')->assertOk();

        $this->assertSame(0, $this->countQueriesOn('pages', function (): void {
            $this->get('/o-nas')->assertOk();
        }));
    }

    public function test_publikacja_zmian_uniewaznia_cache_strony(): void
    {
        $page = $this->page('o-nas', 'Stara treść');

        $this->get('/o-nas')->assertOk()->assertSee('Stara treść');

        $page->update(['content' => $this->content('Nowa treść')]);
        $page->publish();

        // Bez unieważnienia klient klikałby „Opublikuj" i nie widział efektu.
        $this->get('/o-nas')
            ->assertOk()
            ->assertSee('Nowa treść')
            ->assertDontSee('Stara treść');
    }

    public function test_usuniecie_strony_uniewaznia_cache(): void
    {
        $page = $this->page('o-nas', 'Treść');

        $this->get('/o-nas')->assertOk();

        $page->delete();

        $this->get('/o-nas')->assertNotFound();
    }

    public function test_zmiana_menu_uniewaznia_cache_menu(): void
    {
        $about = $this->page('o-nas', 'Treść');

        $menu = Menu::query()->create([
            'name' => 'Menu główne',
            'handle' => 'main',
            'items' => [['link' => $this->link('O nas', $about)]],
        ]);

        $this->get('/o-nas')->assertOk()->assertSee('O nas');

        $menu->update(['items' => [['link' => $this->link('O firmie', $about)]]]);

        $this->get('/o-nas')->assertOk()->assertSee('O firmie');
    }

    public function test_zmiana_sluga_uniewaznia_adresy_w_menu(): void
    {
        $about = $this->page('o-nas', 'Treść');
        $home = $this->page('home', 'Start');

        Menu::query()->create([
            'name' => 'Menu główne',
            'handle' => 'main',
            'items' => [['link' => $this->link('O nas', $about)]],
        ]);

        $this->get('/')->assertOk()->assertSee(url('/o-nas'), escape: false);

        $about->update(['slug' => 'o-firmie']);

        // Adresy w menu są rozwiązane w cache'u, więc zmiana sluga
        // musi je wyrzucić — inaczej menu prowadzi pod stary adres.
        $this->get('/')
            ->assertOk()
            ->assertSee(url('/o-firmie'), escape: false);

        $this->assertNotNull($home);
    }

    public function test_podswietlenie_biezacej_strony_nie_jest_cacheowane(): void
    {
        $about = $this->page('o-nas', 'O nas');
        $contact = $this->page('kontakt', 'Kontakt');

        Menu::query()->create([
            'name' => 'Menu główne',
            'handle' => 'main',
            'items' => [
                ['link' => $this->link('O nas', $about)],
                ['link' => $this->link('Kontakt', $contact)],
            ],
        ]);

        $first = $this->get('/o-nas')->assertOk()->getContent();
        $second = $this->get('/kontakt')->assertOk()->getContent();

        // Gdyby stan „bieżąca strona” wpadł do cache'u, druga strona
        // podświetlałaby pozycję pierwszego odwiedzającego.
        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>O nas</', $first);
        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>Kontakt</', $second);
    }

    public function test_komenda_czyszczaca_podbija_wersje(): void
    {
        $cache = app(CmsCache::class);
        $before = $cache->version();

        $this->artisan('cms:cache:clear')->assertSuccessful();

        $this->assertGreaterThan($before, $cache->version());
    }

    public function test_wylaczony_cache_zawsze_czyta_z_bazy(): void
    {
        config(['cms.cache.enabled' => false]);

        $this->page('o-nas', 'Treść');

        $this->get('/o-nas')->assertOk();

        $this->assertGreaterThan(0, $this->countQueriesOn('pages', function (): void {
            $this->get('/o-nas')->assertOk();
        }));
    }

    /**
     * Cache nie może przechowywać obiektów modeli.
     *
     * Zserializowany model wiąże zawartość cache'u z definicją klasy PHP:
     * wystarczy wdrożenie zmieniające model i odczyt zwraca
     * __PHP_Incomplete_Class, czyli pięćsetkę zamiast chybienia cache'u.
     */
    public function test_cache_strony_przechowuje_atrybuty_a_nie_obiekt(): void
    {
        $this->page('o-nas', 'Treść');
        $this->get('/o-nas')->assertOk();

        $cached = Cache::get($this->pageCacheKey('o-nas'));

        $this->assertIsArray($cached);
        $this->assertSame('o-nas', $cached['slug']);
    }

    public function test_uszkodzony_wpis_w_cache_nie_wywraca_strony(): void
    {
        $this->page('o-nas', 'Treść');
        $this->get('/o-nas')->assertOk();

        // Payload, którego nie da się odczytać — tak wygląda cache
        // przeżywający zmianę definicji klasy.
        Cache::put($this->pageCacheKey('o-nas'), 'nie-do-odczytania', 60);

        $this->get('/o-nas')->assertOk()->assertSee('Treść');
    }

    private function pageCacheKey(string $slug): string
    {
        return 'cms:v'.app(CmsCache::class)->version().':page:'.$slug;
    }

    /** Ile zapytań do danej tabeli poszło podczas wykonania domknięcia. */
    private function countQueriesOn(string $table, callable $callback): int
    {
        $count = 0;

        DB::listen(function ($query) use (&$count, $table): void {
            if (str_contains($query->sql, '"'.$table.'"')) {
                $count++;
            }
        });

        $callback();

        return $count;
    }

    /** @return array<int, array<string, mixed>> */
    private function content(string $heading): array
    {
        return [[
            'type' => 'hero',
            'data' => ['heading' => $heading, 'variant' => 'default'],
        ]];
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

    private function page(string $slug, string $heading): Page
    {
        $content = $this->content($heading);

        return Page::query()->create([
            'title' => ucfirst($slug),
            'slug' => $slug,
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
            'published_content' => $content,
        ]);
    }
}
