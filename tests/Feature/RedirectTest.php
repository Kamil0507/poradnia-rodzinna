<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Redirects\Redirect;
use App\Cms\Redirects\RedirectTarget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Przekierowania 301/302.
 */
final class RedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_stary_adres_prowadzi_do_nowej_strony(): void
    {
        $page = $this->page('o-nas');
        $this->redirect('o-firmie', $page);

        $this->get('/o-firmie')
            ->assertRedirect($page->url())
            ->assertStatus(301);
    }

    public function test_kod_302_jest_respektowany(): void
    {
        $page = $this->page('o-nas');
        $this->redirect('promocja', $page, statusCode: 302);

        $this->get('/promocja')->assertStatus(302);
    }

    public function test_przekierowanie_na_adres_zewnetrzny(): void
    {
        Redirect::query()->create([
            'from_path' => 'blog',
            'target_type' => RedirectTarget::Url,
            'target_url' => 'https://example.com/blog',
        ]);

        $this->get('/blog')->assertRedirect('https://example.com/blog');
    }

    /**
     * Wielosegmentowy adres nie pasuje do trasy /{slug}. Bez trasy
     * awaryjnej middleware przekierowań w ogóle się nie uruchamiał.
     */
    public function test_wielosegmentowy_stary_adres_prowadzi_do_nowej_strony(): void
    {
        $page = $this->page('o-nas');
        $this->redirect('category/bez-kategorii', $page);

        $this->get('/category/bez-kategorii')
            ->assertMovedPermanently()
            ->assertRedirect($page->url());
    }

    public function test_wielosegmentowy_adres_bez_reguly_daje_404(): void
    {
        $this->page('o-nas');

        $this->get('/category/bez-kategorii')->assertNotFound();
    }

    /**
     * Brakujący plik pod /storage trafia do naszej trasy awaryjnej w grupie
     * web (reguły przekierowań, X-Robots-Tag, polska strona błędu), a nie
     * do trasy serwowania prywatnego dysku Laravela, która stała poza nią.
     */
    public function test_brakujacy_plik_w_storage_przechodzi_przez_404_serwisu(): void
    {
        $response = $this->get('/storage/nie-ma.jpg');

        $response->assertNotFound();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_stary_adres_pliku_w_storage_moze_miec_przekierowanie(): void
    {
        $page = $this->page('o-nas');
        $this->redirect('storage/stary-cennik.pdf', $page);

        $this->get('/storage/stary-cennik.pdf')
            ->assertMovedPermanently()
            ->assertRedirect($page->url());
    }

    public function test_wylaczone_przekierowanie_nie_dziala(): void
    {
        $page = $this->page('o-nas');
        $this->redirect('o-firmie', $page, isActive: false);

        $this->get('/o-firmie')->assertNotFound();
    }

    public function test_istniejaca_strona_wygrywa_z_regula(): void
    {
        $about = $this->page('o-nas');
        $other = $this->page('kontakt');

        // Reguła dla adresu, który znowu działa, nie może go zabrać.
        $this->redirect('o-nas', $other);

        $this->get('/o-nas')
            ->assertOk()
            ->assertSee('O nas');

        $this->assertSame(0, Redirect::query()->first()->hits);
    }

    public function test_lancuch_jest_skracany_do_adresu_docelowego(): void
    {
        $final = $this->page('o-nas');
        $middle = $this->page('o-firmie');

        $this->redirect('stare', $middle);
        $this->redirect($middle->slug, $final);

        // Przeglądarka ma dostać końcowy adres w jednym skoku.
        $this->get('/stare')
            ->assertRedirect($final->url())
            ->assertStatus(301);
    }

    public function test_regula_wskazujaca_sama_na_siebie_konczy_sie_404(): void
    {
        Redirect::query()->create([
            'from_path' => 'petla',
            'target_type' => RedirectTarget::Url,
            'target_url' => '/petla',
        ]);

        // Lepiej uczciwe 404 niż ERR_TOO_MANY_REDIRECTS w przeglądarce.
        $this->get('/petla')->assertNotFound();
    }

    public function test_cykl_miedzy_dwiema_regulami_nie_przekierowuje(): void
    {
        $first = $this->page('pierwsza');
        $second = $this->page('druga');

        $this->redirect('a', $first);
        $this->redirect($first->slug, $second);
        $this->redirect($second->slug, $first);

        $this->get('/a')->assertNotFound();
    }

    public function test_uzycia_sa_zliczane(): void
    {
        $page = $this->page('o-nas');
        $redirect = $this->redirect('o-firmie', $page);

        $this->get('/o-firmie');
        $this->get('/o-firmie');

        $redirect->refresh();

        $this->assertSame(2, $redirect->hits);
        $this->assertNotNull($redirect->last_hit_at);
    }

    public function test_adres_jest_normalizowany_przy_zapisie(): void
    {
        $page = $this->page('o-nas');

        $redirect = Redirect::query()->create([
            'from_path' => '/Stary-Adres/?utm_source=newsletter',
            'target_type' => RedirectTarget::Page,
            'target_page_id' => $page->id,
        ]);

        $this->assertSame('stary-adres', $redirect->from_path);
        $this->get('/stary-adres')->assertRedirect($page->url());
    }

    public function test_zmiana_sluga_opublikowanej_strony_tworzy_przekierowanie(): void
    {
        $page = $this->page('o-nas');

        $page->update(['slug' => 'o-firmie']);

        $redirect = Redirect::query()->where('from_path', 'o-nas')->first();

        $this->assertNotNull($redirect);
        $this->assertSame(301, $redirect->status_code);
        $this->assertSame($page->id, $redirect->target_page_id);

        $this->get('/o-nas')->assertRedirect($page->fresh()->url());
    }

    public function test_powrot_na_poprzedni_adres_nie_zostawia_petli(): void
    {
        $page = $this->page('o-nas');

        $page->update(['slug' => 'o-firmie']);
        $page->update(['slug' => 'o-nas']);

        // Reguła o-nas → strona wskazywałaby teraz sama na siebie.
        $this->assertNull(Redirect::query()->where('from_path', 'o-nas')->first());
        $this->assertNotNull(Redirect::query()->where('from_path', 'o-firmie')->first());

        $this->get('/o-nas')->assertOk();
        $this->get('/o-firmie')->assertRedirect($page->fresh()->url());
    }

    public function test_zmiana_sluga_szkicu_nie_tworzy_przekierowania(): void
    {
        $page = Page::query()->create([
            'title' => 'Szkic',
            'slug' => 'szkic',
            'status' => PageStatus::Draft,
            'content' => [],
        ]);

        // Adres szkicu nigdy nie był publiczny, więc nie ma czego ratować.
        $page->update(['slug' => 'inny-szkic']);

        $this->assertSame(0, Redirect::query()->count());
    }

    private function page(string $slug): Page
    {
        return Page::query()->create([
            'title' => $slug === 'o-nas' ? 'O nas' : ucfirst($slug),
            'slug' => $slug,
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => [[
                'type' => 'hero',
                'data' => [
                    'heading' => $slug === 'o-nas' ? 'O nas' : ucfirst($slug),
                    'variant' => 'default',
                ],
            ]],
        ]);
    }

    private function redirect(
        string $from,
        Page $target,
        int $statusCode = 301,
        bool $isActive = true,
    ): Redirect {
        return Redirect::query()->create([
            'from_path' => $from,
            'target_type' => RedirectTarget::Page,
            'target_page_id' => $target->id,
            'status_code' => $statusCode,
            'is_active' => $isActive,
        ]);
    }
}
