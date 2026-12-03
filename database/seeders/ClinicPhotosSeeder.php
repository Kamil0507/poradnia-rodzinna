<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Media\MediaItem;
use Illuminate\Database\Seeder;

/**
 * Zdjęcia realizacji „Poradnia Rodzinna" w bibliotece mediów.
 *
 * Pliki leżą w repozytorium obok tego seedera, więc świeża instalacja
 * dostaje stronę ze zdjęciami, a nie z niebieskimi prostokątami.
 *
 * Tytuły są stałe i po nich ClinicSeeder odnajduje zasoby — nie po
 * identyfikatorach, bo te zależą od kolejności seedowania.
 *
 * ALT opisuje TREŚĆ zdjęcia, nie plik. To ten sam opis, który usłyszy
 * osoba niewidoma i który przeczyta Google, więc „budynek przychodni
 * z szyldem" zamiast „zdjęcie 1".
 */
class ClinicPhotosSeeder extends Seeder
{
    public const BUILDING = 'Budynek przychodni przy ul. Petera 3';

    public const SPEECH_THERAPY = 'Zajęcia logopedyczne z dzieckiem';

    public const VILAB_LOGO = 'Logo Laboratorium Vilab';

    public function run(): void
    {
        $this->photo(
            self::BUILDING,
            'budynek-przychodni.jpg',
            'Budynek Poradni Rodzinnej przy ul. Janusza Petera 3 w Tomaszowie Lubelskim. '
                .'Nad wejściem szyld z nazwą, do drzwi prowadzą schody i podjazd.',
            'Zdjęcie sprzed remontu.',
        );

        $this->photo(
            self::SPEECH_THERAPY,
            'logopedia.jpg',
            'Dziewczynka siedzi na podłodze naprzeciwko logopedki i powtarza za nią '
                .'układ ust. Logopedka trzyma kartę z wyrazem.',
        );

        $this->photo(
            self::VILAB_LOGO,
            'vilab-logo.png',
            'Vilab – laboratorium diagnostyczne',
        );
    }

    /**
     * Zasób biblioteki plus plik.
     *
     * Plik wgrywamy tylko wtedy, gdy zasób jeszcze go nie ma: kolekcja jest
     * singleFile, więc ponowne uruchomienie seedera podmieniałoby plik
     * i za każdym razem przeliczało konwersje WebP.
     */
    private function photo(string $title, string $file, string $alt, ?string $caption = null): void
    {
        $item = MediaItem::query()->firstOrCreate(
            ['title' => $title],
            ['alt' => $alt, 'caption' => $caption],
        );

        $item->fill(['alt' => $alt, 'caption' => $caption])->save();

        if ($item->file() !== null) {
            return;
        }

        $item
            ->addMedia(__DIR__.'/photos/'.$file)
            ->preservingOriginal()
            ->toMediaCollection(MediaItem::COLLECTION);
    }
}
