<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Media\MediaItem;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\Concerns\BuildsPageContent;
use Illuminate\Database\Seeder;

/**
 * Podstrona „O nas".
 *
 * Nadpisuje stronę z POC-a, która trzymała treść demonstracyjną Creospace.
 * Strona główna linkuje tu z sekcji o lekarzu rodzinnym, więc nie mogła
 * dalej pokazywać cudzej wizytówki.
 *
 * Trzyma się liczb, które są już w projekcie: ponad 20 lat, dziewięć
 * poradni, cztery placówki POZ, laboratorium na miejscu. Nazwisk, dat
 * założenia ani historii nie dopisujemy — tego nikt nam nie podał.
 */
class AboutPageSeeder extends Seeder
{
    use BuildsPageContent;

    public const SLUG = 'o-nas';

    public function run(): void
    {
        $content = [
            $this->header(),
            $this->story(),
            $this->numbers(),
            $this->closingCta(
                'Zapisz się do Poradni Rodzinnej',
                'Deklarację wyboru lekarza złożysz w rejestracji dowolnej placówki.',
            ),
        ];

        Page::query()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'title' => 'O nas',
                'status' => PageStatus::Published,
                'published_at' => now()->subDay(),
                'meta_title' => 'O Poradni Rodzinnej w Tomaszowie Lubelskim',
                'meta_description' => 'Od ponad 20 lat opiekujemy się rodzinami '
                    .'z Tomaszowa Lubelskiego i okolic. Dziewięć poradni, cztery '
                    .'placówki POZ i laboratorium w jednym miejscu.',
                'content' => $content,
                'published_content' => $content,
            ],
        );
    }

    /** @return array<string, mixed> */
    private function header(): array
    {
        return $this->block('page-header', [
            'eyebrow' => 'Od ponad 20 lat',
            'heading' => 'O Poradni Rodzinnej',
            'lead' => 'Opiekujemy się rodzinami z Tomaszowa Lubelskiego i okolic. '
                .'Lekarz rodzinny, poradnie specjalistyczne i laboratorium '
                .'w jednym budynku.',
            'badges' => [
                ['icon' => 'shield', 'text' => 'NFZ'],
                ['icon' => 'pin', 'text' => 'Cztery placówki'],
            ],
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink('Poradnie POZ', '/poradnie-poz'),
            'ring_center' => '',
            'ring_center_note' => '',
            'ring_alt' => '',
            'ring' => [],
        ]);
    }

    /** @return array<string, mixed> */
    private function story(): array
    {
        return $this->block('text-image', [
            'heading' => 'Wszystko pod jednym adresem',
            'image_position' => 'right',
            'image' => [
                'media_id' => MediaItem::query()
                    ->where('title', ClinicPhotosSeeder::BUILDING)
                    ->value('id'),
                'alt_override' => null,
                'decorative' => false,
            ],
            'text' => $this->richText(
                'Jako pierwsza placówka w powiecie wprowadziliśmy otwartą rejestrację. '
                    .'Dziś pacjent załatwia u nas badanie, konsultację specjalisty '
                    .'i wizytę u lekarza rodzinnego bez jeżdżenia po mieście.',
                [
                    '9 poradni specjalistycznych w jednym budynku',
                    '4 placówki POZ: Tomaszów Lubelski, Podhorce, Krynice, Jarczów',
                    'Laboratorium Vilab na miejscu',
                ],
            ),
        ]);
    }

    /** @return array<string, mixed> */
    private function numbers(): array
    {
        return $this->block('cards', [
            'heading' => 'Co to znaczy w praktyce',
            'lead' => '',
            'badges' => [],
            'items' => [
                [
                    'icon' => 'stethoscope',
                    'title' => 'Jeden adres',
                    'text' => 'Poradnie specjalistyczne i laboratorium w tym samym '
                        .'budynku co rejestracja.',
                ],
                [
                    'icon' => 'people',
                    'title' => 'Opieka dla całej rodziny',
                    'text' => 'Od bilansów dziecka po prowadzenie chorób przewlekłych.',
                ],
                [
                    'icon' => 'accessibility',
                    'title' => 'Dostępna placówka',
                    'text' => 'Podjazd, gabinety na parterze, pętla indukcyjna '
                        .'w rejestracji.',
                ],
            ],
        ]);
    }
}
