<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Blocks\BlockRenderer;
use App\Cms\Blocks\RenderedBlock;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Kaskada widoków: projekt wygrywa z core.
 *
 * To jest obietnica architektury — zmiana wyglądu bloku w konkretnej
 * realizacji ma kosztować JEDEN plik Blade, bez dotykania PHP, configu
 * ani biblioteki core.
 *
 * Testujemy na bloku text-image, a NIE na hero: ta realizacja nadpisuje
 * hero na stałe własnym widokiem, więc test kaskady oparty na nim
 * sprawdzałby wyłącznie to, że override istnieje.
 */
final class BlockViewCascadeTest extends TestCase
{
    use RefreshDatabase;

    public function test_bez_widoku_projektu_uzywany_jest_widok_core(): void
    {
        $blocks = $this->render();

        $this->assertSame('cms::blocks.text-image', $blocks->first()->view);
    }

    public function test_widok_projektu_nadpisuje_widok_core(): void
    {
        // Jedyna zmiana: pojawia się plik resources/views/blocks/text-image.blade.php
        // (tutaj podstawiony z katalogu fixtures).
        View::addLocation(base_path('tests/Fixtures/views'));

        $blocks = $this->render();

        $this->assertSame('blocks.text-image', $blocks->first()->view);
    }

    public function test_strona_renderuje_sie_widokiem_projektu(): void
    {
        View::addLocation(base_path('tests/Fixtures/views'));

        Page::query()->create([
            'title' => 'O nas',
            'slug' => 'o-nas',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => [[
                'type' => 'text-image',
                'data' => ['heading' => 'O nas', 'image_position' => 'right'],
            ]],
        ]);

        $this->get('/o-nas')
            ->assertOk()
            ->assertSee('text-image-projektu', escape: false);
    }

    /** @return Collection<int, RenderedBlock> */
    private function render()
    {
        return app(BlockRenderer::class)->prepare([[
            'type' => 'text-image',
            'data' => ['heading' => 'O nas', 'image_position' => 'right'],
        ]]);
    }
}
