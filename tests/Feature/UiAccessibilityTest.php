<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Menus\Menu;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Settings\SettingsRepository;
use App\Cms\Support\ImageData;
use App\Cms\Support\LinkData;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class UiAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_odnosnik_pomijajacy_prowadzi_do_tresci_glownej(): void
    {
        $this->publishedPage('o-nas');

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringContainsString('<a class="skip-link" href="#main">', $html);
        $this->assertSame(1, substr_count($html, '<main id="main"'));
    }

    /**
     * Stan rozwinięcia przełącza skrypt. Serwer odpowiada za stan
     * początkowy i za to, żeby aria-controls wskazywało istniejący element.
     */
    public function test_przelacznik_menu_wskazuje_menu_i_startuje_zwiniety(): void
    {
        $this->publishedPage('o-nas');

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<button[^>]*data-nav-toggle[^>]*aria-expanded="false"[^>]*aria-controls="menu-glowne"/s',
            $html,
        );
        $this->assertStringContainsString('id="menu-glowne"', $html);
    }

    /** Pasek z telefonem i przełącznikami nie może leżeć poza landmarkami. */
    public function test_pasek_dostepnosci_nalezy_do_naglowka_strony(): void
    {
        $this->publishedPage('o-nas');

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<header'));
        $this->assertMatchesRegularExpression(
            '/<header>.*class="topbar".*class="site-header".*<\/header>/s',
            $html,
        );
    }

    public function test_grupa_rozmiaru_tekstu_bierze_nazwe_z_widocznej_etykiety(): void
    {
        $this->publishedPage('o-nas');

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringContainsString('role="group" aria-labelledby="rozmiar-tekstu"', $html);
        $this->assertStringContainsString('id="rozmiar-tekstu">Rozmiar tekstu<', $html);
    }

    public function test_ikona_bez_etykiety_jest_ukryta_przed_czytnikiem(): void
    {
        $view = $this->blade('<x-ui.icon name="phone" />');

        $view->assertSee('aria-hidden="true"', false);
        $view->assertSee('focusable="false"', false);
        $view->assertDontSee('role="img"', false);
    }

    public function test_ikona_z_etykieta_ma_dostepna_nazwe(): void
    {
        $view = $this->blade('<x-ui.icon name="phone" label="Telefon" />');

        $view->assertSee('role="img"', false);
        $view->assertSee('aria-label="Telefon"', false);
        $view->assertDontSee('aria-hidden', false);
    }

    public function test_przycisk_otwierajacy_nowa_karte_zapowiada_to_czytnikowi(): void
    {
        $view = $this->blade('<x-ui.button :link="$link" />', [
            'link' => new LinkData('Rejestracja online', 'https://example.com', newTab: true),
        ]);

        $view->assertSee('target="_blank"', false);
        $view->assertSee('Rejestracja online<span class="sr-only"> (otwiera się w nowej karcie)</span></span></a>', false);
    }

    public function test_przycisk_w_tej_samej_karcie_nie_ma_dopisku(): void
    {
        $view = $this->blade('<x-ui.button :link="$link" />', [
            'link' => new LinkData('Kontakt', '/kontakt'),
        ]);

        $view->assertDontSee('otwiera się w nowej karcie');
    }

    public function test_alt_obrazu_pochodzi_tylko_z_danych_obrazu(): void
    {
        $view = $this->blade('<x-ui.image :image="$image" alt="Nadpisany opis" />', [
            'image' => new ImageData('/zdjecie.png', '', decorative: true),
        ]);

        $view->assertSee('alt=""', false);
        $view->assertDontSee('Nadpisany opis');
    }

    public function test_profil_spolecznosciowy_w_stopce_zapowiada_nowa_karte(): void
    {
        app(SettingsRepository::class)->save([
            'socials' => [['platform' => 'Facebook', 'url' => 'https://facebook.com/poradnia']],
        ]);
        $this->publishedPage('o-nas');

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<a href="https:\/\/facebook\.com\/poradnia" target="_blank"[^>]*>\s*Facebook\s*<span class="sr-only">\s*\(otwiera się w nowej karcie\)<\/span>\s*<\/a>/u',
            $html,
        );
    }

    public function test_telefon_w_ukladzie_strony_ma_kierunkowy_kraju(): void
    {
        app(SettingsRepository::class)->save(['contact_phone' => '84 664 22 49']);
        $this->publishedPage('o-nas');

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringContainsString('href="tel:+48846642249"', $html);
        $this->assertStringNotContainsString('href="tel:846642249"', $html);
    }

    public function test_ikona_z_etykieta_ignoruje_inne_zrodla_nazwy(): void
    {
        $view = $this->blade('<x-ui.icon name="phone" label="Telefon" title="Inna" aria-labelledby="x" aria-describedby="y" />');

        $view->assertSee('aria-label="Telefon"', false);
        $view->assertDontSee('title=', false);
        $view->assertDontSee('aria-labelledby', false);
        $view->assertDontSee('aria-describedby', false);
    }

    public function test_obraz_domyslnie_laduje_sie_leniwie(): void
    {
        $view = $this->blade('<x-ui.image :image="$image" />', [
            'image' => new ImageData('/zdjecie.png', 'Opis', decorative: false),
        ]);

        $view->assertSee('loading="lazy"', false);
    }

    public function test_obraz_w_pierwszym_ekranie_laduje_sie_od_razu_bez_dublowania_atrybutu(): void
    {
        $view = $this->blade('<x-ui.image :image="$image" loading="eager" fetchpriority="high" />', [
            'image' => new ImageData('/zdjecie.png', 'Opis', decorative: false),
        ]);

        $view->assertSee('loading="eager"', false);
        $view->assertSee('fetchpriority="high"', false);
        $view->assertDontSee('loading="lazy"', false);
    }

    /**
     * Skrót z paska zawsze prowadzi na osobną stronę ETR (WCAG 3.2.3).
     * Skrypt przechwytuje tylko odnośniki do #etr na bieżącej stronie,
     * więc skrót z czystym adresem strony nigdy nie zostanie zamieniony
     * na przewinięcie do lokalnej sekcji.
     */
    public function test_skrot_do_tekstu_latwego_prowadzi_na_osobna_strone(): void
    {
        Menu::query()->create([
            'name' => 'Pasek dostępności',
            'handle' => 'pasek-dostepnosci',
            'items' => [['link' => ['type' => 'url', 'url' => '/tekst-latwy-do-czytania', 'label' => 'Tekst łatwy do czytania', 'new_tab' => false]]],
        ]);
        $this->publishedPage('o-nas');

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $links = [];

        foreach ($this->xpath($html)->query('//nav[@aria-label="Skróty dostępności"]//a') as $link) {
            /** @var DOMElement $link */
            $links[trim($link->textContent)] = $link->getAttribute('href');
        }

        $this->assertSame(['Tekst łatwy do czytania' => '/tekst-latwy-do-czytania'], $links);
    }

    /** Parsowanie DOM zamiast porównywania tekstu — formatowanie szablonu nie ma znaczenia. */
    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function publishedPage(string $slug): Page
    {
        return Page::query()->create([
            'title' => ucfirst($slug),
            'slug' => $slug,
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => [[
                'type' => 'hero',
                'data' => ['heading' => ucfirst($slug), 'variant' => 'default'],
            ]],
        ]);
    }
}
