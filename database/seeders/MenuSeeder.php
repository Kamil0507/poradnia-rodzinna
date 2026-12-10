<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Menus\Menu;
use App\Cms\Pages\Page;
use App\Cms\Support\LinkType;
use Illuminate\Database\Seeder;

/**
 * Menu — budowane po stronach, nie przed nimi.
 *
 * Wcześniej menu powstawało w ClinicSeederze, czyli przed seederami
 * podstron, i mogło wskazywać tylko na adresy wpisane z ręki. Teraz
 * pozycje wskazują na page_id, więc:
 *
 *  - zmiana sluga w panelu nie psuje menu,
 *  - pozycja prowadząca do strony w stanie Szkic po prostu się nie
 *    pokazuje (LinkResolver zwraca dla szkicu null, a MenuService
 *    pomija pozycje bez adresu) i wraca sama po opublikowaniu.
 *
 * Dlatego dokumenty formalne są tu wypisane mimo tego, że na razie są
 * szkicami: pacjent ich nie zobaczy, a przychodnia nie musi po
 * opublikowaniu pamiętać o grzebaniu w menu.
 */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        // Kolejność z uwag z 11.11 — ta sama w nagłówku, w stopce
        // i w menu mobilnym, bo to jedno menu, nie trzy.
        $trzon = [
            'Poradnie specjalistyczne' => SpecialistClinicsPageSeeder::SLUG,
            'Poradnie POZ' => PrimaryCarePageSeeder::SLUG,
            'Profilaktyka i szczepienia' => PreventionPageSeeder::SLUG,
            'Opieka koordynowana' => CoordinatedCarePageSeeder::SLUG,
            'Laboratorium Vilab' => LabPageSeeder::SLUG,
            'Dla pacjenta' => PatientInfoPageSeeder::SLUG,
            'Kontakt' => ContactPageSeeder::SLUG,
        ];

        $this->menu('main', 'Menu główne', [
            ['label' => 'Strona główna', 'url' => '/'],
            ...$this->pages($trzon),
        ]);

        $this->menu('footer-skroty', 'Na skróty', $this->pages($trzon));

        $this->menu('pasek-dostepnosci', 'Skróty dostępności', [
            // Kotwica do sekcji na istniejącej stronie, więc adres,
            // nie page_id — page_id nie przenosi fragmentu.
            ['label' => 'Tekst łatwy do czytania', 'url' => '/'.PatientInfoPageSeeder::SLUG.'#etr'],
            ...$this->pages([
                'Deklaracja dostępności' => LegalDraftPagesSeeder::SLUG_DOSTEPNOSC,
                'Mapa strony' => SiteMapPageSeeder::SLUG,
            ]),
        ]);

        $this->menu('footer-informacje', 'Informacje', $this->pages([
            'Deklaracja dostępności' => LegalDraftPagesSeeder::SLUG_DOSTEPNOSC,
            'Mapa strony' => SiteMapPageSeeder::SLUG,
            'Klauzula informacyjna RODO' => LegalDraftPagesSeeder::SLUG_RODO,
            'Prawa pacjenta' => LegalDraftPagesSeeder::SLUG_PRAWA,
            'Polityka prywatności' => LegalDraftPagesSeeder::SLUG_PRYWATNOSC,
            'Postępowania i projekty' => LegalDraftPagesSeeder::SLUG_POSTEPOWANIA,
        ]));
    }

    /**
     * Etykieta => slug zamienione na pozycje wskazujące na page_id.
     *
     * Brak strony o danym slugu pomijamy — seeder nie może wysypać się
     * na stronie, której ktoś jeszcze nie założył.
     *
     * @param  array<string, string>  $items
     * @return array<int, array{label: string, page_id: int}>
     */
    private function pages(array $items): array
    {
        $identyfikatory = Page::query()
            ->whereIn('slug', array_values($items))
            ->pluck('id', 'slug');

        $pozycje = [];

        foreach ($items as $label => $slug) {
            if ($identyfikatory->has($slug)) {
                $pozycje[] = ['label' => $label, 'page_id' => (int) $identyfikatory[$slug]];

                continue;
            }

            $this->command?->warn("  Pomijam w menu „{$label}” — brak strony „{$slug}”.");
        }

        return $pozycje;
    }

    /**
     * @param  array<int, array{label: string, url?: string, page_id?: int}>  $items
     */
    private function menu(string $handle, string $name, array $items): void
    {
        Menu::query()->updateOrCreate(
            ['handle' => $handle],
            [
                'name' => $name,
                'items' => array_map(
                    fn (array $item): array => [
                        'link' => isset($item['page_id'])
                            ? [
                                'type' => LinkType::Page->value,
                                'label' => $item['label'],
                                'page_id' => $item['page_id'],
                                'new_tab' => false,
                            ]
                            : [
                                'type' => LinkType::Url->value,
                                'label' => $item['label'],
                                'url' => $item['url'],
                                'new_tab' => false,
                            ],
                        'children' => [],
                    ],
                    $items,
                ),
            ],
        );
    }
}
