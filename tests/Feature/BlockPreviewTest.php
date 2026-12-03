<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Blocks\BlockRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Szkice układu bloków w panelu.
 *
 * Pokazują się po najechaniu na pozycję w liście „Dodaj klocek", więc
 * redakcja widzi, co wstawia, zanim to wstawi.
 */
final class BlockPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_kazdy_blok_ma_szkic_ukladu(): void
    {
        $html = view('cms::filament.block-previews')->render();

        // Blok bez szkicu po prostu go nie pokaże — i redakcja zobaczy
        // w tym miejscu nic. Dlatego pilnujemy pełnego pokrycia.
        foreach (app(BlockRegistry::class)->all() as $block) {
            $this->assertStringContainsString(
                'data-cms-preview="'.$block->type().'"',
                $html,
                "Blok „{$block->label()}” nie ma widoku ze szkicem układu.",
            );
        }
    }

    public function test_szkic_projektu_wygrywa_z_wersja_z_biblioteki(): void
    {
        // Hero ma szkic w bibliotece, kafelki poradni tylko w projekcie —
        // oba muszą trafić do panelu tą samą kaskadą co widoki frontu.
        $this->assertTrue(view()->exists('cms::blocks.previews.hero'));
        $this->assertTrue(view()->exists('blocks.previews.clinics-grid'));
        $this->assertFalse(view()->exists('cms::blocks.previews.clinics-grid'));

        $html = view('cms::filament.block-previews')->render();

        $this->assertStringContainsString('aria-label="Baner powitalny"', $html);
        $this->assertStringContainsString('aria-label="Kafelki poradni"', $html);
    }

    public function test_szkice_sa_tylko_w_szablonach_i_nie_renderuja_sie_same(): void
    {
        $html = view('cms::filament.block-previews')->render();

        // Wszystko siedzi w <template>, więc nic nie pojawia się na ekranie,
        // dopóki skrypt nie sklonuje szkicu pod kursor.
        $this->assertSame(
            substr_count($html, '<template data-cms-preview='),
            substr_count($html, '</template>'),
        );
        $this->assertStringNotContainsString('<svg', explode('<template', $html, 2)[0]);
    }
}
