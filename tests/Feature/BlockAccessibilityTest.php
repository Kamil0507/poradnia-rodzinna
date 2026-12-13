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
 * Dostępność wewnątrz bloków Poradni: telefony, nowe karty, listy, ETR.
 */
final class BlockAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_numer_w_linijce_pod_przyciskami_hero_jest_odnosnikiem_do_zadzwonienia(): void
    {
        $this->publish([
            $this->block('hero', [
                'heading' => 'Poradnia Rodzinna',
                'variant' => 'default',
                'phone_note' => 'Rejestracja telefoniczna: 84 664 22 49 (pn–pt)',
            ]),
        ]);

        $xpath = $this->xpath();

        $this->assertSame(
            // Spacje w numerze są twarde — numer nie łamie się w środku.
            "Rejestracja telefoniczna: 84\u{00A0}664\u{00A0}22\u{00A0}49 (pn–pt)",
            trim($xpath->query('//p[contains(@class, "hero__note")]')->item(0)->textContent),
        );
        $this->assertSame(
            "84\u{00A0}664\u{00A0}22\u{00A0}49",
            $xpath->query('//p[contains(@class, "hero__note")]/a[@href="tel:+48846642249"]')->item(0)?->textContent,
        );
    }

    public function test_w_pasku_kafli_telefon_jest_odnosnikiem_a_godziny_zwyklym_tekstem(): void
    {
        $this->publish([
            $this->block('info-strip', [
                'items' => [
                    ['icon' => 'phone', 'title' => 'Rejestracja', 'highlight' => '84 664 22 49'],
                    ['icon' => 'lab', 'title' => 'Laboratorium', 'highlight' => '7:00–9:30'],
                ],
            ]),
        ]);

        $highlights = $this->xpath()->query('//p[contains(@class, "info-strip__highlight")]');

        $this->assertSame('tel:+48846642249', $highlights->item(0)->getElementsByTagName('a')->item(0)?->getAttribute('href'));
        $this->assertSame(0, $highlights->item(1)->getElementsByTagName('a')->length);
        $this->assertSame('7:00–9:30', trim($highlights->item(1)->textContent));
    }

    public function test_tylko_odnosnik_otwierany_w_nowej_karcie_zapowiada_to_czytnikowi(): void
    {
        $this->publish([
            $this->block('info-strip', [
                'items' => [
                    ['icon' => 'pin', 'title' => 'Dojazd', 'link' => $this->link('Mapa dojazdu', 'https://maps.google.com/', newTab: true)],
                    ['icon' => 'heart', 'title' => 'Opieka', 'link' => $this->link('Opieka koordynowana', '/opieka-koordynowana')],
                ],
            ]),
        ]);

        $links = $this->xpath()->query('//a[contains(@class, "info-strip__link")]');

        $this->assertSame('Mapa dojazdu (otwiera się w nowej karcie)', trim($links->item(0)->textContent));
        $this->assertSame('Opieka koordynowana', trim($links->item(1)->textContent));
    }

    public function test_obszar_tekstu_latwego_do_czytania_nazywa_sie_pelna_nazwa_i_naglowkiem(): void
    {
        $this->publish([
            $this->block('easy-read', [
                'heading' => 'Najważniejsze w skrócie',
                'items' => [['icon' => 'heart', 'text' => 'Lekarz rodzinny pomaga Ci.']],
            ]),
        ]);

        $xpath = $this->xpath();
        $etykiety = array_map(
            fn (string $id): string => trim($xpath->query('//*[@id="'.$id.'"]')->item(0)->textContent),
            explode(' ', $xpath->query('//section[@id="etr"]')->item(0)->getAttribute('aria-labelledby')),
        );

        $this->assertSame(['Tekst łatwy do czytania:', 'Najważniejsze w skrócie'], $etykiety);
    }

    /**
     * Wszystkie te listy mają w CSS list-style: none, a Safari zdejmuje
     * wtedy semantykę listy. Bez role="list" VoiceOver nie zapowie liczby
     * pozycji, choć właśnie po to są listami.
     */
    public function test_listy_bez_punktorow_zachowuja_role_listy(): void
    {
        $this->publish([
            $this->block('page-header', ['heading' => 'Opieka', 'badges' => [['text' => 'NFZ']]]),
            $this->block('cards', ['heading' => 'Korzyści', 'badges' => [['text' => 'Lekarz']], 'items' => [['title' => 'Szybciej']]]),
            $this->block('list-cards', ['heading' => 'Obszary', 'items' => [['title' => 'Kardiologia', 'bullets' => "EKG\nEcho"]]]),
            $this->block('coordinated-care', ['heading' => 'Opieka koordynowana', 'items' => [['icon' => 'heart', 'name' => 'Kardiologia']]]),
            $this->block('steps', ['heading' => 'Trzy kroki', 'items' => [['title' => 'Zadzwoń']]]),
            $this->block('info-strip', ['items' => [['icon' => 'phone', 'title' => 'Rejestracja']]]),
            $this->block('easy-read', ['heading' => 'W skrócie', 'items' => [['text' => 'Zdanie.']]]),
        ]);

        $xpath = $this->xpath();
        $klasy = [
            'page-header__badges', 'cards__badges', 'cards__list', 'list-cards__list',
            'care__list', 'steps__list', 'info-strip__list', 'easy-read__list',
        ];

        foreach ($klasy as $klasa) {
            $lista = $xpath->query('//*[contains(concat(" ", @class, " "), " '.$klasa.' ")]')->item(0);

            $this->assertNotNull($lista, "Brak listy .{$klasa}.");
            $this->assertSame('list', $lista->getAttribute('role'), "Lista .{$klasa} nie ma role=\"list\".");
        }
    }

    /** @param array<int, array<string, mixed>> $content */
    private function publish(array $content): Page
    {
        return Page::query()->create([
            'title' => 'Test',
            'slug' => 'test',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function block(string $type, array $data): array
    {
        return ['type' => $type, 'data' => $data];
    }

    /** @return array<string, mixed> */
    private function link(string $label, string $url, bool $newTab = false): array
    {
        return ['type' => 'url', 'page_id' => null, 'url' => $url, 'label' => $label, 'new_tab' => $newTab];
    }

    private function xpath(): DOMXPath
    {
        $html = $this->get('/test')->assertOk()->getContent();

        $document = new DOMDocument;
        $poprzednie = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($poprzednie);

        return new DOMXPath($document);
    }
}
