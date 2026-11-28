<?php

declare(strict_types=1);

namespace App\Cms\Support;

use App\Cms\Media\MediaItem;
use Spatie\MediaLibrary\MediaCollections\Models\Media as SpatieMedia;

/**
 * Obraz gotowy do wyrenderowania.
 *
 * Blok nigdy nie dotyka Spatie Media Library ani ścieżek na dysku —
 * dostaje ten obiekt i tyle. Gdy zmienimy sposób przechowywania plików,
 * widoki bloków zostają bez zmian.
 */
final readonly class ImageData
{
    /** @param array<int, string> $webpSources szerokość => URL konwersji */
    public function __construct(
        public string $url,
        public string $alt,
        public bool $decorative,
        public ?int $width = null,
        public ?int $height = null,
        public array $webpSources = [],
        public ?string $caption = null,
        // Oryginalny plik. Tam, gdzie nie ma <picture> ani srcset — na
        // przykład w og:image — musi iść pełny obraz, bo podawane obok
        // width/height opisują właśnie oryginał.
        public ?string $fullUrl = null,
    ) {}

    public static function fromMediaItem(
        MediaItem $item,
        ?string $altOverride = null,
        bool $decorative = false,
    ): ?self {
        $file = $item->file();

        if (! $file instanceof SpatieMedia) {
            return null;
        }

        $conversions = (array) config('cms.media.conversions', []);
        $default = (string) config('cms.media.default_conversion');

        $webpSources = [];

        foreach ($conversions as $name => $width) {
            if ($file->hasGeneratedConversion($name)) {
                $webpSources[(int) $width] = $file->getUrl($name);
            }
        }

        return new self(
            url: $file->hasGeneratedConversion($default)
                ? $file->getUrl($default)
                : $file->getUrl(),
            // Obraz dekoracyjny MUSI mieć alt="" — czytnik ekranu go pomija.
            // Poza tym: ALT z biblioteki, chyba że blok go nadpisuje.
            alt: $decorative ? '' : trim($altOverride ?: (string) $item->alt),
            decorative: $decorative,
            width: self::dimension($file, 'width'),
            height: self::dimension($file, 'height'),
            webpSources: $webpSources,
            caption: $item->caption,
            fullUrl: $file->getUrl(),
        );
    }

    /** Adres pełnego obrazu; dla starych danych to jedyny dostępny plik. */
    public function fullUrl(): string
    {
        return $this->fullUrl ?? $this->url;
    }

    /** Gotowy atrybut srcset dla <source type="image/webp">. */
    public function webpSrcset(): ?string
    {
        if ($this->webpSources === []) {
            return null;
        }

        $parts = [];

        foreach ($this->webpSources as $width => $url) {
            $parts[] = "{$url} {$width}w";
        }

        return implode(', ', $parts);
    }

    private static function dimension(SpatieMedia $file, string $key): ?int
    {
        $value = $file->getCustomProperty($key);

        return is_numeric($value) ? (int) $value : null;
    }
}
