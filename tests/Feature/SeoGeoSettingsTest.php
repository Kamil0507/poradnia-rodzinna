<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Settings\SettingsRepository;
use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * SEO i GEO z ustawień panelu: JSON-LD organizacji, placówek i poradni,
 * klocek danych strukturalnych, wzór tytułu i /llms.txt.
 */
final class SeoGeoSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizacja_i_placowki_z_ustawien_tworza_graf_bez_pustych_pol(): void
    {
        $this->settings();
        $this->publish('o-nas', 'O nas', [$this->hero('O nas')]);

        $graph = $this->graph('/o-nas');
        $organization = $this->node($graph, '#organization');
        $location = $this->node($graph, '#placowka-tomaszow-lubelski');

        $this->assertSame('MedicalClinic', $organization['@type']);
        $this->assertSame('9211766755', $organization['taxID']);
        $this->assertSame(
            [['@type' => 'PropertyValue', 'propertyID' => 'REGON', 'value' => '951066362'],
                ['@type' => 'PropertyValue', 'propertyID' => 'KRS', 'value' => '0000383529']],
            $organization['identifier'],
        );
        $this->assertSame(
            ['@type' => 'PostalAddress', 'streetAddress' => 'ul. Janusza Petera 3', 'postalCode' => '22-600',
                'addressLocality' => 'Tomaszów Lubelski', 'addressRegion' => 'lubelskie', 'addressCountry' => 'PL'],
            $organization['address'],
        );
        $this->assertSame('+48846642249', $organization['telephone']);
        $this->assertSame(['https://schema.org/PrimaryCare'], $organization['medicalSpecialty']);
        $this->assertSame([['@id' => $location['@id']]], $organization['department']);

        $this->assertSame(['@id' => $organization['@id']], $location['parentOrganization']);
        $this->assertSame(['@type' => 'GeoCoordinates', 'latitude' => 50.444437, 'longitude' => 23.415587], $location['geo']);
        $this->assertSame('https://www.google.com/maps?cid=6311628929815410427', $location['hasMap']);
        $this->assertSame(asset('images/logo-poradni.png'), $location['image']);
        $this->assertSame(
            [['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['https://schema.org/Monday', 'https://schema.org/Friday'],
                'opens' => '08:00', 'closes' => '18:00']],
            $location['openingHoursSpecification'],
        );
        // Placówka bez telefonu i e-maila nie może dostać pustych kluczy.
        $this->assertArrayNotHasKey('email', $location);
        $this->assertSame([], $this->emptyValues($graph));
    }

    public function test_podstrona_poradni_jest_dzialem_organizacji_ze_specjalnoscia(): void
    {
        $this->settings();
        $this->publish('poradnia-kardiologiczna', 'Poradnia Kardiologiczna', [
            $this->structuredData([
                'page_type' => 'clinic',
                'clinic_specialties' => ['Cardiovascular', 'NieMaTakiej'],
                'clinic_services' => ['EKG', 'Holter'],
                'clinic_location' => 'Tomaszów Lubelski',
            ]),
            $this->hero('Poradnia Kardiologiczna'),
        ]);
        $this->publish('o-nas', 'O nas', [$this->hero('O nas')]);

        $graph = $this->graph('/poradnia-kardiologiczna');
        $clinicId = url('/poradnia-kardiologiczna').'#poradnia';
        $clinic = $this->node($graph, '#poradnia');
        $webPage = $this->node($graph, '#webpage');

        $this->assertSame('MedicalWebPage', $webPage['@type']);
        $this->assertSame(['@id' => $clinicId], $webPage['about']);
        $this->assertSame(['https://schema.org/Cardiovascular'], $clinic['medicalSpecialty']);
        $this->assertSame([['@type' => 'MedicalProcedure', 'name' => 'EKG'], ['@type' => 'MedicalProcedure', 'name' => 'Holter']], $clinic['availableService']);
        $this->assertSame(['@id' => url('/').'#organization'], $clinic['parentOrganization']);
        $this->assertSame('Tomaszów Lubelski', $clinic['address']['addressLocality']);

        // Na innej stronie ta sama poradnia jest działem organizacji.
        $department = $this->node($this->graph('/o-nas'), '#organization')['department'];
        // Opisana na miejscu, bo na tej stronie nie ma jej pełnego węzła.
        $this->assertContains([
            '@type' => 'MedicalClinic',
            '@id' => $clinicId,
            'name' => 'Poradnia Kardiologiczna',
            'url' => url('/poradnia-kardiologiczna'),
            'medicalSpecialty' => ['https://schema.org/Cardiovascular'],
        ], $department);
    }

    /**
     * Klocek bez treści nie zabiera pozycji: h1 dostaje pierwszy widoczny blok.
     */
    public function test_klocek_danych_strukturalnych_nie_zabiera_naglowka_h1(): void
    {
        $this->publish('o-nas', 'O nas', [
            $this->structuredData(['page_type' => 'about']),
            $this->hero('O nas'),
        ]);

        $html = $this->get('/o-nas')->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<h1[^>]*id="sekcja-1-naglowek"#', $html));
        $this->assertSame('AboutPage', $this->node($this->graph('/o-nas'), '#webpage')['@type']);
    }

    public function test_pytania_z_kilku_blokow_faq_tworza_jeden_faqpage(): void
    {
        $this->publish('o-nas', 'O nas', [$this->faq('Czy przyjmujecie dzieci?'), $this->faq('Czy trzeba mieć skierowanie?')]);

        $graph = $this->graph('/o-nas');
        $faqs = array_values(array_filter($graph, fn (array $node): bool => $node['@type'] === 'FAQPage'));

        $this->assertCount(1, $faqs);
        $this->assertSame(['Czy przyjmujecie dzieci?', 'Czy trzeba mieć skierowanie?'], array_column($faqs[0]['mainEntity'], 'name'));
    }

    public function test_dodatkowy_json_ld_trafia_do_grafu_bez_wlasnego_kontekstu(): void
    {
        $this->publish('o-nas', 'O nas', [
            $this->structuredData(['extra_json' => '{"@context":"https://schema.org","@type":"Event","name":"Biała sobota"}']),
            $this->hero('O nas'),
        ]);

        $event = collect($this->graph('/o-nas'))->firstWhere('@type', 'Event');

        $this->assertSame(['@type' => 'Event', 'name' => 'Biała sobota'], $event);
    }

    public function test_panel_odrzuca_dodatkowy_json_ld_bez_typu_i_niepoprawny(): void
    {
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel('admin');

        foreach (['{"name": "bez typu"}', '{"@type": "Event",'] as $json) {
            $page = Page::query()->create([
                'title' => 'O nas '.md5($json),
                'slug' => 'o-nas-'.substr(md5($json), 0, 6),
                'status' => PageStatus::Draft,
                'content' => [$this->structuredData(['extra_json' => $json])],
            ]);

            $errors = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
                ->call('save')
                ->assertHasErrors()
                ->errors()
                ->all();

            $this->assertContains(
                'To nie jest poprawny JSON-LD. Wpisz obiekt {…} albo listę [{…}, {…}], a w każdym obiekcie pole „@type”.',
                $errors,
            );
        }
    }

    public function test_okruszki_sa_w_grafie_poza_strona_glowna(): void
    {
        $this->publish('home', 'Strona główna', [$this->hero('Poradnia')]);
        $this->publish('kontakt', 'Kontakt', [$this->hero('Kontakt')]);

        $breadcrumb = $this->node($this->graph('/kontakt'), '#webpage')['breadcrumb'];

        $this->assertSame(
            [['@type' => 'ListItem', 'position' => 1, 'name' => 'Strona główna', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Kontakt', 'item' => url('/kontakt')]],
            $breadcrumb['itemListElement'],
        );
        $this->assertArrayNotHasKey('breadcrumb', $this->node($this->graph('/'), '#webpage'));
    }

    public function test_wzor_tytulu_i_domyslny_opis_z_ustawien(): void
    {
        app(SettingsRepository::class)->save([
            'site_name' => 'Poradnia Rodzinna',
            'seo_title_pattern' => '{tytuł} | {nazwa} w Tomaszowie',
            'seo_default_description' => 'Przychodnia w Tomaszowie Lubelskim.',
        ]);
        $this->publish('kontakt', 'Kontakt', [$this->hero('Kontakt')]);

        $html = $this->get('/kontakt')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Kontakt | Poradnia Rodzinna w Tomaszowie</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="Przychodnia w Tomaszowie Lubelskim.">', $html);
    }

    public function test_llms_txt_opisuje_placowke_z_ustawien_i_opublikowanych_stron(): void
    {
        $this->settings(['llms_intro' => 'Rejestracja wyłącznie telefonicznie.']);
        $this->publish('poradnia-kardiologiczna', 'Poradnia Kardiologiczna', [
            $this->structuredData(['page_type' => 'clinic']),
            $this->hero('Poradnia Kardiologiczna'),
        ], ['meta_description' => 'Kardiolog w ramach NFZ.']);
        $this->publish('dla-pacjenta', 'Dla pacjenta', [
            $this->hero('Dla pacjenta'),
            ['type' => 'easy-read', 'data' => ['heading' => 'W skrócie', 'items' => [['text' => 'Zdanie.']]]],
        ]);
        $this->publish('ukryta', 'Ukryta', [$this->hero('Ukryta')], ['robots_index' => false]);

        $response = $this->get('/llms.txt');

        $response->assertOk();
        $this->assertStringStartsWith('text/plain', (string) $response->headers->get('Content-Type'));
        $text = $response->getContent();

        $this->assertStringStartsWith("# Poradnia Rodzinna\n\n> Przychodnia w Tomaszowie Lubelskim.\n", $text);
        $this->assertStringContainsString('Rejestracja wyłącznie telefonicznie.', $text);
        $this->assertStringContainsString('- NIP: 9211766755', $text);
        $this->assertStringContainsString('- **Tomaszów Lubelski**: ul. Janusza Petera 3, 22-600 Tomaszów Lubelski; '
            .'godziny: poniedziałek, piątek 08:00–18:00; [mapa](https://www.google.com/maps?cid=6311628929815410427)', $text);
        $this->assertStringContainsString("## Poradnie specjalistyczne\n\n- [Poradnia Kardiologiczna](".url('/poradnia-kardiologiczna').'): Kardiolog w ramach NFZ.', $text);
        $this->assertStringContainsString('- [Dla pacjenta]('.url('/dla-pacjenta').'#etr)', $text);
        $this->assertStringNotContainsString('Ukryta', $text);
    }

    public function test_llms_txt_zwija_kolejne_dni_w_zakres(): void
    {
        $this->settings(['locations' => [[
            'name' => 'Krynice',
            'hours' => [
                ['days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'opens' => '08:00', 'closes' => '15:00'],
                ['days' => ['Saturday'], 'opens' => '09:00', 'closes' => '12:00'],
            ],
        ]]]);

        $text = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertStringContainsString('- **Krynice**: godziny: poniedziałek–piątek 08:00–15:00, sobota 09:00–12:00', $text);
    }

    /**
     * Stan sprzed rozbicia adresu na pola: nazwa prawna kończy się kropką,
     * a adres to tekst z wierszami.
     */
    public function test_llms_txt_z_danych_kontaktowych_nie_skleja_wierszy_ani_kropek(): void
    {
        app(SettingsRepository::class)->save([
            'site_name' => 'Poradnia Rodzinna',
            'legal_name' => 'Poradnia Rodzinna sp. j.',
            'address' => "ul. Janusza Petera 3\n22-600 Tomaszów Lubelski",
        ]);

        $text = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertStringContainsString("Pełna nazwa: Poradnia Rodzinna sp. j.\n", $text);
        $this->assertStringContainsString('- Adres siedziby: ul. Janusza Petera 3, 22-600 Tomaszów Lubelski', $text);
    }

    public function test_zapis_ustawien_nie_kasuje_kluczy_innych_stron_ani_robotow_ai(): void
    {
        app(SettingsRepository::class)->save(['consent_enabled' => true, 'site_name' => 'Poradnia Rodzinna']);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageSettings::class)
            ->set('data.org_nip', '921-176-67-55')
            ->call('save')
            ->assertHasNoErrors();

        $values = app(SettingsRepository::class)->values();
        $this->assertTrue($values['consent_enabled']);
        $this->assertSame('921-176-67-55', $values['org_nip']);
        // Przełącznik dodany po pierwszym zapisie nie wyłącza się sam.
        $this->assertTrue($values['ai_bots_allowed']);
    }

    public function test_ustawienia_odrzucaja_nip_z_bledna_cyfra_kontrolna(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageSettings::class)
            ->set('data.org_nip', '9211766756')
            ->call('save')
            ->assertHasErrors(['data.org_nip']);
    }

    /** @param array<string, mixed> $overrides */
    private function settings(array $overrides = []): void
    {
        app(SettingsRepository::class)->save([
            'site_name' => 'Poradnia Rodzinna',
            'contact_phone' => '84 664 22 49',
            'seo_default_description' => 'Przychodnia w Tomaszowie Lubelskim.',
            'org_type' => 'MedicalClinic',
            'org_nip' => '921-176-67-55',
            'org_regon' => '951066362',
            'org_krs' => '0000383529',
            'org_street' => 'ul. Janusza Petera 3',
            'org_postal_code' => '22-600',
            'org_city' => 'Tomaszów Lubelski',
            'org_region' => 'lubelskie',
            'org_specialties' => ['PrimaryCare'],
            'org_area_served' => [],
            'locations' => [[
                'name' => 'Tomaszów Lubelski',
                'street' => 'ul. Janusza Petera 3',
                'postal_code' => '22-600',
                'city' => 'Tomaszów Lubelski',
                'region' => 'lubelskie',
                'latitude' => '50.444437',
                'longitude' => '23.415587',
                'telephone' => '',
                'email' => '',
                'map_url' => 'https://www.google.com/maps?cid=6311628929815410427',
                'hours' => [['days' => ['Monday', 'Friday'], 'opens' => '08:00:00', 'closes' => '18:00']],
            ]],
            ...$overrides,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $content
     * @param  array<string, mixed>  $attributes
     */
    private function publish(string $slug, string $title, array $content, array $attributes = []): Page
    {
        return Page::query()->create([
            'title' => $title,
            'slug' => $slug,
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
            'published_content' => $content,
            ...$attributes,
        ]);
    }

    /** @return array<string, mixed> */
    private function hero(string $heading): array
    {
        return ['type' => 'hero', 'data' => ['heading' => $heading, 'variant' => 'default']];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function structuredData(array $data): array
    {
        return ['type' => 'structured-data', 'data' => ['page_type' => 'webpage', ...$data]];
    }

    /** @return array<string, mixed> */
    private function faq(string $question): array
    {
        return ['type' => 'faq', 'data' => [
            'heading' => 'Pytania',
            'items' => [[
                'question' => $question,
                'answer' => ['type' => 'doc', 'content' => [[
                    'type' => 'paragraph',
                    'content' => [['type' => 'text', 'text' => 'Tak.']],
                ]]],
            ]],
        ]];
    }

    /** @return array<int, array<string, mixed>> */
    private function graph(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches));

        return json_decode(trim($matches[1]), true, flags: JSON_THROW_ON_ERROR)['@graph'];
    }

    /**
     * @param  array<int, array<string, mixed>>  $graph
     * @return array<string, mixed>
     */
    private function node(array $graph, string $idSuffix): array
    {
        foreach ($graph as $node) {
            if (str_ends_with((string) ($node['@id'] ?? ''), $idSuffix)) {
                return $node;
            }
        }

        $this->fail("W grafie nie ma węzła …{$idSuffix}.");
    }

    /**
     * Ścieżki do pustych wartości (null, '', []) w całym grafie.
     *
     * @return array<int, string>
     */
    private function emptyValues(mixed $value, string $path = '@graph'): array
    {
        if ($value === null || $value === '' || $value === []) {
            return [$path];
        }

        if (! is_array($value)) {
            return [];
        }

        $found = [];

        foreach ($value as $key => $item) {
            array_push($found, ...$this->emptyValues($item, $path.'.'.$key));
        }

        return $found;
    }
}
