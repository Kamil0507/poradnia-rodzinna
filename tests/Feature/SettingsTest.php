<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Settings\Setting;
use App\Cms\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ustawienia globalne serwisu.
 */
final class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_swieza_instalacja_dziala_bez_wiersza_ustawien(): void
    {
        $this->assertSame(0, Setting::query()->count());

        $settings = app(SettingsRepository::class)->current();

        // Brak ustawień nie może wywracać strony przed pierwszym
        // wejściem do panelu.
        $this->assertSame(config('app.name'), $settings->siteName);
        $this->assertNull($settings->contactEmail);
        $this->assertSame([], $settings->socials);
        $this->assertFalse($settings->hasContactDetails());
    }

    public function test_ustawienia_trafiaja_na_strone(): void
    {
        $this->settings([
            'site_name' => 'Klinika Rodzinna',
            'contact_email' => 'biuro@klinika.example',
            'contact_phone' => '+48 123 456 789',
            'footer_note' => 'Przychodnia czynna od poniedziałku do piątku.',
        ]);

        $this->page();

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringContainsString('Klinika Rodzinna', $html);
        $this->assertStringContainsString('biuro@klinika.example', $html);
        $this->assertStringContainsString('Przychodnia czynna', $html);
        // Nazwa serwisu działa też jako dopisek w tytule.
        $this->assertStringContainsString('<title>O nas — Klinika Rodzinna</title>', $html);
    }

    public function test_domyslny_obraz_udostepniania_uzupelnia_strone_bez_wlasnego(): void
    {
        $media = $this->mediaItem(alt: 'Logo');

        $this->settings(['default_og_image_id' => $media->id]);
        $this->page();

        $this->get('/o-nas')
            ->assertOk()
            ->assertSee('property="og:image"', escape: false);
    }

    public function test_wlasny_obraz_strony_ma_pierwszenstwo(): void
    {
        $fallback = $this->mediaItem('Domyślny', 'Domyślny');
        $own = $this->mediaItem('Własny', 'Własny');

        $this->settings(['default_og_image_id' => $fallback->id]);
        $this->page(['og_image_id' => $own->id]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        // Asercja celowo zawężona do og:image: ten sam plik może legalnie
        // pojawić się na stronie w innej roli (np. jako logo w JSON-LD).
        $this->assertStringContainsString(
            'property="og:image" content="'.$own->file()->getUrl().'"',
            $html,
        );
        $this->assertStringNotContainsString(
            'property="og:image" content="'.$fallback->file()->getUrl().'"',
            $html,
        );
    }

    public function test_profile_spolecznosciowe_wymagaja_https(): void
    {
        $this->settings([
            'socials' => [
                ['platform' => 'Facebook', 'url' => 'https://facebook.com/creospace'],
                ['platform' => 'Podejrzany', 'url' => 'javascript:alert(1)'],
                ['platform' => 'Stary', 'url' => 'http://example.com/profil'],
            ],
        ]);

        $socials = app(SettingsRepository::class)->current()->socials;

        $this->assertCount(1, $socials);
        $this->assertSame('Facebook', $socials[0]['platform']);
    }

    /**
     * Administrator podaje identyfikator, a nie fragment kodu — próba
     * przemycenia czegokolwiek innego kończy się brakiem skryptu.
     */
    public function test_analityka_przyjmuje_wylacznie_poprawny_identyfikator(): void
    {
        $this->page();

        foreach (['<script>alert(1)</script>', 'G-"><script>', 'dowolny tekst'] as $value) {
            $this->settings(['analytics_id' => $value]);

            $this->assertNull(app(SettingsRepository::class)->current()->analyticsId);

            $this->get('/o-nas')
                ->assertOk()
                ->assertDontSee('googletagmanager', escape: false);
        }
    }

    public function test_poprawny_identyfikator_wstawia_skrypt(): void
    {
        $this->settings(['analytics_id' => 'G-ABC1234567']);
        $this->page();

        $this->get('/o-nas')
            ->assertOk()
            ->assertSee('googletagmanager.com/gtag/js?id=G-ABC1234567', escape: false);
    }

    public function test_podglad_szkicu_nie_zlicza_odwiedzin(): void
    {
        $this->settings(['analytics_id' => 'G-ABC1234567']);
        $page = $this->page();

        // W podglądzie pracuje redaktor, nie odwiedzający.
        $this->get($page->previewUrl())
            ->assertOk()
            ->assertDontSee('googletagmanager', escape: false);
    }

    public function test_adresat_formularza_pochodzi_z_ustawien(): void
    {
        $this->settings(['contact_email' => 'biuro@klinika.example']);

        $this->assertSame(
            'biuro@klinika.example',
            app(SettingsRepository::class)->current()->contactEmail,
        );
    }

    public function test_pelna_nazwa_podmiotu_trafia_do_stopki(): void
    {
        $this->settings([
            'site_name' => 'Poradnia Rodzinna',
            'legal_name' => 'Poradnia Rodzinna sp. j.',
        ]);
        $this->page();

        $html = $this->get('/o-nas')->assertOk()->getContent();

        // W logo zostaje nazwa handlowa, w stopce pełna nazwa prawna.
        $this->assertStringContainsString('Poradnia Rodzinna sp. j.', $html);
    }

    public function test_pas_pod_stopka_pojawia_sie_dopiero_z_trescia(): void
    {
        $this->settings(['site_name' => 'Poradnia Rodzinna']);
        $this->page();

        $this->get('/o-nas')->assertOk()->assertDontSee('class="funding"', escape: false);

        $this->settings([
            'site_name' => 'Poradnia Rodzinna',
            'footer_strip_text' => 'Projekt współfinansowany ze środków Unii Europejskiej.',
            'footer_strip_link' => '/postepowania',
            'footer_strip_link_label' => 'Postępowania i projekty',
        ]);

        $this->get('/o-nas')
            ->assertOk()
            ->assertSee('class="funding"', escape: false)
            ->assertSee('Projekt współfinansowany')
            ->assertSee('href="/postepowania"', escape: false);
    }

    public function test_odnosnik_pasa_wymaga_bezpiecznego_adresu_i_etykiety(): void
    {
        $this->settings([
            'footer_strip_text' => 'Informacja o projekcie.',
            'footer_strip_link' => 'javascript:alert(1)',
            'footer_strip_link_label' => 'Klik',
        ]);

        // Pole w ustawieniach obowiązuje ta sama whitelista schematów
        // co treść — inaczej byłoby to wstrzyknięcie JS-a w każdą podstronę.
        $this->assertNull(app(SettingsRepository::class)->current()->fundingItems[0]->link);

        $this->settings([
            'footer_strip_text' => 'Informacja o projekcie.',
            'footer_strip_link' => 'https://example.test/projekt',
        ]);

        // Adres bez etykiety to dla czytnika ekranu odnośnik bez nazwy.
        $this->assertNull(app(SettingsRepository::class)->current()->fundingItems[0]->link);
    }

    public function test_pas_pokazuje_kazdy_projekt_unijny_z_logotypami_klauzula_i_linkiem(): void
    {
        $fers = $this->mediaItem(alt: 'Zestawienie znaków FERS');
        $feniks = $this->mediaItem(alt: 'Zestawienie znaków FEnIKS');

        $this->settings([
            // Dawne pole zostaje w bazie, ale lista ma pierwszeństwo.
            'footer_strip_text' => 'Stary pas.',
            'funding_items' => [
                ['text' => 'Projekt Dostępność Plus dla AOS.', 'link' => '/postepowania-i-projekty', 'link_label' => 'Więcej o projekcie', 'image_id' => $fers->id],
                ['text' => 'Projekt Wsparcie POZ.', 'link' => '', 'link_label' => '', 'image_id' => $feniks->id],
                ['text' => '', 'link' => '', 'link_label' => '', 'image_id' => null],
            ],
        ]);
        $this->page();

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'class="funding__item"'));
        $this->assertStringContainsString('alt="Zestawienie znaków FERS"', $html);
        $this->assertStringContainsString('alt="Zestawienie znaków FEnIKS"', $html);
        $this->assertStringContainsString('Projekt Wsparcie POZ.', $html);
        $this->assertStringContainsString('href="/postepowania-i-projekty">Więcej o projekcie</a>', $html);
        $this->assertStringNotContainsString('Stary pas.', $html);
    }

    public function test_pas_z_samych_dawnych_pol_dziala_dopoki_nie_ma_listy(): void
    {
        $this->settings(['footer_strip_text' => 'Projekt współfinansowany ze środków UE.']);

        $items = app(SettingsRepository::class)->current()->fundingItems;

        $this->assertCount(1, $items);
        $this->assertSame('Projekt współfinansowany ze środków UE.', $items[0]->text);

        // Pusta lista zapisana w panelu to świadome usunięcie pasa.
        $this->settings(['footer_strip_text' => 'Projekt współfinansowany ze środków UE.', 'funding_items' => []]);

        $this->assertSame([], app(SettingsRepository::class)->current()->fundingItems);
    }

    /**
     * Napisy w szkielecie strony też prowadzi redakcja.
     *
     * Przycisk w nagłówku jest najczęściej klikanym elementem serwisu,
     * a tytuł kolumny kontaktowej to jedyny tytuł w stopce, który nie
     * pochodzi z menu — obu wcześniej nie dało się zmienić bez programisty.
     */
    public function test_napisy_naglowka_i_stopki_sa_edytowalne(): void
    {
        $this->settings([
            'contact_phone' => '84 664 22 49',
            'header_cta_label' => 'Umów wizytę',
            'footer_contact_title' => 'Zapisy',
        ]);
        $this->page();

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertStringContainsString('Umów wizytę', $html);
        $this->assertStringContainsString('Zapisy', $html);
        $this->assertStringNotContainsString('Zadzwoń do rejestracji', $html);
    }

    public function test_puste_napisy_wracaja_do_wartosci_domyslnych(): void
    {
        $this->settings(['contact_phone' => '84 664 22 49']);
        $this->page();

        $settings = app(SettingsRepository::class)->current();

        // Pusty napis na przycisku to przycisk bez nazwy — dla czytnika
        // ekranu element, o którym nie wiadomo, co robi.
        $this->assertSame('Zadzwoń do rejestracji', $settings->headerCtaLabel);
        $this->assertSame('Rejestracja', $settings->footerContactTitle);

        $this->get('/o-nas')->assertOk()->assertSee('Zadzwoń do rejestracji');
    }

    public function test_zapis_ustawien_uniewaznia_cache(): void
    {
        $this->settings(['site_name' => 'Pierwsza nazwa']);
        $this->page();

        $this->get('/o-nas')->assertOk()->assertSee('Pierwsza nazwa');

        $this->settings(['site_name' => 'Druga nazwa']);

        $this->get('/o-nas')
            ->assertOk()
            ->assertSee('Druga nazwa')
            ->assertDontSee('Pierwsza nazwa');
    }

    /** @param array<string, mixed> $values */
    private function settings(array $values): void
    {
        app(SettingsRepository::class)->save($values);
    }

    /** @param array<string, mixed> $attributes */
    private function page(array $attributes = []): Page
    {
        $content = [[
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
