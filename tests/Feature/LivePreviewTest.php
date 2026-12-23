<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Podgląd na żywo obok edytora: niezapisany stan, bez zmian w bazie.
 */
final class LivePreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        Filament::setCurrentPanel('admin');
    }

    public function test_podglad_pokazuje_niezapisana_tresc_i_nie_rusza_bazy(): void
    {
        $page = $this->page();

        $component = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertOk()
            ->assertSee('Podgląd na żywo')
            ->fillForm(['content' => $this->hero('Tekst w trakcie pisania')])
            ->call('storeLivePreview')
            ->assertHasNoErrors();

        $url = $component->instance()->getLivePreviewUrl();

        $html = $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->getContent();

        $this->assertStringContainsString('Tekst w trakcie pisania', $html);
        $this->assertSame('Treść zapisana', $page->refresh()->content[0]['data']['heading']);
    }

    public function test_bez_stanu_w_cache_pokazuje_zapisany_szkic(): void
    {
        $page = $this->page();

        $url = URL::temporarySignedRoute('cms.preview.live', now()->addHour(), [
            'page' => $page->getKey(),
            'token' => str_repeat('a', 40),
        ]);

        $this->get($url)->assertOk()->assertSee('Treść zapisana');
    }

    public function test_bez_podpisu_nie_ma_podgladu(): void
    {
        $page = $this->page();

        $this->get('/_preview/'.$page->getKey().'/live/'.str_repeat('a', 40))->assertForbidden();
    }

    private function page(): Page
    {
        return Page::query()->create([
            'title' => 'O nas',
            'slug' => 'o-nas',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $this->hero('Treść zapisana'),
            'published_content' => $this->hero('Treść zapisana'),
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function hero(string $heading): array
    {
        return [[
            'type' => 'hero',
            'data' => ['heading' => $heading, 'variant' => 'default'],
        ]];
    }
}
