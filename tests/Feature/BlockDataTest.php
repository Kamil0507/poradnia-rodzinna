<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Blocks\BlockData;
use App\Cms\Library\Variants\HeroVariant;
use App\Cms\Media\MediaResolver;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Support\LinkResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BlockDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_brakujace_pola_nie_wysadzaja_widoku(): void
    {
        $data = $this->data([]);

        $this->assertSame('', $data->string('heading'));
        $this->assertFalse($data->bool('flag'));
        $this->assertSame(0, $data->int('columns'));
        $this->assertNull($data->image('image'));
        $this->assertNull($data->link('cta'));
        $this->assertNull($data->richText('text'));
        $this->assertTrue($data->items('rows')->isEmpty());
    }

    public function test_nieznany_wariant_spada_do_wartosci_domyslnej(): void
    {
        $data = $this->data(['variant' => 'cos-wymyslonego-recznie-w-bazie']);

        $this->assertSame(
            HeroVariant::Default,
            $data->enum('variant', HeroVariant::class, HeroVariant::Default),
        );
    }

    public function test_wariant_z_whitelisty_dziala(): void
    {
        $data = $this->data(['variant' => 'image_left']);

        $this->assertSame(
            HeroVariant::ImageLeft,
            $data->enum('variant', HeroVariant::class, HeroVariant::Default),
        );
        $this->assertSame('image-left', $data->enum('variant', HeroVariant::class)->modifier());
    }

    /**
     * Administrator nie jest w stanie wstrzyknąć skryptu przez pole adresu.
     */
    public function test_niebezpieczne_schematy_url_sa_odrzucane(): void
    {
        foreach (['javascript:alert(1)', 'data:text/html;base64,PHN2Zz4=', 'vbscript:msgbox'] as $url) {
            $data = $this->data(['cta' => [
                'type' => 'url',
                'url' => $url,
                'label' => 'Kliknij',
            ]]);

            $this->assertNull($data->link('cta'), "Przepuszczono niebezpieczny URL: {$url}");
        }
    }

    public function test_dozwolone_schematy_url_przechodza(): void
    {
        foreach (['https://example.com', 'mailto:biuro@example.com', 'tel:+48123456789', '/kontakt', '#formularz'] as $url) {
            $data = $this->data(['cta' => [
                'type' => 'url',
                'url' => $url,
                'label' => 'Kliknij',
            ]]);

            $this->assertNotNull($data->link('cta'), "Odrzucono poprawny URL: {$url}");
            $this->assertSame($url, $data->link('cta')->href);
        }
    }

    public function test_link_bez_etykiety_nie_jest_renderowany(): void
    {
        $data = $this->data(['cta' => [
            'type' => 'url',
            'url' => 'https://example.com',
            'label' => '   ',
        ]]);

        // WCAG: przycisk bez dostępnej nazwy nie ma prawa trafić do HTML.
        $this->assertNull($data->link('cta'));
    }

    public function test_link_do_strony_jest_rozwiazywany_po_id(): void
    {
        $page = Page::query()->create([
            'title' => 'Kontakt',
            'slug' => 'kontakt',
            'status' => PageStatus::Published,
            'content' => [],
        ]);

        $link = $this->data(['cta' => [
            'type' => 'page',
            'page_id' => $page->id,
            'label' => 'Napisz',
        ]])->link('cta');

        $this->assertNotNull($link);
        $this->assertSame(url('/kontakt'), $link->href);
    }

    public function test_link_do_usunietej_strony_nie_zostawia_martwego_odnosnika(): void
    {
        $link = $this->data(['cta' => [
            'type' => 'page',
            'page_id' => 999999,
            'label' => 'Napisz',
        ]])->link('cta');

        $this->assertNull($link);
    }

    public function test_rich_text_jest_sanityzowany(): void
    {
        $data = $this->data(['text' => [
            'type' => 'doc',
            'content' => [[
                'type' => 'paragraph',
                'content' => [['type' => 'text', 'text' => 'Bezpieczny akapit']],
            ]],
        ]]);

        $html = (string) $data->richText('text');

        $this->assertStringContainsString('Bezpieczny akapit', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    /** @param array<string, mixed> $raw */
    private function data(array $raw): BlockData
    {
        return new BlockData(
            $raw,
            app(LinkResolver::class),
            app(MediaResolver::class),
        );
    }
}
