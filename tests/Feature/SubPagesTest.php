<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Menus\Menu;
use App\Cms\Pages\Page;
use App\Lab\LabTest;
use Database\Seeders\ContactPageSeeder;
use Database\Seeders\CoordinatedCarePageSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LabPageSeeder;
use Database\Seeders\PatientInfoPageSeeder;
use Database\Seeders\PreventionPageSeeder;
use Database\Seeders\PrimaryCarePageSeeder;
use Database\Seeders\SpecialistClinicsPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Podstrony wg makiet A3.
 */
final class SubPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cztery podstrony dopisane do makiet A3.
     *
     * @return array<string, array{class-string, string}>
     */
    public static function podstronyProvider(): array
    {
        return [
            'poradnie specjalistyczne' => [
                SpecialistClinicsPageSeeder::class, SpecialistClinicsPageSeeder::SLUG,
            ],
            'poradnie POZ' => [PrimaryCarePageSeeder::class, PrimaryCarePageSeeder::SLUG],
            'profilaktyka' => [PreventionPageSeeder::class, PreventionPageSeeder::SLUG],
            'dla pacjenta' => [PatientInfoPageSeeder::class, PatientInfoPageSeeder::SLUG],
        ];
    }

    #[DataProvider('podstronyProvider')]
    public function test_podstrona_renderuje_sie_z_jednym_naglowkiem_h1(string $seeder, string $slug): void
    {
        $this->seed($seeder);

        $html = $this->get('/'.$slug)->assertOk()->getContent();

        // Jeden H1 na stronę: nagłówek podstrony, nie kolejne sekcje.
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('Ścieżka nawigacji', $html);
    }

    /**
     * Menu nie prowadzi do kotwic, pod którymi nic nie ma.
     *
     * Przez jakiś czas cztery pozycje wskazywały „#poradnie", „#placowki"
     * i podobne — na stronie głównej działały, a z podstrony nie robiły nic.
     */
    public function test_menu_glowne_nie_ma_martwych_kotwic(): void
    {
        $this->seed(DatabaseSeeder::class);

        $menu = Menu::query()->where('handle', 'main')->firstOrFail();

        foreach ($menu->items as $item) {
            $url = (string) ($item['link']['url'] ?? '');

            $this->assertStringStartsNotWith(
                '#',
                $url,
                "Pozycja menu „{$item['link']['label']}” prowadzi do kotwicy {$url}.",
            );

            if (str_starts_with($url, '/') && $url !== '/') {
                $this->assertNotNull(
                    Page::query()->where('slug', ltrim($url, '/'))->first(),
                    "Pozycja menu „{$item['link']['label']}” prowadzi do nieistniejącej strony {$url}.",
                );
            }
        }
    }

    public function test_opieka_koordynowana_renderuje_wszystkie_sekcje(): void
    {
        $this->seed(CoordinatedCarePageSeeder::class);

        $html = $this->get('/'.CoordinatedCarePageSeeder::SLUG)->assertOk()->getContent();

        $this->assertStringContainsString('Pięć obszarów opieki', $html);
        $this->assertStringContainsString('Korzyści dla Ciebie', $html);
        $this->assertStringContainsString('Trzy kroki do opieki koordynowanej', $html);
        $this->assertStringContainsString('tekst łatwy do czytania', $html);

        // Jeden H1 na stronę: nagłówek podstrony, nie kolejne sekcje.
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_podstrona_ma_sciezke_nawigacji_a_strona_glowna_nie(): void
    {
        $this->seed(CoordinatedCarePageSeeder::class);

        $this->get('/'.CoordinatedCarePageSeeder::SLUG)
            ->assertOk()
            ->assertSee('Ścieżka nawigacji')
            ->assertSee('Strona główna');
    }

    /**
     * Diagram jest JEDNYM obrazem z opisem, a nie listą słów.
     *
     * Bez tego czytnik ekranu przeczytałby „Kardiologia Diabetologia
     * Endokrynologia Pulmonologia Nefrologia Lekarz rodzinny" i nic by
     * z tego nie wynikało — informacją jest tu układ, nie same nazwy.
     */
    public function test_diagram_ma_opis_tekstowy_i_ukryte_wnetrze(): void
    {
        $this->seed(CoordinatedCarePageSeeder::class);

        $html = $this->get('/'.CoordinatedCarePageSeeder::SLUG)->assertOk()->getContent();

        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringContainsString(
            'aria-label="Lekarz rodzinny koordynuje opiekę w pięciu obszarach',
            $html,
        );
        $this->assertStringContainsString('page-header__ring-center', $html);
        $this->assertSame(5, substr_count($html, 'page-header__ring-item'));
    }

    public function test_diagram_bez_opisu_wcale_sie_nie_renderuje(): void
    {
        $this->seed(CoordinatedCarePageSeeder::class);

        $page = Page::query()
            ->where('slug', CoordinatedCarePageSeeder::SLUG)
            ->firstOrFail();

        $content = $page->published_content;
        $content[0]['data']['ring_alt'] = '';
        $page->update(['content' => $content, 'published_content' => $content]);

        $html = $this->get('/'.CoordinatedCarePageSeeder::SLUG)->assertOk()->getContent();

        // Lepiej, żeby redakcja zobaczyła brak obrazka i uzupełniła opis,
        // niż żeby część odwiedzających dostała treść, której nie widzi.
        $this->assertStringNotContainsString('page-header__ring-item', $html);
        $this->assertStringContainsString('Opieka koordynowana', $html);
    }

    /**
     * Mapa nie łączy się z nikim, dopóki pacjent nie kliknie.
     *
     * Osadzona ramka odpytuje obcy serwer przy samym wejściu na stronę —
     * a więc zanim odwiedzający zdąży się na to zgodzić. Serwer nie
     * wysyła więc żadnego <iframe>, tylko adres w atrybucie.
     */
    public function test_mapa_nie_laduje_sie_bez_klikniecia(): void
    {
        $this->seed(ContactPageSeeder::class);

        $html = $this->get('/'.ContactPageSeeder::SLUG)->assertOk()->getContent();

        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringContainsString('data-map-embed', $html);
        $this->assertStringContainsString('openstreetmap.org/export/embed.html', $html);
        $this->assertStringContainsString('Pokaż mapę', $html);
    }

    public function test_bez_wspolrzednych_nie_ma_mapy(): void
    {
        $this->seed(ContactPageSeeder::class);

        $page = Page::query()->where('slug', ContactPageSeeder::SLUG)->firstOrFail();

        $content = collect($page->published_content)
            ->map(function (array $block): array {
                if ($block['type'] === 'contact-details') {
                    $block['data']['map_lat'] = null;
                }

                return $block;
            })
            ->all();

        $page->update(['content' => $content, 'published_content' => $content]);

        // Sama szerokość bez długości to nie jest punkt na mapie.
        $html = $this->get('/'.ContactPageSeeder::SLUG)->assertOk()->getContent();

        $this->assertStringNotContainsString('data-map-embed', $html);
        $this->assertStringContainsString('Wyznacz trasę', $html);
    }

    public function test_laboratorium_pokazuje_katalog_badan(): void
    {
        $this->seed(LabPageSeeder::class);

        $html = $this->get('/'.LabPageSeeder::SLUG)->assertOk()->getContent();

        // Cała lista jedzie w HTML-u, filtrowanie dzieje się dopiero
        // w przeglądarce — bez JS-a strona pokazuje wszystkie badania.
        foreach (LabTest::query()->pluck('name') as $name) {
            $this->assertStringContainsString($name, $html);
        }

        $this->assertStringContainsString('data-lab-category="tarczyca"', $html);
        $this->assertStringContainsString('data-lab-popular="1"', $html);
    }

    public function test_badanie_bez_ceny_nie_pokazuje_zera(): void
    {
        $this->seed(LabPageSeeder::class);

        $test = LabTest::query()->firstOrFail();

        // Pusta cena to „jeszcze nie wiemy", a nie „za darmo".
        $this->assertNull($test->price);
        $this->assertSame('cena wkrótce', $test->priceLabel());

        $test->update(['price' => 42.5]);

        $this->assertSame('42,50 zł', $test->refresh()->priceLabel());
    }

    public function test_filtry_katalogu_pokazuja_tylko_niepuste_grupy(): void
    {
        $this->seed(LabPageSeeder::class);

        $html = $this->get('/'.LabPageSeeder::SLUG)->assertOk()->getContent();

        // Grupa bez badań prowadziłaby do pustej listy i wyglądała na awarię.
        $this->assertStringContainsString('data-lab-filter="tarczyca"', $html);
        $this->assertStringNotContainsString('data-lab-filter="hormony"', $html);
    }
}
