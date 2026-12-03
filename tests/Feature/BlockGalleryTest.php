<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Blocks\BlockRegistry;
use App\Filament\Pages\BlockGallery;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Zakładka „Przegląd klocków" w panelu.
 */
final class BlockGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        Filament::setCurrentPanel('admin');
    }

    public function test_zakladka_pokazuje_kazdy_zarejestrowany_klocek(): void
    {
        $page = Livewire::test(BlockGallery::class)->assertOk();

        foreach (app(BlockRegistry::class)->all() as $block) {
            $page->assertSee($block->label());
        }
    }

    public function test_przeglad_nie_jest_strona_serwisu(): void
    {
        // Poprzednia wersja siedziała jako strona w CMS-ie: zaśmiecała listę
        // stron i dało się ją przez nieuwagę opublikować.
        $this->get('/przeglad-klockow')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('przeglad-klockow');
    }

    public function test_klocki_sa_pogrupowane_tak_jak_w_liscie_dodawania(): void
    {
        $groups = (new BlockGallery)->getGroups();

        $this->assertTrue($groups->has('Bloki Poradni'));
        $this->assertTrue($groups->has('Bloki uniwersalne'));

        // Każdy klocek ma szkic układu — bez niego kafelek w przeglądzie
        // byłby pustą ramką.
        $groups->flatten(1)->each(function (array $block): void {
            $this->assertNotNull(
                $block['preview'],
                "Klocek „{$block['label']}” nie ma widoku ze szkicem układu.",
            );
        });
    }
}
