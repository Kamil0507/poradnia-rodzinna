<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Redirects\Redirect;
use App\Cms\Redirects\RedirectTarget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_pusta_sekcja_seo_daje_poprawne_metadane(): void
    {
        $this->allowIndexing();
        $this->publish(['title' => 'O nas']);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        // Tytuł z nazwy strony plus dopisek z configu.
        $this->assertStringContainsString('<title>O nas — Creospace</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/o-nas').'">', $html);
        $this->assertStringContainsString('content="index, follow"', $html);
        $this->assertStringContainsString('<meta property="og:title" content="O nas">', $html);
    }

    public function test_wlasny_tytul_i_opis_nadpisuja_domyslne(): void
    {
        $this->publish([
            'title' => 'O nas',
            'meta_title' => 'Poznaj nasz zespół',
            'meta_description' => 'Krótki opis dla wyszukiwarki.',
        ]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Poznaj nasz zespół — Creospace</title>', $html);
        $this->assertStringContainsString('name="description" content="Krótki opis dla wyszukiwarki."', $html);
        // og:title dziedziczy po meta_title, gdy nie podano własnego.
        $this->assertStringContainsString('property="og:title" content="Poznaj nasz zespół"', $html);
    }

    public function test_wlasny_canonical_jest_respektowany(): void
    {
        $this->publish(['canonical_url' => 'https://example.com/oryginal']);

        $this->get('/o-nas')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://example.com/oryginal">', escape: false);
    }

    public function test_wylaczone_indeksowanie_trafia_do_meta_robots(): void
    {
        $this->allowIndexing();
        $this->publish(['robots_index' => false, 'robots_follow' => false]);

        $this->get('/o-nas')
            ->assertOk()
            ->assertSee('content="noindex, nofollow"', escape: false);
    }

    public function test_podglad_wymusza_noindex_mimo_ustawien_strony(): void
    {
        $this->allowIndexing();
        $page = $this->publish(['robots_index' => true, 'robots_follow' => true]);

        $this->get($page->previewUrl())
            ->assertOk()
            ->assertSee('content="noindex, nofollow"', escape: false)
            ->assertDontSee('content="index, follow"', escape: false);
    }

    public function test_bez_wlaczonego_indeksowania_produkcja_dostaje_noindex_i_naglowek_mimo_ustawien_strony(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config(['cms.search_indexing' => false]);
        $this->publish(['robots_index' => true, 'robots_follow' => true]);

        $response = $this->get('/o-nas');

        $response->assertOk();
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', escape: false);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_wlaczone_indeksowanie_poza_produkcja_nadal_daje_noindex(): void
    {
        config(['cms.search_indexing' => true]);
        $this->publish(['robots_index' => true, 'robots_follow' => true]);

        $response = $this->get('/o-nas');

        $response->assertOk();
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', escape: false);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_wlaczone_indeksowanie_na_produkcji_nie_wysyla_naglowka_x_robots_tag(): void
    {
        $this->allowIndexing();
        $this->publish();

        $response = $this->get('/o-nas');

        $response->assertOk();
        $response->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_wlaczone_indeksowanie_pod_innym_hostem_niz_app_url_daje_noindex(): void
    {
        $this->allowIndexing();
        $this->publish(['robots_index' => true, 'robots_follow' => true]);

        $response = $this->get('http://www.adres-testowy.example/o-nas');

        $response->assertOk();
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', escape: false);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_nieznany_adres_daje_404_z_naglowkiem_x_robots_tag(): void
    {
        $response = $this->get('/nie/ma/takiej/strony');

        $response->assertNotFound();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_przekierowanie_z_tabeli_ma_naglowek_x_robots_tag(): void
    {
        $this->publish();
        Redirect::query()->create([
            'from_path' => 'stary-adres',
            'target_type' => RedirectTarget::Url,
            'target_url' => '/o-nas',
            'status_code' => 301,
        ]);

        $response = $this->get('/stary-adres');

        $response->assertMovedPermanently();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_logowanie_do_panelu_ma_naglowek_x_robots_tag(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Stan docelowej domeny: produkcja, włączona flaga i APP_URL
     * wskazujący host, pod który idą żądania testu.
     */
    private function allowIndexing(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config(['cms.search_indexing' => true, 'app.url' => url('/')]);
    }

    public function test_obraz_og_wskazuje_pelny_plik_i_zgodne_wymiary(): void
    {
        $media = $this->mediaItem(alt: 'Zespół');

        $this->publish(['og_image_id' => $media->id]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        // Wymiary opisują oryginał, więc og:image musi wskazywać oryginał,
        // a nie zmniejszoną konwersję.
        $this->assertStringContainsString('property="og:image" content="'.$media->file()->getUrl().'"', $html);
        $this->assertStringContainsString('property="og:image:width" content="40"', $html);
        $this->assertStringContainsString('property="og:image:height" content="20"', $html);
        $this->assertStringContainsString('name="twitter:card" content="summary_large_image"', $html);
    }

    /**
     * Bez obrazu strony i bez domyślnego w ustawieniach link dostaje
     * statyczny kafel z logo — podgląd bez obrazka wygląda jak spam.
     */
    public function test_bez_obrazu_strony_i_ustawien_jest_kafel_domyslny(): void
    {
        $this->publish([]);

        $this->get('/o-nas')
            ->assertOk()
            ->assertSee('property="og:image" content="'.asset('images/og-domyslny.png').'"', escape: false)
            ->assertSee('property="og:image:width" content="1200"', escape: false)
            ->assertSee('name="twitter:card" content="summary_large_image"', escape: false);
    }

    /** @param array<string, mixed> $attributes */
    private function publish(array $attributes = []): Page
    {
        return Page::query()->create([
            'title' => 'O nas',
            'slug' => 'o-nas',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => [[
                'type' => 'hero',
                'data' => ['heading' => 'O nas', 'variant' => 'default'],
            ]],
            ...$attributes,
        ]);
    }
}
