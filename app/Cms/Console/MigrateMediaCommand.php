<?php

declare(strict_types=1);

namespace App\Cms\Console;

use App\Cms\Media\MediaItem;
use App\Cms\Pages\Page;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Przepisuje stare bloki ze ścieżką pliku na identyfikatory z biblioteki mediów.
 *
 *   { "file": "pages/zdjecie.jpg", "alt": "Biuro" }
 *   →
 *   { "media_id": 12, "alt_override": null, "decorative": false }
 *
 * Ten sam plik użyty w kilku miejscach trafia do biblioteki RAZ.
 * Oryginały zostają na dysku — komenda niczego nie kasuje.
 *
 * Do czasu uruchomienia migracji strony renderują się normalnie,
 * bo MediaResolver rozumie oba kształty danych.
 */
final class MigrateMediaCommand extends Command
{
    protected $signature = 'cms:migrate-media {--dry-run : Pokaż zmiany bez zapisywania}';

    protected $description = 'Przepisuje ścieżki plików w blokach na media_id z biblioteki mediów';

    /** @var array<string, int> ścieżka => id zasobu */
    private array $imported = [];

    /** @var array<int, string> */
    private array $missing = [];

    private int $converted = 0;

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $changedPages = 0;

        foreach (Page::query()->cursor() as $page) {
            $this->converted = 0;

            // Obie wersje treści, inaczej strona publiczna zostałaby
            // na starych ścieżkach, a tylko szkic byłby przepisany.
            $content = $this->walk($page->content ?? [], $isDryRun);
            $publishedContent = $this->walk($page->published_content ?? [], $isDryRun);

            if ($this->converted === 0) {
                continue;
            }

            $changedPages++;

            $this->line(sprintf(
                '  %s /%s — wystąpień: %d',
                $isDryRun ? '[próba]' : '[zapis] ',
                $page->slug,
                $this->converted,
            ));

            if (! $isDryRun) {
                $page->update([
                    'content' => $content,
                    'published_content' => $page->published_content === null
                        ? null
                        : $publishedContent,
                ]);
            }
        }

        if ($this->missing !== []) {
            $this->newLine();
            $this->warn('Brakujące pliki (bloki zostawione bez zmian):');

            foreach (array_unique($this->missing) as $path) {
                $this->line("  - {$path}");
            }
        }

        $this->newLine();
        $this->info(sprintf(
            '%s Stron: %d, nowych zasobów w bibliotece: %d.',
            $isDryRun ? 'Próba (nic nie zapisano).' : 'Gotowe.',
            $changedPages,
            count($this->imported),
        ));

        return self::SUCCESS;
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @return array<array-key, mixed>
     */
    private function walk(array $node, bool $isDryRun): array
    {
        if ($this->isLegacyImage($node)) {
            $converted = $this->convert($node, $isDryRun);

            if ($converted !== null) {
                $this->converted++;

                return $converted;
            }

            return $node;
        }

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = $this->walk($value, $isDryRun);
            }
        }

        return $node;
    }

    /** @param array<array-key, mixed> $node */
    private function isLegacyImage(array $node): bool
    {
        return is_string($node['file'] ?? null)
            && trim($node['file']) !== ''
            && ! isset($node['media_id']);
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @return array<string, mixed>|null
     */
    private function convert(array $node, bool $isDryRun): ?array
    {
        $path = trim((string) $node['file']);
        $disk = (string) config('cms.media.disk');

        if (! Storage::disk($disk)->exists($path)) {
            $this->missing[] = $path;

            return null;
        }

        $mediaId = $this->imported[$path] ?? null;

        if ($mediaId === null) {
            if ($isDryRun) {
                // W trybie próbnym nadajemy identyfikator zastępczy,
                // żeby policzyć zasoby bez dotykania bazy.
                $this->imported[$path] = 0;
            } else {
                $item = MediaItem::query()->create([
                    'title' => Str::of(pathinfo($path, PATHINFO_FILENAME))
                        ->replace(['-', '_'], ' ')
                        ->trim()
                        ->ucfirst()
                        ->value(),
                    'alt' => is_string($node['alt'] ?? null) ? trim($node['alt']) : null,
                ]);

                $item
                    ->addMediaFromDisk($path, $disk)
                    ->preservingOriginal()
                    ->toMediaCollection(MediaItem::COLLECTION);

                $this->imported[$path] = $item->id;
            }

            $mediaId = $this->imported[$path];
        }

        return [
            'media_id' => $mediaId,
            'alt_override' => null,
            'decorative' => (bool) ($node['decorative'] ?? false),
        ];
    }
}
