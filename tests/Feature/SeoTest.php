<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_pusta_sekcja_seo_daje_poprawne_metadane(): void
    {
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
        $this->publish(['robots_index' => false, 'robots_follow' => false]);

        $this->get('/o-nas')
            ->assertOk()
            ->assertSee('content="noindex, nofollow"', escape: false);
    }

    public function test_podglad_wymusza_noindex_mimo_ustawien_strony(): void
    {
        $page = $this->publish(['robots_index' => true, 'robots_follow' => true]);

        $this->get($page->previewUrl())
            ->assertOk()
            ->assertSee('content="noindex, nofollow"', escape: false)
            ->assertDontSee('content="index, follow"', escape: false);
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

    public function test_bez_obrazu_karta_twittera_jest_mala(): void
    {
        $this->publish([]);

        $this->get('/o-nas')
            ->assertOk()
            ->assertSee('name="twitter:card" content="summary"', escape: false);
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
