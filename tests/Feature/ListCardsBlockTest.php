<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Karty z wypunktowaniem: siatka bez samotnych kart i kolejne etapy.
 */
final class ListCardsBlockTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Liczba kart → modyfikator siatki. Cztery karty to 2×2, a nie 3+1,
     * siedem i dziesięć to 4 kolumny (4+3, 4+4+2), a nie samotna karta,
     * a jedna karta zajmuje całą szerokość zamiast jednej trzeciej.
     *
     * @return array<string, array{int, string}>
     */
    public static function columnsProvider(): array
    {
        return [
            '1 karta' => [1, 'list-cards__list--cols-1'],
            '2 karty' => [2, 'list-cards__list--cols-2'],
            '3 karty' => [3, 'list-cards__list--cols-3'],
            '4 karty' => [4, 'list-cards__list--cols-2'],
            '5 kart' => [5, 'list-cards__list--cols-3'],
            '6 kart' => [6, 'list-cards__list--cols-3'],
            '7 kart' => [7, 'list-cards__list--cols-4'],
            '9 kart' => [9, 'list-cards__list--cols-3'],
            '10 kart' => [10, 'list-cards__list--cols-4'],
        ];
    }

    #[DataProvider('columnsProvider')]
    public function test_liczba_kolumn_zalezy_od_liczby_kart(int $count, string $modifier): void
    {
        $this->publish(['items' => $this->cards($count)]);

        $classes = explode(' ', $this->list()->getAttribute('class'));

        $this->assertContains($modifier, $classes);
        $this->assertCount(1, preg_grep('/^list-cards__list--cols-/', $classes));
    }

    public function test_domyslnie_karty_sa_lista_nieuporzadkowana(): void
    {
        $this->publish(['items' => $this->cards(3)]);

        $list = $this->list();

        $this->assertSame('ul', $list->tagName);
        $this->assertNotContains('list-cards__list--steps', explode(' ', $list->getAttribute('class')));
    }

    /**
     * Kolejne etapy to lista uporządkowana — czytnik ekranu ogłasza „1 z 4”,
     * a numer przy tytule rysuje CSS z licznika tej listy.
     */
    public function test_kolejne_etapy_sa_lista_uporzadkowana(): void
    {
        $this->publish(['as_steps' => true, 'items' => $this->cards(4)]);

        $list = $this->list();

        $this->assertSame('ol', $list->tagName);
        $this->assertContains('list-cards__list--steps', explode(' ', $list->getAttribute('class')));
        $this->assertSame(4, $list->getElementsByTagName('h3')->length);
    }

    /** @param array<string, mixed> $data */
    private function publish(array $data): void
    {
        $content = [
            ['type' => 'page-header', 'data' => ['heading' => 'Przygotowanie do USG']],
            ['type' => 'list-cards', 'data' => ['heading' => 'Co robić przed badaniem', ...$data]],
        ];

        Page::query()->create([
            'title' => 'Test',
            'slug' => 'test',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
            'published_content' => $content,
        ]);
    }

    /** @return array<int, array<string, string>> */
    private function cards(int $count): array
    {
        return array_map(
            static fn (int $index): array => ['title' => 'Etap '.$index, 'bullets' => "Pierwszy punkt\nDrugi punkt"],
            range(1, $count),
        );
    }

    private function list(): DOMElement
    {
        $html = $this->get('/test')->assertOk()->getContent();

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $list = (new DOMXPath($document))->query('//*[contains(concat(" ", @class, " "), " list-cards__list ")]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $list);

        return $list;
    }
}
