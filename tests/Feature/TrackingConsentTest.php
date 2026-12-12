<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Consent\ConsentRepository;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Settings\SettingsRepository;
use App\Filament\Pages\ManageTracking;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Skrypty z panelu „Skrypty i zgody” i mapa czekająca na zgodę.
 */
final class TrackingConsentTest extends TestCase
{
    use RefreshDatabase;

    public function test_skrypt_niezbedny_renderuje_sie_bez_zmian(): void
    {
        $this->settings(['tracking_head' => [
            $this->entry('<script src="https://cdn.example/app.js"></script>', 'necessary'),
        ]]);

        $html = (string) $this->blade('<x-cms::tracking-head :consent="$consent" />', ['consent' => $this->consent()]);

        $this->assertStringContainsString('<script src="https://cdn.example/app.js"></script>', $html);
        $this->assertStringNotContainsString('data-consent', $html);
    }

    public function test_skrypt_spoza_niezbednych_jest_uspiony_z_kategoria(): void
    {
        $this->settings(['tracking_head' => [
            $this->entry('<script async src="https://stats.example/t.js"></script><script type="module">start()</script>', 'analytics'),
        ]]);

        $html = (string) $this->blade('<x-cms::tracking-head :consent="$consent" />', ['consent' => $this->consent()]);

        $this->assertStringContainsString('<script type="text/plain" data-consent="analytics" async data-src="https://stats.example/t.js"></script>', $html);
        $this->assertStringContainsString('<script type="text/plain" data-consent="analytics" data-type="module">start()</script>', $html);
        $this->assertStringNotContainsString(' src=', $html);
    }

    public function test_ramka_i_piksel_w_body_nie_laduja_sie_przed_zgoda(): void
    {
        $this->settings(['tracking_body' => [
            $this->entry('<noscript><iframe src="https://tag.example/ns" height="0"></iframe></noscript><img src="https://px.example/p.gif" alt="">', 'marketing'),
        ]]);

        $html = (string) $this->blade('<x-cms::tracking-body :consent="$consent" />', ['consent' => $this->consent()]);

        $this->assertStringContainsString('<iframe data-consent="marketing" data-src="https://tag.example/ns" height="0">', $html);
        $this->assertStringContainsString('<img data-consent="marketing" data-src="https://px.example/p.gif" alt="">', $html);
    }

    public function test_nieaktywny_wpis_nie_trafia_na_strone(): void
    {
        $this->settings(['tracking_head' => [
            [...$this->entry('<script>wylaczony()</script>', 'necessary'), 'active' => false],
        ]]);

        $html = (string) $this->blade('<x-cms::tracking-head :consent="$consent" />', ['consent' => $this->consent()]);

        $this->assertStringNotContainsString('wylaczony', $html);
    }

    public function test_nieznana_kategoria_nie_daje_przepustki_niezbednych(): void
    {
        $this->settings(['tracking_head' => [$this->entry('<script>podejrzany()</script>', 'cokolwiek')]]);

        $html = (string) $this->blade('<x-cms::tracking-head :consent="$consent" />', ['consent' => $this->consent()]);

        $this->assertStringContainsString('<script type="text/plain" data-consent="marketing">podejrzany()</script>', $html);
    }

    public function test_google_analytics_z_identyfikatora_czeka_na_zgode_analityczna(): void
    {
        $this->settings(['analytics_id' => 'G-ABC1234']);

        $html = (string) $this->blade('<x-cms::tracking-head :consent="$consent" />', ['consent' => $this->consent()]);

        $this->assertStringContainsString('<script type="text/plain" data-consent="analytics" async data-src="https://www.googletagmanager.com/gtag/js?id=G-ABC1234"></script>', $html);
    }

    public function test_redaktor_nie_ma_dostepu_do_skryptow_i_zgod(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/manage-tracking')->assertForbidden();
    }

    public function test_administrator_ma_dostep_do_skryptow_i_zgod(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/manage-tracking')->assertOk();
    }

    public function test_zapis_skryptow_nie_kasuje_pozostalych_ustawien(): void
    {
        $this->settings(['site_name' => 'Poradnia Rodzinna', 'contact_phone' => '84 664 22 49']);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageTracking::class)
            ->fillForm([
                'consent_enabled' => true,
                'consent_version' => '2026-12-12',
                'tracking_head' => [[
                    'name' => 'Statystyki',
                    'category' => 'analytics',
                    'active' => true,
                    'code' => '<script src="https://stats.example/t.js"></script>',
                ]],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $values = app(SettingsRepository::class)->values();
        $this->assertSame('Poradnia Rodzinna', $values['site_name']);
        $this->assertSame('84 664 22 49', $values['contact_phone']);
        $this->assertTrue($values['consent_enabled']);
        $this->assertSame('2026-12-12', $values['consent_version']);
        $this->assertSame(['Statystyki'], array_column(array_values($values['tracking_head']), 'name'));
    }

    /**
     * Pełny cykl formularza strony z mapą. Reguła walidacji podana do
     * ->rule() jako gołe domknięcie jest przez Filament wywoływana
     * z wstrzykiwaniem parametrów i wywraca zapis („unresolvable”).
     */
    public function test_strone_z_mapa_da_sie_zapisac_w_panelu(): void
    {
        $page = $this->contactDraft('https://www.google.com/maps/embed?pb=abc');

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(
            'https://www.google.com/maps/embed?pb=abc',
            $page->refresh()->content[0]['data']['map_embed'],
        );
    }

    public function test_adres_spoza_map_google_blokuje_zapis_w_panelu(): void
    {
        $page = $this->contactDraft('https://obca-strona.example/');

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->call('save')
            ->assertSee('To nie jest adres osadzenia Map Google ani OpenStreetMap.');

        $this->assertSame('https://obca-strona.example/', $page->refresh()->content[0]['data']['map_embed']);
    }

    private function contactDraft(string $mapEmbed): Page
    {
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel('admin');

        return Page::query()->create([
            'title' => 'Kontakt',
            'slug' => 'kontakt',
            'status' => PageStatus::Draft,
            'content' => [['type' => 'contact-details', 'data' => [
                'heading' => 'Dane kontaktowe',
                'map_embed' => $mapEmbed,
            ]]],
        ]);
    }

    public function test_przy_wlaczonym_banerze_mapa_czeka_na_zgode_z_odnosnikiem_zastepczym(): void
    {
        $this->settings(['consent_enabled' => true]);
        $this->publishContact();

        $html = $this->get('/kontakt')->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<iframe[^>]*>/', $html, $frame));
        $this->assertStringContainsString('data-consent="media"', $frame[0]);
        $this->assertStringContainsString('data-src="https://www.google.com/maps/embed?pb=abc"', $frame[0]);
        $this->assertStringContainsString('hidden', $frame[0]);
        $this->assertStringNotContainsString(' src=', $frame[0]);
        $this->assertStringContainsString('<a href="https://www.google.com/maps/search/?api=1&amp;query=ul.%20Petera%203%2022-600%20Tomasz%C3%B3w%20Lubelski">Otwórz mapę w Google Maps</a>', $html);
    }

    public function test_bez_banera_mapa_laduje_sie_jak_dotad(): void
    {
        $this->publishContact();

        $html = $this->get('/kontakt')->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<iframe[^>]*>/', $html, $frame));
        $this->assertStringContainsString('src="https://www.google.com/maps/embed?pb=abc"', $frame[0]);
        $this->assertStringNotContainsString('data-consent', $frame[0]);
        $this->assertStringNotContainsString('Otwórz mapę w Google Maps', $html);
    }

    /** @return array{name: string, code: string, category: string, active: bool} */
    private function entry(string $code, string $category): array
    {
        return ['name' => 'Test', 'code' => $code, 'category' => $category, 'active' => true];
    }

    /** @param array<string, mixed> $values */
    private function settings(array $values): void
    {
        app(SettingsRepository::class)->save($values);
    }

    private function consent(): mixed
    {
        return app(ConsentRepository::class)->current();
    }

    private function publishContact(): void
    {
        $content = [
            ['type' => 'page-header', 'data' => ['heading' => 'Kontakt']],
            ['type' => 'contact-details', 'data' => [
                'heading' => 'Dane kontaktowe',
                'address' => "ul. Petera 3\n22-600 Tomaszów Lubelski",
                'map_embed' => 'https://www.google.com/maps/embed?pb=abc',
            ]],
        ];

        Page::query()->create([
            'title' => 'Kontakt',
            'slug' => 'kontakt',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
            'published_content' => $content,
        ]);
    }
}
