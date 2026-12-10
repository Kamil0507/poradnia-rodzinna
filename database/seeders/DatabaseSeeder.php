<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * UWAGA — celowo BEZ trait WithoutModelEvents.
 *
 * Domyślny DatabaseSeeder Laravela ma go włączonego, a on wyłącza zdarzenia
 * modeli na czas seedowania. Spatie Media Library nadaje mediom uuid
 * i order_column właśnie w obserwatorze modelu — bez zdarzeń pliki zapisują
 * się z NULL-ami i Filament przestaje pokazywać miniatury, nie zgłaszając
 * żadnego błędu.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->developerAccount();

        $this->call(CmsPocSeeder::class);

        // Zdjęcia muszą być w bibliotece, zanim treść strony się do nich
        // odwoła — ClinicSeeder szuka ich po tytule.
        $this->call(ClinicPhotosSeeder::class);

        // Nadpisuje stronę główną układem z makiet klienta. Reszta danych
        // demonstracyjnych CMS-a (podstrony, media, menu) zostaje.
        $this->call(ClinicSeeder::class);

        // Podstrony wg makiet A3.
        $this->call(CoordinatedCarePageSeeder::class);
        $this->call(LabPageSeeder::class);
        $this->call(SpecialistClinicsPageSeeder::class);
        $this->call(SpecialistClinicPagesSeeder::class);
        $this->call(PrimaryCarePageSeeder::class);
        $this->call(PreventionPageSeeder::class);
        $this->call(PatientInfoPageSeeder::class);
        $this->call(UltrasoundPrepPageSeeder::class);
        $this->call(ContactPageSeeder::class);
        $this->call(AboutPageSeeder::class);
        $this->call(SiteMapPageSeeder::class);
        $this->call(LegalDraftPagesSeeder::class);

        // Na samym koncu: menu wskazuje na page_id, wiec wszystkie
        // strony musza juz istniec.
        $this->call(MenuSeeder::class);

    }

    /**
     * Konto developerskie — tylko lokalnie.
     *
     * Hasło jest jawne i wpisane w repozytorium, więc na serwerze to konto
     * nie może powstać pod żadnym pozorem. Wcześniej pilnował tego sam
     * komentarz, a komentarz nie jest zabezpieczeniem: jedno
     * `php artisan db:seed --force` na produkcji zakładało administratora
     * z hasłem, które zna każdy, kto widział to repozytorium.
     *
     * Warunek jest na `local`, nie na „nie produkcja": środowisko staging
     * albo demo jest wystawione do internetu tak samo jak produkcja.
     * Hasło do panelu na serwerze ustawiamy osobno, przez artisan.
     *
     * Testy chodzą w środowisku `testing`, więc i tam konto nie powstaje —
     * nic go nie potrzebuje, testy robią użytkowników fabryką.
     */
    private function developerAccount(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn(
                '  Pomijam konto developerskie — środowisko '
                    .app()->environment().', nie local.',
            );

            return;
        }

        User::query()->updateOrCreate(
            ['email' => 'admin@creospace.test'],
            [
                'name' => 'Creospace Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'role' => UserRole::Admin,
            ],
        );
    }
}
