<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Biblioteka bloków
    |--------------------------------------------------------------------------
    |
    | JEDYNE miejsce rejestracji bloków. Panel Filamenta bierze stąd schematy
    | formularzy, frontend bierze stąd widoki Blade.
    |
    | Dodanie bloku      = klasa + widok Blade + jedna linia tutaj.
    | Wyłączenie bloku   = usunięcie linii (istniejące strony nie wybuchną,
    |                      renderer pominie nieznany typ i zaloguje ostrzeżenie).
    | Nadpisanie bloku   = podmiana klasy core na własną pod tym samym typem.
    |
    */

    'blocks' => [

        // --- CORE: biblioteka bloków Creospace (przyszłe creospace/blocks) ---
        App\Cms\Library\HeroBlock::class,
        App\Cms\Library\TextImageBlock::class,
        App\Cms\Library\CtaBlock::class,
        App\Cms\Library\FaqBlock::class,
        App\Cms\Library\ContactFormBlock::class,
        App\Cms\Library\StructuredDataBlock::class,

        // --- PROJEKT: bloki tej konkretnej realizacji ---
        App\Blocks\InfoStripBlock::class,
        App\Blocks\ClinicsGridBlock::class,
        App\Blocks\LocationsBlock::class,
        App\Blocks\CoordinatedCareBlock::class,
        App\Blocks\LabBlock::class,
        App\Blocks\ContactDetailsBlock::class,
        App\Blocks\PageHeaderBlock::class,
        App\Blocks\StepsBlock::class,
        App\Blocks\CardsBlock::class,
        App\Blocks\ListCardsBlock::class,
        App\Blocks\EasyReadBlock::class,
        App\Blocks\LabCatalogBlock::class,
        App\Blocks\ProseBlock::class,
        App\Blocks\SiteMapBlock::class,
        App\Blocks\AccessibilityStatementBlock::class,

        // --- OVERRIDE: Hero z dwoma przyciskami i linią telefonu.
        //     Ten sam type 'hero', więc podmienia blok z biblioteki core. ---
        App\Blocks\ClinicHeroBlock::class,

    ],

    /*
    |--------------------------------------------------------------------------
    | Namespace widoków core
    |--------------------------------------------------------------------------
    |
    | Widok projektu (resources/views/blocks/hero.blade.php) wygrywa
    | z widokiem core (resources/views/cms/blocks/hero.blade.php).
    |
    */

    'views_namespace' => 'cms',

    /*
    |--------------------------------------------------------------------------
    | Media
    |--------------------------------------------------------------------------
    |
    | Biblioteka mediów: model App\Cms\Media\MediaItem + Spatie Media Library.
    |
    | W JSON bloku nie ma ŻADNYCH ścieżek do plików — tylko media_id.
    | Dzięki temu da się bezpiecznie podmienić plik, zmienić ALT globalnie
    | i sprawdzić, gdzie zasób jest użyty.
    |
    */

    'media' => [
        'disk' => 'public',
        'max_size' => 4096, // kilobajty
        'accepted' => [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/avif',
            // SVG świadomie POZA whitelistą: plik SVG może zawierać <script>
            // i serwowany z naszej domeny jest wektorem XSS. Dopuszczamy go
            // dopiero razem z sanityzacją po stronie serwera.
        ],

        // Konwersje WebP generowane przy wgraniu pliku. Nazwa => szerokość.
        // Zmiana tej listy wymaga przegenerowania:
        // php artisan media-library:regenerate
        'conversions' => [
            'thumb' => 400,
            'medium' => 800,
            'large' => 1600,
        ],

        // Szerokość używana w srcset jako domyślny src (fallback dla
        // przeglądarek bez obsługi <picture>).
        'default_conversion' => 'medium',
    ],

    /*
    |--------------------------------------------------------------------------
    | Strona główna
    |--------------------------------------------------------------------------
    |
    | Slug strony serwowanej pod "/". Linki do niej generują "/", nie "/home".
    |
    */

    'home_slug' => 'home',

    /*
    |--------------------------------------------------------------------------
    | Podgląd szkicu
    |--------------------------------------------------------------------------
    |
    | Na ile godzin ważny jest podpisany link do wersji roboczej strony.
    |
    */

    'preview_ttl_hours' => 24,

    /*
    |--------------------------------------------------------------------------
    | Indeksowanie przez wyszukiwarki
    |--------------------------------------------------------------------------
    |
    | Domyślnie WYŁĄCZONE: strony mają meta „noindex, nofollow”, a odpowiedzi
    | nagłówek X-Robots-Tag. Włączamy dopiero na docelowej domenie: działa
    | tylko na produkcji i tylko pod hostem z APP_URL
    | (App\Cms\Seo\SearchIndexing).
    |
    */

    'search_indexing' => (bool) env('CMS_SEARCH_INDEXING', false),

    /*
    |--------------------------------------------------------------------------
    | Formularz kontaktowy
    |--------------------------------------------------------------------------
    |
    | Blok może nadpisać adresata. Anti-spam jest celowo bezobsługowy:
    | pułapka na boty plus minimalny czas wypełniania, bez captchy, której
    | nie da się przejść czytnikiem ekranu.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Cache'ujemy to, co tanio się cache'uje i samo unieważnia: stronę
    | pobraną po slugu oraz drzewo menu. Renderowanego HTML-u świadomie NIE —
    | przy Blade i gotowym JSON-ie nie ma tam czego optymalizować, a doszłaby
    | cała klasa błędów „klient zapisał, a na stronie stare”.
    |
    | TTL istnieje dlatego, że unieważnianie podbija numer wersji i zostawia
    | stare wpisy jako sieroty — wygasają same.
    |
    */

    'cache' => [
        'enabled' => env('CMS_CACHE', true),
        'ttl' => 86400,
    ],

    'contact' => [
        'recipient' => env('CMS_CONTACT_RECIPIENT', 'biuro@example.com'),

        // Bot wypełnia formularz natychmiast, człowiek potrzebuje chwili.
        'min_seconds' => 3,

        // Formularz otwarty i porzucony na pół dnia wymaga odświeżenia.
        'max_minutes' => 120,

        'throttle' => [
            'attempts' => 5,
            'minutes' => 60,
        ],
    ],

];
