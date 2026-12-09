<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Zbudowany frontend w repozytorium.
 *
 * Serwer docelowy nie ma Node'a, więc public/build jedzie razem z kodem
 * zamiast powstawać przy wdrożeniu. To rozwiązuje wdrożenie i otwiera
 * nową dziurę: ktoś poprawia SCSS, commituje i zapomina przebudować,
 * a produkcja po cichu serwuje stary arkusz. Nic się nie wywala, więc
 * nikt tego nie zauważy — poza pacjentem, który zobaczy połamaną stronę.
 *
 * Te testy zamieniają cichy błąd w czerwony test.
 */
final class AssetsTest extends TestCase
{
    private const KATALOGI = ['resources/scss', 'resources/js'];

    public function test_zbudowany_frontend_jest_w_repozytorium(): void
    {
        $manifest = base_path('public/build/manifest.json');

        $this->assertFileExists(
            $manifest,
            'Brak public/build/manifest.json. Uruchom: npm run build',
        );

        $wpisy = json_decode((string) file_get_contents($manifest), true);

        $this->assertIsArray($wpisy);
        $this->assertNotEmpty($wpisy);

        foreach ($wpisy as $wpis) {
            $this->assertFileExists(
                base_path('public/build/'.$wpis['file']),
                "Manifest wskazuje na {$wpis['file']}, którego nie ma w repozytorium.",
            );
        }
    }

    public function test_zbudowany_frontend_odpowiada_zrodlom(): void
    {
        $odcisk = base_path('public/build/.sources-sha');

        $this->assertFileExists(
            $odcisk,
            'Brak odcisku źródeł. Uruchom: npm run build',
        );

        $this->assertSame(
            $this->hash(),
            trim((string) file_get_contents($odcisk)),
            'Zbudowany CSS i JS nie odpowiadają temu, co jest w resources. '
                .'Ktoś zmienił style lub skrypty bez przebudowania. '
                .'Uruchom: npm run build',
        );
    }

    /**
     * Skrót z treści źródeł frontendu.
     *
     * Algorytm musi być IDENTYCZNY jak w scripts/stamp-assets.mjs:
     * posortowane ścieżki względne z ukośnikami w przód, a po każdej
     * treść pliku z CRLF sprowadzonym do LF.
     */
    private function hash(): string
    {
        $pliki = [];

        foreach (self::KATALOGI as $katalog) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(base_path($katalog), \FilesystemIterator::SKIP_DOTS),
            );

            foreach ($iterator as $plik) {
                if ($plik->isFile()) {
                    $wzgledna = str_replace('\\', '/', substr($plik->getPathname(), strlen(base_path()) + 1));
                    $pliki[$wzgledna] = $plik->getPathname();
                }
            }
        }

        ksort($pliki);

        $hash = hash_init('sha256');

        foreach ($pliki as $wzgledna => $pelna) {
            $tresc = str_replace("\r\n", "\n", (string) file_get_contents($pelna));

            hash_update($hash, $wzgledna);
            hash_update($hash, "\n");
            hash_update($hash, $tresc);
            hash_update($hash, "\n");
        }

        return hash_final($hash);
    }
}
