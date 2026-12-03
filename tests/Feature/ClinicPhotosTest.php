<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Media\MediaItem;
use Database\Seeders\ClinicPhotosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Zdjęcia realizacji w bibliotece mediów.
 */
final class ClinicPhotosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake((string) config('cms.media.disk'));
    }

    public function test_zdjecia_trafiaja_do_biblioteki_z_opisem(): void
    {
        $this->seed(ClinicPhotosSeeder::class);

        $titles = [
            ClinicPhotosSeeder::BUILDING,
            ClinicPhotosSeeder::SPEECH_THERAPY,
            ClinicPhotosSeeder::VILAB_LOGO,
        ];

        foreach ($titles as $title) {
            $item = MediaItem::query()->where('title', $title)->first();

            $this->assertNotNull($item, "Brak zasobu „{$title}” w bibliotece.");
            $this->assertNotNull($item->file(), "Zasób „{$title}” nie ma pliku.");

            // ALT jest wymagany przy dodawaniu pliku do biblioteki, więc
            // zasób bez opisu nie powinien powstać nawet z seedera.
            $this->assertNotEmpty($item->alt);
        }
    }

    public function test_ponowne_uruchomienie_nie_dubluje_ani_nie_wgrywa_pliku_drugi_raz(): void
    {
        $this->seed(ClinicPhotosSeeder::class);

        $item = MediaItem::query()->where('title', ClinicPhotosSeeder::BUILDING)->firstOrFail();
        $fileId = $item->file()?->getKey();

        $this->seed(ClinicPhotosSeeder::class);

        // Kolekcja jest singleFile: ponowne wgranie podmieniłoby plik
        // i za każdym razem przeliczało konwersje WebP.
        $this->assertSame(3, MediaItem::query()->count());
        $this->assertSame($fileId, $item->refresh()->file()?->getKey());
    }
}
