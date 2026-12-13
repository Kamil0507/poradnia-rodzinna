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
 * Hierarchia stron z przypięć w mapie strony: okruszki, BreadcrumbList
 * i podświetlenie rodzica w menu głównym mówią to samo.
 */
final class PageHierarchyTest extends TestCase
{
    use RefreshDatabase;

    public function test_podstrona_poradni_ma_trzy_poziomy_okruszkow(): void
    {
        $this->clinicStructure();

        $xpath = $this->xpath('/poradnia-kardiologiczna');

        $this->assertSame(
            ['Strona główna', 'Poradnie specjalistyczne', 'Poradnia Kardiologiczna'],
            $this->texts($xpath, '//nav[@aria-label="Ścieżka nawigacji"]//li'),
        );
        $this->assertSame(
            url('/poradnie-specjalistyczne'),
            $xpath->query('//nav[@aria-label="Ścieżka nawigacji"]//li[2]/a')->item(0)?->getAttribute('href'),
        );
    }

    public function test_przygotowanie_do_usg_lezy_pod_dla_pacjenta(): void
    {
        $this->clinicStructure();

        $this->assertSame(
            ['Strona główna', 'Dla pacjenta', 'Przygotowanie do badania USG jamy brzusznej'],
            $this->texts($this->xpath('/przygotowanie-do-usg'), '//nav[@aria-label="Ścieżka nawigacji"]//li'),
        );
    }

    public function test_breadcrumb_list_w_json_ld_zgadza_sie_z_okruszkami(): void
    {
        $this->clinicStructure();

        $html = $this->get('/poradnia-kardiologiczna')->assertOk()->getContent();
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);
        $graph = json_decode(trim($matches[1]), true);
        $breadcrumb = collect($graph['@graph'])->firstWhere('@type', 'BreadcrumbList')
            ?? collect($graph['@graph'])->pluck('breadcrumb')->filter()->first();

        $this->assertSame(
            [
                [1, 'Strona główna', url('/')],
                [2, 'Poradnie specjalistyczne', url('/poradnie-specjalistyczne')],
                [3, 'Poradnia Kardiologiczna', url('/poradnia-kardiologiczna')],
            ],
            array_map(
                static fn (array $item): array => [$item['position'], $item['name'], $item['item']],
                $breadcrumb['itemListElement'],
            ),
        );
    }

    public function test_rodzic_w_menu_glownym_jest_podswietlony_jako_sekcja(): void
    {
        $this->clinicStructure();

        $xpath = $this->xpath('/poradnia-kardiologiczna');
        $parent = $xpath->query('//nav[@aria-label="Menu główne"]//a[normalize-space(.)="Poradnie specjalistyczne"]')->item(0);

        $this->assertSame('true', $parent?->getAttribute('aria-current'));
        $this->assertStringContainsString('is-current', (string) $parent?->getAttribute('class'));
        $this->assertSame(0, $xpath->query('//nav[@aria-label="Menu główne"]//a[@aria-current="page"]')->length);
    }

    public function test_strona_bez_rodzica_zostaje_bez_zmian(): void
    {
        $this->clinicStructure();

        $xpath = $this->xpath('/dla-pacjenta');

        $this->assertSame(['Strona główna', 'Dla pacjenta'], $this->texts($xpath, '//nav[@aria-label="Ścieżka nawigacji"]//li'));
        $this->assertSame(0, $xpath->query('//*[@aria-current="true"]')->length);
        $this->assertSame(
            'page',
            $xpath->query('//nav[@aria-label="Menu główne"]//a[normalize-space(.)="Dla pacjenta"]')->item(0)?->getAttribute('aria-current'),
        );
    }

    public function test_petla_w_przypieciach_nie_zawiesza_strony(): void
    {
        $a = $this->page('strona-a', 'Strona A');
        $b = $this->page('strona-b', 'Strona B');
        $this->siteMap([['parent' => $a->id, 'pages' => [$b->id]], ['parent' => $b->id, 'pages' => [$a->id]]]);

        $this->assertSame(
            ['Strona główna', 'Strona B', 'Strona A'],
            $this->texts($this->xpath('/strona-a'), '//nav[@aria-label="Ścieżka nawigacji"]//li'),
        );
    }

    public function test_rodzic_w_szkicu_nie_pojawia_sie_w_okruszkach(): void
    {
        $parent = $this->page('poradnie-specjalistyczne', 'Poradnie specjalistyczne', PageStatus::Draft);
        $child = $this->page('poradnia-kardiologiczna', 'Poradnia Kardiologiczna');
        $this->siteMap([['parent' => $parent->id, 'pages' => [$child->id]]]);

        $this->assertSame(
            ['Strona główna', 'Poradnia Kardiologiczna'],
            $this->texts($this->xpath('/poradnia-kardiologiczna'), '//nav[@aria-label="Ścieżka nawigacji"]//li'),
        );
    }

    /** Ten sam układ co w produkcji: 9 poradni pod listą poradni, USG pod „Dla pacjenta”. */
    private function clinicStructure(): void
    {
        $this->page((string) config('cms.home_slug'), 'Strona główna');
        $poradnie = $this->page('poradnie-specjalistyczne', 'Poradnie specjalistyczne');
        $kardio = $this->page('poradnia-kardiologiczna', 'Poradnia Kardiologiczna');
        $pacjent = $this->page('dla-pacjenta', 'Dla pacjenta');
        $usg = $this->page('przygotowanie-do-usg', 'Przygotowanie do badania USG jamy brzusznej');

        Menu::query()->create(['handle' => 'main', 'name' => 'Menu główne', 'items' => [
            $this->menuItem($poradnie, 'Poradnie specjalistyczne'),
            $this->menuItem($pacjent, 'Dla pacjenta'),
        ]]);

        $this->siteMap([
            ['parent' => $poradnie->id, 'pages' => [$kardio->id]],
            ['parent' => $pacjent->id, 'pages' => [$usg->id]],
        ]);
    }

    /** @param array<int, array{parent: int, pages: array<int, int>}> $attach */
    private function siteMap(array $attach): void
    {
        $this->page('mapa-strony', 'Mapa strony', content: [
            ['type' => 'site-map', 'data' => [
                'heading' => 'Mapa strony',
                'groups' => [['menu' => 'main', 'title' => 'Menu główne']],
                'attach' => $attach,
            ]],
        ]);
    }

    /** @return array<string, mixed> */
    private function menuItem(Page $page, string $label): array
    {
        return ['link' => ['type' => 'page', 'page_id' => $page->id, 'label' => $label, 'new_tab' => false], 'children' => []];
    }

    /** @param array<int, array<string, mixed>>|null $content */
    private function page(string $slug, string $title, PageStatus $status = PageStatus::Published, ?array $content = null): Page
    {
        $content ??= [['type' => 'page-header', 'data' => ['heading' => $title]]];

        return Page::query()->create([
            'title' => $title,
            'slug' => $slug,
            'status' => $status,
            'published_at' => now()->subDay(),
            'content' => $content,
            'published_content' => $content,
        ]);
    }

    private function xpath(string $url): DOMXPath
    {
        $html = $this->get($url)->assertOk()->getContent();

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
            $texts[] = trim(preg_replace('/\s+/', ' ', $node->textContent) ?? '');
        }

        return $texts;
    }
}
