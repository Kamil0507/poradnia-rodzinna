<?php

declare(strict_types=1);

namespace App\Cms\Pages;

use App\Cms\Redirects\Redirect;
use App\Cms\Redirects\RedirectTarget;
use App\Cms\Support\CmsCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

/**
 * Strona serwisu.
 *
 * Model odpowiada za persystencję i stan publikacji. NIE wie nic o blokach
 * poza tym, że treść jest tablicą — interpretacją zajmuje się BlockRenderer.
 *
 * Dwie wersje treści:
 *   content            — szkic, to edytuje panel,
 *   published_content  — wersja publiczna, zmieniana tylko przez publish().
 *
 * @property string $title
 * @property string $slug
 * @property PageStatus $status
 * @property array<array-key, mixed>|null $content
 * @property array<array-key, mixed>|null $published_content
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $canonical_url
 * @property bool $robots_index
 * @property bool $robots_follow
 * @property string|null $og_title
 * @property string|null $og_description
 * @property int|null $og_image_id
 */
final class Page extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'status',
        'content',
        'published_content',
        'published_at',
        'meta_title',
        'meta_description',
        'canonical_url',
        'robots_index',
        'robots_follow',
        'og_title',
        'og_description',
        'og_image_id',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'published_content' => 'array',
            'status' => PageStatus::class,
            'published_at' => 'datetime',
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Każdy zapis strony unieważnia cache treści. Bez tego klient
        // klika „Opublikuj zmiany" i nie widzi efektu, co natychmiast
        // podkopuje zaufanie do panelu.
        self::saved(static fn () => app(CmsCache::class)->flush());
        self::deleted(static fn () => app(CmsCache::class)->flush());

        // Zmiana sluga opublikowanej strony zostawia martwy adres w Google
        // i w linkach, które ktoś już gdzieś wkleił. Przekierowanie robi
        // się samo — nikt o nim nie pamięta w codziennej pracy.
        self::updating(function (Page $page): void {
            if (! $page->isDirty('slug')) {
                return;
            }

            $oldSlug = (string) $page->getOriginal('slug');

            if ($oldSlug === '' || $page->getOriginal('status') !== PageStatus::Published) {
                return;
            }

            Redirect::query()->updateOrCreate(
                ['from_path' => Redirect::normalize($oldSlug)],
                [
                    'target_type' => RedirectTarget::Page,
                    'target_page_id' => $page->getKey(),
                    'target_url' => null,
                    'status_code' => 301,
                    'is_active' => true,
                ],
            );

            // Gdyby strona wracała na poprzedni adres, reguła dla nowego
            // sluga wskazywałaby sama na siebie. Usuwamy ją, zamiast
            // zostawiać pętlę do wykrycia dopiero przy pierwszym wejściu.
            Redirect::query()
                ->where('from_path', Redirect::normalize($page->slug))
                ->delete();
        });

        self::saving(function (Page $page): void {
            // Strona publiczna bez opublikowanej treści renderowałaby pustkę.
            // Pierwsze przestawienie na „Opublikowana" publikuje bieżący szkic.
            if ($page->status === PageStatus::Published && $page->published_content === null) {
                $page->published_content = $page->content;
            }
        });
    }

    /** Strony widoczne publicznie. */
    public function scopePublished(Builder $query): void
    {
        $query
            ->where('status', PageStatus::Published)
            ->where(function (Builder $query): void {
                $query
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    /** Przeniesienie szkicu na stronę publiczną. */
    public function publish(): void
    {
        $this->forceFill([
            'published_content' => $this->content,
            'status' => PageStatus::Published,
            'published_at' => $this->published_at ?? now(),
        ])->save();
    }

    /** Czy szkic różni się od tego, co widzi odwiedzający. */
    public function hasUnpublishedChanges(): bool
    {
        if ($this->status !== PageStatus::Published) {
            return filled($this->content);
        }

        return json_encode($this->content) !== json_encode($this->published_content);
    }

    public function isHome(): bool
    {
        return $this->slug === (string) config('cms.home_slug');
    }

    public function url(): string
    {
        return $this->isHome() ? url('/') : url('/'.$this->slug);
    }

    /**
     * Podpisany, wygasający link do podglądu szkicu.
     *
     * Dzięki podpisowi klient może pokazać wersję roboczą komuś, kto nie ma
     * konta w panelu, a link i tak przestanie działać.
     */
    public function previewUrl(): string
    {
        return URL::temporarySignedRoute(
            'cms.preview',
            now()->addHours((int) config('cms.preview_ttl_hours', 24)),
            ['page' => $this->getKey()],
        );
    }
}
