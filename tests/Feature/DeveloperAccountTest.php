<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Konto developerskie nie może wyjechać na serwer.
 *
 * Hasło do niego jest jawne i wpisane w repozytorium. Dopóki pilnował
 * tego sam komentarz w seederze, jedno `php artisan db:seed --force`
 * na produkcji zakładało administratora z hasłem, które zna każdy.
 */
final class DeveloperAccountTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'admin@creospace.test';

    /**
     * Testy chodzą w środowisku `testing`, więc ten test sprawdza
     * dokładnie to, co zdarzyłoby się na serwerze: seeder uruchomiony
     * poza `local` nie zakłada konta.
     */
    public function test_seeder_poza_srodowiskiem_lokalnym_nie_zaklada_konta_developerskiego(): void
    {
        $this->assertNotSame('local', app()->environment());

        $this->seed(DatabaseSeeder::class);

        $this->assertFalse(
            User::query()->where('email', self::EMAIL)->exists(),
            'Seeder założył konto developerskie poza środowiskiem lokalnym.',
        );
    }

    /**
     * Druga strona tej samej blokady: lokalnie konto musi powstawać,
     * bo bez niego nie da się wejść do panelu na świeżej bazie.
     */
    public function test_lokalnie_konto_developerskie_powstaje(): void
    {
        app()->detectEnvironment(fn (): string => 'local');

        $this->seed(DatabaseSeeder::class);

        $konto = User::query()->where('email', self::EMAIL)->first();

        $this->assertNotNull($konto, 'Lokalnie konto developerskie nie powstało.');
        $this->assertTrue($konto->isAdmin());
    }
}
