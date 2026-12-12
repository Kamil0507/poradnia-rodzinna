<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_zawiera_tylko_strony_opublikowane_i_indeksowane(): void
    {
        $this->page('o-nas', PageStatus::Published);
        $this->page('szkic', PageStatus::Draft);
        $this->page('ukryta', PageStatus::Published, robotsIndex: false);
        $this->page('za-tydzien', PageStatus::Published, publishedAt: now()->addWeek());

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = $response->getContent();

        $this->assertStringContainsString(url('/o-nas'), $xml);
        $this->assertStringNotContainsString(url('/szkic'), $xml);
        // Strona z noindex nie ma prawa być zapraszana w mapie witryny.
        $this->assertStringNotContainsString(url('/ukryta'), $xml);
        $this->assertStringNotContainsString(url('/za-tydzien'), $xml);
    }

    public function test_sitemap_jest_poprawnym_xml(): void
    {
        $this->page('o-nas', PageStatus::Published);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $document = simplexml_load_string($xml);

        $this->assertNotFalse($document);
        $this->assertSame('urlset', $document->getName());
        $this->assertCount(1, $document->url);
    }

    public function test_robots_na_srodowisku_nieprodukcyjnym_blokuje_wszystko_mimo_wlaczonego_indeksowania(): void
    {
        config(['cms.search_indexing' => true]);

        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $this->assertStringContainsString("User-agent: *\nDisallow: /\n", $response->getContent());
        $response->assertDontSee('Sitemap:');
    }

    public function test_robots_na_produkcji_bez_wlaczonego_indeksowania_pozwala_pobrac_strony_z_noindex(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config(['cms.search_indexing' => false]);

        $response = $this->get('/robots.txt');

        // Robot musi pobrać stronę, żeby zobaczyć noindex i usunąć ją z wyników.
        $response->assertOk();
        $this->assertStringContainsString("User-agent: *\nDisallow:\n", $response->getContent());
        $response->assertDontSee('Disallow: /');
        $response->assertDontSee('Sitemap:');
    }

    public function test_robots_na_produkcji_z_wlaczonym_indeksowaniem_wskazuje_sitemape_i_chroni_panel(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config(['cms.search_indexing' => true, 'app.url' => url('/')]);

        $content = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringContainsString('Disallow: /admin', $content);
        $this->assertStringContainsString('Disallow: /_preview', $content);
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $content);
    }

    public function test_robots_domyslnie_wpuszcza_roboty_ai_i_wskazuje_llms_txt(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config(['cms.search_indexing' => true, 'app.url' => url('/')]);

        $content = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringNotContainsString('User-agent: GPTBot', $content);
        $this->assertStringContainsString('# Opis serwisu dla asystentów AI: '.url('/llms.txt'), $content);
    }

    public function test_robots_zamyka_serwis_robotom_ai_gdy_wylaczono_zgode(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config(['cms.search_indexing' => true, 'app.url' => url('/')]);
        app(SettingsRepository::class)->save(['ai_bots_allowed' => false]);

        $content = $this->get('/robots.txt')->assertOk()->getContent();

        foreach (['GPTBot', 'ClaudeBot', 'PerplexityBot', 'Google-Extended'] as $agent) {
            $this->assertStringContainsString("User-agent: {$agent}\nDisallow: /\n", $content);
        }

        $this->assertStringContainsString("User-agent: *\nDisallow: /admin", $content);
    }

    /**
     * Przy wyłączonym indeksowaniu robot musi móc pobrać stronę, żeby
     * zobaczyć noindex — przełącznik AI niczego tu nie dopisuje.
     */
    public function test_przelacznik_ai_nie_zmienia_robots_przy_wylaczonym_indeksowaniu(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        app(SettingsRepository::class)->save(['ai_bots_allowed' => false]);

        $content = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringNotContainsString('GPTBot', $content);
        $this->assertStringNotContainsString('llms.txt', $content);
    }

    private function page(
        string $slug,
        PageStatus $status,
        bool $robotsIndex = true,
        ?Carbon $publishedAt = null,
    ): Page {
        return Page::query()->create([
            'title' => ucfirst($slug),
            'slug' => $slug,
            'status' => $status,
            'published_at' => $publishedAt ?? now()->subDay(),
            'robots_index' => $robotsIndex,
            'content' => [],
        ]);
    }
}
