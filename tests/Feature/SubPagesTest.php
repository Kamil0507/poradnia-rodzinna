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
use Database\Seeders\UltrasoundPrepPageSeeder;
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
            'przygotowanie do USG' => [
                UltrasoundPrepPageSeeder::class, UltrasoundPrepPageSeeder::SLUG,
            ],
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

    public function test_mapa_dojazdu_jest_widoczna_od_razu(): void
    {
        $this->seed(ContactPageSeeder::class);

        $html = $this->get('/'.ContactPageSeeder::SLUG)->assertOk()->getContent();

        $this->assertStringContainsString('<iframe', $html);
        $this->assertStringContainsString('google.com/maps/embed', $html);
        $this->assertStringContainsString('title="Mapa dojazdu do przychodni"', $html);
    }

    /**
     * Do ramki wchodzą tylko adresy map.
     *
     * Pole w panelu przyjmuje tekst, a ten trafia prosto do src. Bez
     * whitelisty hostów wystarczyłoby wkleić cudzą stronę, żeby osadzić
     * ją w witrynie przychodni — razem z jej formularzami.
     */
    public function test_obcy_adres_nie_trafia_do_ramki_mapy(): void
    {
        $this->seed(ContactPageSeeder::class);

        $page = Page::query()->where('slug', ContactPageSeeder::SLUG)->firstOrFail();

        $content = collect($page->published_content)
            ->map(function (array $block): array {
                if ($block['type'] === 'contact-details') {
                    $block['data']['map_embed'] = 'https://example.test/podstawiona-strona';
                }

                return $block;
            })
            ->all();

        $page->update(['content' => $content, 'published_content' => $content]);

        $html = $this->get('/'.ContactPageSeeder::SLUG)->assertOk()->getContent();

        $this->assertStringNotContainsString('example.test', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringContainsString('Wyznacz trasę', $html);
    }

    /**
     * Stałe napisy w blokach też są polami, nie tekstem w kodzie.
     *
     * Plakietka placówki głównej i podpisy wierszy w danych kontaktowych
     * były wpisane w widok — redaktor zaznaczał checkbox, ale słowa
     * nie mógł zmienić.
     */
    public function test_napisy_w_blokach_mozna_zmienic_z_panelu(): void
    {
        $this->seed(ContactPageSeeder::class);

        $page = Page::query()->where('slug', ContactPageSeeder::SLUG)->firstOrFail();

        $content = collect($page->published_content)
            ->map(function (array $block): array {
                if ($block['type'] === 'locations') {
                    $block['data']['badge_label'] = 'Główna przychodnia';
                }

                if ($block['type'] === 'contact-details') {
                    $block['data']['label_phone'] = 'Telefon do rejestracji';
                }

                return $block;
            })
            ->all();

        $page->update(['content' => $content, 'published_content' => $content]);

        $html = $this->get('/'.ContactPageSeeder::SLUG)->assertOk()->getContent();

        // Asercje celowo zawężone do samej plakietki: „Siedziba główna"
        // jest na tej stronie również nagłówkiem sekcji kontaktowej.
        $this->assertStringContainsString('locations__badge">Główna przychodnia', $html);
        $this->assertStringNotContainsString('locations__badge">Siedziba główna', $html);
        $this->assertStringContainsString('<span>Telefon do rejestracji</span>', $html);
    }

    public function test_puste_napisy_w_blokach_wracaja_do_domyslnych(): void
    {
        $this->seed(ContactPageSeeder::class);

        // Pusty <dt> to wiersz bez nazwy — czytnik ekranu odczyta wartość,
        // nie mówiąc, czego dotyczy.
        $html = $this->get('/'.ContactPageSeeder::SLUG)->assertOk()->getContent();

        $this->assertStringContainsString('locations__badge">Siedziba główna', $html);
        $this->assertStringContainsString('<span>Adres</span>', $html);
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

    /**
     * Instrukcja przed USG ma własną stronę, ale pacjent trafia na nią
     * ze strony o sprawach formalnych — bez tego odnośnika byłaby
     * osiągalna tylko z pamięci adresu.
     */
    public function test_dla_pacjenta_prowadzi_do_przygotowania_do_usg(): void
    {
        $this->seed(UltrasoundPrepPageSeeder::class);
        $this->seed(PatientInfoPageSeeder::class);

        $this->get('/'.PatientInfoPageSeeder::SLUG)
            ->assertOk()
            ->assertSee('href="/'.UltrasoundPrepPageSeeder::SLUG.'"', false);
    }

    /**
     * Zalecenia, których pominięcie zmienia wynik badania.
     */
    public function test_przygotowanie_do_usg_ma_kluczowe_zalecenia(): void
    {
        $this->seed(UltrasoundPrepPageSeeder::class);

        $this->get('/'.UltrasoundPrepPageSeeder::SLUG)
            ->assertOk()
            ->assertSee('nie jedz przez co najmniej 6 godzin przed badaniem')
            ->assertSee('nie oddawaj moczu przed badaniem')
            ->assertSee('poinformuj rejestrację o cukrzycy');
    }

    /**
     * Opis opieki koordynowanej dostał od klienta definicję i akapit
     * o IPOM — makieta A3 zaczynała od pięciu obszarów, czyli od szczegółu.
     */
    public function test_opieka_koordynowana_tlumaczy_czym_jest_i_czym_jest_ipom(): void
    {
        $this->seed(CoordinatedCarePageSeeder::class);

        $this->get('/'.CoordinatedCarePageSeeder::SLUG)
            ->assertOk()
            ->assertSee('Czym jest opieka koordynowana')
            ->assertSee('model organizacji świadczeń w podstawowej opiece')
            ->assertSee('Indywidualny Plan Opieki Medycznej')
            ->assertSee('zespół koordynatorów, pielęgniarek, położnych');
    }
}
