<?php

declare(strict_types=1);

namespace App\Lab;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Jedno badanie w katalogu laboratorium.
 *
 * @property string $name
 * @property LabCategory $category
 * @property string|null $material
 * @property string|null $turnaround
 * @property string|null $price
 * @property bool $popular
 * @property int $position
 */
final class LabTest extends Model
{
    protected $fillable = [
        'name',
        'category',
        'material',
        'turnaround',
        'price',
        'popular',
        'position',
    ];

    protected $casts = [
        'category' => LabCategory::class,
        'popular' => 'boolean',
        'position' => 'integer',
    ];

    /** @param Builder<self> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('name');
    }

    /**
     * Cena w formie, w jakiej trafia na stronę.
     *
     * Brak ceny nie jest zerem: laboratorium dopiero ustala cennik,
     * a „0 zł" byłoby obietnicą darmowego badania.
     */
    public function priceLabel(): string
    {
        if ($this->price === null) {
            return 'cena wkrótce';
        }

        return number_format((float) $this->price, 2, ',', ' ').' zł';
    }
}
