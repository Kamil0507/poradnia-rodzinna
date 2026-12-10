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
        // Konto developerskie. NIE używać poza środowiskiem lokalnym —
        // hasło produkcyjne ustawiamy osobno, przez artisan.
        User::query()->updateOrCreate(
            ['email' => 'admin@creospace.test'],
            [
                'name' => 'Creospace Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'role' => UserRole::Admin,
            ],
        );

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
}
