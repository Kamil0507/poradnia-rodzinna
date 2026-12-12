<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Deklaracja dostępności według Warunków technicznych publikacji (wersja 2.0):
 * identyfikatory a11y-*, zapis dat, obowiązkowe brzmienie i struktura nagłówków.
 */
final class AccessibilityStatementBlockTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelna_deklaracja_ma_kazdy_identyfikator_wzoru_dokladnie_raz(): void
    {
        $this->publish([$this->statement()]);

        $xpath = $this->xpath();

        foreach ([
            'a11y-wstep', 'a11y-podmiot', 'a11y-zakres', 'a11y-url',
            'a11y-data-publikacja', 'a11y-data-aktualizacja', 'a11y-status', 'a11y-ocena',
            'a11y-kontakt', 'a11y-email', 'a11y-telefon', 'a11y-procedura',
            'a11y-data-sporzadzenie', 'a11y-data-przeglad', 'a11y-aplikacje',
            'a11y-architektura', 'a11y-architektura-url', 'a11y-komunikacja',
        ] as $id) {
            $this->assertSame(1, $xpath->query('//*[@id="'.$id.'"]')->length, "Identyfikator {$id} nie występuje dokładnie raz.");
        }

        $this->assertSame('Poradnia Rodzinna', $this->text($xpath, '//span[@id="a11y-podmiot"]'));
        $this->assertSame('strony internetowej', $this->text($xpath, '//span[@id="a11y-zakres"]'));
        $this->assertSame('https://poradniarodzinna.eu', $xpath->query('//a[@id="a11y-url"]')->item(0)->getAttribute('href'));
        $this->assertSame('Jana Kowalskiego', $this->text($xpath, '//span[@id="a11y-kontakt"]'));
        $this->assertSame('mailto:dostepnosc@example.com', $xpath->query('//a[@id="a11y-email"]')->item(0)->getAttribute('href'));
        $this->assertSame('tel:+48846642249', $xpath->query('//a[@id="a11y-telefon"]')->item(0)->getAttribute('href'));
        $this->assertSame(1, $xpath->query('//section[@id="a11y-procedura"]//a[@href="https://bip.brpo.gov.pl/"]')->length);
    }

    public function test_daty_sa_w_znaczniku_time_z_zapisem_rrrr_mm_dd_i_miesiacem_slownie(): void
    {
        $this->publish([$this->statement()]);

        $xpath = $this->xpath();
        $daty = [];

        foreach (['publikacja', 'aktualizacja', 'sporzadzenie', 'przeglad'] as $rodzaj) {
            $time = $xpath->query('//time[@id="a11y-data-'.$rodzaj.'"]')->item(0);
            $daty[$rodzaj] = [$time?->getAttribute('datetime'), trim((string) $time?->textContent)];
        }

        $this->assertSame([
            'publikacja' => ['2026-12-09', '9 grudnia 2026 r.'],
            'aktualizacja' => ['2026-12-12', '12 grudnia 2026 r.'],
            'sporzadzenie' => ['2026-12-12', '12 grudnia 2026 r.'],
            'przeglad' => ['2026-12-10', '10 grudnia 2026 r.'],
        ], $daty);
    }

    public function test_jako_jedyny_blok_ma_tytul_h1_i_obowiazkowe_sekcje_o_poziom_nizej(): void
    {
        $this->publish([$this->statement()]);

        $xpath = $this->xpath();

        $this->assertSame('Deklaracja dostępności', $this->text($xpath, '//main//h1'));
        $this->assertSame([
            'Stan dostępności cyfrowej',
            'Niedostępne treści',
            'Przygotowanie deklaracji dostępności',
            'Udogodnienia, ograniczenia i inne informacje',
            'Skróty klawiszowe',
            'Informacje zwrotne i dane kontaktowe',
            'Obsługa wniosków i skarg związanych z dostępnością',
            'Pozostałe informacje',
        ], $this->texts($xpath, '//main//h2'));
        $this->assertSame([
            'Niezgodność z załącznikiem',
            'Treści nieobjęte przepisami',
            'Nadmierne koszty',
            'Aplikacje mobilne',
            'Dostępność architektoniczna',
            'Dostępność komunikacyjno-informacyjna',
        ], $this->texts($xpath, '//main//h3'));
        $this->assertSame(['Siedziba główna — ul. Janusza Petera 3'], $this->texts($xpath, '//section[@id="a11y-architektura"]//h4'));
    }

    public function test_pod_innym_blokiem_tytul_schodzi_do_h2_a_sekcje_do_h3(): void
    {
        $this->publish([
            ['type' => 'page-header', 'data' => ['heading' => 'Dostępność']],
            $this->statement(),
        ]);

        $xpath = $this->xpath();

        $this->assertSame('Deklaracja dostępności', $this->text($xpath, '//section[contains(@class, "a11y-statement")]//h2'));
        $this->assertContains('Stan dostępności cyfrowej', $this->texts($xpath, '//main//h3'));
        $this->assertContains('Dostępność architektoniczna', $this->texts($xpath, '//main//h4'));
    }

    public function test_zdanie_o_czesciowej_zgodnosci_ma_brzmienie_ze_wzoru_z_wybranym_powodem(): void
    {
        $this->publish([$this->statement(['status' => 'partial', 'status_reason' => 'nonconformities'])]);

        $this->assertSame(
            'Ta strona internetowa jest częściowo zgodna z załącznikiem do ustawy o dostępności cyfrowej '
                .'z dnia 4 kwietnia 2019 r. o dostępności cyfrowej stron internetowych i aplikacji mobilnych '
                .'podmiotów publicznych z powodu niezgodności wymienionych poniżej.',
            $this->text($this->xpath(), '//p[@id="a11y-status"]'),
        );
    }

    public function test_pelna_zgodnosc_bez_opisanych_bledow_nie_pokazuje_sekcji_niedostepnych_tresci(): void
    {
        $this->publish([$this->statement([
            'status' => 'full',
            'nonconformities' => null,
            'exclusions' => null,
            'excessive_costs' => '',
            'cost_assessment_url' => '',
        ])]);

        $xpath = $this->xpath();

        $this->assertSame(
            'Ta strona internetowa jest w pełni zgodna z załącznikiem do ustawy o dostępności cyfrowej '
                .'z dnia 4 kwietnia 2019 r. o dostępności cyfrowej stron internetowych i aplikacji mobilnych '
                .'podmiotów publicznych.',
            $this->text($xpath, '//p[@id="a11y-status"]'),
        );
        $this->assertNotContains('Niedostępne treści', $this->texts($xpath, '//main//h2'));
        $this->assertSame(0, $xpath->query('//*[@id="a11y-ocena"]')->length);
    }

    public function test_opcjonalne_elementy_bez_tresci_nie_zostawiaja_pustych_identyfikatorow(): void
    {
        $this->publish([$this->statement([
            'apps' => [],
            'reviewed_on' => null,
            'architecture_url' => '',
        ])]);

        $xpath = $this->xpath();

        $this->assertSame(0, $xpath->query('//*[@id="a11y-aplikacje"]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="a11y-data-przeglad"]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="a11y-architektura-url"]')->length);
    }

    /**
     * Treść zapisana z pominięciem panelu (albo sprzed walidacji) nie może
     * zostawić odnośnika bez celu ani pustej listy dat.
     */
    public function test_brak_adresu_dat_i_kontaktu_nie_zostawia_pustych_elementow(): void
    {
        $this->publish([$this->statement([
            'site_url' => '',
            'site_label' => '',
            'published_on' => null,
            'updated_on' => null,
            'prepared_on' => null,
            'reviewed_on' => null,
            'contact_email' => '',
        ])]);

        $xpath = $this->xpath();

        $this->assertSame(url('/'), $xpath->query('//a[@id="a11y-url"]')->item(0)->getAttribute('href'));
        $this->assertSame(0, $xpath->query('//main//a[@href="" or @href="mailto:"]')->length);
        $this->assertSame(0, $xpath->query('//main//ul[not(li)]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="a11y-email"]')->length);
        $this->assertSame(
            'Wszystkie problemy z dostępnością cyfrową tej strony internetowej możesz zgłosić do Jana Kowalskiego — telefonicznie 84 664 22 49.',
            $this->text($xpath, '//p[span[@id="a11y-kontakt"]]'),
        );
    }

    public function test_panel_wymaga_adresu_strony_i_obu_dat_strony(): void
    {
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel('admin');

        $page = Page::query()->create([
            'title' => 'Deklaracja dostępności',
            'slug' => 'deklaracja-dostepnosci',
            'status' => PageStatus::Draft,
            'content' => [$this->statement(['site_url' => '', 'published_on' => null, 'updated_on' => null])],
        ]);

        $bledy = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->call('save')
            ->assertHasErrors()
            ->errors();

        $this->assertSame(3, count(array_filter(
            $bledy->keys(),
            fn (string $klucz): bool => (bool) preg_match('/\.data\.(site_url|published_on|updated_on)$/', $klucz),
        )));
    }

    public function test_adres_inny_niz_http_nie_trafia_do_odnosnika(): void
    {
        $this->publish([$this->statement(['report_label' => 'Raport', 'report_url' => 'javascript:alert(1)'])]);

        $this->assertSame(0, $this->xpath()->query('//a[starts-with(@href, "javascript:")]')->length);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function statement(array $overrides = []): array
    {
        return ['type' => 'accessibility-statement', 'data' => [
            'entity' => 'Poradnia Rodzinna',
            'site_url' => 'https://poradniarodzinna.eu',
            'site_label' => 'poradniarodzinna.eu',
            'published_on' => '2026-12-09',
            'updated_on' => '2026-12-12',
            'status' => 'partial',
            'status_reason' => 'both',
            'nonconformities' => '<ul><li>Mapa dojazdu nie ma opisu tekstowego.</li></ul>',
            'exclusions' => '<p>Mapy są wyłączone z obowiązku.</p>',
            'excessive_costs' => 'Wirtualny spacer nie jest dostępny.',
            'cost_assessment_label' => 'Analiza kosztów',
            'cost_assessment_url' => 'https://poradniarodzinna.eu/analiza.pdf',
            'prepared_on' => '2026-12-12',
            'reviewed_on' => '2026-12-10',
            'method' => 'self',
            'extras' => '<p>Trzy stopnie powiększenia tekstu.</p>',
            'shortcuts' => 'Standardowe skróty klawiszowe.',
            'contact_name' => 'Jana Kowalskiego',
            'contact_email' => 'dostepnosc@example.com',
            'contact_phone' => '84 664 22 49',
            'complaint_recipient' => '<ul><li>Kierownik placówki</li></ul>',
            'apps' => [['name' => 'Aplikacja', 'url' => 'https://play.google.com/store/apps/details?id=x']],
            'buildings' => [['heading' => 'Siedziba główna — ul. Janusza Petera 3', 'description' => '<p>Wejście z podjazdem.</p>']],
            'architecture_label' => 'Szczegółowy opis budynku',
            'architecture_url' => 'https://poradniarodzinna.eu/budynek',
            'communication' => '<p>Tłumacz PJM nie jest dostępny.</p>',
            ...$overrides,
        ]];
    }

    /** @param array<int, array<string, mixed>> $content */
    private function publish(array $content): Page
    {
        return Page::query()->create([
            'title' => 'Deklaracja dostępności',
            'slug' => 'deklaracja-dostepnosci',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
        ]);
    }

    private function xpath(): DOMXPath
    {
        $html = $this->get('/deklaracja-dostepnosci')->assertOk()->getContent();

        $document = new DOMDocument;
        $poprzednie = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($poprzednie);

        return new DOMXPath($document);
    }

    private function text(DOMXPath $xpath, string $query): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $xpath->query($query)->item(0)?->textContent));
    }

    /** @return array<int, string> */
    private function texts(DOMXPath $xpath, string $query): array
    {
        $texts = [];

        foreach ($xpath->query($query) as $node) {
            $texts[] = trim((string) preg_replace('/\s+/u', ' ', $node->textContent));
        }

        return $texts;
    }
}
