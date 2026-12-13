<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Blocks\BlockRegistry;
use App\Cms\Dev\BlockFixtures;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Komenda podglądu stresowego: statyczny katalog HTML z każdym blokiem.
 *
 * Bez RefreshDatabase celowo — komenda sama przełącza się na pustą bazę
 * w pamięci i ją migruje. Test pilnuje właśnie tego, że nie korzysta
 * z połączenia z konfiguracji.
 */
final class StressPreviewCommandTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'podglad-stresowy-'.uniqid();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_zapisuje_katalog_z_kazdym_blokiem_w_kazdym_wariancie(): void
    {
        $this->artisan('cms:podglad-stresowy', ['--out' => $this->directory])->assertSuccessful();

        $html = (string) file_get_contents($this->directory.'/index.html');

        foreach (app(BlockRegistry::class)->all() as $block) {
            foreach (BlockFixtures::variants() as $variant) {
                $this->assertStringContainsString('id="podglad-'.$block->type().'-'.$variant.'"', $html);
            }
        }

        $this->assertStringNotContainsString('Błąd renderowania', $html);
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringContainsString('<link rel="stylesheet" href="app.css">', $html);
    }

    /**
     * Plik otwierany z dysku nie ma korzenia serwisu, więc fonty muszą
     * leżeć obok i być wskazane ścieżką względną.
     */
    public function test_css_i_fonty_leza_obok_ze_sciezkami_wzglednymi(): void
    {
        $this->artisan('cms:podglad-stresowy', ['--out' => $this->directory, '--blok' => ['faq']])->assertSuccessful();

        $css = (string) file_get_contents($this->directory.'/app.css');

        $this->assertStringNotContainsString('url(/fonts/', $css);
        $this->assertStringContainsString('url(fonts/manrope/', $css);
        $this->assertFileExists($this->directory.'/fonts/manrope/manrope-latin.woff2');
    }

    public function test_renderuje_na_wlasnej_bazie_w_pamieci(): void
    {
        $this->artisan('cms:podglad-stresowy', ['--out' => $this->directory, '--blok' => ['faq']])->assertSuccessful();

        $this->assertSame('podglad_stresowy', DB::getDefaultConnection());
        $this->assertSame(':memory:', DB::connection()->getConfig('database'));
    }

    public function test_nieznany_blok_konczy_sie_bledem(): void
    {
        $this->artisan('cms:podglad-stresowy', ['--blok' => ['nie-ma-takiego']])->assertFailed();
    }
}
