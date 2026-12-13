<?php

declare(strict_types=1);

namespace App\Cms\Console;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockRegistry;
use App\Cms\Blocks\BlockRenderer;
use App\Cms\Blocks\RenderedBlock;
use App\Cms\Dev\BlockFixtures;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ViewErrorBag;
use Throwable;

/**
 * Podgląd stresowy: wszystkie bloki ze skrajnymi danymi w jednym pliku HTML.
 *
 * Plik otwiera się w przeglądarce jako file:// i pokazuje każdy blok
 * w każdym wariancie z BlockFixtures (minimum, maksimum, długie słowa,
 * 1–7 pozycji), ze zbudowanym CSS serwisu. Służy do oglądania układu
 * przy 1440 i 390 px bez wdrażania czegokolwiek.
 *
 * Bezpieczeństwo — dlaczego komenda, a nie trasa:
 *  - na produkcji nie ma żadnego adresu, pod którym ten podgląd by wisiał;
 *  - przed renderem komenda przełącza bazę na pustą SQLite w pamięci
 *    i migruje ją od zera. Lokalny .env wskazuje produkcyjną bazę,
 *    a renderowanie bloków potrafi zapytać o strony czy ustawienia —
 *    te zapytania trafiają do pamięci, nie do produkcji. Cache i sesja
 *    idą do tablicy w pamięci z tego samego powodu.
 *
 * JavaScript serwisu nie jest dołączany: moduły ES nie ładują się
 * z file://. Bloki działają bez niego (FAQ to <details>, katalog badań
 * pokazuje pełną listę), więc układ widać w całości.
 */
final class StressPreviewCommand extends Command
{
    protected $signature = 'cms:podglad-stresowy
        {--out= : Katalog wyjściowy (domyślnie storage/app/podglad-stresowy)}
        {--blok=* : Tylko wybrane typy bloków, np. --blok=list-cards --blok=faq}';

    protected $description = 'Renderuje wszystkie bloki ze skrajnymi danymi do statycznego pliku HTML';

    public function handle(): int
    {
        $this->isolateDatabase();

        // W żądaniu HTTP $errors współdzieli middleware sesji; w konsoli
        // go nie ma, a formularz kontaktowy na nim polega.
        view()->share('errors', new ViewErrorBag);

        $registry = app(BlockRegistry::class);
        $renderer = app(BlockRenderer::class);
        $fixtures = new BlockFixtures;

        $only = array_filter((array) $this->option('blok'));
        $blocks = array_values(array_filter(
            $registry->all(),
            static fn (Block $block): bool => $only === [] || in_array($block->type(), $only, true),
        ));

        if ($blocks === []) {
            $this->error('Żaden zarejestrowany blok nie pasuje do --blok.');

            return self::FAILURE;
        }

        $page = Page::query()->create([
            'title' => 'Podgląd stresowy',
            'slug' => 'podglad-stresowy',
            'status' => PageStatus::Published,
            'content' => [],
        ]);

        $cases = [];

        foreach ($blocks as $block) {
            foreach (BlockFixtures::variants() as $variant) {
                $cases[] = [
                    'label' => $block->label().' — '.$variant,
                    'anchor' => 'podglad-'.$block->type().'-'.$variant,
                    'item' => ['type' => $block->type(), 'data' => $fixtures->data($block, $variant)],
                ];
            }
        }

        // Jeden przebieg renderera dla wszystkich przypadków: identyfikatory
        // nagłówków (sekcja-N-naglowek) liczą się z pozycji, więc tak się
        // nie powtarzają między wariantami.
        $rendered = $renderer->prepare(array_column($cases, 'item'), $page)->values();
        $sections = [];
        $failures = 0;

        foreach ($cases as $index => $case) {
            /** @var RenderedBlock|null $block */
            $block = $rendered[$index] ?? null;

            try {
                $html = $block === null ? '' : view($block->view, $block->data)->render();
            } catch (Throwable $exception) {
                $failures++;
                $this->error($case['label'].': '.$exception->getMessage());
                $html = '<p class="podglad__blad">Błąd renderowania: '.e($exception->getMessage()).'</p>';
            }

            $sections[] = '<div class="podglad__przypadek" id="'.e($case['anchor']).'">'
                .'<p class="podglad__etykieta">'.e($case['label']).'</p>'
                .($html !== '' ? $html : '<p class="podglad__pusto">Blok nic nie wyrenderował (np. brak treści).</p>')
                .'</div>';
        }

        $directory = rtrim((string) ($this->option('out') ?: storage_path('app/podglad-stresowy')), '/\\');
        File::ensureDirectoryExists($directory);

        if (! $this->copyAssets($directory)) {
            return self::FAILURE;
        }

        $path = $directory.DIRECTORY_SEPARATOR.'index.html';
        file_put_contents($path, $this->document($cases, $sections));

        $this->info('Zapisano: '.$path);
        $this->line('Bloków: '.count($blocks).', przypadków: '.count($cases).', błędów renderowania: '.$failures);

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Pusta baza w pamięci zamiast tej z .env — przed jakimkolwiek zapytaniem.
     */
    private function isolateDatabase(): void
    {
        config([
            'database.connections.podglad_stresowy' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'podglad_stresowy',
            'cache.default' => 'array',
            'session.driver' => 'array',
            'queue.default' => 'sync',
            'mail.default' => 'array',
        ]);

        DB::purge();
        app('cache')->forgetDriver();

        Artisan::call('migrate', ['--database' => 'podglad_stresowy', '--force' => true]);
    }

    /**
     * @param  array<int, array{label: string, anchor: string}>  $cases
     * @param  array<int, string>  $sections
     */
    private function document(array $cases, array $sections): string
    {
        $toc = implode('', array_map(
            static fn (array $case): string => '<li><a href="#'.e($case['anchor']).'">'.e($case['label']).'</a></li>',
            $cases,
        ));

        return '<!DOCTYPE html><html lang="pl" data-text-size="base"><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<title>Podgląd stresowy bloków</title>'
            .'<link rel="stylesheet" href="app.css">'
            .'<style>'
            .'.podglad__etykieta{position:sticky;top:0;z-index:5;margin:3rem 0 0;padding:.375rem 1rem;'
            .'background:#ffd84d;color:#000;font:600 .875rem/1.4 system-ui,sans-serif}'
            .'.podglad__spis{max-width:75rem;margin:0 auto;padding:1rem;font:.875rem/1.5 system-ui,sans-serif}'
            .'.podglad__spis ol{columns:3 16rem}'
            .'.podglad__blad{margin:1rem;padding:1rem;background:#fde2e2;color:#7a0000;font-family:monospace}'
            .'.podglad__pusto{margin:1rem;padding:1rem;background:#eee;font-style:italic}'
            .'</style></head><body class="page">'
            .'<nav class="podglad__spis" aria-label="Przypadki"><h1>Podgląd stresowy bloków</h1>'
            .'<p>Wygenerowano '.e(now()->format('Y-m-d H:i')).' komendą <code>php artisan cms:podglad-stresowy</code>. '
            .'Zmiana szerokości okna (1440, 390, 320 px) i przyciski powiększenia w przeglądarce '
            .'pokazują zachowanie przy wąskim ekranie i dużym tekście.</p>'
            .'<ol>'.$toc.'</ol></nav>'
            .'<main id="main">'.implode('', $sections).'</main></body></html>';
    }

    /**
     * Zbudowany CSS i fonty obok pliku HTML, ze ścieżkami względnymi.
     *
     * Arkusz odwołuje się do fontów od korzenia serwisu (/fonts/…), a plik
     * otwarty z dysku nie ma korzenia — dlatego kopia ze ścieżkami
     * względnymi. Katalog działa tak samo otwarty jako plik, spakowany
     * i wysłany komuś, i podany przez prosty serwer statyczny.
     */
    private function copyAssets(string $directory): bool
    {
        $manifest = json_decode((string) @file_get_contents(public_path('build/manifest.json')), true);
        $file = $manifest['resources/scss/app.scss']['file'] ?? null;

        if (! is_string($file) || ! is_file(public_path('build/'.$file))) {
            $this->error('Brak zbudowanego CSS (public/build/manifest.json). Uruchom npm run build.');

            return false;
        }

        $css = (string) file_get_contents(public_path('build/'.$file));
        file_put_contents($directory.DIRECTORY_SEPARATOR.'app.css', str_replace('url(/fonts/', 'url(fonts/', $css));

        if (is_dir(public_path('fonts'))) {
            File::copyDirectory(public_path('fonts'), $directory.DIRECTORY_SEPARATOR.'fonts');
        }

        return true;
    }
}
