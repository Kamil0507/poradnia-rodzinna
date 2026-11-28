<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Szkic i wersja opublikowana.
 *
 * Najważniejsza gwarancja: zapis w panelu NIE zmienia strony, którą
 * w tej chwili widzą odwiedzający.
 */
final class DraftAndPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_strona_publiczna_pokazuje_wersje_opublikowana_a_nie_szkic(): void
    {
        $page = $this->page(
            draft: 'Wersja robocza',
            published: 'Wersja opublikowana',
        );

        $html = $this->get('/'.$page->slug)->assertOk()->getContent();

        $this->assertStringContainsString('Wersja opublikowana', $html);
        $this->assertStringNotContainsString('Wersja robocza', $html);
    }

    public function test_zapis_szkicu_nie_rusza_zywej_strony(): void
    {
        $page = $this->page(draft: 'Stara treść', published: 'Stara treść');

        $page->update(['content' => $this->content('Zupełnie nowa treść')]);

        $html = $this->get('/'.$page->slug)->assertOk()->getContent();

        $this->assertStringContainsString('Stara treść', $html);
        $this->assertStringNotContainsString('Zupełnie nowa treść', $html);
    }

    public function test_publikacja_przenosi_szkic_na_strone_publiczna(): void
    {
        $page = $this->page(draft: 'Nowa treść', published: 'Stara treść');

        $page->publish();

        $html = $this->get('/'.$page->slug)->assertOk()->getContent();

        $this->assertStringContainsString('Nowa treść', $html);
        $this->assertStringNotContainsString('Stara treść', $html);
    }

    public function test_pierwsza_publikacja_ustawia_date_i_status(): void
    {
        $page = Page::query()->create([
            'title' => 'Nowa',
            'slug' => 'nowa',
            'status' => PageStatus::Draft,
            'content' => $this->content('Treść'),
        ]);

        $this->assertNull($page->published_content);
        $this->assertNull($page->published_at);

        $page->publish();

        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertNotNull($page->published_at);
        $this->assertSame($page->content, $page->published_content);
    }

    public function test_przestawienie_statusu_na_opublikowana_nie_zostawia_pustej_strony(): void
    {
        // Gdyby published_content zostało puste, strona byłaby publiczna,
        // ale renderowałaby sam szkielet bez treści.
        $page = Page::query()->create([
            'title' => 'Nowa',
            'slug' => 'nowa',
            'status' => PageStatus::Published,
            'content' => $this->content('Treść'),
        ]);

        $this->assertSame($page->content, $page->published_content);
        $this->get('/nowa')->assertOk()->assertSee('Treść');
    }

    public function test_znacznik_niezopublikowanych_zmian(): void
    {
        $page = $this->page(draft: 'To samo', published: 'To samo');
        $this->assertFalse($page->hasUnpublishedChanges());

        $page->update(['content' => $this->content('Co innego')]);
        $this->assertTrue($page->fresh()->hasUnpublishedChanges());

        $page->publish();
        $this->assertFalse($page->fresh()->hasUnpublishedChanges());
    }

    public function test_podglad_pokazuje_szkic(): void
    {
        $page = $this->page(draft: 'Wersja robocza', published: 'Wersja opublikowana');

        $html = $this->get($page->previewUrl())->assertOk()->getContent();

        $this->assertStringContainsString('Wersja robocza', $html);
        $this->assertStringNotContainsString('Wersja opublikowana', $html);
    }

    public function test_podglad_ostrzega_i_nie_wpuszcza_wyszukiwarek(): void
    {
        $page = $this->page(draft: 'Wersja robocza', published: 'Wersja opublikowana');

        $this->get($page->previewUrl())
            ->assertOk()
            ->assertSee('noindex', escape: false)
            ->assertSee('Podgląd wersji roboczej', escape: false);
    }

    public function test_podglad_dziala_dla_strony_o_statusie_szkic(): void
    {
        $page = Page::query()->create([
            'title' => 'Szkic',
            'slug' => 'szkic',
            'status' => PageStatus::Draft,
            'content' => $this->content('Treść szkicu'),
        ]);

        // Publicznie niedostępna...
        $this->get('/szkic')->assertNotFound();

        // ...ale do pokazania klientowi jak najbardziej.
        $this->get($page->previewUrl())->assertOk()->assertSee('Treść szkicu');
    }

    public function test_podglad_bez_podpisu_jest_odrzucany(): void
    {
        $page = $this->page(draft: 'Wersja robocza', published: 'Opublikowana');

        $this->get('/_preview/'.$page->id)->assertForbidden();
    }

    public function test_podglad_z_podrobionym_podpisem_jest_odrzucany(): void
    {
        $page = $this->page(draft: 'Wersja robocza', published: 'Opublikowana');

        $this->get($page->previewUrl().'x')->assertForbidden();
    }

    public function test_link_do_podgladu_wygasa(): void
    {
        $page = $this->page(draft: 'Wersja robocza', published: 'Opublikowana');

        $expired = URL::temporarySignedRoute(
            'cms.preview',
            now()->subMinute(),
            ['page' => $page->id],
        );

        $this->get($expired)->assertForbidden();
    }

    /** @return array<int, array<string, mixed>> */
    private function content(string $heading): array
    {
        return [[
            'type' => 'hero',
            'data' => ['heading' => $heading, 'variant' => 'default'],
        ]];
    }

    private function page(string $draft, string $published): Page
    {
        return Page::query()->create([
            'title' => 'O nas',
            'slug' => 'o-nas',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $this->content($draft),
            'published_content' => $this->content($published),
        ]);
    }
}
