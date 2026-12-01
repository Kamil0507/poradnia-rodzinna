<?php

declare(strict_types=1);

namespace App\Cms\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache treści serwisu.
 *
 * Unieważnianie opiera się na stemplu wersji, a nie na tagach: tagi nie
 * działają na sterownikach file i database, a akurat ich używa większość
 * małych wdrożeń. Każdy zapis w panelu podbija numer wersji, przez co
 * wszystkie klucze przestają pasować naraz.
 *
 * Gruby młotek? Owszem — ale strona firmowa jest zapisywana kilka razy
 * w tygodniu, a odczytywana tysiące razy. Precyzyjne unieważnianie
 * kosztowałoby tu więcej kodu niż oszczędza zapytań.
 *
 * Wpisy ze starą wersją zostają w magazynie jako sieroty, dlatego klucze
 * mają TTL — wygasają same, bez sprzątania.
 */
final class CmsCache
{
    private const VERSION_KEY = 'cms:version';

    /** Numer wersji czytamy z magazynu raz na żądanie. */
    private ?int $version = null;

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    public function remember(string $key, Closure $callback): mixed
    {
        if (! config('cms.cache.enabled')) {
            return $callback();
        }

        return Cache::remember(
            $this->qualify($key),
            (int) config('cms.cache.ttl'),
            $callback,
        );
    }

    /** Usuwa pojedynczy wpis, nie ruszając reszty. */
    public function forget(string $key): void
    {
        Cache::forget($this->qualify($key));
    }

    /** Unieważnia całą zawartość cache'u CMS-a. */
    public function flush(): void
    {
        $this->version = $this->version() + 1;

        Cache::forever(self::VERSION_KEY, $this->version);
    }

    public function version(): int
    {
        return $this->version ??= (int) Cache::get(self::VERSION_KEY, 1);
    }

    private function qualify(string $key): string
    {
        return 'cms:v'.$this->version().':'.$key;
    }
}
