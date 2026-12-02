<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Round-trip przez panel.
 *
 * Testy renderowania frontendu nie wystarczą: najgroźniejsza klasa błędów
 * w Builderze to taka, w której formularz ŁADUJE się poprawnie, ale zapis
 * po cichu gubi część danych bloku (ukryte pole nie jest dehydratowane,
 * ścieżka pliku zostaje uznana za niezaufaną).
 */
final class PageResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        Filament::setCurrentPanel('admin');
    }

    public function test_zapis_z_panelu_nie_gubi_zawartosci_blokow(): void
    {
        $contact = Page::query()->create([
            'title' => 'Kontakt',
            'slug' => 'kontakt',
            'status' => PageStatus::Published,
            'content' => [],
        ]);

        $media = $this->mediaItem(alt: 'Biuro Creospace');

        $page = Page::query()->create([
            'title' => 'O nas',
            'slug' => 'o-nas',
            'status' => PageStatus::Published,
            'content' => [
                [
                    'type' => 'hero',
                    'data' => [
                        'heading' => 'O nas',
                        'lead' => 'Lead strony.',
                        'variant' => 'image_right',
                        'image' => [
                            'media_id' => $media->id,
                            'alt_override' => null,
                            'decorative' => false,
                        ],
                        'cta' => [
                            'type' => 'page',
                            'page_id' => $contact->id,
                            'url' => null,
                            'label' => 'Skontaktuj się',
                            'new_tab' => false,
                        ],
                    ],
                ],
            ],
        ]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertOk()
            ->call('save')
            ->assertHasNoErrors();

        $block = $page->refresh()->content[0]['data'];

        // Link do strony: pole zależne od wyboru "Strona w serwisie" musi
        // przetrwać zapis (regresja: EnumStateCast kontra porównanie do stringa).
        $this->assertSame($contact->id, (int) $block['cta']['page_id']);
        $this->assertSame('Skontaktuj się', $block['cta']['label']);

        // Zdjęcie: w JSON jest wyłącznie identyfikator zasobu, bez ścieżki.
        $this->assertSame($media->id, (int) $block['image']['media_id']);
        $this->assertArrayNotHasKey('file', $block['image']);

        // Wariant zapisuje się jako wartość enuma, nie jako obiekt.
        //
        // Strona powstała, gdy hero miał pięć układów; realizacja zawęziła
        // wybór do dwóch, które faktycznie coś zmieniają. Zapis takiej strony
        // ma się udać i sprowadzić układ do podstawowego — na froncie
        // „image_right" i tak rysował się identycznie jak „default".
        $this->assertSame('default', $block['variant']);
    }

    public function test_zapis_w_panelu_zmienia_szkic_ale_nie_zywa_strone(): void
    {
        $page = Page::query()->create([
            'title' => 'O nas',
            'slug' => 'o-nas',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $this->hero('Treść opublikowana'),
            'published_content' => $this->hero('Treść opublikowana'),
        ]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['content' => $this->hero('Treść robocza')])
            ->call('save')
            ->assertHasNoErrors();

        $page->refresh();

        $this->assertSame('Treść robocza', $page->content[0]['data']['heading']);
        $this->assertSame('Treść opublikowana', $page->published_content[0]['data']['heading']);

        // Najważniejsze: odwiedzający nadal widzi poprzednią wersję.
        $this->get('/o-nas')->assertOk()->assertSee('Treść opublikowana');
    }

    public function test_akcja_publikuj_przenosi_szkic_na_zywa_strone(): void
    {
        $page = Page::query()->create([
            'title' => 'O nas',
            'slug' => 'o-nas',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $this->hero('Treść robocza'),
            'published_content' => $this->hero('Treść opublikowana'),
        ]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->callAction('publish');

        $page->refresh();

        $this->assertSame('Treść robocza', $page->published_content[0]['data']['heading']);
        $this->assertFalse($page->hasUnpublishedChanges());

        $this->get('/o-nas')->assertOk()->assertSee('Treść robocza');
    }

    /** @return array<int, array<string, mixed>> */
    private function hero(string $heading): array
    {
        return [[
            'type' => 'hero',
            'data' => ['heading' => $heading, 'variant' => 'default'],
        ]];
    }

    /**
     * Adres strony głównej jest w panelu zablokowany.
     *
     * Zmiana tego jednego pola wyłącza witrynę: pod „/" nie ma już czego
     * pokazać. Pole jest wyłączone i nie trafia do zapisu, więc nawet
     * podstawiona wartość nic nie zmienia.
     */
    public function test_adresu_strony_glownej_nie_da_sie_zmienic_z_panelu(): void
    {
        $home = Page::query()->create([
            'title' => 'Strona główna',
            'slug' => (string) config('cms.home_slug'),
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $this->hero('Witamy'),
            'published_content' => $this->hero('Witamy'),
        ]);

        Livewire::test(EditPage::class, ['record' => $home->getRouteKey()])
            ->fillForm(['slug' => 'cos-innego'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame((string) config('cms.home_slug'), $home->refresh()->slug);
    }

    /**
     * Komunikat błędu ma być po polsku i nazywać pole tak, jak podpisane
     * jest w formularzu. „The title field is required." nic nie mówi osobie,
     * która prowadzi rejestrację przychodni.
     */
    public function test_blad_walidacji_jest_po_polsku(): void
    {
        $page = Page::query()->create([
            'title' => 'O nas',
            'slug' => 'o-nas',
            'status' => PageStatus::Draft,
            'content' => [],
        ]);

        $errors = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['title' => ''])
            ->call('save')
            ->assertHasFormErrors(['title'])
            ->errors()
            ->get('data.title');

        $this->assertSame(['Pole tytuł strony jest wymagane.'], $errors);
    }

    public function test_panel_odrzuca_slug_z_niedozwolonymi_znakami(): void
    {
        $page = Page::query()->create([
            'title' => 'O nas',
            'slug' => 'o-nas',
            'status' => PageStatus::Draft,
            'content' => [],
        ]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['slug' => 'O Nas!'])
            ->call('save')
            ->assertHasFormErrors(['slug']);
    }
}
