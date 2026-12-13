<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Menus\Menu;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mapa strony: hierarchia, każda strona raz, poprawne nagłówki, bez szkiców.
 */
final class SiteMapBlockTest extends TestCase
{
    use RefreshDatabase;

    public function test_przypiete_strony_sa_zagniezdzona_lista_pod_strona_nadrzedna(): void
    {
        $poradnie = $this->page('poradnie-specjalistyczne', 'Poradnie specjalistyczne');
        $kardio = $this->page('poradnia-kardiologiczna', 'Poradnia Kardiologiczna');
        $this->menu('main', [$this->pageItem($poradnie, 'Poradnie specjalistyczne')]);
        $this->siteMap(attach: [['parent' => $poradnie->id, 'pages' => [$kardio->id]]]);

        $xpath = $this->xpath();

        $this->assertSame(
            ['Poradnia Kardiologiczna'],
            $this->texts($xpath, '//nav[.//h3/a[normalize-space(.)="Poradnie specjalistyczne"]]/ul/li/a'),
        );
        $this->assertSame(0, $xpath->query('//nav[.//h3[normalize-space(.)="Pozostałe strony"]]//a[.="Poradnia Kardiologiczna"]')->length);
    }

    public function test_kazda_strona_wystepuje_w_mapie_raz(): void
    {
        $kontakt = $this->page('kontakt', 'Kontakt');
        $this->menu('main', [
            $this->pageItem($kontakt, 'Kontakt'),
            ['link' => ['type' => 'url', 'url' => '/mapa-strony', 'label' => 'Mapa strony', 'new_tab' => false], 'children' => []],
        ]);
        $this->menu('footer', [
            ['link' => ['type' => 'url', 'url' => '/kontakt', 'label' => 'Kontakt (stopka)', 'new_tab' => false], 'children' => []],
        ]);
        $this->siteMap(groups: [['menu' => 'main', 'title' => 'Menu główne'], ['menu' => 'footer', 'title' => 'Stopka']]);

        $xpath = $this->xpath();

        $this->assertSame(1, $xpath->query('//main//a[contains(@href, "/kontakt")]')->length);
        $this->assertSame(1, $xpath->query('//main//a[contains(@href, "/mapa-strony")]')->length);
        $this->assertSame(0, $xpath->query('//main//h2[.="Stopka"]')->length, 'Grupa pusta po odsianiu powtórzeń nie powinna zostać.');
    }

    public function test_bez_strony_nadrzednej_przypiete_strony_trafiaja_do_pozostalych(): void
    {
        $poradnie = $this->page('poradnie-specjalistyczne', 'Poradnie specjalistyczne', PageStatus::Draft);
        $kardio = $this->page('poradnia-kardiologiczna', 'Poradnia Kardiologiczna');
        $this->menu('main', []);
        $this->siteMap(attach: [['parent' => $poradnie->id, 'pages' => [$kardio->id]]]);

        $xpath = $this->xpath();

        $this->assertSame(1, $xpath->query('//nav[.//h3[normalize-space(.)="Pozostałe strony"]]//a[.="Poradnia Kardiologiczna"]')->length);
    }

    public function test_szkic_nie_pojawia_sie_nigdzie_a_po_publikacji_pojawia_sie_sam(): void
    {
        $poradnie = $this->page('poradnie-specjalistyczne', 'Poradnie specjalistyczne');
        $rodo = $this->page('rodo', 'Klauzula RODO', PageStatus::Draft);
        $etr = $this->page('tekst-latwy-do-czytania', 'Tekst łatwy do czytania', PageStatus::Draft);
        $this->menu('main', [$this->pageItem($poradnie, 'Poradnie specjalistyczne'), $this->pageItem($rodo, 'Klauzula RODO')]);
        $this->siteMap(attach: [['parent' => $poradnie->id, 'pages' => [$etr->id]]]);

        $this->assertSame(0, $this->xpath()->query('//main//a[.="Klauzula RODO" or .="Tekst łatwy do czytania"]')->length);

        $rodo->update(['status' => PageStatus::Published]);
        $etr->update(['status' => PageStatus::Published]);
        $xpath = $this->xpath();

        $this->assertSame(1, $xpath->query('//main//a[.="Klauzula RODO"]')->length);
        $this->assertSame(1, $xpath->query('//nav[.//h3/a[normalize-space(.)="Poradnie specjalistyczne"]]/ul/li/a[.="Tekst łatwy do czytania"]')->length);
    }

    /**
     * Mapa jako pierwszy blok ma h1, więc grupy są h2. Za nagłówkiem strony
     * mapa ma h2, a grupy h3. Listy zagnieżdżone nie dokładają nagłówków.
     */
    public function test_naglowki_grup_schodza_o_jeden_poziom_pod_naglowek_mapy(): void
    {
        $poradnie = $this->page('poradnie-specjalistyczne', 'Poradnie specjalistyczne');
        $kardio = $this->page('poradnia-kardiologiczna', 'Poradnia Kardiologiczna');
        $this->menu('main', [$this->pageItem($poradnie, 'Poradnie specjalistyczne')]);
        $attach = [['parent' => $poradnie->id, 'pages' => [$kardio->id]]];

        $this->siteMap(attach: $attach, withHeader: false);
        $first = $this->xpath();

        $this->assertSame(1, $first->query('//section[contains(@class, "site-map")]//h1')->length);
        $this->assertSame(['Poradnie specjalistyczne', 'Pozostałe strony'], $this->texts($first, '//section[contains(@class, "site-map")]//h2'));
        $this->assertSame(0, $first->query('//section[contains(@class, "site-map")]//h3|//section[contains(@class, "site-map")]//ul//h2')->length);

        $this->siteMap(attach: $attach, withHeader: true);
        $second = $this->xpath();

        $this->assertSame(['Wszystkie strony'], $this->texts($second, '//section[contains(@class, "site-map")]//h2'));
        $this->assertSame(['Poradnie specjalistyczne', 'Pozostałe strony'], $this->texts($second, '//section[contains(@class, "site-map")]//h3'));
    }

    public function test_sama_mapa_jest_oznaczona_jako_biezaca_strona(): void
    {
        $this->menu('main', []);
        $this->siteMap();

        $xpath = $this->xpath();

        $this->assertSame(['Mapa strony'], $this->texts($xpath, '//main//a[@aria-current="page"]'));
    }

    /**
     * Strona z podstronami dostaje własną kartę z tytułem-odnośnikiem,
     * a pozycje bez podstron zostają razem w karcie z tytułem z panelu.
     */
    public function test_strona_z_podstronami_ma_wlasna_karte_a_reszta_zostaje_w_grupie(): void
    {
        $poradnie = $this->page('poradnie-specjalistyczne', 'Poradnie specjalistyczne');
        $kardio = $this->page('poradnia-kardiologiczna', 'Poradnia Kardiologiczna');
        $kontakt = $this->page('kontakt', 'Kontakt');
        $this->menu('main', [$this->pageItem($poradnie, 'Poradnie specjalistyczne'), $this->pageItem($kontakt, 'Kontakt')]);
        $this->siteMap(
            groups: [['menu' => 'main', 'title' => 'Najważniejsze strony', 'icon' => 'heart']],
            attach: [['parent' => $poradnie->id, 'pages' => [$kardio->id], 'icon' => 'stethoscope']],
        );

        $xpath = $this->xpath();

        $this->assertSame(['Kontakt'], $this->texts($xpath, '//nav[.//h3[normalize-space(.)="Najważniejsze strony"]]/ul/li/a'));
        $this->assertSame(
            url('/poradnie-specjalistyczne'),
            $xpath->query('//nav[contains(@class, "site-map__card")]//h3/a[normalize-space(.)="Poradnie specjalistyczne"]')->item(0)?->getAttribute('href'),
        );
        $this->assertSame(0, $xpath->query('//nav[contains(@class, "site-map__card")]//li/a[normalize-space(.)="Poradnie specjalistyczne"]')->length);
        $this->assertSame(1, $xpath->query('//nav[.//h3/a[normalize-space(.)="Poradnie specjalistyczne"]]//*[name()="svg" and contains(@class, "icon")]')->length);
    }

    public function test_dluga_karta_zajmuje_dwie_kolumny_z_lista_na_dwie(): void
    {
        $poradnie = $this->page('poradnie-specjalistyczne', 'Poradnie specjalistyczne');
        $ids = collect(range(1, 8))->map(fn (int $i): int => $this->page('poradnia-'.$i, 'Poradnia '.$i)->id)->all();
        $this->menu('main', [$this->pageItem($poradnie, 'Poradnie specjalistyczne')]);
        $this->siteMap(attach: [['parent' => $poradnie->id, 'pages' => $ids]]);

        $card = $this->xpath()->query('//nav[.//h3/a[normalize-space(.)="Poradnie specjalistyczne"]]')->item(0);

        $this->assertStringContainsString('site-map__card--wide', (string) $card?->getAttribute('class'));
        $this->assertStringContainsString('site-map__list--split', (string) $card?->getElementsByTagName('ul')->item(0)?->getAttribute('class'));
    }

    public function test_tytul_grupy_pozostalych_stron_pochodzi_z_panelu(): void
    {
        $this->menu('main', []);
        $this->siteMap(restTitle: 'Inne strony');

        $this->assertSame(['Inne strony'], $this->texts($this->xpath(), '//section[contains(@class, "site-map")]//h3'));
    }

    /** @param array<int, array<string, mixed>> $items */
    private function menu(string $handle, array $items): void
    {
        Menu::query()->create(['handle' => $handle, 'name' => $handle, 'items' => $items]);
    }

    /** @return array<string, mixed> */
    private function pageItem(Page $page, string $label): array
    {
        return [
            'link' => ['type' => 'page', 'page_id' => $page->id, 'label' => $label, 'new_tab' => false],
            'children' => [],
        ];
    }

    private function page(string $slug, string $title, PageStatus $status = PageStatus::Published): Page
    {
        $content = [['type' => 'page-header', 'data' => ['heading' => $title]]];

        return Page::query()->create([
            'title' => $title,
            'slug' => $slug,
            'status' => $status,
            'published_at' => now()->subDay(),
            'content' => $content,
            'published_content' => $content,
        ]);
    }

    /**
     * @param  array<int, array<string, string>>|null  $groups
     * @param  array<int, array<string, mixed>>  $attach
     */
    private function siteMap(?array $groups = null, array $attach = [], bool $withHeader = true, ?string $restTitle = null): void
    {
        $content = [
            ...($withHeader ? [['type' => 'page-header', 'data' => ['heading' => 'Mapa strony']]] : []),
            ['type' => 'site-map', 'data' => [
                'heading' => 'Wszystkie strony',
                'groups' => $groups ?? [['menu' => 'main', 'title' => 'Menu główne']],
                'attach' => $attach,
                'rest' => true,
                'rest_title' => $restTitle,
            ]],
        ];

        Page::query()->updateOrCreate(['slug' => 'mapa-strony'], [
            'title' => 'Mapa strony',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
            'published_content' => $content,
        ]);
    }

    private function xpath(): DOMXPath
    {
        $html = $this->get('/mapa-strony')->assertOk()->getContent();

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    /** @return array<int, string> */
    private function texts(DOMXPath $xpath, string $query): array
    {
        $texts = [];

        foreach ($xpath->query($query) as $node) {
            $texts[] = trim($node->textContent);
        }

        return $texts;
    }
}
