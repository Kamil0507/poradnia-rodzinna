<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Media\MediaItem;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Migracja starych bloków: ścieżka pliku → media_id.
 */
final class MigrateMediaCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_przepisuje_sciezki_na_identyfikatory_z_biblioteki(): void
    {
        $this->legacyFile('pages/stare-zdjecie.png');

        $page = $this->legacyPage('o-nas', 'pages/stare-zdjecie.png', 'Stary opis');

        $this->artisan('cms:migrate-media')->assertSuccessful();

        $image = $page->refresh()->content[0]['data']['image'];

        $this->assertArrayNotHasKey('file', $image);
        $this->assertIsNumeric($image['media_id']);

        $item = MediaItem::query()->find($image['media_id']);

        $this->assertNotNull($item);
        // ALT z bloku staje się domyślnym ALT zasobu w bibliotece.
        $this->assertSame('Stary opis', $item->alt);
        $this->assertNotNull($item->file());
    }

    public function test_ten_sam_plik_trafia_do_biblioteki_tylko_raz(): void
    {
        $this->legacyFile('pages/wspolne.png');

        $first = $this->legacyPage('strona-a', 'pages/wspolne.png', 'Opis');
        $second = $this->legacyPage('strona-b', 'pages/wspolne.png', 'Opis');

        $this->artisan('cms:migrate-media')->assertSuccessful();

        $this->assertSame(1, MediaItem::query()->count());
        $this->assertSame(
            $first->refresh()->content[0]['data']['image']['media_id'],
            $second->refresh()->content[0]['data']['image']['media_id'],
        );
    }

    public function test_tryb_probny_niczego_nie_zapisuje(): void
    {
        $this->legacyFile('pages/stare-zdjecie.png');

        $page = $this->legacyPage('o-nas', 'pages/stare-zdjecie.png', 'Stary opis');

        $this->artisan('cms:migrate-media --dry-run')->assertSuccessful();

        $this->assertSame(0, MediaItem::query()->count());
        $this->assertSame('pages/stare-zdjecie.png', $page->refresh()->content[0]['data']['image']['file']);
    }

    public function test_brakujacy_plik_zostawia_blok_nietkniety(): void
    {
        Storage::fake((string) config('cms.media.disk'));

        $page = $this->legacyPage('o-nas', 'pages/nie-ma-mnie.png', 'Opis');

        $this->artisan('cms:migrate-media')->assertSuccessful();

        $this->assertSame(0, MediaItem::query()->count());
        $this->assertSame('pages/nie-ma-mnie.png', $page->refresh()->content[0]['data']['image']['file']);
    }

    private function legacyFile(string $path): void
    {
        Storage::fake((string) config('cms.media.disk'));
        Storage::disk((string) config('cms.media.disk'))->put($path, $this->pngBytes());
    }

    private function legacyPage(string $slug, string $path, string $alt): Page
    {
        return Page::query()->create([
            'title' => ucfirst($slug),
            'slug' => $slug,
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => [[
                'type' => 'hero',
                'data' => [
                    'heading' => 'Nagłówek',
                    'variant' => 'default',
                    'image' => [
                        'file' => $path,
                        'alt' => $alt,
                        'decorative' => false,
                    ],
                ],
            ]],
        ]);
    }
}
