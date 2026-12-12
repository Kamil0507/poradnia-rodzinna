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
 * Oprawa tekstu łatwego do czytania według wytycznych Inclusion Europe.
 * Treść z panelu się nie zmienia — sprawdzamy tylko, jak ją pokazujemy.
 */
final class EasyReadPresentationTest extends TestCase
{
    use RefreshDatabase;

    /** Każde zdanie w nowej linii. */
    public function test_kazde_zdanie_pozycji_jest_osobna_linia(): void
    {
        $this->publishPage('test', [$this->easyRead([
            ['icon' => 'heart', 'text' => 'Jesteśmy przychodnią. Nazywamy się Poradnia Rodzinna. Czy masz pytanie? Zadzwoń!'],
        ])]);

        $this->assertSame(
            ['Jesteśmy przychodnią.', 'Nazywamy się Poradnia Rodzinna.', 'Czy masz pytanie?', 'Zadzwoń!'],
            $this->texts('/test', '//*[contains(@class, "easy-read__sentence")]'),
        );
    }

    /** Skrót przed nazwą własną to nie koniec zdania. */
    public function test_skroty_nie_dziela_zdania(): void
    {
        $this->publishPage('test', [$this->easyRead([
            ['icon' => 'pin', 'text' => 'Przychodnia jest przy ul. Petera 3. Przyjmuje dr Kowalska.'],
        ])]);

        $this->assertSame(
            ['Przychodnia jest przy ul. Petera 3.', 'Przyjmuje dr Kowalska.'],
            $this->texts('/test', '//*[contains(@class, "easy-read__sentence")]'),
        );
    }

    /** Pełna nazwa zamiast skrótu „ETR", który nic nie mówi. */
    public function test_plakietka_mowi_pelnymi_slowami(): void
    {
        $this->publishPage('test', [$this->easyRead([['icon' => 'heart', 'text' => 'Zdanie.']])]);

        $this->assertSame(['Tekst łatwy do czytania:'], $this->texts('/test', '//*[@id="etr-label"]'));
        $this->assertSame([], $this->texts('/test', '//*[@id="etr-label"][@aria-hidden]'));
    }

    public function test_odnosnik_pod_zdaniami_jest_duzym_przyciskiem(): void
    {
        $this->publishPage('test', [$this->easyRead(
            [['icon' => 'heart', 'text' => 'Zdanie.']],
            ['type' => 'url', 'page_id' => null, 'url' => '/tekst-latwy-do-czytania', 'label' => 'Wszystkie teksty łatwe do czytania', 'new_tab' => false],
        )]);

        $this->assertSame(
            ['Wszystkie teksty łatwe do czytania'],
            $this->texts('/test', '//a[contains(@class, "btn") and contains(@class, "easy-read__button")]'),
        );
    }

    /** Oprawę ETR dla kart, kroków i spisu dostaje tylko strona zbiorcza. */
    public function test_oprawe_strony_etr_dostaje_tylko_strona_zbiorcza(): void
    {
        $this->publishPage('tekst-latwy-do-czytania', [$this->easyRead([['icon' => 'heart', 'text' => 'Zdanie.']])]);
        $this->publishPage('o-nas', [$this->easyRead([['icon' => 'heart', 'text' => 'Zdanie.']])]);

        $this->assertSame(['page page--etr'], $this->attributes('/tekst-latwy-do-czytania', '//body/@class'));
        $this->assertSame(['page'], $this->attributes('/o-nas', '//body/@class'));
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>|null  $link
     * @return array<string, mixed>
     */
    private function easyRead(array $items, ?array $link = null): array
    {
        return ['type' => 'easy-read', 'data' => array_filter([
            'heading' => 'Najważniejsze w skrócie',
            'items' => $items,
            'link' => $link,
        ])];
    }

    /** @param  array<int, array<string, mixed>>  $content */
    private function publishPage(string $slug, array $content): void
    {
        Page::query()->create([
            'title' => 'Strona '.$slug,
            'slug' => $slug,
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
        ]);
    }

    /** @return array<int, string> */
    private function texts(string $url, string $query): array
    {
        $texts = [];

        foreach ($this->xpath($url)->query($query) as $node) {
            $texts[] = trim((string) preg_replace('/\s+/u', ' ', $node->textContent));
        }

        return $texts;
    }

    /** @return array<int, string> */
    private function attributes(string $url, string $query): array
    {
        $values = [];

        foreach ($this->xpath($url)->query($query) as $node) {
            $values[] = $node->nodeValue;
        }

        return $values;
    }

    private function xpath(string $url): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$this->get($url)->assertOk()->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }
}
