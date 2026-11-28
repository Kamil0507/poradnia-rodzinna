<?php

declare(strict_types=1);

namespace App\Cms\Media;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media as SpatieMedia;

/**
 * Zasób biblioteki mediów.
 *
 * Konwersje definiujemy TUTAJ, raz dla całego systemu — nie w blokach.
 * Blok nie wie nic o rozmiarach ani formatach; dostaje gotowe ImageData.
 *
 * @property string $title
 * @property string|null $alt
 * @property string|null $caption
 */
final class MediaItem extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const COLLECTION = 'file';

    protected $fillable = [
        'title',
        'alt',
        'caption',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION)
            ->singleFile()
            ->acceptsMimeTypes((array) config('cms.media.accepted'))
            ->useDisk((string) config('cms.media.disk'));
    }

    public function registerMediaConversions(?SpatieMedia $media = null): void
    {
        // WebP w trzech szerokościach wystarcza na strony firmowe.
        // Oryginał zostaje nietknięty jako fallback w <picture>.
        foreach (config('cms.media.conversions', []) as $name => $width) {
            // UWAGA: nie wołaj tu keepOriginalImageFormat(false). Ta metoda
            // NIE przyjmuje argumentu — PHP go zignoruje, a metoda i tak
            // włączy zachowanie oryginalnego formatu i konwersje wyjdą
            // w PNG/JPG zamiast WebP, bez żadnego błędu.
            $this->addMediaConversion($name)
                ->width((int) $width)
                ->format('webp')
                // POC bez kolejki. Produkcyjnie: usunąć nonQueued()
                // i uruchomić workera, bo konwersje blokują zapis.
                // Wtedy też warto dołożyć AVIF — tutaj go nie ma, bo
                // kodowanie AVIF w GD potrafi trwać sekundy na plik.
                ->nonQueued();
        }
    }

    public function file(): ?SpatieMedia
    {
        return $this->getFirstMedia(self::COLLECTION);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->file()?->mime_type, 'image/');
    }

    /** Miniatura do tabel i pickera w panelu. */
    public function thumbnailUrl(): ?string
    {
        $file = $this->file();

        if (! $file || ! $this->isImage()) {
            return null;
        }

        return $file->hasGeneratedConversion('thumb')
            ? $file->getUrl('thumb')
            : $file->getUrl();
    }
}
