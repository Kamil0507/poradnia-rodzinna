<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\Concerns\BuildsPageContent;
use Illuminate\Database\Seeder;

/**
 * Podstrona „Kontakt".
 *
 * Nadpisuje stronę, która została z POC-a i do tej pory trzymała treść
 * demonstracyjną Creospace. Zakładka „Kontakt" jest w menu, więc nie może
 * prowadzić do cudzej wizytówki.
 */
class ContactPageSeeder extends Seeder
{
    use BuildsPageContent;

    public const SLUG = 'kontakt';

    public function run(): void
    {
        $content = [
            $this->header(),
            $this->locations(),
            $this->details(),
            $this->form(),
        ];

        Page::query()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'title' => 'Kontakt',
                'status' => PageStatus::Published,
                'published_at' => now()->subDay(),
                'meta_title' => 'Kontakt – Poradnia Rodzinna w Tomaszowie Lubelskim',
                'meta_description' => 'Rejestracja telefoniczna '.self::PHONE.'. '
                    .self::ADDRESS.'. Numery do placówek POZ w Podhorcach, Krynicach '
                    .'i Jarczowie.',
                'content' => $content,
                'published_content' => $content,
            ],
        );
    }

    /** @return array<string, mixed> */
    private function header(): array
    {
        return $this->block('page-header', [
            'eyebrow' => 'Rejestracja telefoniczna',
            'heading' => 'Kontakt',
            'lead' => 'Wizyty umawiamy przez telefon. Nie prowadzimy zapisów online.',
            'badges' => [
                ['icon' => 'phone', 'text' => self::PHONE],
                ['icon' => 'pin', 'text' => self::ADDRESS],
            ],
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink(
                'Napisz e-mail',
                'mailto:rejestracja@poradniarodzinna.eu',
            ),
            'ring_center' => '',
            'ring_center_note' => '',
            'ring_alt' => '',
            'ring' => [],
        ]);
    }

    /** @return array<string, mixed> */
    private function locations(): array
    {
        return $this->block('locations', [
            'heading' => 'Telefony do placówek',
            'lead' => 'Każda placówka POZ ma własny numer rejestracji.',
            'items' => [
                [
                    'name' => 'Tomaszów Lubelski',
                    'primary' => true,
                    'address' => "ul. Janusza Petera 3\n22-600 Tomaszów Lubelski",
                    'phone' => self::PHONE,
                    'map' => $this->urlLink('Tomaszów Lubelski – mapa dojazdu', 'https://maps.google.com/'),
                ],
                [
                    'name' => 'Podhorce',
                    'primary' => false,
                    'address' => "Podhorce 155\n22-600 Tomaszów Lubelski",
                    'phone' => '84 666 46 81',
                    'map' => $this->urlLink('Podhorce – mapa dojazdu', 'https://maps.google.com/'),
                ],
                [
                    'name' => 'Krynice',
                    'primary' => false,
                    'address' => "Krynice 83\n22-610 Krynice",
                    'phone' => '84 663 02 09',
                    'map' => $this->urlLink('Krynice – mapa dojazdu', 'https://maps.google.com/'),
                ],
                [
                    'name' => 'Jarczów',
                    'primary' => false,
                    'address' => "ul. Piłsudskiego 1\n22-640 Jarczów",
                    'phone' => '84 663 45 29',
                    'map' => $this->urlLink('Jarczów – mapa dojazdu', 'https://maps.google.com/'),
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function details(): array
    {
        return $this->block('contact-details', [
            'heading' => 'Siedziba główna',
            'address' => "ul. Janusza Petera 3\n22-600 Tomaszów Lubelski",
            'phone' => self::PHONE,
            'email' => 'rejestracja@poradniarodzinna.eu',
            'hours' => '',
            'accessibility' => 'W rejestracji działa pętla indukcyjna. Możesz też napisać e-mail.',
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink(
                'Napisz e-mail do rejestracji',
                'mailto:rejestracja@poradniarodzinna.eu',
            ),
            'map' => ['media_id' => null, 'alt_override' => null, 'decorative' => true],
            'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3152.867548125718!2d23.41558707693611!3d50.44443738779645!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x4724af1a3c418fd9%3A0x579769123bb9f6fb!2sPoradnia%20Rodzinna%20w%20Tomaszowie%20Lubelskim!5e1!3m2!1spl!2spl!4v1796766836839!5m2!1spl!2spl',
            'map_link' => $this->urlLink('Wyznacz trasę w Mapach Google', 'https://maps.google.com/'),
        ]);
    }

    /** @return array<string, mixed> */
    private function form(): array
    {
        return $this->block('contact-form', [
            'heading' => 'Napisz do nas',
            'lead' => 'Formularz służy do spraw organizacyjnych. Wizyt nie umawiamy '
                .'tą drogą — na te dzwoń pod '.self::PHONE.'.',
            'button_label' => 'Wyślij wiadomość',
            'recipient' => '',
            'success_message' => 'Dziękujemy za wiadomość. Odpowiemy w ciągu jednego '
                .'dnia roboczego.',
        ]);
    }
}
