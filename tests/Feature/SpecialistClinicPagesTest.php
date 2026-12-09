<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Menus\Menu;
use App\Cms\Pages\Page;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PatientInfoPageSeeder;
use Database\Seeders\SpecialistClinicPagesSeeder;
use Database\Seeders\SpecialistClinicsPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Podstrony poszczególnych poradni specjalistycznych.
 */
final class SpecialistClinicPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function poradnieProvider(): array
    {
        $przypadki = [];

        foreach (SpecialistClinicPagesSeeder::links() as $nazwa => $adres) {
            $przypadki[$nazwa] = [ltrim($adres, '/'), $nazwa];
        }

        return $przypadki;
    }

    #[DataProvider('poradnieProvider')]
    public function test_podstrona_poradni_renderuje_sie_z_jednym_naglowkiem_h1(string $slug, string $nazwa): void
    {
        $this->seed(SpecialistClinicPagesSeeder::class);

        $html = $this->get('/'.$slug)->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString($nazwa, $html);
    }

    /**
     * Kafelki w siatce prowadziły wcześniej pod numer rejestracji.
     * Pacjent szuka w tym miejscu zakresu świadczeń, nie telefonu.
     */
    public function test_siatka_poradni_prowadzi_do_podstron_a_nie_pod_telefon(): void
    {
        $this->seed(SpecialistClinicPagesSeeder::class);
        $this->seed(SpecialistClinicsPageSeeder::class);

        $html = $this->get('/'.SpecialistClinicsPageSeeder::SLUG)->assertOk()->getContent();

        foreach (SpecialistClinicPagesSeeder::links() as $nazwa => $adres) {
            $this->assertStringContainsString(
                'href="'.$adres.'"',
                $html,
                "Kafelka „{$nazwa}” nie prowadzi do {$adres}.",
            );
        }
    }

    /**
     * Każdy adres z siatki musi mieć stronę — inaczej kafelka prowadzi
     * w 404, a tego na stronie przychodni nie widać od razu.
     */
    public function test_kazdy_adres_z_siatki_ma_opublikowana_strone(): void
    {
        $this->seed(SpecialistClinicPagesSeeder::class);

        foreach (SpecialistClinicPagesSeeder::links() as $nazwa => $adres) {
            $this->assertNotNull(
                Page::query()->where('slug', ltrim($adres, '/'))->first(),
                "Poradnia „{$nazwa}” nie ma strony pod adresem {$adres}.",
            );
        }
    }

    /**
     * Regresja: wzorzec /\R/ dzielił pozycje listy także na bajcie 0x85,
     * czyli w środku litery „ą”. Na stronie zostawał wtedy romb
     * ze znakiem zapytania w miejscu każdego „ą”.
     */
    public function test_wypunktowanie_nie_rozbija_litery_a_z_ogonkiem(): void
    {
        $this->seed(SpecialistClinicPagesSeeder::class);

        $html = $this->get('/poradnia-kardiologiczna')->assertOk()->getContent();

        $this->assertStringContainsString('Chorobę niedokrwienną serca', $html);
        $this->assertStringContainsString('utrzymujące się podwyższone', $html);
    }

    /**
     * Przycisk „Tekst łatwy do czytania” prowadził pod kotwicę #etr,
     * której nie było w kodzie strony. Teraz wskazuje stronę z sekcją
     * ETR i działa także bez JavaScriptu.
     */
    public function test_przycisk_latwego_tekstu_prowadzi_do_istniejacej_sekcji(): void
    {
        $this->seed(DatabaseSeeder::class);

        $menu = Menu::query()->where('handle', 'pasek-dostepnosci')->firstOrFail();

        $adres = collect($menu->items)
            ->firstWhere('link.label', 'Tekst łatwy do czytania')['link']['url'] ?? null;

        $this->assertSame('/dla-pacjenta#etr', $adres);

        $html = $this->get('/'.PatientInfoPageSeeder::SLUG)->assertOk()->getContent();

        $this->assertStringContainsString('id="etr"', $html);
    }
}
