<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Redirects\Redirect;
use App\Cms\Redirects\RedirectTarget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Role i uprawnienia w panelu.
 *
 * Redaktor prowadzi treść, administrator dodatkowo konfigurację i konta.
 */
final class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_jest_zamkniety_dla_niezalogowanych(): void
    {
        $this->get('/admin/pages')->assertRedirect('/admin/login');
        $this->get('/admin/manage-settings')->assertRedirect('/admin/login');
    }

    public function test_redaktor_prowadzi_tresc(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/pages')->assertOk();
        $this->get('/admin/media-items')->assertOk();
        $this->get('/admin/menus')->assertOk();
        $this->get('/admin/submissions')->assertOk();
    }

    public function test_redaktor_nie_ma_dostepu_do_konfiguracji_serwisu(): void
    {
        $this->actingAs(User::factory()->create());

        // Ukrycie pozycji w menu to nie kontrola dostępu — liczy się adres.
        $this->get('/admin/manage-settings')->assertForbidden();
        $this->get('/admin/redirects')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_administrator_ma_dostep_do_wszystkiego(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/pages')->assertOk();
        $this->get('/admin/manage-settings')->assertOk();
        $this->get('/admin/redirects')->assertOk();
        $this->get('/admin/users')->assertOk();
    }

    public function test_redaktor_edytuje_strone_ale_jej_nie_usuwa(): void
    {
        $editor = User::factory()->create();
        $page = $this->page();

        $this->assertTrue($editor->can('update', $page));
        // Usunięcie strony to natychmiastowe 404 dla każdego, kto ma link.
        $this->assertFalse($editor->can('delete', $page));
        $this->assertTrue(User::factory()->admin()->create()->can('delete', $page));
    }

    public function test_redaktor_nie_dotyka_przekierowan(): void
    {
        $editor = User::factory()->create();

        $redirect = Redirect::query()->create([
            'from_path' => 'stare',
            'target_type' => RedirectTarget::Page,
            'target_page_id' => $this->page()->id,
        ]);

        $this->assertFalse($editor->can('viewAny', Redirect::class));
        $this->assertFalse($editor->can('update', $redirect));
    }

    public function test_nie_mozna_usunac_samego_siebie(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->assertFalse($admin->can('delete', $admin));
    }

    public function test_nie_mozna_usunac_ostatniego_administratora(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();

        // Dopóki są dwaj, jeden może usunąć drugiego.
        $this->assertTrue($admin->can('delete', $other));

        $other->delete();

        // Gdy zostaje jeden, panel nie może stracić administratora.
        $this->assertFalse(User::factory()->admin()->make()->can('delete', $admin->fresh()));
    }

    public function test_sekret_2fa_lezy_w_bazie_zaszyfrowany(): void
    {
        $user = User::factory()->admin()->create();

        $user->saveAppAuthenticationSecret('TAJNYSEKRETTOTP123');
        $user->saveAppAuthenticationRecoveryCodes(['kod-pierwszy', 'kod-drugi']);

        $raw = DB::table('users')->where('id', $user->id)->first();

        // Zrzut bazy nie może wystarczyć do wygenerowania kodu logowania.
        $this->assertStringNotContainsString('TAJNYSEKRETTOTP123', (string) $raw->app_authentication_secret);
        $this->assertStringNotContainsString('kod-pierwszy', (string) $raw->app_authentication_recovery_codes);

        // Przez model odczyt działa normalnie.
        $this->assertSame('TAJNYSEKRETTOTP123', $user->fresh()->getAppAuthenticationSecret());
        $this->assertSame(['kod-pierwszy', 'kod-drugi'], $user->fresh()->getAppAuthenticationRecoveryCodes());
    }

    public function test_sekret_2fa_nie_wycieka_do_tablicy_modelu(): void
    {
        $user = User::factory()->admin()->create();
        $user->saveAppAuthenticationSecret('TAJNYSEKRETTOTP123');

        $this->assertArrayNotHasKey('app_authentication_secret', $user->fresh()->toArray());
        $this->assertArrayNotHasKey('app_authentication_recovery_codes', $user->fresh()->toArray());
    }

    private function page(): Page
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
        ]);
    }
}
