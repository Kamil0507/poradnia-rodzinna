<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dane strukturalne JSON-LD.
 */
final class StructuredDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_strona_wystawia_poprawny_graf(): void
    {
        $this->page();

        $graph = $this->graphFrom($this->get('/o-nas')->assertOk()->getContent());

        $this->assertSame('https://schema.org', $graph['@context']);
        $this->assertSame(
            ['Organization', 'WebSite', 'WebPage'],
            array_column($graph['@graph'], '@type'),
        );
    }

    public function test_wezly_sa_polaczone_identyfikatorami(): void
    {
        $this->page();

        $graph = $this->graphFrom($this->get('/o-nas')->assertOk()->getContent());
        [$organization, $website, $webPage] = $graph['@graph'];

        // Bez tych powiązań wyszukiwarka dostaje trzy niezależne fragmenty.
        $this->assertSame($organization['@id'], $website['publisher']['@id']);
        $this->assertSame($website['@id'], $webPage['isPartOf']['@id']);
    }

    public function test_dane_firmy_pochodza_z_ustawien(): void
    {
        app(SettingsRepository::class)->save([
            'site_name' => 'Poradnia Rodzinna',
            'contact_email' => 'rejestracja@poradnia.example',
            'contact_phone' => '+48 500 600 700',
            'socials' => [['platform' => 'Facebook', 'url' => 'https://facebook.com/poradnia']],
        ]);

        $this->page();

        $organization = $this->graphFrom($this->get('/o-nas')->assertOk()->getContent())['@graph'][0];

        $this->assertSame('Poradnia Rodzinna', $organization['name']);
        $this->assertSame('rejestracja@poradnia.example', $organization['email']);
        // Zapis międzynarodowy bez spacji, jakiego oczekuje schema.org.
        $this->assertSame('+48500600700', $organization['telephone']);
        $this->assertSame(['https://facebook.com/poradnia'], $organization['sameAs']);
    }

    public function test_logo_w_danych_strukturalnych_to_osobne_pole_niz_obraz_og(): void
    {
        $logo = $this->mediaItem('Logo', 'Logo');
        $ogImage = $this->mediaItem('Obraz OG', 'Obraz OG');

        app(SettingsRepository::class)->save([
            'logo_id' => $logo->id,
            'default_og_image_id' => $ogImage->id,
        ]);

        $this->page();

        $html = $this->get('/o-nas')->assertOk()->getContent();
        $organization = $this->graphFrom($html)['@graph'][0];

        // Organization.logo trafia do panelu wiedzy Google, obraz OG
        // do podglądu linku — to prawie nigdy nie jest ten sam plik.
        $this->assertSame($logo->file()->getUrl(), $organization['logo']);
        $this->assertStringContainsString(
            'property="og:image" content="'.$ogImage->file()->getUrl().'"',
            $html,
        );
    }

    public function test_niewypelnione_ustawienia_nie_zostawiaja_pustych_kluczy(): void
    {
        $this->page();

        $organization = $this->graphFrom($this->get('/o-nas')->assertOk()->getContent())['@graph'][0];

        // Pusty telefon w danych strukturalnych to błąd walidacji u Google,
        // nie neutralna informacja.
        $this->assertArrayNotHasKey('telephone', $organization);
        $this->assertArrayNotHasKey('email', $organization);
        $this->assertArrayNotHasKey('sameAs', $organization);
    }

    public function test_blok_faq_dokłada_wezel_faqpage(): void
    {
        $this->page([$this->faqBlock()]);

        $graph = $this->graphFrom($this->get('/o-nas')->assertOk()->getContent());
        $faq = end($graph['@graph']);

        $this->assertSame('FAQPage', $faq['@type']);
        $this->assertCount(1, $faq['mainEntity']);
        $this->assertSame('Czy przyjmujecie dzieci?', $faq['mainEntity'][0]['name']);
        // Odpowiedź w danych strukturalnych musi być czystym tekstem.
        $this->assertSame('Tak, od pierwszego roku życia.', $faq['mainEntity'][0]['acceptedAnswer']['text']);
    }

    public function test_faq_bez_odpowiedzi_nie_trafia_do_grafu(): void
    {
        $this->page([[
            'type' => 'faq',
            'data' => [
                'heading' => 'Pytania',
                'items' => [['question' => 'Pytanie bez odpowiedzi', 'answer' => null]],
            ],
        ]]);

        $graph = $this->graphFrom($this->get('/o-nas')->assertOk()->getContent());

        // Pusty FAQPage to sygnał dla Google, że coś jest nie tak.
        $this->assertNotContains('FAQPage', array_column($graph['@graph'], '@type'));
    }

    public function test_blok_faq_renderuje_sie_jako_rozwijana_lista(): void
    {
        $this->page([$this->faqBlock()]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        // <details> działa z klawiatury i czytnikiem bez JavaScriptu.
        $this->assertStringContainsString('<details class="faq__item">', $html);

        // Pytanie jest zwykłym tekstem przycisku <summary>. Nagłówek w środku
        // tracił rolę albo zagłuszał stan „zwinięty/rozwinięty" w części czytników ekranu.
        $this->assertMatchesRegularExpression(
            '#<summary[^>]*>\s*<span[^>]*>Czy przyjmujecie dzieci\?</span>\s*</summary>#',
            $html,
        );
    }

    /**
     * Jedyne miejsce w szablonach, gdzie treść z panelu trafia do wnętrza
     * znacznika script — i nie może go zamknąć.
     */
    public function test_tresc_z_panelu_nie_moze_zamknac_znacznika_script(): void
    {
        $this->page(attributes: ['meta_title' => '</script><script>alert(1)</script>']);

        $html = $this->get('/o-nas')->assertOk()->getContent();
        $graph = $this->graphFrom($html);

        $this->assertStringContainsString('<', $html);
        $this->assertStringNotContainsString('</script><script>alert(1)', $html);
        // Po zdekodowaniu wartość jest nienaruszona — uciekamy tylko w zapisie.
        $this->assertSame('</script><script>alert(1)</script>', $graph['@graph'][2]['name']);
    }

    /** @return array<string, mixed> */
    private function graphFrom(string $html): array
    {
        $matched = preg_match(
            '#<script type="application/ld\+json">(.*?)</script>#s',
            $html,
            $matches,
        );

        $this->assertSame(1, $matched, 'Na stronie nie ma znacznika JSON-LD.');

        $graph = json_decode(trim($matches[1]), true);

        $this->assertIsArray($graph, 'JSON-LD nie jest poprawnym JSON-em.');

        return $graph;
    }

    /** @return array<string, mixed> */
    private function faqBlock(): array
    {
        return [
            'type' => 'faq',
            'data' => [
                'heading' => 'Najczęstsze pytania',
                'items' => [[
                    'question' => 'Czy przyjmujecie dzieci?',
                    'answer' => [
                        'type' => 'doc',
                        'content' => [[
                            'type' => 'paragraph',
                            'content' => [['type' => 'text', 'text' => 'Tak, od pierwszego roku życia.']],
                        ]],
                    ],
                ]],
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $content
     * @param  array<string, mixed>  $attributes
     */
    private function page(?array $content = null, array $attributes = []): Page
    {
        $content ??= [[
            'type' => 'hero',
            'data' => ['heading' => 'O nas', 'variant' => 'default'],
        ]];

        return Page::query()->create([
            'title' => 'O nas',
            'slug' => 'o-nas',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
            'published_content' => $content,
            ...$attributes,
        ]);
    }
}
