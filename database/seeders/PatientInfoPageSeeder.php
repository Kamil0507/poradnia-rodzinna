<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\Concerns\BuildsPageContent;
use Illuminate\Database\Seeder;

/**
 * Podstrona „Dla pacjenta".
 *
 * Zbiorcza strona na sprawy formalne: rejestracja, recepty, wyniki,
 * dokumentacja medyczna, prawa pacjenta, dostępność. To też miejsce,
 * z którego prowadzą odnośniki do deklaracji dostępności i RODO —
 * dokumentów, których jeszcze nie ma, więc na razie kieruje do
 * rejestracji zamiast do pustych stron.
 */
class PatientInfoPageSeeder extends Seeder
{
    use BuildsPageContent;

    public const SLUG = 'dla-pacjenta';

    public function run(): void
    {
        $content = [
            $this->header(),
            $this->matters(),
            $this->ultrasound(),
            $this->rights(),
            $this->faq(),
            $this->easyRead(),
            $this->closingCta(
                'Nie wiesz, gdzie zacząć?',
                'Rejestracja pokieruje. Dzwoń od poniedziałku do piątku.',
            ),
        ];

        Page::query()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'title' => 'Dla pacjenta',
                'status' => PageStatus::Published,
                'published_at' => now()->subDay(),
                'meta_title' => 'Dla pacjenta – rejestracja, recepty, dokumentacja',
                'meta_description' => 'Jak umówić wizytę, zamówić receptę, odebrać wyniki '
                    .'i dokumentację medyczną w Poradni Rodzinnej. Rejestracja '.self::PHONE.'.',
                'content' => $content,
                'published_content' => $content,
            ],
        );
    }

    /** @return array<string, mixed> */
    private function header(): array
    {
        return $this->block('page-header', [
            'eyebrow' => 'Sprawy formalne w jednym miejscu',
            'heading' => 'Dla pacjenta',
            'lead' => 'Jak umówić wizytę, zamówić receptę, odebrać wyniki i dokumentację. '
                .'Wszystkie sprawy załatwiamy telefonicznie lub w rejestracji.',
            'badges' => [
                ['icon' => 'phone', 'text' => 'Rejestracja '.self::PHONE],
                ['icon' => 'pin', 'text' => self::ADDRESS],
            ],
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink('Poradnie POZ', '/poradnie-poz'),
            'ring_center' => '',
            'ring_center_note' => '',
            'ring_alt' => '',
            'ring' => [],
        ]);
    }

    /**
     * Odnośnik do przygotowania do USG jamy brzusznej.
     *
     * Instrukcja ma własną stronę, bo rejestracja podaje jej adres
     * pacjentowi przy ustalaniu terminu. Tutaj zostaje sam drogowskaz.
     *
     * @return array<string, mixed>
     */
    private function ultrasound(): array
    {
        return $this->block('cta', [
            'heading' => 'Masz wyznaczone USG jamy brzusznej?',
            'lead' => 'Do tego badania trzeba przygotować się dwa dni wcześniej. '
                .'Zebraliśmy wszystkie zalecenia w jednym miejscu.',
            'tone' => 'light',
            'link' => $this->urlLink(
                'Przygotowanie do USG jamy brzusznej',
                '/'.UltrasoundPrepPageSeeder::SLUG,
            ),
        ]);
    }

    /** @return array<string, mixed> */
    private function matters(): array
    {
        return $this->block('cards', [
            'heading' => 'Najczęstsze sprawy',
            'lead' => '',
            'badges' => [],
            'items' => [
                [
                    'icon' => 'phone',
                    'title' => 'Umówienie wizyty',
                    'text' => 'Telefonicznie pod '.self::PHONE.'. Nie prowadzimy '
                        .'zapisów online.',
                ],
                [
                    'icon' => 'document',
                    'title' => 'Recepta na leki stałe',
                    'text' => 'Zgłoś potrzebę w rejestracji. Receptę wystawiamy '
                        .'elektronicznie.',
                ],
                [
                    'icon' => 'lab',
                    'title' => 'Wyniki badań',
                    'text' => 'Do odbioru w rejestracji. Czas oczekiwania podaje '
                        .'laboratorium.',
                ],
                [
                    'icon' => 'clipboard',
                    'title' => 'Dokumentacja medyczna',
                    'text' => 'Wydajemy na wniosek pacjenta lub osoby upoważnionej.',
                ],
                [
                    'icon' => 'calendar',
                    'title' => 'Odwołanie wizyty',
                    'text' => 'Zadzwoń jak najwcześniej — zwolniony termin trafi '
                        .'do innego pacjenta.',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function rights(): array
    {
        return $this->block('list-cards', [
            'heading' => 'Dobrze wiedzieć',
            'lead' => '',
            'items' => [
                [
                    'icon' => 'people',
                    'title' => 'Prawa pacjenta',
                    'bullets' => "prawo do informacji o stanie zdrowia\n"
                        ."prawo do dokumentacji medycznej\nprawo do zgłaszania uwag",
                    'note' => 'Pełna treść praw pacjenta jest wywieszona w rejestracji.',
                ],
                [
                    'icon' => 'shield',
                    'title' => 'Ochrona danych',
                    'bullets' => "dane przetwarzamy wyłącznie w celach leczniczych\n"
                        .'masz prawo wglądu i poprawiania swoich danych',
                    'note' => 'Klauzula informacyjna RODO dostępna w rejestracji.',
                ],
                [
                    'icon' => 'accessibility',
                    'title' => 'Dostępność placówki',
                    'bullets' => "podjazd przy wejściu\ngabinety na parterze\n"
                        ."toaleta dla osób z niepełnosprawnościami\npętla indukcyjna w rejestracji",
                    'note' => '',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function faq(): array
    {
        return $this->block('faq', [
            'heading' => 'Pytania i odpowiedzi',
            'items' => [
                [
                    'question' => 'Czy mogę umówić wizytę przez internet?',
                    'answer' => $this->richText(
                        'Nie. Rejestracja jest wyłącznie telefoniczna, pod '.self::PHONE.'.',
                    ),
                ],
                [
                    'question' => 'Jak zamówić receptę na leki, które biorę na stałe?',
                    'answer' => $this->richText(
                        'Zgłoś to w rejestracji. Lekarz wystawia e-receptę, a Ty '
                            .'dostajesz czterocyfrowy kod — do apteki wystarczy on '
                            .'i numer PESEL.',
                    ),
                ],
                [
                    'question' => 'Kto może odebrać moją dokumentację medyczną?',
                    'answer' => $this->richText(
                        'Ty albo osoba, którą pisemnie upoważnisz. Upoważnienie '
                            .'składa się w rejestracji.',
                    ),
                ],
                [
                    'question' => 'Gdzie zgłosić uwagę do pracy przychodni?',
                    'answer' => $this->richText(
                        'W rejestracji albo e-mailem. Każdą uwagą zajmuje się '
                            .'kierownictwo przychodni.',
                    ),
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function easyRead(): array
    {
        return $this->block('easy-read', [
            'heading' => 'Dla pacjenta – tekst łatwy do czytania',
            'items' => [
                ['icon' => 'phone', 'text' => 'Na wizytę umawiasz się przez telefon. '
                    .'Numer to '.self::PHONE.'.'],
                ['icon' => 'document', 'text' => 'Receptę na stałe leki zamawiasz w rejestracji.'],
                ['icon' => 'lab', 'text' => 'Wyniki badań odbierasz w rejestracji.'],
                ['icon' => 'accessibility', 'text' => 'Do przychodni wjedziesz wózkiem. '
                    .'Gabinety są na parterze.'],
                ['icon' => 'people', 'text' => 'Jeśli czegoś nie rozumiesz, zapytaj w rejestracji. '
                    .'Pomożemy.'],
            ],
            'link' => $this->phoneLink('Zadzwoń, jeśli masz pytanie'),
        ]);
    }
}
