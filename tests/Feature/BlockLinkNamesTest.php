<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dostępne nazwy odnośników i ramek w blokach Poradni — to, co czytnik
 * ekranu powie na liście odnośników, gdzie nie widać otoczenia.
 */
final class BlockLinkNamesTest extends TestCase
{
    use RefreshDatabase;

    public function test_telefon_i_email_w_danych_kontaktowych_mowia_co_zrobia(): void
    {
        $this->publish([$this->block('contact-details', [
            'heading' => 'Kontakt',
            'phone' => '84 664 22 49',
            'email' => 'rejestracja@example.com',
        ])]);

        $response = $this->get('/test');

        $response->assertOk();
        $response->assertSee('<a href="tel:+48846642249"><span class="sr-only">Zadzwoń: </span>'."84\u{00A0}664\u{00A0}22\u{00A0}49</a>", escape: false);
        $response->assertSee('<a href="mailto:rejestracja@example.com"><span class="sr-only">Napisz e-mail: </span>rejestracja@<wbr>example.com</a>', escape: false);
    }

    public function test_mapa_bez_wpisanego_opisu_ma_tytul_domyslny(): void
    {
        $this->publish([$this->block('contact-details', [
            'heading' => 'Kontakt',
            'map_embed' => 'https://www.google.com/maps/embed?pb=abc',
        ])]);

        $this->get('/test')
            ->assertOk()
            ->assertSee('title="Mapa dojazdu do przychodni"', escape: false);
    }

    public function test_mapa_dostaje_opis_wpisany_w_panelu(): void
    {
        $this->publish([$this->block('contact-details', [
            'heading' => 'Kontakt',
            'map_embed' => 'https://www.google.com/maps/embed?pb=abc',
            'map_title' => 'Mapa dojazdu do przychodni przy ul. Lwowskiej',
        ])]);

        $this->get('/test')
            ->assertOk()
            ->assertSee('title="Mapa dojazdu do przychodni przy ul. Lwowskiej"', escape: false);
    }

    /**
     * Karty z tym samym napisem „Zobacz na mapie" są na liście odnośników
     * nie do odróżnienia, dopóki nazwa nie zawiera miejscowości.
     */
    public function test_odnosnik_do_mapy_bez_miejscowosci_w_napisie_dostaje_ja_w_nazwie(): void
    {
        $this->publishLocations('Zobacz na mapie');

        $html = $this->get('/test')->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<a[^>]*aria-labelledby="([^" ]+) ([^"]+)"[^>]*>Zobacz na mapie<\/a>/', $html, $map));
        $this->assertSame(1, preg_match('/id="'.preg_quote($map[1], '/').'"/', $html));
        $this->assertSame(1, preg_match('/<span id="'.preg_quote($map[2], '/').'">Podhorce<\/span>/', $html));
    }

    /** Napis „Podhorce – mapa dojazdu" + doklejona nazwa brzmiałby „… Podhorce" dwa razy. */
    public function test_odnosnik_do_mapy_z_miejscowoscia_w_napisie_zostaje_bez_doklejania(): void
    {
        $this->publishLocations('podhorce – mapa dojazdu');

        $html = $this->get('/test')->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<a[^>]*class="locations__map"[^>]*>podhorce – mapa dojazdu<\/a>/', $html, $map));
        $this->assertStringNotContainsString('aria-labelledby', $map[0]);
    }

    public function test_telefon_placowki_mowi_co_zrobi(): void
    {
        $this->publishLocations('Zobacz na mapie');

        $this->get('/test')
            ->assertOk()
            // Numer z twardymi spacjami (PhoneNumber::keepTogether), żeby się nie łamał.
            ->assertSee("<span class=\"sr-only\">Zadzwoń: </span>84\u{00A0}000\u{00A0}00\u{00A0}00", escape: false);
    }

    public function test_odnosnik_otwierany_w_nowej_karcie_zapowiada_to(): void
    {
        $this->publish([$this->block('lab', [
            'heading' => 'Laboratorium',
            'links' => [
                ['link' => ['type' => 'url', 'url' => 'https://wyniki.example', 'label' => 'Wyniki online', 'new_tab' => true]],
                ['link' => ['type' => 'url', 'url' => '/cennik', 'label' => 'Cennik']],
            ],
        ])]);

        $response = $this->get('/test');

        $response->assertOk();
        $response->assertSee('>Wyniki online<span class="sr-only"> (otwiera się w nowej karcie)</span></a>', escape: false);
        $response->assertSee('>Cennik</a>', escape: false);
    }

    private function publishLocations(string $mapLabel): Page
    {
        return $this->publish([
            $this->block('page-header', ['heading' => 'Placówki']),
            $this->block('locations', [
                'heading' => 'Nasze placówki',
                'items' => [[
                    'name' => 'Podhorce',
                    'address' => 'Podhorce 155',
                    'phone' => '84 000 00 00',
                    'map' => ['type' => 'url', 'url' => 'https://maps.example/podhorce', 'label' => $mapLabel],
                ]],
            ]),
        ]);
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
            'published_content' => $content,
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
