<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Dostępność znaczników wspólna dla wszystkich stron.
 */
final class AccessibilityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Po jednej stronie z każdego rodzaju układu.
     *
     * @return array<string, array{string}>
     */
    public static function stronyProvider(): array
    {
        return [
            'strona główna' => ['/'],
            'poradnie specjalistyczne' => ['/poradnie-specjalistyczne'],
            'podstrona poradni' => ['/poradnia-kardiologiczna'],
            'przygotowanie do USG' => ['/przygotowanie-do-usg'],
            'opieka koordynowana' => ['/opieka-koordynowana'],
            'dla pacjenta' => ['/dla-pacjenta'],
            'kontakt' => ['/kontakt'],
        ];
    }

    /**
     * Trzy sprawdzenia w jednym przebiegu, bo każdy test z RefreshDatabase
     * przebudowuje bazę od zera — rozbicie ich kosztowałoby trzy razy tyle
     * czasu przy tej samej wartości.
     *
     * 1. Sekcja bez dostępnej nazwy nie jest dla czytnika ekranu obszarem,
     *    tylko zwykłym pojemnikiem — na stronie złożonej z ośmiu klocków
     *    nie ma wtedy po czym skakać. Wyjątkiem jest sekcja bez widocznego
     *    nagłówka: nie ma jej czym nazwać, a obszar bez nazwy jest gorszy
     *    niż jego brak.
     * 2. aria-labelledby wskazujące w próżnię jest gorsze niż jego brak.
     * 3. Powtórzony identyfikator rozstraja każde powiązanie aria, bo
     *    przeglądarka bierze pod uwagę tylko pierwszy element.
     */
    #[DataProvider('stronyProvider')]
    public function test_strona_ma_poprawne_powiazania_dostepnosci(string $adres): void
    {
        $this->seed(DatabaseSeeder::class);

        $xpath = $this->xpath($adres);

        foreach ($xpath->query('//main//section') as $section) {
            /** @var DOMElement $section */
            if ($xpath->query('.//h1|.//h2', $section)->length === 0) {
                continue;
            }

            $this->assertTrue(
                $section->hasAttribute('aria-labelledby') || $section->hasAttribute('aria-label'),
                'Sekcja „'.$section->getAttribute('class')."” na {$adres} nie ma dostępnej nazwy.",
            );
        }

        foreach ($xpath->query('//*[@aria-labelledby]') as $element) {
            /** @var DOMElement $element */
            foreach (preg_split('/\s+/', trim($element->getAttribute('aria-labelledby'))) ?: [] as $id) {
                $this->assertSame(
                    1,
                    $xpath->query('//*[@id="'.$id.'"]')->length,
                    "Na {$adres} aria-labelledby wskazuje na „{$id}”, "
                        .'którego nie ma albo jest więcej niż jeden.',
                );
            }
        }

        $identyfikatory = [];

        foreach ($xpath->query('//*[@id]') as $element) {
            /** @var DOMElement $element */
            $identyfikatory[] = $element->getAttribute('id');
        }

        $powtorzone = array_keys(array_filter(
            array_count_values($identyfikatory),
            static fn (int $ile): bool => $ile > 1,
        ));

        $this->assertSame([], $powtorzone, 'Powtórzone identyfikatory na '.$adres.'.');
    }

    private function xpath(string $adres): DOMXPath
    {
        $html = $this->get($adres)->assertOk()->getContent();

        $document = new DOMDocument;
        $poprzednie = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($poprzednie);

        return new DOMXPath($document);
    }
}
