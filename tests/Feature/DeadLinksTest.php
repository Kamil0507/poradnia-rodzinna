<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LegalDraftPagesSeeder;
use Database\Seeders\SiteMapPageSeeder;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Odnośniki, które nie prowadzą nigdzie.
 *
 * W stopce i w pasku dostępności siedziały pozycje w rodzaju
 * „Mapa strony” wskazujące na kotwicę #mapa-strony, której nigdzie
 * nie było — klik nie robił nic. Ten test pilnuje, żeby to nie wróciło:
 * sprawdza wszystkie odnośniki na wyrenderowanej stronie, a nie tylko
 * zawartość jednego menu w bazie.
 */
final class DeadLinksTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Adresy obsługiwane przez trasy, a nie przez model strony.
     */
    private const TRASY = ['/', '/sitemap.xml', '/robots.txt'];

    /**
     * @return array<string, array{string}>
     */
    public static function stronyProvider(): array
    {
        return [
            'strona główna' => ['/'],
            'poradnie specjalistyczne' => ['/poradnie-specjalistyczne'],
            'poradnie POZ' => ['/poradnie-poz'],
            'profilaktyka i szczepienia' => ['/profilaktyka-i-szczepienia'],
            'opieka koordynowana' => ['/opieka-koordynowana'],
            'laboratorium' => ['/laboratorium-vilab'],
            'dla pacjenta' => ['/dla-pacjenta'],
            'przygotowanie do USG' => ['/przygotowanie-do-usg'],
            'kontakt' => ['/kontakt'],
            'o nas' => ['/o-nas'],
            'mapa strony' => ['/'.SiteMapPageSeeder::SLUG],
            'podstrona poradni' => ['/poradnia-kardiologiczna'],
            'poradnia logopedyczna' => ['/poradnia-logopedyczna'],
            'poradnia medycyny sportowej' => ['/poradnia-medycyny-sportowej'],
        ];
    }

    /**
     * Każdy odnośnik ze strony musi gdzieś prowadzić: kotwica do elementu,
     * który na tej stronie istnieje, a adres wewnętrzny do opublikowanej
     * strony albo do znanej trasy.
     */
    #[DataProvider('stronyProvider')]
    public function test_strona_nie_ma_martwych_odnosnikow(string $adres): void
    {
        $this->seed(DatabaseSeeder::class);

        $xpath = $this->xpath($adres);

        foreach ($xpath->query('//a[@href]') as $link) {
            /** @var DOMElement $link */
            $href = $link->getAttribute('href');
            $etykieta = trim($link->textContent) ?: '(bez tekstu)';

            // Kotwice i adresy zewnętrzne rozpoznajemy po początku,
            // żeby nie wciągać tu parsera URL-i.
            if (str_starts_with($href, '#')) {
                $this->assertSame(
                    1,
                    $xpath->query('//*[@id="'.substr($href, 1).'"]')->length,
                    "Na {$adres} odnośnik „{$etykieta}” prowadzi do kotwicy {$href}, "
                        .'której na tej stronie nie ma.',
                );

                continue;
            }

            $sciezka = $this->internalPath($href);

            if ($sciezka === null) {
                continue;
            }

            if (in_array($sciezka, self::TRASY, true) || str_starts_with($sciezka, '/admin')) {
                continue;
            }

            // Fragment w adresie wewnętrznym odcinamy: sprawdzamy stronę,
            // a kotwicy na innej stronie ten test nie widzi.
            $slug = ltrim(strtok($sciezka, '#') ?: '', '/');

            $this->assertTrue(
                Page::query()->published()->where('slug', $slug)->exists(),
                "Na {$adres} odnośnik „{$etykieta}” prowadzi do {$sciezka}, "
                    .'a takiej opublikowanej strony nie ma.',
            );
        }
    }

    /**
     * Dokumenty formalne są szkicami, więc nie mogą być widoczne
     * dla pacjenta — ani jako strona, ani jako pozycja w menu.
     */
    public function test_szkice_dokumentow_nie_wychodza_na_zewnatrz(): void
    {
        $this->seed(DatabaseSeeder::class);

        $szkice = [
            LegalDraftPagesSeeder::SLUG_DOSTEPNOSC,
            LegalDraftPagesSeeder::SLUG_PRYWATNOSC,
            LegalDraftPagesSeeder::SLUG_RODO,
            LegalDraftPagesSeeder::SLUG_PRAWA,
            LegalDraftPagesSeeder::SLUG_POSTEPOWANIA,
        ];

        $html = $this->get('/')->assertOk()->getContent();

        foreach ($szkice as $slug) {
            $this->get('/'.$slug)->assertNotFound();

            $this->assertStringNotContainsString(
                'href="'.url('/'.$slug).'"',
                $html,
                "Szkic „{$slug}” pojawił się w menu, choć nie jest opublikowany.",
            );
        }
    }

    /**
     * Mapa strony musi obejmować cały serwis. Gdyby pomijała podstrony
     * poradni — a te nie są w żadnym menu — przestałaby być mapą.
     */
    public function test_mapa_strony_obejmuje_wszystkie_opublikowane_strony(): void
    {
        $this->seed(DatabaseSeeder::class);

        $xpath = $this->xpath('/'.SiteMapPageSeeder::SLUG);

        $wymienione = [];

        foreach ($xpath->query('//main//a[@href]') as $link) {
            /** @var DOMElement $link */
            $wymienione[] = ltrim((string) $this->internalPath($link->getAttribute('href')), '/');
        }

        $brakujace = Page::query()
            ->published()
            ->where('slug', '!=', (string) config('cms.home_slug'))
            ->pluck('slug')
            ->reject(fn (string $slug): bool => in_array($slug, $wymienione, true))
            ->values()
            ->all();

        $this->assertSame([], $brakujace, 'Mapa strony pomija opublikowane strony.');
    }

    /**
     * Cofnięcie strony do szkicu nie może zostawić po sobie odnośnika
     * prowadzącego w 404 — ani w menu, ani w treści innej strony.
     */
    public function test_cofniecie_strony_do_szkicu_usuwa_odnosniki_do_niej(): void
    {
        $this->seed(DatabaseSeeder::class);

        $strona = Page::query()->where('slug', 'kontakt')->firstOrFail();

        $this->assertStringContainsString(
            'href="'.url('/kontakt').'"',
            $this->get('/')->assertOk()->getContent(),
        );

        $strona->update(['status' => PageStatus::Draft]);

        $this->assertStringNotContainsString(
            'href="'.url('/kontakt').'"',
            $this->get('/')->assertOk()->getContent(),
            'Odnośnik do strony cofniętej do szkicu nadal jest w menu.',
        );
    }

    /**
     * Ścieżka, jeżeli adres jest wewnętrzny. Dla mailto:, tel:
     * i adresów obcych zwraca null.
     */
    private function internalPath(string $href): ?string
    {
        if ($href === '' || str_starts_with($href, '#')) {
            return null;
        }

        if (str_starts_with($href, '/')) {
            return $href;
        }

        if (! str_starts_with($href, url('/'))) {
            return null;
        }

        return '/'.ltrim(substr($href, strlen(url('/'))), '/');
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
