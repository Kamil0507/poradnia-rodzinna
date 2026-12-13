<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Strona dokumentu: spis treści „Na tej stronie” z kotwicami ze sluga
 * nagłówka i nienaruszone identyfikatory a11y-* deklaracji dostępności.
 */
final class DocumentPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_spis_tresci_prowadzi_do_unikalnych_kotwic_ze_sluga_naglowka(): void
    {
        $this->publish('polityka', [
            $this->block('page-header', ['heading' => 'Polityka prywatności']),
            $this->block('prose', ['heading' => 'Twoje prawa', 'text' => '<p>Tekst.</p>']),
            $this->block('list-cards', ['heading' => 'Twoje prawa', 'items' => [['title' => 'Dostęp', 'bullets' => 'Kopia danych']]]),
            $this->block('prose', ['heading' => 'Kontakt', 'text' => '<p>Tekst.</p>', 'anchor' => 'zmiany']),
            $this->block('prose', ['heading' => 'Zmiany', 'text' => '<p>Tekst.</p>']),
        ]);

        $xpath = $this->xpath('/polityka');

        // „kontakt” to stała kotwica bloku danych kontaktowych, a „zmiany”
        // zajęła redakcja — slug ich nie powtarza.
        $this->assertSame(
            ['#twoje-prawa', '#twoje-prawa-2', '#czesc-kontakt', '#zmiany-2'],
            $this->hrefs($xpath, '//nav[contains(@class, "toc--sticky")]//a'),
        );
        $this->assertTocTargetsExistOnce($xpath);
        $this->assertSame('twoje-prawa', $xpath->query('//section[.//*[@id="twoje-prawa"]]')->item(0)?->getAttribute('aria-labelledby'));
        $this->assertIdsAreUnique($xpath);
    }

    public function test_spis_tresci_jest_nawigacja_z_nazwa(): void
    {
        $this->publish('rodo', [
            $this->block('page-header', ['heading' => 'RODO']),
            $this->block('prose', ['heading' => 'Administrator danych', 'text' => '<p>Tekst.</p>']),
            $this->block('prose', ['heading' => 'Twoje prawa', 'text' => '<p>Tekst.</p>']),
        ]);

        $xpath = $this->xpath('/rodo');

        foreach ($xpath->query('//nav[contains(@class, "toc")]') as $nav) {
            $label = $xpath->query('//*[@id="'.$nav->getAttribute('aria-labelledby').'"]')->item(0);

            $this->assertSame('Na tej stronie', trim((string) $label?->textContent));
        }

        $this->assertSame(2, $xpath->query('//nav[contains(@class, "toc")]')->length);
    }

    public function test_podstrona_poradni_nie_jest_dokumentem(): void
    {
        $this->publish('kardiologia', [
            $this->block('page-header', ['heading' => 'Poradnia kardiologiczna']),
            $this->block('prose', ['heading' => 'O poradni', 'text' => '<p>Tekst.</p>']),
            $this->block('prose', ['heading' => 'Badania', 'text' => '<p>Tekst.</p>']),
            $this->block('faq', ['heading' => 'Pytania', 'items' => [['question' => 'Czy potrzebne skierowanie?', 'answer' => '<p>Tak.</p>']]]),
        ]);

        $xpath = $this->xpath('/kardiologia');

        $this->assertSame(0, $xpath->query('//*[contains(@class, "document__layout")]')->length);
        $this->assertSame(0, $xpath->query('//nav[contains(@class, "toc")]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="sekcja-2-naglowek"]')->length);
    }

    public function test_deklaracja_ma_spis_sekcji_i_nienaruszone_identyfikatory_wzoru(): void
    {
        $this->publish('deklaracja-dostepnosci', [$this->statement()]);

        $xpath = $this->xpath('/deklaracja-dostepnosci');

        $this->assertSame([
            '#stan-dostepnosci', '#przygotowanie-deklaracji', '#informacje-zwrotne',
            '#a11y-procedura-naglowek', '#pozostale-informacje',
        ], $this->hrefs($xpath, '//nav[contains(@class, "toc--sticky")]//a'));
        $this->assertTocTargetsExistOnce($xpath);
        $this->assertIdsAreUnique($xpath);

        foreach (['a11y-wstep', 'a11y-podmiot', 'a11y-zakres', 'a11y-url', 'a11y-data-publikacja', 'a11y-status',
            'a11y-kontakt', 'a11y-email', 'a11y-procedura', 'a11y-architektura', 'a11y-komunikacja'] as $id) {
            $this->assertSame(1, $xpath->query('//*[@id="'.$id.'"]')->length, "Identyfikator {$id} nie występuje dokładnie raz.");
        }

        // Tytuł i wstęp w nagłówku strony, nad spisem treści.
        $this->assertSame(1, $xpath->query('//section[contains(@class, "page-header")]//h1[.="Deklaracja dostępności"]')->length);
        $this->assertSame(1, $xpath->query('//section[contains(@class, "page-header")]//*[@id="a11y-wstep"]')->length);
    }

    /**
     * Nagłówki idą po kolei: po h1 jest h2, po h2 najwyżej h3 — spis treści
     * i karty nie mogą wprowadzić przeskoku poziomu.
     */
    public function test_deklaracja_nie_ma_przeskokow_poziomu_naglowkow(): void
    {
        $this->publish('deklaracja-dostepnosci', [$this->statement()]);

        $previous = 0;

        foreach ($this->xpath('/deklaracja-dostepnosci')->query('//main//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6]') as $heading) {
            $level = (int) substr($heading->nodeName, 1);

            $this->assertLessThanOrEqual($previous + 1, $level, "Przeskok przed „{$heading->textContent}”.");

            $previous = $level;
        }

        $this->assertGreaterThan(0, $previous);
    }

    private function assertTocTargetsExistOnce(DOMXPath $xpath): void
    {
        foreach ($this->hrefs($xpath, '//nav[contains(@class, "toc")]//a') as $href) {
            $this->assertSame(1, $xpath->query('//main//*[@id="'.substr($href, 1).'"]')->length, "Spis treści prowadzi do {$href}, a takiego elementu nie ma albo jest kilka.");
        }
    }

    private function assertIdsAreUnique(DOMXPath $xpath): void
    {
        $ids = [];

        foreach ($xpath->query('//*[@id]') as $node) {
            $ids[] = $node->getAttribute('id');
        }

        $this->assertSame([], array_values(array_unique(array_diff_assoc($ids, array_unique($ids)))));
    }

    /** @return array<int, string> */
    private function hrefs(DOMXPath $xpath, string $query): array
    {
        $hrefs = [];

        foreach ($xpath->query($query) as $link) {
            $hrefs[] = $link->getAttribute('href');
        }

        return $hrefs;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{type: string, data: array<string, mixed>}
     */
    private function block(string $type, array $data): array
    {
        return ['type' => $type, 'data' => $data];
    }

    /** @return array{type: string, data: array<string, mixed>} */
    private function statement(): array
    {
        return $this->block('accessibility-statement', [
            'entity' => 'Poradnia Rodzinna',
            'site_url' => 'https://poradniarodzinna.eu',
            'published_on' => '2026-12-09',
            'status' => 'full',
            'prepared_on' => '2026-12-12',
            'method' => 'self',
            'contact_name' => 'Jana Kowalskiego',
            'contact_email' => 'dostepnosc@example.com',
            'buildings' => [['heading' => 'Siedziba główna', 'description' => '<p>Wejście z podjazdem.</p>']],
            'communication' => '<p>Tłumacz PJM nie jest dostępny.</p>',
        ]);
    }

    /** @param  array<int, array<string, mixed>>  $content */
    private function publish(string $slug, array $content): void
    {
        Page::query()->create([
            'title' => 'Dokument',
            'slug' => $slug,
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
            'published_content' => $content,
        ]);
    }

    private function xpath(string $path): DOMXPath
    {
        $html = $this->get($path)->assertOk()->getContent();

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }
}
