<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\Concerns\BuildsPageContent;
use Illuminate\Database\Seeder;

/**
 * Podstrony poszczególnych poradni specjalistycznych.
 *
 * Treść pochodzi wprost od klienta (dokument „02 Poradnie specjalistyczne",
 * 05.11.2026) i jest przepisana wiernie. Nic tu nie jest dopisane: opisy
 * chorób, listy objawów i zalecenia przed wizytą to teksty medyczne, więc
 * żadnego zdania nie wymyślamy ani nie „poprawiamy" stylistycznie.
 *
 * Dwie rzeczy z tego dokumentu celowo tu NIE trafiły:
 * — godziny przyjęć, bo pierwsze zdanie dokumentu brzmi „Na razie godzin
 *   nie wrzucamy";
 * — przygotowanie do USG jamy brzusznej oraz nowy opis opieki
 *   koordynowanej, bo to treść dla innych podstron, nie dla poradni.
 *
 * Dziewięć osobnych seederów powtarzałoby ten sam szkielet dziewięć razy,
 * dlatego jedna klasa składa wszystkie strony z opisu w tablicy.
 */
class SpecialistClinicPagesSeeder extends Seeder
{
    use BuildsPageContent;

    /** Strona nadrzędna — wraca z niej odnośnik w nagłówku każdej poradni. */
    private const PARENT = '/poradnie-specjalistyczne';

    public function run(): void
    {
        foreach ($this->clinics() as $clinic) {
            $this->buildPage($clinic);
        }
    }

    /**
     * Adresy podstron, do których linkuje siatka poradni.
     *
     * @return array<string, string> nazwa poradni => adres
     */
    public static function links(): array
    {
        return [
            'Poradnia Kardiologiczna' => '/poradnia-kardiologiczna',
            'Poradnia Chorób Metabolicznych' => '/poradnia-chorob-metabolicznych',
            'Poradnia Endokrynologiczna' => '/poradnia-endokrynologiczna',
            'Poradnia Neurologiczna' => '/poradnia-neurologiczna',
            'Poradnia Reumatologiczna' => '/poradnia-reumatologiczna',
            'Poradnia Ginekologiczna' => '/poradnia-ginekologiczna',
            'Poradnia Chorób Płuc – Pulmonologiczna' => '/poradnia-chorob-pluc',
            'Poradnia Logopedyczna' => '/poradnia-logopedyczna',
            'Poradnia Medycyny Sportowej' => '/poradnia-medycyny-sportowej',
        ];
    }

    /**
     * @param  array<string, mixed>  $clinic
     */
    private function buildPage(array $clinic): void
    {
        $content = array_values(array_filter([
            $this->header($clinic),
            ...$clinic['blocks'],
            $this->doctors($clinic),
            $this->closingCta(
                'Umów wizytę: '.$clinic['title'],
                $clinic['closing'],
            ),
        ]));

        Page::query()->updateOrCreate(
            ['slug' => $clinic['slug']],
            [
                'title' => $clinic['title'],
                'status' => PageStatus::Published,
                'published_at' => now()->subDay(),
                'meta_title' => $clinic['title'].' w Tomaszowie Lubelskim',
                'meta_description' => $clinic['meta'],
                'content' => $content,
                'published_content' => $content,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $clinic
     * @return array<string, mixed>
     */
    private function header(array $clinic): array
    {
        $badges = [
            ['icon' => 'shield', 'text' => 'NFZ i prywatnie'],
            $clinic['referral']
                ? ['icon' => 'document', 'text' => 'Wymaga skierowania']
                : ['icon' => 'document', 'text' => 'Bez skierowania'],
            ['icon' => 'pin', 'text' => 'ul. Petera 3, Tomaszów Lubelski'],
        ];

        return $this->block('page-header', [
            'eyebrow' => 'Poradnie specjalistyczne',
            'heading' => $clinic['title'],
            'lead' => $clinic['lead'],
            'badges' => $badges,
            'cta' => $this->phoneLink('Zadzwoń do rejestracji'),
            'cta_secondary' => $this->urlLink('Wszystkie poradnie', self::PARENT),
            'ring_center' => '',
            'ring_center_note' => '',
            'ring_alt' => '',
            'ring' => [],
        ]);
    }

    /**
     * Lista lekarzy. Poradnia Endokrynologiczna nie ma jej w dokumencie,
     * więc tam blok w ogóle się nie pojawia — pusta sekcja „Lekarze"
     * wyglądałaby jak błąd strony.
     *
     * @param  array<string, mixed>  $clinic
     * @return array<string, mixed>|null
     */
    private function doctors(array $clinic): ?array
    {
        if ($clinic['doctors'] === []) {
            return null;
        }

        return $this->block('cards', [
            'heading' => 'Kto przyjmuje w poradni',
            'lead' => 'Grafik przyjęć poszczególnych lekarzy potwierdza rejestracja '
                .'pod numerem '.self::PHONE.'.',
            'badges' => [],
            'items' => array_map(
                fn (array $doctor): array => [
                    'icon' => 'stethoscope',
                    'title' => $doctor[0],
                    'text' => $doctor[1],
                ],
                $clinic['doctors'],
            ),
        ]);
    }

    /**
     * Jedna karta z wypunktowaniem — do list, które nie dzielą się
     * na kategorie (objawy, zakres świadczeń, przygotowanie do wizyty).
     *
     * @param  array<int, string>  $bullets
     * @return array<string, mixed>
     */
    private function singleList(string $heading, string $lead, string $title, array $bullets, string $note = '', string $icon = 'clipboard'): array
    {
        return $this->block('list-cards', [
            'heading' => $heading,
            'lead' => $lead,
            'items' => [[
                'icon' => $icon,
                'title' => $title,
                'bullets' => implode("\n", $bullets),
                'note' => $note,
            ]],
        ]);
    }

    /**
     * Kilka kart z wypunktowaniem — do list podzielonych na kategorie.
     *
     * @param  array<string, array<int, string>>  $groups
     * @return array<string, mixed>
     */
    private function groupedList(string $heading, string $lead, array $groups, string $icon = 'stethoscope'): array
    {
        return $this->block('list-cards', [
            'heading' => $heading,
            'lead' => $lead,
            'items' => array_map(
                fn (string $title, array $bullets): array => [
                    'icon' => $icon,
                    'title' => $title,
                    'bullets' => implode("\n", $bullets),
                    'note' => '',
                ],
                array_keys($groups),
                $groups,
            ),
        ]);
    }

    /**
     * Sekcja z samą prozą.
     *
     * @param  array<int, string>  $paragraphs
     * @return array<string, mixed>
     */
    private function prose(string $heading, array $paragraphs, string $width = 'narrow'): array
    {
        return $this->block('prose', [
            'heading' => $heading,
            'text' => [
                'type' => 'doc',
                'content' => array_map(
                    fn (string $text): array => [
                        'type' => 'paragraph',
                        'content' => [['type' => 'text', 'text' => $text]],
                    ],
                    $paragraphs,
                ),
            ],
            'width' => $width,
        ]);
    }

    /**
     * Formalności, te same w układzie dla każdej poradni.
     *
     * @param  array<int, string>  $prep
     * @return array<string, mixed>
     */
    private function formalities(string $nfz, array $prep, string $prepNote = ''): array
    {
        $items = [
            [
                'question' => 'Świadczenia w ramach NFZ',
                'answer' => $this->richText($nfz),
            ],
            [
                'question' => 'Jak przygotować się do pierwszej wizyty?',
                'answer' => $this->richText('Na wizytę warto zabrać:', $prep),
            ],
        ];

        if ($prepNote !== '') {
            $items[] = [
                'question' => 'O czym jeszcze warto pomyśleć przed wizytą',
                'answer' => $this->richText($prepNote),
            ];
        }

        return $this->block('faq', [
            'heading' => 'Formalności i przygotowanie',
            'items' => $items,
        ]);
    }

    /**
     * Opis wszystkich dziewięciu poradni.
     *
     * @return array<int, array<string, mixed>>
     */
    private function clinics(): array
    {
        return [
            $this->cardiology(),
            $this->metabolic(),
            $this->endocrinology(),
            $this->neurology(),
            $this->rheumatology(),
            $this->gynaecology(),
            $this->pulmonology(),
            $this->speechTherapy(),
            $this->sportsMedicine(),
        ];
    }

    /** @return array<string, mixed> */
    private function cardiology(): array
    {
        return [
            'slug' => 'poradnia-kardiologiczna',
            'title' => 'Poradnia Kardiologiczna',
            'referral' => true,
            'meta' => 'Diagnostyka, leczenie i profilaktyka chorób układu sercowo-naczyniowego '
                .'w Tomaszowie Lubelskim. Przyjęcia w ramach NFZ, rejestracja '.self::PHONE.'.',
            'lead' => 'Kompleksowa diagnostyka, leczenie i profilaktyka chorób układu '
                .'sercowo-naczyniowego.',
            'closing' => 'Zadbaj o zdrowie swojego serca. Wczesna diagnostyka, właściwie dobrane '
                .'leczenie i regularna kontrola kardiologiczna pomagają ograniczyć ryzyko '
                .'poważnych powikłań sercowo-naczyniowych.',
            'doctors' => [
                ['Lek. Paweł Podoba', 'Specjalista kardiolog'],
                ['Lek. Maciej Kałużynski', 'Specjalista kardiolog'],
                ['Lek. Grażyna Prokop-Lewicka', 'Specjalista kardiolog'],
            ],
            'blocks' => [
                $this->prose('', [
                    'Poradnia kardiologiczna zajmuje się diagnostyką, leczeniem oraz '
                        .'monitorowaniem chorób serca i układu krążenia. Zapewniamy '
                        .'specjalistyczną opiekę kardiologiczną pacjentom wymagającym '
                        .'konsultacji, pogłębionej diagnostyki oraz długoterminowego leczenia '
                        .'chorób układu sercowo-naczyniowego.',
                    'W ramach świadczeń finansowanych przez Narodowy Fundusz Zdrowia (NFZ) '
                        .'pacjenci mogą korzystać z konsultacji lekarskich, diagnostyki oraz '
                        .'zaleceń terapeutycznych dostosowanych do indywidualnego stanu zdrowia.',
                ]),

                $this->singleList(
                    'Jakimi problemami zajmuje się poradnia?',
                    'W poradni diagnozujemy i leczymy między innymi:',
                    'Choroby serca i układu krążenia',
                    [
                        'Nadciśnienie tętnicze – diagnostyka, dobór leczenia i kontrola skuteczności terapii.',
                        'Chorobę niedokrwienną serca – diagnostyka i prowadzenie pacjentów z podejrzeniem lub rozpoznaną chorobą wieńcową.',
                        'Niewydolność serca – ocena wydolności układu krążenia, optymalizacja farmakoterapii i monitorowanie przebiegu choroby.',
                        'Zaburzenia rytmu serca – diagnostyka kołatań serca, tachykardii, bradykardii i innych zaburzeń rytmu.',
                        'Migotanie przedsionków – ocena ryzyka powikłań zakrzepowo-zatorowych, dobór leczenia przeciwkrzepliwego i kontrola terapii.',
                        'Wady zastawkowe serca – diagnostyka i monitorowanie zmian dotyczących zastawek serca.',
                        'Zaburzenia lipidowe – ocena ryzyka sercowo-naczyniowego oraz dobór leczenia obniżającego poziom cholesterolu.',
                        'Choroby mięśnia sercowego – diagnostyka i monitorowanie kardiomiopatii oraz innych schorzeń mięśnia sercowego.',
                        'Stany po zawale serca i zabiegach kardiologicznych – dalsze leczenie, kontrola i profilaktyka kolejnych incydentów sercowo-naczyniowych.',
                    ],
                    icon: 'heart',
                ),

                $this->singleList(
                    'Kiedy możemy podejrzewać, że mamy problem z układem krążenia?',
                    'Konsultacja lekarza rodzinnego jest wskazana szczególnie w przypadku '
                        .'występowania takich objawów jak:',
                    'Objawy, z którymi warto zgłosić się do lekarza rodzinnego',
                    [
                        'ból, ucisk lub dyskomfort w klatce piersiowej,',
                        'kołatanie serca lub uczucie nierównego bicia serca,',
                        'duszność podczas wysiłku lub w spoczynku,',
                        'szybkie męczenie się i obniżenie tolerancji wysiłku,',
                        'zawroty głowy i stany przedomdleniowe,',
                        'omdlenia,',
                        'obrzęki kończyn dolnych,',
                        'utrzymujące się podwyższone wartości ciśnienia tętniczego.',
                    ],
                    note: 'Lekarz rodzinny po przeprowadzeniu badania i ewentualnym wykonaniu '
                        .'badań dodatkowych podejmuje decyzję o potrzebie konsultacji '
                        .'kardiologicznej i wystawia skierowanie.',
                    icon: 'pulse',
                ),

                $this->singleList(
                    'Zakres świadczeń',
                    'W ramach poradni kardiologicznej realizujemy:',
                    'Co obejmuje wizyta',
                    [
                        'konsultacje kardiologiczne i badanie lekarskie,',
                        'ocenę układu sercowo-naczyniowego,',
                        'analizę dotychczasowej dokumentacji medycznej i wyników badań,',
                        'diagnostykę przyczyn dolegliwości kardiologicznych,',
                        'ustalanie i modyfikację leczenia farmakologicznego,',
                        'ocenę skuteczności i bezpieczeństwa stosowanej terapii,',
                        'monitorowanie pacjentów z chorobami przewlekłymi,',
                        'ocenę ryzyka sercowo-naczyniowego i zalecenia dotyczące profilaktyki,',
                        'kwalifikację do dalszej diagnostyki lub leczenia specjalistycznego.',
                    ],
                    note: 'W zależności od wskazań medycznych lekarz może zlecić odpowiednie '
                        .'badania diagnostyczne, w tym badanie EKG spoczynkowe, EKG wysiłkowe '
                        .'(test wysiłkowy EKG), echokardiografię serca, Holter EKG, Holter '
                        .'ciśnieniowy oraz badania laboratoryjne.',
                ),

                $this->formalities(
                    'Wizyty w poradni kardiologicznej realizowane są w ramach umowy '
                        .'z Narodowym Funduszem Zdrowia. Świadczenia są bezpłatne dla pacjentów '
                        .'uprawnionych do korzystania z publicznej opieki zdrowotnej. Do poradni '
                        .'wymagane jest skierowanie od lekarza podstawowej opieki zdrowotnej lub '
                        .'innego lekarza posiadającego uprawnienia do wystawiania skierowań '
                        .'w ramach NFZ.',
                    [
                        'skierowanie do poradni kardiologicznej,',
                        'dowód osobisty lub dokument potwierdzający tożsamość,',
                        'dotychczasową dokumentację medyczną (karty informacyjne, zaświadczenia lekarskie),',
                        'wyniki wcześniejszych badań kardiologicznych (EKG, test wysiłkowy, echo serca, Holter EKG i RR),',
                        'aktualne wyniki badań laboratoryjnych,',
                        'listę przyjmowanych leków wraz z dawkowaniem.',
                    ],
                    'Jeżeli pacjent prowadzi dzienniczek pomiarów ciśnienia tętniczego, tętna '
                        .'lub glukozy, warto również zabrać go na konsultację.',
                ),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function metabolic(): array
    {
        return [
            'slug' => 'poradnia-chorob-metabolicznych',
            'title' => 'Poradnia Chorób Metabolicznych',
            'referral' => true,
            'meta' => 'Diagnostyka i leczenie zaburzeń metabolicznych, chorób tarczycy, '
                .'zaburzeń lipidowych i węglowodanowych. NFZ, rejestracja '.self::PHONE.'.',
            'lead' => 'Kompleksowa diagnostyka i leczenie zaburzeń metabolicznych oraz chorób '
                .'wpływających na prawidłowe funkcjonowanie organizmu.',
            'closing' => 'Zadbaj o prawidłowy metabolizm i zdrowie na lata. Wczesne wykrywanie '
                .'zaburzeń metabolicznych, właściwie dobrane leczenie i regularna kontrola '
                .'specjalistyczna pomagają ograniczyć ryzyko rozwoju cukrzycy, chorób '
                .'sercowo-naczyniowych oraz powikłań narządowych.',
            'doctors' => [
                ['Lek. Ewa Dolanowska', 'Specjalista endokrynologii i chorób wewnętrznych'],
            ],
            'blocks' => [
                $this->prose('', [
                    'Poradnia chorób metabolicznych zajmuje się diagnostyką, leczeniem '
                        .'i monitorowaniem zaburzeń przemiany materii oraz chorób wpływających '
                        .'na gospodarkę hormonalną, lipidową i węglowodanową organizmu.',
                    'Opiekę nad pacjentami sprawuje lekarz specjalista endokrynologii i chorób '
                        .'wewnętrznych, łączący wiedzę z zakresu chorób hormonalnych '
                        .'i internistycznych. Pozwala to na kompleksową ocenę stanu zdrowia, '
                        .'uwzględniającą wzajemne powiązania pomiędzy funkcjonowaniem układu '
                        .'hormonalnego, metabolizmem, pracą nerek i układem sercowo-naczyniowym.',
                    'Szczególną uwagę poświęcamy pacjentom z chorobami przewlekłymi, u których '
                        .'zaburzenia metaboliczne wymagają regularnej kontroli, indywidualnego '
                        .'doboru leczenia i oceny ryzyka powikłań.',
                ]),

                $this->groupedList(
                    'Jakimi chorobami i zaburzeniami zajmuje się poradnia?',
                    '',
                    [
                        'Choroby tarczycy i zaburzenia hormonalne' => [
                            'niedoczynność i nadczynność tarczycy,',
                            'choroba Hashimoto,',
                            'choroba Gravesa-Basedowa,',
                            'guzki tarczycy i wole guzkowe,',
                            'zaburzenia gospodarki wapniowo-fosforanowej,',
                            'zaburzenia metaboliczne generowane przez inne choroby endokrynologiczne.',
                        ],
                        'Zaburzenia lipidowe i gospodarki cholesterolowej' => [
                            'podwyższony poziom cholesterolu całkowitego i LDL: hipercholesterolemia, hipertriglicerydemia, dyslipidemia mieszana,',
                            'podwyższony poziom lipoproteiny A – Lp(a),',
                            'zaburzenia lipidowe związane z chorobami metabolicznymi i hormonalnymi,',
                            'ocena ryzyka sercowo-naczyniowego i dobór leczenia obniżającego poziom lipidów.',
                        ],
                        'Zaburzenia gospodarki węglowodanowej i cukrzyca' => [
                            'cukrzyca typu 2,',
                            'stan przedcukrzycowy,',
                            'insulinooporność,',
                            'nieprawidłowa glikemia na czczo,',
                            'zaburzenia tolerancji glukozy,',
                            'zaburzenia metaboliczne związane z nadmierną masą ciała.',
                        ],
                        'Choroby nerek i zaburzenia metaboliczne związane z ich funkcjonowaniem' => [
                            'przewlekła choroba nerek,',
                            'zaburzenia gospodarki elektrolitowej,',
                            'zaburzenia gospodarki wapniowo-fosforanowej,',
                            'nieprawidłowości metaboliczne towarzyszące obniżeniu funkcji nerek,',
                            'ocena wpływu chorób metabolicznych na funkcjonowanie nerek.',
                        ],
                        'Zespół metaboliczny, otyłość i inne zaburzenia metaboliczne' => [
                            'zespół metaboliczny,',
                            'otyłość i nadwaga z zaburzeniami metabolicznymi,',
                            'współwystępowanie nadciśnienia tętniczego, dyslipidemii i zaburzeń gospodarki węglowodanowej,',
                            'metaboliczne następstwa zaburzeń hormonalnych i innych chorób metabolicznych,',
                            'zwiększone ryzyko rozwoju cukrzycy typu 2 i chorób sercowo-naczyniowych.',
                        ],
                    ],
                    icon: 'drop',
                ),

                $this->singleList(
                    'Kiedy warto zgłosić się do poradni?',
                    'Konsultacja specjalistyczna jest wskazana szczególnie w przypadku:',
                    'Sytuacje, w których warto umówić konsultację',
                    [
                        'podejrzenia występowania zaburzeń metabolicznych,',
                        'współwystępowania kilku chorób przewlekłych generujących zaburzenia metaboliczne wymagających skoordynowanego leczenia,',
                        'nieprawidłowych wyników badań TSH, FT3, FT4 lub innych hormonów,',
                        'podwyższonego poziomu cholesterolu lub triglicerydów,',
                        'podwyższonego stężenia glukozy lub hemoglobiny glikowanej HbA1c,',
                        'podejrzenia insulinooporności lub stanu przedcukrzycowego,',
                        'nieprawidłowych wyników badań oceniających funkcję nerek,',
                        'trudności w uzyskaniu prawidłowych wartości glikemii i lipidów pomimo stosowanego leczenia,',
                        'nadmiernej masy ciała współistniejącej z zaburzeniami metabolicznymi.',
                    ],
                ),

                $this->singleList(
                    'Zakres świadczeń',
                    'W ramach poradni realizujemy:',
                    'Co obejmuje wizyta',
                    [
                        'konsultacje specjalistyczne z zakresu chorób metabolicznych,',
                        'ocenę stanu zdrowia i analizę wyników badań laboratoryjnych,',
                        'diagnostykę zaburzeń gospodarki hormonalnej, lipidowej i węglowodanowej,',
                        'ocenę funkcji tarczycy i innych parametrów hormonalnych,',
                        'ocenę zaburzeń metabolicznych związanych z chorobami nerek,',
                        'ocenę ryzyka sercowo-naczyniowego i metabolicznego,',
                        'ustalanie oraz modyfikację leczenia farmakologicznego,',
                        'monitorowanie skuteczności i bezpieczeństwa stosowanej terapii,',
                        'kontrolę pacjentów z chorobami przewlekłymi,',
                        'zalecenia dotyczące profilaktyki powikłań metabolicznych.',
                    ],
                    note: 'W zależności od wskazań medycznych lekarz może zlecić badania '
                        .'laboratoryjne oraz odpowiednie badania diagnostyczne niezbędne '
                        .'do ustalenia rozpoznania i prowadzenia leczenia.',
                ),

                $this->formalities(
                    'Poradnia realizuje świadczenia w ramach umowy z Narodowym Funduszem '
                        .'Zdrowia. Wizyty są bezpłatne dla pacjentów uprawnionych do korzystania '
                        .'z publicznej opieki zdrowotnej. Do poradni wymagane jest skierowanie '
                        .'od lekarza podstawowej opieki zdrowotnej lub innego lekarza '
                        .'posiadającego uprawnienia do wystawiania skierowań w ramach NFZ, '
                        .'z uwzględnieniem ustawowych wyjątków.',
                    [
                        'skierowanie do poradni,',
                        'dotychczasową dokumentację medyczną,',
                        'aktualne i wcześniejsze wyniki badań laboratoryjnych,',
                        'wyniki badań hormonalnych (np. TSH, FT3, FT4 lub inne, jeżeli były wykonywane),',
                        'wyniki badań gospodarki lipidowej (cholesterol całkowity, LDL, HDL, triglicerydy, lipoproteina A),',
                        'wyniki badań gospodarki węglowodanowej (glukoza, HbA1c),',
                        'wyniki badań oceniających funkcję nerek (kreatynina, eGFR, jeżeli były wykonywane),',
                        'listę aktualnie przyjmowanych leków wraz z dawkowaniem.',
                    ],
                ),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function endocrinology(): array
    {
        return [
            'slug' => 'poradnia-endokrynologiczna',
            'title' => 'Poradnia Endokrynologiczna',
            'referral' => true,
            'meta' => 'Konsultacje endokrynologiczne w ramach opieki koordynowanej POZ, '
                .'dla pacjentów Poradni Rodzinnej. Rejestracja '.self::PHONE.'.',
            'lead' => 'Konsultacje endokrynologiczne w ramach opieki koordynowanej POZ — '
                .'dla pacjentów Poradni Rodzinnej zakwalifikowanych przez lekarza rodzinnego.',
            'closing' => 'O potrzebie konsultacji endokrynologicznej decyduje lekarz rodzinny. '
                .'Pierwszym krokiem jest wizyta w Poradni Rodzinnej.',
            'doctors' => [],
            'blocks' => [
                $this->prose('Świadczenia wyłącznie w ramach opieki koordynowanej', [
                    'Świadczenia Poradni Endokrynologicznej realizowane są w ramach NFZ '
                        .'wyłącznie dla pacjentów Poradni Rodzinnej, zakwalifikowanych przez '
                        .'lekarza Poradni do odpowiedniej ścieżki opieki koordynowanej.',
                    'Poradnia endokrynologiczna w ramach opieki koordynowanej POZ zapewnia '
                        .'konsultacje specjalistyczne wyłącznie pacjentom wymagającym '
                        .'diagnostyki lub leczenia chorób tarczycy: nadczynności tarczycy, '
                        .'niedoczynności tarczycy oraz wola guzkowego tarczycy.',
                    'Konsultacja endokrynologiczna odbywa się w ramach współpracy lekarza POZ '
                        .'z lekarzem specjalistą. O jej potrzebie decyduje lekarz rodzinny '
                        .'na podstawie stanu zdrowia pacjenta, wyników badań i Indywidualnego '
                        .'Planu Opieki Medycznej (IPOM).',
                    'W sytuacji gdy wole guzkowe wymaga biopsji, biopsja wykonywana jest '
                        .'na miejscu przez specjalistę patomorfologa po kwalifikacji specjalisty '
                        .'endokrynologa.',
                    'Opieka koordynowana umożliwia sprawniejsze prowadzenie diagnostyki, '
                        .'konsultację wyników badań oraz ustalenie dalszego postępowania '
                        .'terapeutycznego, bez konieczności samodzielnego poszukiwania '
                        .'specjalisty przez pacjenta.',
                ]),

                $this->block('cta', [
                    'heading' => 'Sprawdź, na czym polega opieka koordynowana',
                    'lead' => 'Ścieżka endokrynologiczna to jeden z pięciu obszarów opieki '
                        .'koordynowanej prowadzonej w Poradni Rodzinnej.',
                    'tone' => 'light',
                    'link' => $this->urlLink('Opieka koordynowana', '/opieka-koordynowana'),
                ]),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function neurology(): array
    {
        return [
            'slug' => 'poradnia-neurologiczna',
            'title' => 'Poradnia Neurologiczna',
            'referral' => true,
            'meta' => 'Diagnostyka, leczenie i monitorowanie chorób układu nerwowego '
                .'w Tomaszowie Lubelskim. NFZ, rejestracja '.self::PHONE.'.',
            'lead' => 'Diagnostyka, leczenie i monitorowanie chorób układu nerwowego — '
                .'mózgu, rdzenia kręgowego, nerwów obwodowych i układu mięśniowego.',
            'closing' => 'Zadbaj o zdrowie swojego układu nerwowego. Wczesna diagnostyka, '
                .'odpowiednio dobrane leczenie i regularna opieka neurologiczna pomagają '
                .'kontrolować przebieg chorób neurologicznych, ograniczać ich następstwa '
                .'i poprawiać jakość życia.',
            'doctors' => [
                ['Lek. Andrzej Brodowski', 'Specjalista neurolog'],
            ],
            'blocks' => [
                $this->prose('', [
                    'Poradnia neurologiczna zajmuje się diagnostyką, leczeniem '
                        .'i monitorowaniem chorób ośrodkowego oraz obwodowego układu '
                        .'nerwowego. Obejmuje opieką pacjentów z dolegliwościami dotyczącymi '
                        .'mózgu, rdzenia kręgowego, nerwów obwodowych oraz układu mięśniowego.',
                    'Celem konsultacji neurologicznych jest ustalenie przyczyn występujących '
                        .'objawów, rozpoznanie chorób neurologicznych, wdrożenie odpowiedniego '
                        .'leczenia oraz monitorowanie jego skuteczności.',
                    'Szczególną uwagę poświęcamy pacjentom z przewlekłymi schorzeniami '
                        .'neurologicznymi, dolegliwościami bólowymi, zaburzeniami czucia '
                        .'i ruchu oraz objawami mogącymi świadczyć o chorobach układu nerwowego.',
                ]),

                $this->prose('Kiedy nie czekać na wizytę, a dzwonić pod 112 lub 999', [
                    'W przypadku nagłego niedowładu, zaburzeń mowy, asymetrii twarzy lub '
                        .'nagłej utraty widzenia należy dzwonić pod 112 lub 999, a nie '
                        .'oczekiwać na wizytę w poradni.',
                ]),

                $this->groupedList(
                    'Jakimi chorobami i problemami zajmuje się poradnia?',
                    '',
                    [
                        'Bóle głowy i migrena' => [
                            'migrena z aurą i bez aury,',
                            'napięciowe bóle głowy,',
                            'przewlekłe i nawracające bóle głowy,',
                            'neuralgie i bóle neuropatyczne w obrębie głowy i twarzy,',
                            'diagnostyka bólów głowy o nieustalonej przyczynie.',
                        ],
                        'Zaburzenia równowagi i zawroty głowy' => [
                            'zawroty głowy o różnym podłożu,',
                            'zaburzenia równowagi,',
                            'zaburzenia koordynacji ruchowej,',
                            'niepewność chodu,',
                            'zaburzenia czucia i orientacji przestrzennej.',
                        ],
                        'Choroby naczyniowe układu nerwowego' => [
                            'stany po udarze mózgu,',
                            'stany po przemijającym niedokrwieniu mózgu (TIA),',
                            'monitorowanie pacjentów po incydentach naczyniowych mózgu,',
                            'następstwa neurologiczne zaburzeń krążenia mózgowego,',
                            'profilaktyka wtórna powikłań neurologicznych w zakresie opieki specjalistycznej.',
                        ],
                        'Zaburzenia pamięci i funkcji poznawczych' => [
                            'zaburzenia pamięci,',
                            'trudności z koncentracją i uwagą,',
                            'zaburzenia funkcji poznawczych,',
                            'otępienie i choroba Alzheimera,',
                            'inne zespoły otępienne,',
                            'zaburzenia funkcjonowania układu nerwowego związane z wiekiem.',
                        ],
                        'Choroby neurodegeneracyjne' => [
                            'choroba Parkinsona,',
                            'zespoły parkinsonowskie,',
                            'choroba Alzheimera,',
                            'drżenie samoistne,',
                            'inne przewlekłe choroby neurodegeneracyjne układu nerwowego.',
                        ],
                        'Padaczka i napady drgawkowe' => [
                            'diagnostyka napadów padaczkowych,',
                            'padaczka i inne napadowe zaburzenia neurologiczne,',
                            'kontrola skuteczności leczenia przeciwpadaczkowego,',
                            'monitorowanie pacjentów z rozpoznaną padaczką.',
                        ],
                        'Choroby kręgosłupa i obwodowego układu nerwowego' => [
                            'rwa kulszowa i rwa barkowa,',
                            'zespoły korzeniowe,',
                            'dyskopatie z objawami neurologicznymi,',
                            'neuralgie,',
                            'neuropatie obwodowe,',
                            'polineuropatie,',
                            'zaburzenia czucia, drętwienie i mrowienie kończyn.',
                        ],
                        'Choroby układu nerwowo-mięśniowego' => [
                            'osłabienie siły mięśniowej,',
                            'zaburzenia przewodnictwa nerwowo-mięśniowego,',
                            'miopatie,',
                            'choroby nerwowo-mięśniowe wymagające diagnostyki i monitorowania.',
                        ],
                    ],
                ),

                $this->singleList(
                    'Kiedy możemy podejrzewać, że mamy problem neurologiczny?',
                    'Konsultacja lekarza rodzinnego jest wskazana szczególnie w przypadku '
                        .'występowania takich objawów jak:',
                    'Objawy, z którymi warto zgłosić się do lekarza rodzinnego',
                    [
                        'nawracające lub przewlekłe bóle głowy,',
                        'zawroty głowy i zaburzenia równowagi,',
                        'drętwienie, mrowienie lub zaburzenia czucia kończyn,',
                        'osłabienie siły mięśniowej,',
                        'drżenie rąk lub innych części ciała,',
                        'zaburzenia pamięci i koncentracji,',
                        'trudności z chodzeniem i koordynacją ruchową,',
                        'bóle promieniujące do kończyn,',
                        'zaburzenia snu związane z chorobami neurologicznymi,',
                        'napady drgawkowe lub utraty przytomności,',
                        'zaburzenia mowy i inne objawy neurologiczne.',
                    ],
                    note: 'Lekarz rodzinny po przeprowadzeniu badania i ewentualnym wykonaniu '
                        .'badań dodatkowych podejmuje decyzję o potrzebie konsultacji '
                        .'neurologicznej i wystawia skierowanie.',
                    icon: 'search',
                ),

                $this->singleList(
                    'Zakres świadczeń',
                    'W ramach poradni neurologicznej realizujemy:',
                    'Co obejmuje wizyta',
                    [
                        'konsultacje neurologiczne i badanie neurologiczne,',
                        'ocenę funkcjonowania ośrodkowego i obwodowego układu nerwowego,',
                        'diagnostykę przyczyn dolegliwości neurologicznych,',
                        'analizę dokumentacji medycznej i wyników dotychczasowych badań,',
                        'ocenę zaburzeń czucia, siły mięśniowej, koordynacji i równowagi,',
                        'diagnostykę i leczenie bólów głowy oraz neuralgii,',
                        'ustalanie i modyfikację leczenia farmakologicznego,',
                        'monitorowanie skuteczności i bezpieczeństwa stosowanej terapii,',
                        'kontrolę pacjentów z przewlekłymi chorobami neurologicznymi,',
                        'kwalifikację do dalszej diagnostyki, rehabilitacji lub leczenia specjalistycznego.',
                    ],
                    note: 'W zależności od wskazań medycznych lekarz może zlecić odpowiednie '
                        .'badania diagnostyczne, w tym badania laboratoryjne, badania obrazowe '
                        .'(tomografię komputerową i rezonans magnetyczny), EEG oraz badania '
                        .'przewodnictwa nerwowego (EMG/ENG).',
                ),

                $this->formalities(
                    'Poradnia neurologiczna realizuje świadczenia w ramach umowy z Narodowym '
                        .'Funduszem Zdrowia. Wizyty są bezpłatne dla pacjentów uprawnionych '
                        .'do korzystania z publicznej opieki zdrowotnej. Do poradni wymagane '
                        .'jest skierowanie od lekarza podstawowej opieki zdrowotnej lub innego '
                        .'lekarza posiadającego uprawnienia do wystawiania skierowań w ramach '
                        .'NFZ, z uwzględnieniem ustawowych wyjątków.',
                    [
                        'skierowanie do poradni neurologicznej,',
                        'dotychczasową dokumentację medyczną,',
                        'wypisy ze szpitala, szczególnie po udarach i innych incydentach neurologicznych,',
                        'wyniki badań obrazowych głowy i kręgosłupa (RTG, TK, MRI),',
                        'wyniki badań EEG lub EMG/ENG, jeżeli były wykonywane,',
                        'aktualne wyniki badań laboratoryjnych,',
                        'listę przyjmowanych leków wraz z dawkowaniem.',
                    ],
                    'Warto również przygotować informacje dotyczące występujących objawów, '
                        .'czasu ich trwania, częstotliwości oraz czynników nasilających '
                        .'lub łagodzących dolegliwości.',
                ),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function rheumatology(): array
    {
        return [
            'slug' => 'poradnia-reumatologiczna',
            'title' => 'Poradnia Reumatologiczna',
            'referral' => true,
            'meta' => 'Diagnostyka, leczenie i monitorowanie chorób reumatycznych oraz schorzeń '
                .'układu ruchu. NFZ, rejestracja '.self::PHONE.'.',
            'lead' => 'Diagnostyka, leczenie i monitorowanie chorób reumatycznych oraz schorzeń '
                .'układu ruchu.',
            'closing' => 'Nie ignoruj przewlekłego bólu i sztywności stawów. Wczesne rozpoznanie '
                .'chorób reumatycznych i odpowiednio dobrane leczenie pozwalają ograniczyć '
                .'aktywność procesu zapalnego, zmniejszyć dolegliwości bólowe i chronić '
                .'sprawność ruchową.',
            'doctors' => [
                ['Lek. Anna Parkot', 'Specjalista reumatolog'],
            ],
            'blocks' => [
                $this->prose('', [
                    'Poradnia reumatologiczna zajmuje się diagnostyką, leczeniem '
                        .'i monitorowaniem chorób zapalnych, autoimmunologicznych, '
                        .'zwyrodnieniowych oraz metabolicznych dotyczących stawów, kości, '
                        .'mięśni i tkanki łącznej.',
                    'Obejmujemy opieką pacjentów z przewlekłymi dolegliwościami bólowymi '
                        .'układu ruchu, obrzękami i sztywnością stawów, ograniczeniem '
                        .'sprawności ruchowej oraz objawami mogącymi świadczyć o chorobach '
                        .'reumatycznych.',
                    'Szczególną uwagę poświęcamy wczesnemu rozpoznawaniu chorób zapalnych '
                        .'i układowych, właściwemu doborowi leczenia oraz monitorowaniu jego '
                        .'skuteczności i bezpieczeństwa.',
                ]),

                $this->groupedList(
                    'Jakimi chorobami zajmuje się poradnia?',
                    '',
                    [
                        'Zapalne choroby stawów' => [
                            'reumatoidalne zapalenie stawów (RZS),',
                            'łuszczycowe zapalenie stawów (ŁZS),',
                            'zesztywniające zapalenie stawów kręgosłupa (ZZSK),',
                            'spondyloartropatie osiowe i obwodowe,',
                            'reaktywne zapalenie stawów,',
                            'inne przewlekłe zapalne choroby stawów.',
                        ],
                        'Układowe choroby tkanki łącznej i choroby autoimmunologiczne' => [
                            'toczeń rumieniowaty układowy (SLE),',
                            'zespół Sjögrena,',
                            'twardzina układowa,',
                            'zapalenie wielomięśniowe i skórno-mięśniowe,',
                            'mieszana choroba tkanki łącznej,',
                            'zapalenia naczyń,',
                            'inne układowe choroby autoimmunologiczne.',
                        ],
                        'Choroby zwyrodnieniowe układu ruchu' => [
                            'choroba zwyrodnieniowa stawów,',
                            'zmiany zwyrodnieniowe stawów rąk, kolan i bioder,',
                            'choroby zwyrodnieniowe kręgosłupa,',
                            'przewlekłe dolegliwości bólowe układu ruchu związane ze zmianami zwyrodnieniowymi.',
                        ],
                        'Choroby metaboliczne kości i stawów' => [
                            'osteoporoza,',
                            'dna moczanowa,',
                            'hiperurykemia,',
                            'zaburzenia gospodarki wapniowo-fosforanowej,',
                            'choroby związane z zaburzeniami metabolizmu kości.',
                        ],
                        'Choroby tkanek miękkich i dolegliwości bólowe układu ruchu' => [
                            'zapalenia ścięgien i pochewek ścięgnistych,',
                            'zapalenia kaletek maziowych,',
                            'entezopatie,',
                            'fibromialgia,',
                            'przewlekłe zespoły bólowe mięśni i stawów,',
                            'bóle układu ruchu o nieustalonej przyczynie.',
                        ],
                    ],
                ),

                $this->singleList(
                    'Kiedy możemy podejrzewać, że mamy problem reumatologiczny?',
                    'Konsultacja lekarza rodzinnego jest wskazana szczególnie w przypadku '
                        .'występowania takich objawów jak:',
                    'Objawy, z którymi warto zgłosić się do lekarza rodzinnego',
                    [
                        'przewlekłych lub nawracających bólów stawów,',
                        'obrzęków i zaczerwienienia stawów,',
                        'porannej sztywności stawów, szczególnie utrzymującej się przez dłuższy czas,',
                        'bólu i ograniczenia ruchomości dłoni, nadgarstków, kolan lub innych stawów,',
                        'bólów kręgosłupa o charakterze zapalnym, nasilających się w nocy lub nad ranem,',
                        'nawracających bólów mięśni i osłabienia siły mięśniowej,',
                        'niewyjaśnionego zmęczenia i przewlekłego osłabienia,',
                        'nawracających stanów podgorączkowych współistniejących z dolegliwościami stawowymi,',
                        'podwyższonych parametrów stanu zapalnego (OB, CRP),',
                        'nieprawidłowych wyników badań immunologicznych, np. ANA, RF lub anty-CCP.',
                    ],
                    note: 'Lekarz rodzinny po przeprowadzeniu badania i ewentualnym wykonaniu '
                        .'badań dodatkowych podejmuje decyzję o potrzebie konsultacji '
                        .'reumatologicznej i wystawia skierowanie.',
                    icon: 'search',
                ),

                $this->singleList(
                    'Zakres świadczeń',
                    'W ramach poradni reumatologicznej realizujemy:',
                    'Co obejmuje wizyta',
                    [
                        'konsultacje reumatologiczne i badanie układu ruchu,',
                        'ocenę stanu zapalnego stawów, mięśni i tkanek okołostawowych,',
                        'diagnostykę chorób zapalnych i autoimmunologicznych,',
                        'ocenę aktywności chorób reumatycznych,',
                        'analizę wyników badań laboratoryjnych i obrazowych,',
                        'ustalanie oraz modyfikację leczenia farmakologicznego,',
                        'monitorowanie skuteczności i bezpieczeństwa stosowanej terapii,',
                        'kontrolę pacjentów z przewlekłymi chorobami reumatycznymi,',
                        'ocenę ryzyka powikłań narządowych chorób układowych,',
                        'kwalifikację do dalszej diagnostyki, rehabilitacji lub leczenia specjalistycznego.',
                    ],
                    note: 'W zależności od wskazań medycznych lekarz może zlecić badania '
                        .'laboratoryjne, w tym OB, CRP, morfologię krwi, czynnik reumatoidalny '
                        .'(RF), przeciwciała anty-CCP, ANA, stężenie kwasu moczowego oraz '
                        .'badania obrazowe, takie jak RTG, USG, CT lub rezonans magnetyczny.',
                ),

                $this->formalities(
                    'Poradnia reumatologiczna realizuje świadczenia w ramach umowy z Narodowym '
                        .'Funduszem Zdrowia. Wizyty są bezpłatne dla pacjentów uprawnionych '
                        .'do korzystania z publicznej opieki zdrowotnej. Do poradni wymagane '
                        .'jest skierowanie od lekarza podstawowej opieki zdrowotnej lub innego '
                        .'lekarza posiadającego uprawnienia do wystawiania skierowań w ramach '
                        .'NFZ, z uwzględnieniem ustawowych wyjątków.',
                    [
                        'skierowanie do poradni reumatologicznej,',
                        'dotychczasową dokumentację medyczną,',
                        'wyniki badań laboratoryjnych (OB, CRP, morfologia, RF, anty-CCP, ANA, kwas moczowy – jeżeli były wykonywane),',
                        'wyniki badań obrazowych stawów i kręgosłupa (CT, RTG, USG, MRI),',
                        'wypisy ze szpitala i konsultacje innych specjalistów,',
                        'listę aktualnie przyjmowanych leków wraz z dawkowaniem,',
                        'informacje o wcześniejszym leczeniu chorób reumatycznych.',
                    ],
                    'Warto również przygotować informacje o czasie trwania dolegliwości, '
                        .'występowaniu porannej sztywności stawów, lokalizacji bólu oraz '
                        .'czynnikach nasilających lub łagodzących objawy.',
                ),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function gynaecology(): array
    {
        return [
            'slug' => 'poradnia-ginekologiczna',
            'title' => 'Poradnia Ginekologiczna',
            'referral' => false,
            'meta' => 'Profilaktyka, diagnostyka i leczenie chorób kobiecego układu rozrodczego. '
                .'Bez skierowania, w ramach NFZ. Rejestracja '.self::PHONE.'.',
            'lead' => 'Profilaktyka, diagnostyka i leczenie chorób kobiecego układu rozrodczego. '
                .'Do poradni nie jest wymagane skierowanie.',
            'closing' => 'Zadbaj o zdrowie intymne na każdym etapie życia. Regularne badania '
                .'ginekologiczne, profilaktyka i wczesne wykrywanie nieprawidłowości mają '
                .'kluczowe znaczenie dla zachowania zdrowia i zapobiegania poważnym chorobom.',
            'doctors' => [
                ['Lek. Elżbieta Szwerc', 'Specjalista ginekologii i położnictwa'],
                ['Lek. Małgorzata Korona', 'Specjalista ginekologii i położnictwa'],
                ['Lek. Helena Brodowska – Wereszczak', 'Specjalista ginekologii i położnictwa'],
            ],
            'blocks' => [
                $this->prose('', [
                    'Poradnia ginekologiczna zapewnia opiekę medyczną kobietom na różnych '
                        .'etapach życia, obejmującą profilaktykę, diagnostykę oraz leczenie '
                        .'chorób i dolegliwości związanych z funkcjonowaniem kobiecego układu '
                        .'rozrodczego.',
                    'Zajmujemy się oceną zdrowia ginekologicznego, diagnostyką zaburzeń '
                        .'miesiączkowania, problemów hormonalnych, chorób narządu rodnego oraz '
                        .'dolegliwości związanych z okresem okołomenopauzalnym i menopauzą.',
                    'Szczególną uwagę poświęcamy profilaktyce chorób nowotworowych, wczesnemu '
                        .'wykrywaniu nieprawidłowości oraz indywidualnemu podejściu do potrzeb '
                        .'zdrowotnych każdej pacjentki.',
                ]),

                $this->groupedList(
                    'Jakimi problemami zajmuje się poradnia?',
                    '',
                    [
                        'Profilaktyka i badania ginekologiczne' => [
                            'profilaktyczne badania ginekologiczne,',
                            'ocena stanu narządu rodnego,',
                            'diagnostyka zmian w obrębie szyjki macicy,',
                            'profilaktyka raka szyjki macicy,',
                            'diagnostyka nieprawidłowych krwawień z dróg rodnych,',
                            'ocena zmian w obrębie narządu rodnego.',
                        ],
                        'Zaburzenia miesiączkowania i problemy hormonalne' => [
                            'nieregularne miesiączki,',
                            'bolesne miesiączkowanie,',
                            'brak miesiączki (amenorrhoea),',
                            'nadmierne lub przedłużające się krwawienia miesiączkowe,',
                            'krwawienia międzymiesiączkowe,',
                            'zespół policystycznych jajników (PCOS),',
                            'zaburzenia hormonalne wpływające na funkcjonowanie układu rozrodczego.',
                        ],
                        'Choroby narządu rodnego' => [
                            'mięśniaki macicy,',
                            'torbiele jajników,',
                            'endometrioza,',
                            'polipy endometrium i szyjki macicy,',
                            'stany zapalne narządu rodnego,',
                            'nadżerki i inne nieprawidłowości szyjki macicy,',
                            'zmiany w obrębie endometrium,',
                            'łagodne zmiany w obrębie jajników i macicy.',
                        ],
                        'Menopauza i okres okołomenopauzalny' => [
                            'zaburzenia miesiączkowania w okresie okołomenopauzalnym,',
                            'objawy menopauzy, w tym uderzenia gorąca i nadmierna potliwość,',
                            'suchość pochwy i dolegliwości związane z atrofią urogenitalną,',
                            'zaburzenia snu i inne dolegliwości związane ze zmianami hormonalnymi,',
                            'ocena wskazań do hormonalnej terapii menopauzalnej,',
                            'monitorowanie bezpieczeństwa stosowanego leczenia.',
                        ],
                        'Infekcje i stany zapalne' => [
                            'infekcje pochwy i sromu,',
                            'bakteryjna waginoza,',
                            'grzybicze zakażenia pochwy,',
                            'nawracające stany zapalne narządu rodnego,',
                            'upławy, świąd i pieczenie okolic intymnych,',
                            'diagnostyka i leczenie dolegliwości związanych z infekcjami intymnymi.',
                        ],
                        'Profilaktyka i diagnostyka onkologiczna' => [
                            'profilaktyka raka szyjki macicy,',
                            'diagnostyka nieprawidłowych wyników cytologii,',
                            'ocena zmian przednowotworowych szyjki macicy,',
                            'diagnostyka nieprawidłowych krwawień, szczególnie po menopauzie,',
                            'diagnostyka podejrzanych zmian w obrębie macicy i jajników,',
                            'kwalifikacja do dalszej diagnostyki i leczenia specjalistycznego.',
                        ],
                    ],
                    icon: 'female',
                ),

                $this->singleList(
                    'Kiedy warto zgłosić się do ginekologa?',
                    'Konsultacja ginekologiczna jest wskazana szczególnie w przypadku '
                        .'występowania:',
                    'Dolegliwości, z którymi warto umówić wizytę',
                    [
                        'nieregularnych lub bolesnych miesiączek,',
                        'nadmiernych lub przedłużających się krwawień,',
                        'krwawień między miesiączkami lub po stosunku,',
                        'krwawień po menopauzie,',
                        'bólu w podbrzuszu i okolicy miednicy,',
                        'upławów, świądu lub pieczenia okolic intymnych,',
                        'bólu podczas współżycia,',
                        'objawów menopauzy utrudniających codzienne funkcjonowanie,',
                        'nieprawidłowego wyniku badania cytologicznego,',
                        'podejrzenia zmian w obrębie macicy lub jajników.',
                    ],
                    note: 'Regularne konsultacje są również ważne w ramach profilaktyki '
                        .'zdrowotnej, nawet w przypadku braku dolegliwości.',
                    icon: 'search',
                ),

                $this->singleList(
                    'Zakres świadczeń',
                    'W ramach poradni ginekologicznej realizujemy:',
                    'Co obejmuje wizyta',
                    [
                        'konsultacje ginekologiczne i badanie lekarskie,',
                        'ocenę stanu narządu rodnego,',
                        'diagnostykę zaburzeń miesiączkowania i krwawień z dróg rodnych,',
                        'diagnostykę chorób szyjki macicy, macicy i jajników,',
                        'diagnostykę i leczenie infekcji oraz stanów zapalnych narządu rodnego,',
                        'diagnostykę zaburzeń hormonalnych związanych z funkcjonowaniem układu rozrodczego,',
                        'konsultacje dotyczące menopauzy i okresu okołomenopauzalnego,',
                        'ocenę wskazań do hormonalnej terapii menopauzalnej,',
                        'profilaktykę i wczesne wykrywanie chorób nowotworowych,',
                        'ustalanie i modyfikację leczenia,',
                        'monitorowanie skuteczności prowadzonej terapii,',
                        'kwalifikację do dalszej diagnostyki lub leczenia szpitalnego.',
                    ],
                    note: 'W zależności od wskazań medycznych lekarz może zlecić badania '
                        .'laboratoryjne, cytologiczne, mikrobiologiczne oraz badania obrazowe, '
                        .'w tym USG ginekologiczne.',
                ),

                $this->formalities(
                    'Poradnia ginekologiczna realizuje świadczenia w ramach umowy z Narodowym '
                        .'Funduszem Zdrowia. Wizyty są bezpłatne dla pacjentek uprawnionych '
                        .'do korzystania z publicznej opieki zdrowotnej. Do poradni '
                        .'ginekologicznej nie jest wymagane skierowanie — pacjentki mogą '
                        .'zgłaszać się bezpośrednio, bez konieczności wcześniejszej konsultacji '
                        .'u lekarza POZ.',
                    [
                        'dokumentację z wcześniejszych konsultacji ginekologicznych,',
                        'wyniki badań cytologicznych,',
                        'wyniki wcześniejszych badań USG ginekologicznego,',
                        'wyniki badań hormonalnych, jeżeli były wykonywane,',
                        'wyniki badań mikrobiologicznych, jeżeli były wykonywane,',
                        'dokumentację dotyczącą przebytych zabiegów ginekologicznych,',
                        'listę aktualnie przyjmowanych leków wraz z dawkowaniem.',
                    ],
                    'Warto również przygotować informacje dotyczące regularności cykli '
                        .'miesiączkowych, daty ostatniej miesiączki, przebytych ciąż i porodów '
                        .'oraz występujących dolegliwości.',
                ),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function pulmonology(): array
    {
        return [
            'slug' => 'poradnia-chorob-pluc',
            'title' => 'Poradnia Chorób Płuc – Pulmonologiczna',
            'referral' => true,
            'meta' => 'Diagnostyka, leczenie i monitorowanie chorób układu oddechowego — astma, '
                .'POChP, przewlekły kaszel. NFZ, rejestracja '.self::PHONE.'.',
            'lead' => 'Diagnostyka, leczenie i monitorowanie chorób układu oddechowego — płuc, '
                .'oskrzeli i pozostałych struktur odpowiedzialnych za oddychanie.',
            'closing' => 'Zadbaj o zdrowie swoich płuc i swobodę oddychania. Wczesne rozpoznanie '
                .'chorób układu oddechowego, odpowiednio dobrane leczenie i regularna kontrola '
                .'pulmonologiczna pomagają ograniczyć ryzyko zaostrzeń, spowolnić postęp '
                .'choroby i poprawić komfort codziennego życia.',
            'doctors' => [
                ['Lek. Irena Romańczuk', 'Poradnia Chorób Płuc – Pulmonologiczna'],
            ],
            'blocks' => [
                $this->prose('', [
                    'Poradnia pulmonologiczna zajmuje się diagnostyką, leczeniem '
                        .'i monitorowaniem chorób układu oddechowego, obejmujących płuca, '
                        .'oskrzela oraz pozostałe struktury odpowiedzialne za prawidłowe '
                        .'oddychanie.',
                    'Zapewniamy opiekę pacjentom z przewlekłymi chorobami układu oddechowego, '
                        .'nawracającymi infekcjami, przewlekłym kaszlem, dusznością oraz innymi '
                        .'dolegliwościami mogącymi świadczyć o zaburzeniach funkcjonowania płuc '
                        .'i oskrzeli.',
                    'Szczególną uwagę poświęcamy wczesnemu rozpoznawaniu chorób układu '
                        .'oddechowego, ocenie wydolności oddechowej, właściwemu doborowi '
                        .'leczenia oraz monitorowaniu jego skuteczności.',
                ]),

                $this->groupedList(
                    'Jakimi chorobami zajmuje się poradnia?',
                    '',
                    [
                        'Astma oskrzelowa' => [
                            'astma oskrzelowa o różnym stopniu ciężkości,',
                            'astma alergiczna i niealergiczna,',
                            'astma trudna do kontroli,',
                            'nawracające epizody duszności i świszczącego oddechu,',
                            'przewlekły kaszel związany z nadreaktywnością oskrzeli,',
                            'monitorowanie skuteczności leczenia przeciwastmatycznego.',
                        ],
                        'Przewlekła obturacyjna choroba płuc (POChP)' => [
                            'diagnostyka i leczenie POChP,',
                            'przewlekłe zapalenie oskrzeli,',
                            'rozedma płuc,',
                            'przewlekła obturacja oskrzeli,',
                            'monitorowanie wydolności układu oddechowego,',
                            'ocena skuteczności leczenia i ryzyka zaostrzeń choroby.',
                        ],
                        'Przewlekły kaszel i duszność' => [
                            'przewlekły i nawracający kaszel,',
                            'duszność wysiłkowa i spoczynkowa,',
                            'świszczący oddech,',
                            'uczucie ucisku w klatce piersiowej,',
                            'obniżona tolerancja wysiłku,',
                            'diagnostyka przyczyn przewlekłych dolegliwości oddechowych.',
                        ],
                        'Infekcje i choroby zapalne układu oddechowego' => [
                            'nawracające zapalenia oskrzeli,',
                            'zapalenia płuc,',
                            'przewlekłe stany zapalne dróg oddechowych,',
                            'powikłania po przebytych infekcjach układu oddechowego,',
                            'rozstrzenie oskrzeli,',
                            'przewlekłe zakażenia układu oddechowego.',
                        ],
                        'Choroby śródmiąższowe i inne choroby płuc' => [
                            'śródmiąższowe choroby płuc,',
                            'zwłóknienie płuc,',
                            'sarkoidoza,',
                            'choroby płuc o podłożu autoimmunologicznym,',
                            'zmiany w płucach wymagające dalszej diagnostyki,',
                            'monitorowanie przewlekłych chorób miąższu płucnego.',
                        ],
                        'Zaburzenia oddychania podczas snu' => [
                            'podejrzenie obturacyjnego bezdechu sennego,',
                            'zaburzenia oddychania podczas snu,',
                            'przewlekła senność i zmęczenie mogące mieć związek z zaburzeniami oddychania w czasie snu,',
                            'kwalifikacja do dalszej diagnostyki zaburzeń oddychania podczas snu.',
                        ],
                        'Choroby zawodowe i zmiany w układzie oddechowym' => [
                            'choroby układu oddechowego związane z narażeniem zawodowym,',
                            'pylice płuc,',
                            'przewlekłe następstwa narażenia na pyły i substancje drażniące,',
                            'zmiany w płucach wymagające diagnostyki pulmonologicznej.',
                        ],
                    ],
                    icon: 'pulse',
                ),

                $this->singleList(
                    'Kiedy możemy podejrzewać, że mamy problem z układem oddechowym?',
                    'Konsultacja lekarza rodzinnego jest wskazana szczególnie w przypadku '
                        .'występowania takich objawów jak:',
                    'Objawy, z którymi warto zgłosić się do lekarza rodzinnego',
                    [
                        'przewlekłego lub nawracającego kaszlu,',
                        'duszności podczas wysiłku lub w spoczynku,',
                        'świszczącego oddechu,',
                        'uczucia ucisku w klatce piersiowej,',
                        'nawracających infekcji dróg oddechowych,',
                        'częstych zapaleń oskrzeli lub płuc,',
                        'odkrztuszania wydzieliny, szczególnie przewlekłego,',
                        'krwioplucia,',
                        'obniżonej tolerancji wysiłku i szybkiego męczenia się,',
                        'nieprawidłowych wyników spirometrii lub badań obrazowych klatki piersiowej.',
                    ],
                    note: 'Lekarz rodzinny po przeprowadzeniu badania i ewentualnym wykonaniu '
                        .'badań dodatkowych podejmuje decyzję o potrzebie konsultacji '
                        .'pulmonologicznej i wystawia skierowanie.',
                    icon: 'search',
                ),

                $this->singleList(
                    'Zakres świadczeń',
                    'W ramach poradni pulmonologicznej realizujemy:',
                    'Co obejmuje wizyta',
                    [
                        'konsultacje pulmonologiczne i badanie lekarskie,',
                        'ocenę układu oddechowego i nasilenia objawów chorobowych,',
                        'diagnostykę przewlekłego kaszlu i duszności,',
                        'diagnostykę i monitorowanie astmy oskrzelowej,',
                        'diagnostykę i leczenie POChP,',
                        'ocenę wydolności układu oddechowego,',
                        'analizę wyników badań obrazowych i czynnościowych płuc,',
                        'ustalanie i modyfikację leczenia farmakologicznego,',
                        'ocenę skuteczności i prawidłowości stosowania inhalatorów,',
                        'monitorowanie pacjentów z przewlekłymi chorobami układu oddechowego,',
                        'kwalifikację do dalszej diagnostyki lub leczenia specjalistycznego.',
                    ],
                    note: 'W zależności od wskazań medycznych lekarz może zlecić badania '
                        .'diagnostyczne, w tym spirometrię, spirometrię z próbą rozkurczową, '
                        .'pomiar saturacji krwi, gazometrię, RTG klatki piersiowej, tomografię '
                        .'komputerową lub rezonans magnetyczny klatki piersiowej, badania '
                        .'laboratoryjne i alergologiczne oraz badania mikrobiologiczne plwociny.',
                ),

                $this->formalities(
                    'Poradnia pulmonologiczna realizuje świadczenia w ramach umowy z Narodowym '
                        .'Funduszem Zdrowia. Wizyty są bezpłatne dla pacjentów uprawnionych '
                        .'do korzystania z publicznej opieki zdrowotnej. Do poradni wymagane '
                        .'jest skierowanie od lekarza podstawowej opieki zdrowotnej lub innego '
                        .'lekarza posiadającego uprawnienia do wystawiania skierowań w ramach '
                        .'NFZ, z uwzględnieniem ustawowych wyjątków.',
                    [
                        'skierowanie do poradni pulmonologicznej,',
                        'dotychczasową dokumentację medyczną,',
                        'wyniki wcześniejszych badań spirometrycznych,',
                        'wyniki badań obrazowych klatki piersiowej (RTG, TK, MR),',
                        'wyniki gazometrii, jeżeli była wykonywana,',
                        'wyniki badań laboratoryjnych,',
                        'wypisy ze szpitala związane z chorobami układu oddechowego,',
                        'listę aktualnie przyjmowanych leków, szczególnie preparatów wziewnych, wraz z dawkowaniem.',
                    ],
                    'Warto również przygotować informacje dotyczące czasu trwania kaszlu '
                        .'i duszności, częstotliwości infekcji, palenia tytoniu lub wcześniejszej '
                        .'ekspozycji na dym i pyły oraz dotychczasowego leczenia.',
                ),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function speechTherapy(): array
    {
        return [
            'slug' => 'poradnia-logopedyczna',
            'title' => 'Poradnia Logopedyczna',
            'referral' => true,
            'meta' => 'Diagnostyka i terapia zaburzeń mowy, języka, komunikacji oraz funkcji '
                .'połykania — dzieci i dorośli. NFZ, rejestracja '.self::PHONE.'.',
            'lead' => 'Diagnostyka i terapia zaburzeń mowy, języka, komunikacji oraz funkcji '
                .'połykania — u dzieci, młodzieży i osób dorosłych.',
            'closing' => 'Sprawna komunikacja to ważny element rozwoju i codziennego życia. '
                .'Wczesna diagnoza i odpowiednio dobrana terapia logopedyczna pomagają rozwijać '
                .'umiejętności językowe, poprawiać wyrazistość mowy oraz zwiększać '
                .'samodzielność i komfort komunikowania się.',
            'doctors' => [
                ['Mgr Aneta Leśniak', 'Specjalista neurologopeda i surdologopeda'],
                ['Mgr Anna Nowosielecka Hypiak', 'Specjalista neurologopeda'],
            ],
            'blocks' => [
                $this->prose('', [
                    'Poradnia logopedyczna zajmuje się diagnozowaniem i terapią zaburzeń mowy, '
                        .'języka, komunikacji oraz innych trudności związanych z prawidłowym '
                        .'funkcjonowaniem aparatu mowy.',
                    'Zapewniamy specjalistyczną pomoc dzieciom, młodzieży i osobom dorosłym, '
                        .'u których występują trudności w zakresie rozwoju mowy, prawidłowej '
                        .'artykulacji, rozumienia i budowania wypowiedzi, a także zaburzenia '
                        .'komunikacji wynikające z chorób neurologicznych i innych schorzeń.',
                    'Celem terapii jest poprawa sprawności komunikacyjnej, rozwijanie '
                        .'umiejętności językowych, korygowanie wad wymowy oraz wspieranie '
                        .'pacjentów w odzyskiwaniu utraconych funkcji komunikacyjnych.',
                ]),

                $this->groupedList(
                    'Jakimi problemami zajmuje się poradnia?',
                    '',
                    [
                        'Zaburzenia rozwoju mowy u dzieci' => [
                            'opóźniony rozwój mowy,',
                            'brak lub ograniczony rozwój mowy,',
                            'trudności w rozumieniu wypowiedzi,',
                            'trudności w budowaniu zdań i formułowaniu wypowiedzi,',
                            'ubogi zasób słownictwa,',
                            'zaburzenia rozwoju językowego,',
                            'trudności komunikacyjne u dzieci.',
                        ],
                        'Wady wymowy i zaburzenia artykulacji' => [
                            'seplenienie,',
                            'rotacyzm (nieprawidłowa realizacja głoski R),',
                            'nieprawidłowa realizacja innych głosek,',
                            'mowa niewyraźna i nieprawidłowa artykulacja,',
                            'zaburzenia sprawności narządów artykulacyjnych,',
                            'nieprawidłowe nawyki artykulacyjne.',
                        ],
                        'Zaburzenia mowy związane z chorobami neurologicznymi' => [
                            'afazja – zaburzenia mowy po udarze mózgu lub uszkodzeniu mózgu,',
                            'dyzartria – zaburzenia motorycznej realizacji mowy,',
                            'zaburzenia mowy po urazach mózgu,',
                            'zaburzenia komunikacji w przebiegu chorób neurologicznych,',
                            'trudności w komunikacji u pacjentów z chorobami neurodegeneracyjnymi.',
                        ],
                        'Zaburzenia komunikacji i funkcji językowych' => [
                            'trudności w rozumieniu i przetwarzaniu informacji językowych,',
                            'zaburzenia płynności mowy,',
                            'jąkanie i giełkot,',
                            'trudności w formułowaniu wypowiedzi,',
                            'zaburzenia komunikacji w przebiegu zaburzeń rozwojowych,',
                            'trudności komunikacyjne u dzieci ze spektrum autyzmu.',
                        ],
                        'Zaburzenia miofunkcjonalne' => [
                            'nieprawidłowa pozycja spoczynkowa języka,',
                            'nieprawidłowy tor oddychania,',
                            'nieprawidłowy sposób połykania,',
                            'obniżona sprawność mięśni w obrębie twarzy i jamy ustnej,',
                            'zaburzenia napięcia mięśniowego w obrębie aparatu orofacjalnego,',
                            'trudności wynikające z nieprawidłowych nawyków oralnych.',
                        ],
                        'Zaburzenia połykania i funkcji pokarmowych' => [
                            'dysfagia, czyli trudności w połykaniu,',
                            'zaburzenia koordynacji oddychania i połykania,',
                            'trudności w przyjmowaniu pokarmów i płynów,',
                            'zaburzenia funkcji oralnych,',
                            'trudności z gryzieniem i żuciem.',
                        ],
                    ],
                    icon: 'speech',
                ),

                $this->singleList(
                    'Kiedy warto zgłosić się do logopedy?',
                    'Konsultacja logopedyczna jest wskazana szczególnie w przypadku:',
                    'Trudności, z którymi warto umówić konsultację',
                    [
                        'opóźnionego rozwoju mowy u dziecka,',
                        'trudności z wypowiadaniem określonych głosek,',
                        'niewyraźnej lub niezrozumiałej mowy,',
                        'trudności w rozumieniu poleceń i komunikatów,',
                        'ograniczonego zasobu słownictwa,',
                        'jąkania lub innych zaburzeń płynności mowy,',
                        'trudności w budowaniu wypowiedzi i komunikowaniu potrzeb,',
                        'nieprawidłowego połykania lub oddychania przez usta,',
                        'trudności z gryzieniem i żuciem,',
                        'zaburzeń mowy po udarze mózgu, urazie lub chorobie neurologicznej.',
                    ],
                    note: 'Wczesna konsultacja logopedyczna pozwala rozpoznać przyczynę '
                        .'trudności i odpowiednio wcześnie rozpocząć terapię.',
                    icon: 'search',
                ),

                $this->singleList(
                    'Zakres świadczeń',
                    'W ramach poradni logopedycznej realizujemy:',
                    'Co obejmuje opieka logopedyczna',
                    [
                        'konsultacje logopedyczne,',
                        'diagnozę logopedyczną dzieci i dorosłych,',
                        'ocenę rozwoju mowy i kompetencji językowych,',
                        'ocenę sprawności narządów artykulacyjnych,',
                        'diagnostykę wad wymowy i zaburzeń artykulacji,',
                        'terapię opóźnionego rozwoju mowy,',
                        'terapię zaburzeń artykulacji,',
                        'terapię zaburzeń płynności mowy,',
                        'terapię zaburzeń komunikacji i funkcji językowych,',
                        'terapię zaburzeń mowy o podłożu neurologicznym,',
                        'terapię miofunkcjonalną,',
                        'ocenę i terapię wybranych zaburzeń funkcji połykania,',
                        'monitorowanie postępów terapii i dostosowywanie ćwiczeń do potrzeb pacjenta,',
                        'instruktaż i zalecenia do pracy terapeutycznej w warunkach domowych.',
                    ],
                    note: 'Terapia jest dostosowywana indywidualnie do wieku, rodzaju zaburzeń, '
                        .'możliwości pacjenta oraz jego potrzeb komunikacyjnych.',
                ),

                $this->formalities(
                    'Poradnia logopedyczna realizuje świadczenia w ramach umowy z Narodowym '
                        .'Funduszem Zdrowia. Wizyty są bezpłatne dla pacjentów uprawnionych '
                        .'do korzystania z publicznej opieki zdrowotnej. Do poradni wymagane '
                        .'jest skierowanie od lekarza posiadającego uprawnienia do kierowania '
                        .'na świadczenia specjalistyczne w ramach NFZ, zgodnie z obowiązującymi '
                        .'zasadami.',
                    [
                        'skierowanie do poradni,',
                        'dotychczasową dokumentację medyczną,',
                        'wcześniejsze opinie i diagnozy logopedyczne,',
                        'wyniki badań słuchu, jeżeli były wykonywane,',
                        'dokumentację z konsultacji neurologicznych, laryngologicznych lub psychologicznych, jeżeli pacjent pozostaje pod opieką tych specjalistów,',
                        'informacje o dotychczasowym rozwoju mowy i przebiegu terapii.',
                    ],
                    'W przypadku dzieci warto przygotować również informacje dotyczące '
                        .'przebiegu rozwoju, pierwszych słów, rozwoju komunikacji oraz '
                        .'ewentualnych trudności z karmieniem i połykaniem.',
                ),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function sportsMedicine(): array
    {
        return [
            'slug' => 'poradnia-medycyny-sportowej',
            'title' => 'Poradnia Medycyny Sportowej',
            'referral' => false,
            'meta' => 'Badania kwalifikacyjne, profilaktyka i orzecznictwo dotyczące zdolności '
                .'do uprawiania sportu. NFZ i prywatnie, rejestracja '.self::PHONE.'.',
            'lead' => 'Badania kwalifikacyjne, profilaktyka i orzecznictwo dotyczące zdolności '
                .'do uprawiania sportu. Nie jest wymagane skierowanie od lekarza rodzinnego.',
            'closing' => 'Bezpieczny sport zaczyna się od świadomej oceny stanu zdrowia. '
                .'Regularne badania sportowo-lekarskie pozwalają wcześnie wykrywać potencjalne '
                .'zagrożenia zdrowotne, oceniać możliwości organizmu i ograniczać ryzyko '
                .'powikłań związanych z intensywnym wysiłkiem fizycznym.',
            'doctors' => [
                ['Lek. Henryk Dolanowski', 'Specjalista medycyny sportowej'],
            ],
            'blocks' => [
                $this->prose('', [
                    'Poradnia medycyny sportowej zajmuje się oceną stanu zdrowia osób aktywnych '
                        .'fizycznie oraz wydawaniem orzeczeń lekarskich dotyczących zdolności '
                        .'do uprawiania określonych dyscyplin sportowych.',
                    'Głównym obszarem działalności poradni jest przeprowadzanie badań wstępnych, '
                        .'okresowych i kontrolnych, których celem jest ocena bezpieczeństwa '
                        .'podejmowanej aktywności sportowej, identyfikacja przeciwwskazań '
                        .'zdrowotnych oraz określenie możliwości uprawiania sportu.',
                    'Opieką obejmujemy dzieci, młodzież, zawodników uprawiających sport '
                        .'wyczynowo oraz osoby dorosłe aktywne fizycznie. Świadczenia '
                        .'realizujemy zarówno w ramach Narodowego Funduszu Zdrowia, '
                        .'jak i komercyjnie.',
                ]),

                $this->groupedList(
                    'Dla kogo przeznaczone są świadczenia?',
                    '',
                    [
                        'Dzieci i młodzież — świadczenia w ramach NFZ' => [
                            'badania medycyny sportowej dla dzieci i młodzieży do ukończenia 21. roku życia, uprawiających sport,',
                            'ocena stanu zdrowia i zdolności do uczestniczenia w treningach oraz zawodach sportowych.',
                        ],
                        'Zawodnicy w wieku od 21 do 23 lat' => [
                            'świadczenia w ramach NFZ dla zawodników pomiędzy 21. a 23. rokiem życia,',
                            'warunek: brak wynagrodzenia w związku z uprawianiem sportu, zgodnie z obowiązującymi przepisami.',
                        ],
                        'Osoby dorosłe — świadczenia prywatne' => [
                            'osoby wymagające orzeczenia wymaganego w innych przepisach prawnych,',
                            'osoby uprawiające sport amatorsko,',
                            'osoby trenujące rekreacyjnie i wyczynowo,',
                            'uczestnicy zawodów sportowych,',
                            'osoby przygotowujące się do biegów, maratonów, triathlonów i innych wydarzeń sportowych,',
                            'osoby powracające do aktywności fizycznej po przerwie lub przebytej chorobie,',
                            'osoby rozpoczynające intensywne treningi.',
                        ],
                    ],
                    icon: 'people',
                ),

                $this->singleList(
                    'Zakres badań i orzecznictwa',
                    'W ramach poradni realizujemy:',
                    'Co obejmuje opieka',
                    [
                        'badania wstępne przed rozpoczęciem uprawiania danej dyscypliny sportowej,',
                        'badania okresowe i kontrolne zawodników,',
                        'badania przed przystąpieniem do testów sprawnościowych, kursów, szkoleń,',
                        'ocenę ogólnego stanu zdrowia i wydolności organizmu,',
                        'ocenę układu sercowo-naczyniowego,',
                        'ocenę układu oddechowego,',
                        'ocenę układu ruchu i narządu wzroku,',
                        'ocenę rozwoju fizycznego i parametrów antropometrycznych,',
                        'identyfikację przeciwwskazań do uprawiania określonych dyscyplin sportowych,',
                        'ocenę możliwości bezpiecznego powrotu do aktywności sportowej po urazach i chorobach,',
                        'wydawanie orzeczeń o zdolności lub przeciwwskazaniach do uprawiania określonego sportu.',
                    ],
                ),

                $this->singleList(
                    'Jakie badania mogą być wykonywane?',
                    'W zależności od wieku, rodzaju uprawianego sportu, stanu zdrowia oraz '
                        .'wskazań lekarskich diagnostyka może obejmować:',
                    'Możliwy zakres diagnostyki',
                    [
                        'badanie lekarskie i ocenę ogólnego stanu zdrowia,',
                        'pomiary antropometryczne i ocenę składu ciała,',
                        'badanie elektrokardiograficzne (EKG),',
                        'pomiar ciśnienia tętniczego i tętna,',
                        'badanie ortopedyczne,',
                        'ocenę ostrości widzenia i rozpoznawania barw,',
                        'badania laboratoryjne, w tym morfologię krwi, OB, glukozę i badanie ogólne moczu,',
                        'spirometrię,',
                        'próbę wysiłkową,',
                        'echokardiografię,',
                        'Holter EKG,',
                        'inne badania specjalistyczne, jeżeli są wymagane ze względu na stan zdrowia lub rodzaj uprawianego sportu.',
                    ],
                    note: 'Zakres badań ustala lekarz indywidualnie, uwzględniając obowiązujące '
                        .'przepisy oraz wskazania medyczne.',
                    icon: 'lab',
                ),

                $this->singleList(
                    'Jakie dyscypliny sportowe obejmuje orzecznictwo?',
                    'Badania dotyczą osób uprawiających różne dyscypliny sportowe, '
                        .'między innymi:',
                    'Dyscypliny objęte orzecznictwem',
                    [
                        'piłkę nożną,',
                        'siatkówkę i koszykówkę,',
                        'lekkoatletykę,',
                        'pływanie,',
                        'sporty walki,',
                        'tenis,',
                        'kolarstwo,',
                        'gimnastykę,',
                        'sporty siłowe,',
                        'sporty wytrzymałościowe,',
                        'inne dyscypliny sportowe wymagające oceny lekarskiej.',
                    ],
                    note: 'Ocena zdolności do uprawiania sportu uwzględnia specyfikę danej '
                        .'dyscypliny, intensywność wysiłku oraz indywidualne uwarunkowania '
                        .'zdrowotne zawodnika.',
                    icon: 'people',
                ),

                $this->singleList(
                    'Kiedy warto zgłosić się do poradni medycyny sportowej?',
                    'Konsultacja jest wskazana szczególnie:',
                    'Sytuacje, w których warto umówić badanie',
                    [
                        'przed rozpoczęciem regularnych treningów sportowych,',
                        'przed przystąpieniem do klubu lub klasy sportowej,',
                        'przed udziałem w zawodach sportowych,',
                        'w celu uzyskania lub przedłużenia orzeczenia sportowo-lekarskiego,',
                        'po przebytych urazach i kontuzjach,',
                        'po chorobach wymagających czasowego zaprzestania treningów,',
                        'przy występowaniu duszności, kołatania serca lub nadmiernego zmęczenia podczas wysiłku,',
                        'przed powrotem do intensywnej aktywności fizycznej po dłuższej przerwie.',
                    ],
                    icon: 'search',
                ),

                $this->singleList(
                    'Specjalne grupy pacjentów',
                    'Dwie sytuacje wymagają dodatkowego przygotowania:',
                    'Cukrzyca typu I i sporty walki',
                    [
                        'Cukrzyca typu I — osoby z cukrzycą typu I powinny mieć konsultację diabetologa zgodnie z załączonym wzorem.',
                        'Sporty walki — osoby uprawiające sporty walki wymagają konsultacji neurologicznej (wykonywana co 2 lata) przeprowadzanej na miejscu w Poradni. Skierowanie wystawia specjalista medycyny sportowej po przeprowadzeniu badania.',
                    ],
                    note: 'W przypadku konsultacji neurologicznej trzeba przewidzieć dodatkowy '
                        .'czas na jej przeprowadzenie.',
                    icon: 'document',
                ),

                $this->formalities(
                    'Świadczenia finansowane przez Narodowy Fundusz Zdrowia przeznaczone są '
                        .'dla dzieci i młodzieży do ukończenia 21. roku życia oraz zawodników '
                        .'pomiędzy 21. a 23. rokiem życia, spełniających warunki określone '
                        .'w przepisach. Osoby, które nie kwalifikują się do świadczeń '
                        .'finansowanych przez NFZ, mogą skorzystać z badań i konsultacji '
                        .'medycyny sportowej odpłatnie — dotyczy to w szczególności osób '
                        .'dorosłych uprawiających sport amatorsko, rekreacyjnie lub wyczynowo.',
                    [
                        'dokument tożsamości,',
                        'książeczkę zdrowia sportowca, jeżeli jest prowadzona,',
                        'dokumentację medyczną dotyczącą przebytych chorób i urazów,',
                        'wyniki wcześniejszych badań diagnostycznych,',
                        'aktualne wyniki badań laboratoryjnych, jeżeli zostały wykonane,',
                        'informacje dotyczące uprawianej dyscypliny sportowej i intensywności treningów,',
                        'wcześniejsze orzeczenia lekarskie.',
                    ],
                    'W przypadku badań w ramach NFZ należy również przygotować skierowanie '
                        .'na badania wstępne, jeżeli jest wymagane zgodnie z trybem orzekania.',
                ),
            ],
        ];
    }
}
