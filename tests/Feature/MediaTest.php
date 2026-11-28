<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Blocks\BlockData;
use App\Cms\Media\MediaResolver;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Support\LinkResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Biblioteka mediów: media_id w JSON zamiast ścieżki do pliku.
 */
final class MediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_blok_odwoluje_sie_do_biblioteki_przez_id(): void
    {
        $item = $this->mediaItem(alt: 'Zespół przy pracy');

        $image = $this->data(['image' => ['media_id' => $item->id]])->image();

        $this->assertNotNull($image);
        $this->assertSame('Zespół przy pracy', $image->alt);
        $this->assertFalse($image->decorative);
    }

    public function test_wymiary_sa_zapisywane_przy_wgraniu_pliku(): void
    {
        $item = $this->mediaItem();

        $image = $this->data(['image' => ['media_id' => $item->id]])->image();

        // Bez width/height przeglądarka nie zna proporcji i strona skacze.
        $this->assertSame(40, $image->width);
        $this->assertSame(20, $image->height);
    }

    public function test_konwersje_webp_trafiaja_do_srcset(): void
    {
        $item = $this->mediaItem();

        $image = $this->data(['image' => ['media_id' => $item->id]])->image();
        $srcset = $image->webpSrcset();

        $this->assertNotNull($srcset);
        $this->assertStringContainsString('.webp', $srcset);
        $this->assertStringContainsString('400w', $srcset);
        $this->assertStringContainsString('800w', $srcset);
    }

    public function test_blok_moze_nadpisac_alt_dla_konkretnego_uzycia(): void
    {
        $item = $this->mediaItem(alt: 'Opis z biblioteki');

        $image = $this->data(['image' => [
            'media_id' => $item->id,
            'alt_override' => 'Opis dla tej strony',
        ]])->image();

        $this->assertSame('Opis dla tej strony', $image->alt);
    }

    public function test_obraz_dekoracyjny_ma_pusty_alt_mimo_opisu_w_bibliotece(): void
    {
        $item = $this->mediaItem(alt: 'Opis z biblioteki');

        $image = $this->data(['image' => [
            'media_id' => $item->id,
            'alt_override' => 'Nieistotny opis',
            'decorative' => true,
        ]])->image();

        $this->assertSame('', $image->alt);
        $this->assertTrue($image->decorative);
    }

    public function test_usuniety_zasob_nie_wysadza_strony(): void
    {
        $image = $this->data(['image' => ['media_id' => 999999]])->image();

        $this->assertNull($image);
    }

    public function test_ten_sam_zasob_pobierany_jest_z_bazy_raz_na_request(): void
    {
        $item = $this->mediaItem();
        $resolver = app(MediaResolver::class);

        $first = $resolver->find($item->id);
        $second = $resolver->find($item->id);

        $this->assertSame($first, $second);
    }

    /**
     * Dane sprzed wprowadzenia biblioteki mediów muszą się nadal renderować —
     * inaczej migracja oznaczałaby chwilowo popsutą stronę klienta.
     */
    public function test_stary_ksztalt_ze_sciezka_pliku_nadal_dziala(): void
    {
        $image = $this->data(['image' => [
            'file' => 'pages/stare-zdjecie.png',
            'alt' => 'Stary opis',
        ]])->image();

        $this->assertNotNull($image);
        $this->assertSame('Stary opis', $image->alt);
        $this->assertStringContainsString('pages/stare-zdjecie.png', $image->url);
        $this->assertNull($image->webpSrcset());
    }

    public function test_strona_renderuje_obraz_z_biblioteki_w_znaczniku_picture(): void
    {
        $item = $this->mediaItem(alt: 'Biuro Creospace');

        Page::query()->create([
            'title' => 'O nas',
            'slug' => 'o-nas',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => [[
                'type' => 'hero',
                'data' => [
                    'heading' => 'O nas',
                    'variant' => 'default',
                    'image' => ['media_id' => $item->id],
                ],
            ]],
        ]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringContainsString('<picture>', $html);
        $this->assertStringContainsString('type="image/webp"', $html);
        $this->assertStringContainsString('alt="Biuro Creospace"', $html);
        $this->assertStringContainsString('width="40"', $html);
        $this->assertStringContainsString('height="20"', $html);
    }

    /** @param array<string, mixed> $raw */
    private function data(array $raw): BlockData
    {
        return new BlockData(
            $raw,
            app(LinkResolver::class),
            app(MediaResolver::class),
        );
    }
}
