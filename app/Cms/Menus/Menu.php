<?php

declare(strict_types=1);

namespace App\Cms\Menus;

use App\Cms\Support\CmsCache;
use Illuminate\Database\Eloquent\Model;

/**
 * Menu serwisu identyfikowane przez handle (np. 'main', 'footer').
 *
 * Pozycje siedzą w JSON — uzasadnienie w migracji create_menus_table.
 *
 * @property string $name
 * @property string $handle
 * @property array<array-key, mixed>|null $items
 */
final class Menu extends Model
{
    protected $fillable = [
        'name',
        'handle',
        'items',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
        ];
    }

    protected static function booted(): void
    {
        self::saved(static fn () => app(CmsCache::class)->flush());
        self::deleted(static fn () => app(CmsCache::class)->flush());
    }
}
