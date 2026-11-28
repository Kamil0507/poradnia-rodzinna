<?php

declare(strict_types=1);

namespace App\Cms\Forms;

use App\Cms\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Zgłoszenie z formularza kontaktowego.
 *
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string $message
 * @property string|null $ip
 * @property Carbon|null $read_at
 */
final class Submission extends Model
{
    protected $fillable = [
        'page_id',
        'name',
        'email',
        'phone',
        'message',
        'ip',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }
}
