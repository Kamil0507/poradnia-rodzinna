<?php

declare(strict_types=1);

namespace App\Cms\Seo;

use App\Cms\Pages\Page;
use App\Cms\Settings\SettingsRepository;
use App\Cms\Settings\StructuredDataSettings;
use Illuminate\Support\Collection;

/**
 * Treść /llms.txt — opis serwisu dla asystentów AI (format llmstxt.org).
 *
 * Markdown: tytuł, jedno zdanie streszczenia w cytacie, potem sekcje
 * z listami odnośników. Wszystko składa się z ustawień i opublikowanych
 * stron, więc plik nie rozjeżdża się z treścią serwisu. Redakcja może
 * dopisać własny akapit w ustawieniach.
 *
 * Trafiają tu tylko strony opublikowane i indeksowane — ta sama zasada
 * co w sitemap.xml: nie zapraszamy robota tam, gdzie strona mówi noindex.
 */
final class LlmsTxt
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly ClinicPages $clinics,
    ) {}

    public function render(): string
    {
        $site = $this->settings->current();
        $organization = $this->settings->structuredData();
        $pages = Page::query()->published()->where('robots_index', true)->orderBy('title')->get();
        $clinics = collect($this->clinics->all());
        $clinicUrls = $clinics->pluck('url')->all();

        $lines = ['# '.($organization->name ?? $site->siteName), ''];

        if ($site->defaultDescription !== null) {
            $lines[] = '> '.self::oneLine($site->defaultDescription);
            $lines[] = '';
        }

        if (($legalName = $organization->legalName ?? $site->legalName) !== null) {
            // „sp. j.” kończy się już kropką — bez drugiej.
            $lines[] = 'Pełna nazwa: '.rtrim(self::oneLine($legalName), '.').'.';
            $lines[] = '';
        }

        if ($site->llmsIntro !== null) {
            $lines[] = trim($site->llmsIntro);
            $lines[] = '';
        }

        $lines = [...$lines, ...self::section('Kontakt', $this->contact($site->contactPhone, $site->contactEmail, $site->address, $organization))];
        $lines = [...$lines, ...self::section('Placówki', array_map(self::location(...), $organization->locations))];
        $lines = [...$lines, ...self::section('Poradnie specjalistyczne', $clinics
            ->map(fn (array $clinic): string => self::link($clinic['name'], $clinic['url'], $clinic['description']))
            ->all())];
        $lines = [...$lines, ...self::section('Tekst łatwy do czytania', $pages
            ->filter(fn (Page $page): bool => self::hasBlock($page, 'easy-read'))
            ->map(fn (Page $page): string => self::link($page->title, $page->url().'#etr', null))
            ->values()
            ->all())];
        $lines = [...$lines, ...self::section('Strony', $this->otherPages($pages, $clinicUrls))];

        return rtrim(implode("\n", $lines))."\n";
    }

    /** @return array<int, string> */
    private function contact(?string $phone, ?string $email, ?string $address, StructuredDataSettings $organization): array
    {
        $street = implode(', ', array_filter([
            $organization->street,
            trim(($organization->postalCode ?? '').' '.($organization->city ?? '')),
        ]));

        return array_values(array_filter([
            ($organization->telephone ?? $phone) === null ? null : 'Telefon rejestracji: '.($organization->telephone ?? $phone),
            ($organization->email ?? $email) === null ? null : 'E-mail: '.($organization->email ?? $email),
            match (true) {
                $street !== '' => 'Adres siedziby: '.$street,
                // Stary adres z jednego pola ma wiersze — w jednej linii
                // rozdzielamy je przecinkiem, jak w JSON-LD.
                $address !== null => 'Adres siedziby: '.trim((string) preg_replace('/\s*\R\s*/u', ', ', trim($address))),
                default => null,
            },
            $organization->taxId === null ? null : 'NIP: '.$organization->taxId,
            $organization->regon === null ? null : 'REGON: '.$organization->regon,
            $organization->krs === null ? null : 'KRS: '.$organization->krs,
            $organization->rpwdl === null ? null : 'Księga rejestrowa RPWDL: '.$organization->rpwdl,
        ]));
    }

    /**
     * @param  array{name: string, street: ?string, postalCode: ?string, city: ?string, region: ?string, latitude: ?float, longitude: ?float, telephone: ?string, email: ?string, mapUrl: ?string, hours: array<int, array{days: array<int, string>, opens: string, closes: string}>}  $location
     */
    private static function location(array $location): string
    {
        $address = implode(', ', array_filter([
            $location['street'],
            trim(($location['postalCode'] ?? '').' '.($location['city'] ?? '')),
        ]));

        $hours = implode(', ', array_map(
            static fn (array $hours): string => self::days($hours['days']).' '.$hours['opens'].'–'.$hours['closes'],
            $location['hours'],
        ));

        $parts = array_filter([
            $address !== '' ? $address : null,
            $location['telephone'] === null ? null : 'telefon '.$location['telephone'],
            $hours !== '' ? 'godziny: '.$hours : null,
            $location['mapUrl'] === null ? null : '[mapa]('.$location['mapUrl'].')',
        ]);

        return '**'.self::oneLine($location['name']).'**'.($parts === [] ? '' : ': '.implode('; ', $parts));
    }

    /**
     * Dni tygodnia z kolejnymi pozycjami zwiniętymi w zakres:
     * „poniedziałek–piątek”, „poniedziałek, środa”.
     *
     * @param  array<int, string>  $days
     */
    private static function days(array $days): string
    {
        $order = array_keys(StructuredDataSettings::DAYS);
        $indexes = array_values(array_intersect(array_keys($order), array_keys(array_intersect($order, $days))));
        $groups = [];

        foreach ($indexes as $index) {
            $last = array_key_last($groups);

            if ($last !== null && end($groups[$last]) === $index - 1) {
                $groups[$last][] = $index;
            } else {
                $groups[] = [$index];
            }
        }

        return implode(', ', array_map(static function (array $group) use ($order): string {
            $first = StructuredDataSettings::DAYS[$order[$group[0]]];
            $last = StructuredDataSettings::DAYS[$order[end($group)]];

            return match (count($group)) {
                1 => $first,
                2 => $first.', '.$last,
                default => $first.'–'.$last,
            };
        }, $groups));
    }

    /**
     * @param  Collection<int, Page>  $pages
     * @param  array<int, string>  $clinicUrls
     * @return array<int, string>
     */
    private function otherPages(Collection $pages, array $clinicUrls): array
    {
        $home = (string) config('cms.home_slug');

        return $pages
            ->reject(fn (Page $page): bool => in_array($page->url(), $clinicUrls, true))
            // Strona główna pierwsza: od niej asystent powinien zaczynać.
            ->sortBy(fn (Page $page): string => ($page->slug === $home ? '0' : '1').mb_strtolower($page->title))
            ->map(fn (Page $page): string => self::link($page->title, $page->url(), $page->meta_description))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $items
     * @return array<int, string>
     */
    private static function section(string $title, array $items): array
    {
        if ($items === []) {
            return [];
        }

        return ['## '.$title, '', ...array_map(static fn (string $item): string => '- '.$item, $items), ''];
    }

    private static function link(string $title, string $url, ?string $description): string
    {
        $link = '['.str_replace(['[', ']'], ['(', ')'], self::oneLine($title)).']('.$url.')';

        return filled($description) ? $link.': '.self::oneLine((string) $description) : $link;
    }

    private static function hasBlock(Page $page, string $type): bool
    {
        foreach ((array) $page->published_content as $item) {
            if (is_array($item) && ($item['type'] ?? null) === $type) {
                return true;
            }
        }

        return false;
    }

    private static function oneLine(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
