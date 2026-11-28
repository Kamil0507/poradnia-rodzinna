<?php

declare(strict_types=1);

namespace Tests;

use App\Cms\Media\MediaItem;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /**
     * Zasób biblioteki mediów z prawdziwym plikiem.
     *
     * Dysk jest podmieniany na atrapę, więc testy nie zaśmiecają
     * storage/app/public i konwersje powstają w katalogu tymczasowym.
     */
    protected function mediaItem(
        string $title = 'Zdjęcie testowe',
        ?string $alt = 'Opis z biblioteki',
    ): MediaItem {
        Storage::fake((string) config('cms.media.disk'));

        $item = MediaItem::query()->create([
            'title' => $title,
            'alt' => $alt,
        ]);

        $item
            ->addMediaFromString($this->pngBytes())
            ->usingFileName(Str::slug($title).'.png')
            ->toMediaCollection(MediaItem::COLLECTION);

        return $item->refresh();
    }

    /** Najmniejszy sensowny obraz: 40x20, żeby dało się sprawdzić wymiary. */
    protected function pngBytes(int $width = 40, int $height = 20): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 31, 94, 255));

        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
