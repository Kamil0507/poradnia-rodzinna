<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Blocks\UnknownBlockException;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pełny przepływ: JSON w bazie → BlockRenderer → Blade → HTML.
 */
final class PageRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_renderuje_strone_z_trzema_blokami_w_kolejnosci(): void
    {
        $contact = $this->publish('kontakt', 'Kontakt', []);
        $media = $this->mediaItem(alt: 'Biuro Creospace');

        $this->publish('o-nas', 'O nas', [
            $this->block('hero', [
                'heading' => 'O nas',
                'lead' => 'Mały zespół, duże strony.',
                'variant' => 'image_right',
                'image' => ['media_id' => $media->id],
            ]),
            $this->block('text-image', [
                'heading' => 'Jak pracujemy',
                'image_position' => 'left',
                'text' => [
                    'type' => 'doc',
                    'content' => [[
                        'type' => 'paragraph',
                        'content' => [['type' => 'text', 'text' => 'Najpierw treść, potem wygląd.']],
                    ]],
                ],
                'image' => ['media_id' => $media->id, 'alt_override' => 'Warsztat'],
            ]),
            $this->block('cta', [
                'heading' => 'Porozmawiajmy',
                'lead' => 'Wycena po rozmowie.',
                'link' => [
                    'type' => 'page',
                    'page_id' => $contact->id,
                    'label' => 'Umów rozmowę',
                    'new_tab' => false,
                ],
            ]),
        ]);

        $response = $this->get('/o-nas');

        $response->assertOk();

        $html = $response->getContent();

        // Kolejność bloków wynika z JSON, nie z kodu widoku.
        $hero = strpos($html, 'class="hero');
        $textImage = strpos($html, 'class="text-image');
        // Sekcja CTA ma przed nazwą bloku wspólną klasę .section.
        $cta = strpos($html, 'cta cta--');

        $this->assertNotFalse($hero);
        $this->assertNotFalse($textImage);
        $this->assertNotFalse($cta);
        $this->assertLessThan($textImage, $hero);
        $this->assertLessThan($cta, $textImage);

        // Warianty trafiają do HTML wyłącznie jako modyfikatory z enuma.
        // Sprawdzamy to na text-image, bo widok hero jest w tej realizacji
        // nadpisany przez projekt i nie wypisuje modyfikatora wariantu.
        $this->assertStringContainsString('text-image--left', $html);

        // Link do strony rozwiązany z page_id, nie zapisany jako URL.
        $this->assertStringContainsString('href="'.url('/kontakt').'"', $html);
        $this->assertStringContainsString('Umów rozmowę', $html);

        // Treść rich textu przeszła przez sanityzujący renderer.
        $this->assertStringContainsString('Najpierw treść, potem wygląd.', $html);

        // W obszarze treści nie ma ANI JEDNEGO skryptu. Jedyne <script>
        // na stronie to bundle Vite w <head>, nad którym klient nie ma władzy.
        $this->assertStringNotContainsString('<script', $this->mainContent($html));
    }

    public function test_pierwszy_blok_dostaje_h1_a_kolejne_h2(): void
    {
        $this->publish('o-nas', 'O nas', [
            $this->block('hero', ['heading' => 'Nagłówek pierwszy', 'variant' => 'default']),
            $this->block('cta', [
                'heading' => 'Nagłówek drugi',
                'link' => ['type' => 'url', 'url' => 'https://example.com', 'label' => 'Idź'],
            ]),
        ]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        // Semantyka wynika z pozycji bloku. Administrator nie ma tu nic do wyboru.
        $this->assertStringContainsString('Nagłówek pierwszy</h1>', $html);
        $this->assertStringContainsString('Nagłówek drugi</h2>', $html);
        $this->assertSame(1, substr_count($html, '</h1>'));
    }

    /**
     * Placówki jako pierwszy blok mają nagłówek h1, więc nazwy placówek
     * muszą być h2 — h3 przeskoczyłoby poziom w strukturze nagłówków.
     */
    public function test_nazwy_placowek_schodza_o_jeden_poziom_pod_naglowek_bloku(): void
    {
        $locations = fn (string $heading): array => $this->block('locations', [
            'heading' => $heading,
            'items' => [['name' => 'Podhorce', 'address' => 'ul. Główna 1', 'phone' => '84 000 00 00']],
        ]);

        $this->publish('placowki', 'Placówki', [$locations('Pierwszy'), $locations('Drugi')]);

        $html = $this->get('/placowki')->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/<h2 class="heading locations__name">/', $html));
        $this->assertSame(1, preg_match_all('/<h3 class="heading locations__name">/', $html));
    }

    public function test_strona_glowna_pod_wlasnym_slugiem_przekierowuje_na_stale_na_korzen(): void
    {
        $homeSlug = (string) config('cms.home_slug');
        $this->publish($homeSlug, 'Strona główna', [
            $this->block('hero', ['heading' => 'Witamy', 'variant' => 'default']),
        ]);

        $response = $this->get('/'.$homeSlug.'?utm_source=ulotka');

        $response->assertMovedPermanently();
        $response->assertRedirect(url('/').'?utm_source=ulotka');
        $this->get('/')->assertOk()->assertSee('Witamy');
    }

    public function test_obraz_dekoracyjny_ma_pusty_alt(): void
    {
        $media = $this->mediaItem(alt: 'To nie powinno trafić do HTML');

        $this->publish('o-nas', 'O nas', [
            $this->block('hero', [
                'heading' => 'O nas',
                'variant' => 'default',
                // Biblioteka ma ALT, ale obraz jest oznaczony jako
                // dekoracyjny: ImageData wymusza alt="", bo tak każe WCAG.
                'image' => ['media_id' => $media->id, 'decorative' => true],
            ]),
        ]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringContainsString('alt=""', $html);
        $this->assertStringNotContainsString('To nie powinno trafić do HTML', $html);
    }

    public function test_szkic_nie_jest_dostepny_publicznie(): void
    {
        Page::query()->create([
            'title' => 'Szkic',
            'slug' => 'szkic',
            'status' => PageStatus::Draft,
            'content' => [],
        ]);

        $this->get('/szkic')->assertNotFound();
    }

    public function test_strona_z_data_publikacji_w_przyszlosci_jest_ukryta(): void
    {
        Page::query()->create([
            'title' => 'Zaplanowana',
            'slug' => 'zaplanowana',
            'status' => PageStatus::Published,
            'published_at' => now()->addDay(),
            'content' => [],
        ]);

        $this->get('/zaplanowana')->assertNotFound();
    }

    public function test_nieznany_typ_bloku_krzyczy_lokalnie(): void
    {
        $this->publish('o-nas', 'O nas', [
            $this->block('blok-ktorego-nie-ma', ['heading' => 'x']),
        ]);

        $this->expectException(UnknownBlockException::class);

        $this->withoutExceptionHandling()->get('/o-nas');
    }

    /**
     * Pasek dostępności działa dopiero ze skryptem, więc bez niego ma
     * być niewidoczny — przycisk, który nic nie robi, jest gorszy niż
     * jego brak. Menu odwrotnie: bez skryptu zostaje rozwinięte, bo
     * strona bez nawigacji jest nie do przejścia.
     *
     * O widoczności decyduje klasa „js" ustawiana inline w <head> i CSS
     * (.js-only), a nie atrybut hidden zdejmowany po wczytaniu modułu —
     * wtedy treść skakała po załadowaniu (CLS).
     */
    public function test_strona_bez_javascriptu_ma_menu_i_nie_ma_martwych_przelacznikow(): void
    {
        $this->publish('o-nas', 'O nas', [
            $this->block('hero', ['heading' => 'O nas', 'variant' => 'default']),
        ]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringContainsString("document.documentElement.classList.add('js')", $html);
        // Zabezpieczenie: gdy moduł nie zgłosi gotowości, wraca widok bez JS.
        $this->assertStringContainsString("classList.contains('js-ready')", $html);
        $this->assertStringContainsString("document.documentElement.classList.remove('js')", $html);
        $this->assertSame(2, substr_count($html, 'class="a11y js-only"'));
        $this->assertMatchesRegularExpression('/<button[^>]*class="site-header__toggle js-only"[^>]*data-nav-toggle/s', $html);
        $this->assertDoesNotMatchRegularExpression('/<button[^>]*data-nav-toggle[^>]*\shidden[\s>]/s', $html);
        $this->assertStringContainsString('class="container site-header__nav is-open"', $html);

        // Stan przycisków jest w aria-pressed, a nie tylko w kolorze.
        $this->assertStringContainsString('aria-pressed="false"', $html);
    }

    /** Sama treść strony, bez layoutu (head, header, footer). */
    private function mainContent(string $html): string
    {
        $start = strpos($html, '<main');
        $end = strpos($html, '</main>');

        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        return substr($html, $start, $end - $start);
    }

    /** @param array<int, array<string, mixed>> $content */
    private function publish(string $slug, string $title, array $content): Page
    {
        return Page::query()->create([
            'title' => $title,
            'slug' => $slug,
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
}
