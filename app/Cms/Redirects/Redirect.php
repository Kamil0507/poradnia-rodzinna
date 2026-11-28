<?php

declare(strict_types=1);

namespace App\Cms\Redirects;

use App\Cms\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pojedyncze przekierowanie.
 *
 * @property string $from_path
 * @property RedirectTarget $target_type
 * @property int|null $target_page_id
 * @property string|null $target_url
 * @property int $status_code
 * @property bool $is_active
 * @property int $hits
 */
final class Redirect extends Model
{
    protected $fillable = [
        'from_path',
        'target_type',
        'target_page_id',
        'target_url',
        'status_code',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'target_type' => RedirectTarget::class,
            'status_code' => 'integer',
            'is_active' => 'boolean',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Normalizujemy przy zapisie, nie przy odczycie — dzięki temu
        // unikalność from_path faktycznie coś znaczy, a wyszukiwanie
        // przy każdym 404 to proste porównanie stringów.
        self::saving(function (Redirect $redirect): void {
            $redirect->from_path = self::normalize($redirect->from_path);
        });
    }

    public function targetPage(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'target_page_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Ścieżka w postaci, w jakiej trzymamy ją w bazie. */
    public static function normalize(?string $path): string
    {
        $path = (string) $path;

        // Odcinamy schemat i host, gdyby ktoś wkleił pełny adres.
        if (str_contains($path, '://')) {
            $path = (string) parse_url($path, PHP_URL_PATH);
        }

        // Query string i kotwica nie biorą udziału w dopasowaniu.
        $path = strtok($path, '?') ?: '';
        $path = strtok($path, '#') ?: '';

        return mb_strtolower(trim(trim($path), '/'));
    }

    public function registerHit(): void
    {
        $this->forceFill(['last_hit_at' => now()])->save();
        $this->increment('hits');
    }
}
