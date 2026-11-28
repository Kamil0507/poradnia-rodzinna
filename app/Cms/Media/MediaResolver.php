<?php

declare(strict_types=1);

namespace App\Cms\Media;

use App\Cms\Support\ImageData;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Zamienia dane obrazu z JSON bloku na gotowe ImageData.
 *
 * Rejestrowany jako scoped(), więc jeden zasób użyty w kilku blokach
 * pobierany jest z bazy raz na request.
 *
 * Obsługuje dwa kształty danych:
 *   { "media_id": 12, ... }                 <- aktualny
 *   { "file": "pages/zdjecie.jpg", ... }    <- sprzed biblioteki mediów
 *
 * Stary kształt zostaje celowo: strona klienta w trakcie migracji ma się
 * renderować, a nie gubić zdjęcia. Przepisanie danych robi komenda
 * php artisan cms:migrate-media.
 */
final class MediaResolver
{
    /** @var array<int, MediaItem|null> */
    private array $items = [];

    /** @param array<string, mixed> $data */
    public function resolve(array $data): ?ImageData
    {
        $decorative = (bool) ($data['decorative'] ?? false);
        $altOverride = is_string($data['alt_override'] ?? null)
            ? trim($data['alt_override'])
            : null;

        $id = $data['media_id'] ?? null;

        if (is_numeric($id)) {
            $item = $this->find((int) $id);

            return $item === null
                ? null
                : ImageData::fromMediaItem($item, $altOverride, $decorative);
        }

        return $this->legacy($data, $decorative);
    }

    public function find(int $id): ?MediaItem
    {
        if (! array_key_exists($id, $this->items)) {
            $this->items[$id] = MediaItem::query()->with('media')->find($id);
        }

        return $this->items[$id];
    }

    /** Dane sprzed wprowadzenia biblioteki mediów. */
    private function legacy(array $data, bool $decorative): ?ImageData
    {
        $path = $data['file'] ?? null;

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        Log::debug('CMS: blok nadal używa ścieżki pliku zamiast media_id.', [
            'path' => $path,
        ]);

        return new ImageData(
            url: Storage::disk((string) config('cms.media.disk'))->url($path),
            alt: $decorative ? '' : trim((string) ($data['alt'] ?? '')),
            decorative: $decorative,
        );
    }
}
