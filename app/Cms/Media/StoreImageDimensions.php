<?php

declare(strict_types=1);

namespace App\Cms\Media;

use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

/**
 * Zapisuje wymiary obrazu przy wgraniu pliku.
 *
 * Potrzebne, żeby znacznik <img> mógł mieć width i height. Bez nich
 * przeglądarka nie zna proporcji przed pobraniem pliku i strona skacze
 * podczas ładowania (CLS) — a to realnie psuje Core Web Vitals klienta.
 *
 * Liczymy raz, przy uploadzie, nie przy każdym renderze.
 */
final class StoreImageDimensions
{
    public function handle(MediaHasBeenAddedEvent $event): void
    {
        $media = $event->media;

        if (! str_starts_with((string) $media->mime_type, 'image/')) {
            return;
        }

        $disk = Storage::disk($media->disk);
        $path = $media->getPathRelativeToRoot();

        if (! $disk->exists($path)) {
            return;
        }

        $size = @getimagesizefromstring((string) $disk->get($path));

        if ($size === false) {
            return;
        }

        $media->setCustomProperty('width', $size[0]);
        $media->setCustomProperty('height', $size[1]);
        $media->save();
    }
}
