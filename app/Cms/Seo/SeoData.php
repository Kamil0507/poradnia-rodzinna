<?php

declare(strict_types=1);

namespace App\Cms\Seo;

use App\Cms\Support\ImageData;

/**
 * Gotowe metadane strony. Widok tylko je wypisuje — zero logiki w Blade.
 */
final readonly class SeoData
{
    public function __construct(
        public string $title,
        public string $siteName,
        public ?string $description,
        public string $canonical,
        public string $robots,
        public string $ogTitle,
        public ?string $ogDescription,
        public ?ImageData $ogImage,
        public string $ogUrl,
        public string $locale = 'pl_PL',
        public string $type = 'website',
    ) {}
}
