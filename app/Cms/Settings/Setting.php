<?php

declare(strict_types=1);

namespace App\Cms\Settings;

use App\Cms\Support\CmsCache;
use Illuminate\Database\Eloquent\Model;

/**
 * Surowy wiersz ustawień. Kod aplikacji korzysta z SettingsRepository
 * i typowanego SiteSettings, a nie z tego modelu bezpośrednio.
 *
 * @property array<string, mixed>|null $values
 */
final class Setting extends Model
{
    protected $fillable = ['values'];

    protected function casts(): array
    {
        return [
            'values' => 'array',
        ];
    }

    protected static function booted(): void
    {
        self::saved(static fn () => app(CmsCache::class)->flush());
        self::deleted(static fn () => app(CmsCache::class)->flush());
    }
}
