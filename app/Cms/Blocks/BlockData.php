<?php

declare(strict_types=1);

namespace App\Cms\Blocks;

use App\Cms\Media\MediaResolver;
use App\Cms\Support\ImageData;
use App\Cms\Support\LinkData;
use App\Cms\Support\LinkResolver;
use BackedEnum;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Bezpieczny dostep do surowego JSON bloku.
 *
 * Zamiast $block['data']['heading'] ?? '' w kazdym widoku mamy jedno miejsce,
 * ktore zawsze zwraca sensowny typ - takze gdy stary JSON nie ma jakiegos pola.
 */
final readonly class BlockData
{
    /** @param array<string, mixed> $data */
    public function __construct(
        private array $data,
        private LinkResolver $links,
        private MediaResolver $media,
    ) {}

    /** @return array<string, mixed> */
    public function raw(): array
    {
        return $this->data;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->data, $key, $default);
    }

    public function has(string $key): bool
    {
        return filled(data_get($this->data, $key));
    }

    public function string(string $key, string $default = ''): string
    {
        $value = data_get($this->data, $key);

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = data_get($this->data, $key);

        return $value === null ? $default : (bool) $value;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = data_get($this->data, $key);

        return is_numeric($value) ? (int) $value : $default;
    }

    /**
     * Wartosc wariantu jako enum. Nieznana wartosc -> default.
     *
     * To jest nasza whitelista: do HTML nigdy nie trafia surowy string z bazy.
     *
     * @template TEnum of BackedEnum
     *
     * @param  class-string<TEnum>  $enum
     * @param  TEnum|null  $default
     * @return TEnum|null
     */
    public function enum(string $key, string $enum, ?BackedEnum $default = null): ?BackedEnum
    {
        $value = data_get($this->data, $key);

        if (! is_string($value) && ! is_int($value)) {
            return $default;
        }

        return $enum::tryFrom($value) ?? $default;
    }

    public function image(string $key = 'image'): ?ImageData
    {
        $value = data_get($this->data, $key);

        return is_array($value) ? $this->media->resolve($value) : null;
    }

    public function link(string $key): ?LinkData
    {
        $value = data_get($this->data, $key);

        return is_array($value) ? $this->links->resolve($value) : null;
    }

    /**
     * Tresc z RichEditora jako BEZPIECZNY HTML.
     *
     * RichEditor zapisuje strukture (TipTap JSON), a renderer Filamenta
     * przepuszcza ja przez Str::sanitizeHtml(). Administrator nie wstrzyknie
     * ani script, ani iframe, ani inline style.
     *
     * Zwracamy HtmlString, wiec w Blade piszemy {{ $text }} - bez znacznikow
     * surowego echa, bo e() respektuje interfejs Htmlable.
     */
    public function richText(string $key): ?HtmlString
    {
        $value = data_get($this->data, $key);

        if (! is_array($value) && ! is_string($value)) {
            return null;
        }

        if ($value === [] || $value === '') {
            return null;
        }

        $html = trim(RichContentRenderer::make($value)->toHtml());

        return $html === '' ? null : new HtmlString($html);
    }

    /**
     * Treść z RichEditora jako czysty tekst.
     *
     * Potrzebne tam, gdzie HTML nie ma sensu — na przykład w danych
     * strukturalnych, gdzie odpowiedź FAQ musi być zwykłym tekstem.
     */
    public function richTextPlain(string $key): ?string
    {
        $value = data_get($this->data, $key);

        if ((! is_array($value) && ! is_string($value)) || $value === [] || $value === '') {
            return null;
        }

        $text = trim(RichContentRenderer::make($value)->toText());

        return $text === '' ? null : $text;
    }

    /**
     * Powtarzalne wiersze (Repeater) jako kolekcja BlockData.
     *
     * @return Collection<int, self>
     */
    public function items(string $key): Collection
    {
        return collect(data_get($this->data, $key, []))
            ->filter(fn (mixed $row): bool => is_array($row))
            ->map(fn (array $row): self => new self($row, $this->links, $this->media))
            ->values();
    }
}
