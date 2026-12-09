<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\Concerns\BuildsPageContent;
use Illuminate\Database\Seeder;

/**
 * Podstrona „Opieka koordynowana" wg makiety A3.
 *
 * Treść przepisana z projektu, żeby dało się obejrzeć układ bez ręcznego
 * klikania w panelu. Docelowo prowadzi ją redakcja — to punkt startowy,
 * nie źródło prawdy.
 */
class CoordinatedCarePageSeeder extends Seeder
{
    use BuildsPageContent;

    public const SLUG = 'opieka-koordynowana';

    public function run(): void
    {
        $content = [
            $this->header(),
            $this->definition(),
            $this->areas(),
            $this->benefits(),
            $this->steps(),
            $this->plan(),
            $this->easyRead(),
            $this->cta(),
        ];

        Page::query()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'title' => 'Opieka koordynowana',
                'status' => PageStatus::Published,
                'published_at' => now()->subDay(),
                'meta_title' => 'Opieka koordynowana w POZ',
                'meta_description' => 'Kompleksowa diagnostyka i leczenie chorób przewlekłych '
                    .'pod opieką lekarza rodzinnego i zespołu specjalistów. Rejestracja '
                    .self::PHONE.'.',
                'content' => $content,
                'published_content' => $content,
            ],
        );
    }

    /** @return array<string, mixed> */
    private function header(): array
    {
        return $this->block('page-header', [
            'eyebrow' => 'Opieka koordynowana w POZ',
            'heading' => 'Opieka koordynowana',
            'lead' => 'Kompleksowa diagnostyka i leczenie chorób przewlekłych w jednym '
                .'miejscu — pod opieką lekarza rodzinnego i zespołu specjalistów.',
            'badges' => [
                ['icon' => 'shield', 'text' => 'NFZ'],
                ['icon' => 'people', 'text' => 'Dla pacjentów POZ Poradni Rodzinnej'],
            ],
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink('Jak skorzystać – 3 kroki', '#kroki'),
            'ring_center' => 'Lekarz rodzinny',
            'ring_center_note' => 'plan opieki IPOM',
            'ring_alt' => 'Lekarz rodzinny koordynuje opiekę w pięciu obszarach: '
                .'kardiologia, diabetologia, endokrynologia, pulmonologia i nefrologia.',
            'ring' => [
                ['icon' => 'heart', 'name' => 'Kardiologia'],
                ['icon' => 'drop', 'name' => 'Diabetologia'],
                ['icon' => 'stethoscope', 'name' => 'Endokrynologia'],
                ['icon' => 'pulse', 'name' => 'Pulmonologia'],
                ['icon' => 'lab', 'name' => 'Nefrologia'],
            ],
        ]);
    }

    /**
     * Czym jest opieka koordynowana — definicja wprost od klienta.
     *
     * Makieta A3 zaczynała od pięciu obszarów, czyli od szczegółu.
     * Pacjent, który pierwszy raz słyszy tę nazwę, potrzebuje najpierw
     * zdania, co to w ogóle jest.
     *
     * @return array<string, mixed>
     */
    private function definition(): array
    {
        return $this->prose('Czym jest opieka koordynowana', [
            'Opieka koordynowana to model organizacji świadczeń w podstawowej opiece '
                .'zdrowotnej, który umożliwia rozszerzenie diagnostyki i leczenia '
                .'wybranych chorób przewlekłych. Dzięki niej pacjent może skorzystać '
                .'z szerszego zakresu badań, konsultacji specjalistycznych oraz porad '
                .'edukacyjnych i dietetycznych w ramach POZ.',
            'Poradnia Rodzinna systematycznie wdraża opiekę koordynowaną we wszystkich '
                .'ścieżkach i wykorzystuje jej możliwości.',
        ]);
    }

    /**
     * Indywidualny Plan Opieki Medycznej i droga do opieki koordynowanej.
     *
     * @return array<string, mixed>
     */
    private function plan(): array
    {
        return $this->prose('Indywidualny Plan Opieki Medycznej', [
            'Podstawą opieki koordynowanej jest Indywidualny Plan Opieki Medycznej '
                .'(IPOM), opracowywany przez lekarza POZ. Określa on zalecane badania, '
                .'konsultacje i kolejne etapy postępowania medycznego, dostosowane '
                .'do potrzeb konkretnego pacjenta. Opiekę współrealizuje zespół '
                .'koordynatorów, pielęgniarek, położnych, dietetyków i edukatorów.',
            'Pierwszym krokiem jest konsultacja z lekarzem POZ. To lekarz, na podstawie '
                .'rozpoznania, stanu zdrowia i potrzeb pacjenta, decyduje o objęciu go '
                .'opieką koordynowaną oraz ustala zakres niezbędnej diagnostyki '
                .'i leczenia.',
            'Opieka koordynowana pozwala prowadzić diagnostykę i leczenie w sposób '
                .'bardziej uporządkowany, zapewniając pacjentowi lepszą organizację '
                .'świadczeń oraz ciągłość opieki.',
        ]);
    }

    /** @return array<string, mixed> */
    private function areas(): array
    {
        return $this->block('list-cards', [
            'heading' => 'Pięć obszarów opieki',
            'lead' => 'Poradnia Rodzinna wdraża opiekę koordynowaną we wszystkich ścieżkach.',
            'items' => [
                [
                    'icon' => 'heart',
                    'title' => 'Kardiologia',
                    'bullets' => "nadciśnienie tętnicze\nniewydolność serca\n"
                        ."choroba niedokrwienna serca\nmigotanie przedsionków",
                    'note' => 'Na miejscu m.in. echo serca, Holter i próba wysiłkowa.',
                ],
                [
                    'icon' => 'drop',
                    'title' => 'Diabetologia',
                    'bullets' => "cukrzyca\nstan przedcukrzycowy",
                    'note' => '',
                ],
                [
                    'icon' => 'stethoscope',
                    'title' => 'Endokrynologia',
                    'bullets' => "niedoczynność i nadczynność tarczycy\ndiagnostyka guzków tarczycy",
                    'note' => 'Biopsja tarczycy wykonywana na miejscu.',
                ],
                [
                    'icon' => 'pulse',
                    'title' => 'Pulmonologia',
                    'bullets' => "astma oskrzelowa\nprzewlekła obturacyjna choroba płuc (POChP)",
                    'note' => '',
                ],
                [
                    'icon' => 'lab',
                    'title' => 'Nefrologia',
                    'bullets' => 'przewlekła choroba nerek',
                    'note' => '',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function benefits(): array
    {
        return $this->block('cards', [
            'heading' => 'Korzyści dla Ciebie',
            'lead' => 'W ramach opieki koordynowanej lekarz POZ może zaplanować '
                .'i zlecić dodatkowe badania diagnostyczne, a w uzasadnionych '
                .'przypadkach również konsultację lekarza specjalisty.',
            'badges' => array_map(
                fn (string $text): array => ['text' => $text],
                ['Lekarz rodzinny', 'Koordynatorzy opieki', 'Pielęgniarki',
                    'Położne', 'Dietetycy', 'Edukatorzy'],
            ),
            'items' => [
                [
                    'icon' => 'bolt',
                    'title' => 'Szybsza diagnostyka',
                    'text' => 'Badania zleca od razu Twój lekarz rodzinny.',
                ],
                [
                    'icon' => 'people',
                    'title' => 'Konsultacje specjalistów',
                    'text' => 'Krótsza droga do specjalisty w przychodni.',
                ],
                [
                    'icon' => 'lab',
                    'title' => 'Więcej badań w POZ',
                    'text' => 'Szerszy zakres badań, np. echo serca czy Holter.',
                ],
                [
                    'icon' => 'heart',
                    'title' => 'Porady edukacyjne i dietetyczne',
                    'text' => 'Wiesz, jak dbać o siebie z chorobą przewlekłą.',
                ],
                [
                    'icon' => 'clipboard',
                    'title' => 'Indywidualny plan opieki',
                    'text' => 'Badania, konsultacje i kontrole zaplanowane dla Ciebie.',
                ],
                [
                    'icon' => 'check',
                    'title' => 'Lepsza kontrola choroby',
                    'text' => 'Regularne wizyty i badania trzymają chorobę przewlekłą '
                        .'pod kontrolą.',
                ],
                [
                    'icon' => 'search',
                    'title' => 'Wczesne wykrywanie powikłań',
                    'text' => 'Powikłania widać wcześniej, zanim zrobią się groźne.',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function steps(): array
    {
        return $this->block('steps', [
            'heading' => 'Trzy kroki do opieki koordynowanej',
            'lead' => 'Pierwszym krokiem jest zawsze wizyta u lekarza POZ. '
                .'To lekarz decyduje o objęciu Cię opieką.',
            'items' => [
                [
                    'title' => 'Wizyta u lekarza POZ',
                    'text' => 'Lekarz rodzinny ocenia Twój stan zdrowia i decyduje '
                        .'o objęciu Cię opieką koordynowaną.',
                ],
                [
                    'title' => 'Indywidualny Plan Opieki Medycznej (IPOM)',
                    'text' => 'Lekarz przygotowuje plan: jakie badania, konsultacje '
                        .'i kontrole są Ci potrzebne.',
                ],
                [
                    'title' => 'Badania i konsultacje',
                    'text' => 'Wykonujesz badania i konsultacje w przychodni. Wspiera Cię '
                        .'zespół koordynatorów, pielęgniarek, położnych, dietetyków '
                        .'i edukatorów.',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function easyRead(): array
    {
        return $this->block('easy-read', [
            'heading' => 'Opieka koordynowana – tekst łatwy do czytania',
            'items' => [
                [
                    'icon' => 'drop',
                    'text' => 'Masz chorobę, która trwa długo. Na przykład cukrzycę '
                        .'albo wysokie ciśnienie.',
                ],
                ['icon' => 'stethoscope', 'text' => 'Idziesz do swojego lekarza rodzinnego.'],
                ['icon' => 'clipboard', 'text' => 'Lekarz robi dla Ciebie plan leczenia. Ten plan to IPOM.'],
                ['icon' => 'lab', 'text' => 'Robisz badania w przychodni. Rozmawiasz z lekarzem specjalistą.'],
                ['icon' => 'people', 'text' => 'Nie musisz sam szukać specjalisty. Pomaga Ci zespół przychodni.'],
            ],
            'link' => $this->urlLink('Wszystkie teksty łatwe do czytania', '/dla-pacjenta#etr'),
        ]);
    }

    /** @return array<string, mixed> */
    private function cta(): array
    {
        return $this->block('cta', [
            'heading' => 'Zapytaj o opiekę koordynowaną',
            'lead' => 'Umów wizytę u swojego lekarza rodzinnego. Rejestracja jest telefoniczna.',
            'tone' => 'navy',
            'link' => $this->phoneLink('Zadzwoń: '.self::PHONE),
        ]);
    }
}
