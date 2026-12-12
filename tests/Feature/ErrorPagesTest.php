<?php

declare(strict_types=1);

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * Strony błędów po polsku (WCAG 3.1.1 — język strony).
 */
final class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_jest_po_polsku_w_szablonie_serwisu_i_prowadzi_dalej(): void
    {
        $response = $this->get('/nie-ma-takiej-strony');

        $response->assertNotFound();

        $xpath = $this->xpath($response->getContent());

        $this->assertSame('pl', $xpath->query('//html')->item(0)->getAttribute('lang'));
        $this->assertStringStartsWith('Nie znaleźliśmy tej strony', $xpath->query('//title')->item(0)->textContent);
        $this->assertSame('Nie znaleźliśmy tej strony', trim($xpath->query('//main//h1')->item(0)->textContent));
        $this->assertSame(1, $xpath->query('//a[@class="skip-link"][@href="#main"]')->length);
        $this->assertSame(1, $xpath->query('//main//a[@href="'.url('/').'"]')->length);
        $this->assertSame(1, $xpath->query('//main//a[@href="'.url('/mapa-strony').'"]')->length);
        $this->assertSame('noindex', $xpath->query('//meta[@name="robots"]')->item(0)->getAttribute('content'));
    }

    /**
     * Błąd 500 bywa skutkiem padniętej bazy, więc jego strona nie może
     * wykonać żadnego zapytania — inaczej sama rzuci wyjątek i zostanie
     * angielska strona awaryjna frameworka.
     */
    public function test_500_jest_po_polsku_i_nie_siega_do_bazy(): void
    {
        config(['app.debug' => false]);
        Route::get('/_testy/blad-serwera', fn () => throw new RuntimeException('Awaria'));
        $zapytania = 0;
        DB::listen(function () use (&$zapytania): void {
            $zapytania++;
        });

        $response = $this->get('/_testy/blad-serwera');

        $response->assertInternalServerError();

        $xpath = $this->xpath($response->getContent());

        $this->assertSame('pl', $xpath->query('//html')->item(0)->getAttribute('lang'));
        $this->assertSame('Wystąpił błąd serwera', trim($xpath->query('//main//h1')->item(0)->textContent));
        $this->assertSame(1, $xpath->query('//main//a[@href="'.url('/').'"]')->length);
        $this->assertSame(0, $zapytania);
    }

    public function test_503_zapowiada_przerwe_techniczna_po_polsku(): void
    {
        Route::get('/_testy/przerwa', fn () => abort(503));

        $response = $this->get('/_testy/przerwa');

        $response->assertServiceUnavailable();
        $this->assertSame(
            'Trwa przerwa techniczna',
            trim($this->xpath($response->getContent())->query('//main//h1')->item(0)->textContent),
        );
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $poprzednie = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($poprzednie);

        return new DOMXPath($document);
    }
}
