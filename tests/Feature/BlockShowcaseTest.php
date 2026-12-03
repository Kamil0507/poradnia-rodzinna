<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Blocks\BlockRegistry;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\BlockShowcaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Strona „Przegląd klocków" — ściągawka redakcji.
 */
final class BlockShowcaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_przeglad_zawiera_po_jednym_egzemplarzu_kazdego_klocka(): void
    {
        $this->seed(BlockShowcaseSeeder::class);

        $types = collect($this->showcase()->content)->pluck('type');

        // Ta strona ma jeden cel: pokazać wszystko, co jest w bibliotece.
        // Jeśli ten test padnie po dodaniu nowego klocka, brakuje dla niego
        // przykładowej treści w BlockShowcaseSeeder::samples().
        foreach (app(BlockRegistry::class)->all() as $block) {
            $this->assertContains(
                $block->type(),
                $types->all(),
                "Klocek „{$block->label()}” nie ma przykładu na stronie przeglądu.",
            );
        }

        $this->assertSame($types->unique()->count(), $types->count());
    }

    public function test_przeglad_zostaje_szkicem_i_nie_trafia_do_wyszukiwarki(): void
    {
        $this->seed(BlockShowcaseSeeder::class);

        $page = $this->showcase();

        // To strona robocza dla redakcji, nie treść dla odwiedzających.
        $this->assertSame(PageStatus::Draft, $page->status);
        $this->assertFalse($page->robots_index);
        $this->assertNull($page->published_content);

        $this->get('/'.BlockShowcaseSeeder::SLUG)->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee(BlockShowcaseSeeder::SLUG);
    }

    public function test_podglad_szkicu_renderuje_wszystkie_klocki(): void
    {
        $this->seed(BlockShowcaseSeeder::class);

        $html = $this->get($this->showcase()->previewUrl())->assertOk()->getContent();

        // Renderowanie w ogóle przechodzi — żaden blok nie wywraca widoku
        // na przykładowych danych.
        $this->assertStringContainsString('Nagłówek banera', $html);
        $this->assertStringContainsString('Pytania i odpowiedzi', $html);
        $this->assertStringContainsString('Karta partnera', $html);
    }

    public function test_ponowne_uruchomienie_seedera_nie_mnozy_stron(): void
    {
        $this->seed(BlockShowcaseSeeder::class);
        $this->seed(BlockShowcaseSeeder::class);

        $this->assertSame(
            1,
            Page::query()->where('slug', BlockShowcaseSeeder::SLUG)->count(),
        );
    }

    private function showcase(): Page
    {
        $page = Page::query()->where('slug', BlockShowcaseSeeder::SLUG)->first();

        $this->assertNotNull($page);

        return $page;
    }
}
