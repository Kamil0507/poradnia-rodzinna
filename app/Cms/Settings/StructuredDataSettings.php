<?php

declare(strict_types=1);

namespace App\Cms\Settings;

use App\Cms\Seo\MedicalSpecialty;

/**
 * Dane organizacji i placówek do JSON-LD i llms.txt, z ustawień globalnych.
 *
 * Trzymane obok SiteSettings w tym samym wierszu ustawień (kolumna JSON),
 * więc nowe pola nie wymagają migracji. Każde pole jest opcjonalne:
 * puste nie trafia do danych strukturalnych, a tam, gdzie to ma sens,
 * spada do odpowiednika z danych kontaktowych (nazwa, telefon, e-mail).
 *
 * Wartości są tu już oczyszczone: adresy URL tylko http(s), współrzędne
 * tylko w zakresie, godziny tylko w formacie GG:MM. Dzięki temu
 * StructuredData nie musi niczego sprawdzać drugi raz.
 */
final readonly class StructuredDataSettings
{
    public const TYPES = [
        'Organization' => 'Organizacja (ogólnie)',
        'MedicalOrganization' => 'Organizacja medyczna',
        'MedicalClinic' => 'Przychodnia / poradnia (MedicalClinic)',
    ];

    public const DAYS = [
        'Monday' => 'poniedziałek',
        'Tuesday' => 'wtorek',
        'Wednesday' => 'środa',
        'Thursday' => 'czwartek',
        'Friday' => 'piątek',
        'Saturday' => 'sobota',
        'Sunday' => 'niedziela',
    ];

    /**
     * @param  array<int, string>  $sameAs
     * @param  array<int, string>  $specialties  adresy https://schema.org/…
     * @param  array<int, string>  $areaServed
     * @param  array<int, array{name: string, street: ?string, postalCode: ?string, city: ?string, region: ?string, latitude: ?float, longitude: ?float, telephone: ?string, email: ?string, mapUrl: ?string, hours: array<int, array{days: array<int, string>, opens: string, closes: string}>}>  $locations
     */
    public function __construct(
        public string $type,
        public ?string $name,
        public ?string $legalName,
        public ?string $taxId,
        public ?string $regon,
        public ?string $krs,
        public ?string $telephone,
        public ?string $email,
        public array $sameAs,
        public array $specialties,
        public ?bool $acceptingNewPatients,
        public array $areaServed,
        public array $locations,
        public ?string $rpwdl = null,
        public ?string $street = null,
        public ?string $postalCode = null,
        public ?string $city = null,
        public ?string $region = null,
    ) {}

    /** @param array<string, mixed> $values */
    public static function fromArray(array $values): self
    {
        $type = (string) ($values['org_type'] ?? '');

        return new self(
            type: array_key_exists($type, self::TYPES) ? $type : 'Organization',
            name: self::text($values['org_name'] ?? null),
            legalName: self::text($values['org_legal_name'] ?? null),
            taxId: self::digits($values['org_nip'] ?? null, 10),
            regon: self::digits($values['org_regon'] ?? null, 9, 14),
            krs: self::digits($values['org_krs'] ?? null, 10),
            telephone: self::text($values['org_telephone'] ?? null),
            email: self::text($values['org_email'] ?? null),
            sameAs: self::urls($values['org_same_as'] ?? []),
            specialties: MedicalSpecialty::urls($values['org_specialties'] ?? []),
            acceptingNewPatients: match ($values['org_accepting_new_patients'] ?? null) {
                'yes', true => true,
                'no', false => false,
                default => null,
            },
            areaServed: self::strings($values['org_area_served'] ?? []),
            locations: self::locations($values['locations'] ?? []),
            // Numer księgi rejestrowej RPWDL bywa zapisywany z ukośnikiem
            // albo prefiksem („000000012345”), więc bierzemy go jak tekst.
            rpwdl: self::text($values['org_rpwdl'] ?? null),
            street: self::text($values['org_street'] ?? null),
            postalCode: self::text($values['org_postal_code'] ?? null),
            city: self::text($values['org_city'] ?? null),
            region: self::text($values['org_region'] ?? null),
        );
    }

    /** Czy adres siedziby jest wpisany w osobnych polach (a nie tylko jako tekst). */
    public function hasPostalAddress(): bool
    {
        return $this->street !== null || $this->city !== null;
    }

    public function isMedical(): bool
    {
        return $this->type !== 'Organization';
    }

    /**
     * @return array<int, array{name: string, street: ?string, postalCode: ?string, city: ?string, region: ?string, latitude: ?float, longitude: ?float, telephone: ?string, email: ?string, mapUrl: ?string, hours: array<int, array{days: array<int, string>, opens: string, closes: string}>}>
     */
    private static function locations(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $locations = [];

        foreach ($items as $item) {
            if (! is_array($item) || ($name = self::text($item['name'] ?? null)) === null) {
                continue;
            }

            $latitude = self::coordinate($item['latitude'] ?? null, 90);
            $longitude = self::coordinate($item['longitude'] ?? null, 180);
            $mapUrl = self::urls([$item['map_url'] ?? null]);

            $locations[] = [
                'name' => $name,
                'street' => self::text($item['street'] ?? null),
                'postalCode' => self::text($item['postal_code'] ?? null),
                'city' => self::text($item['city'] ?? null),
                'region' => self::text($item['region'] ?? null),
                // Pół pary współrzędnych to dla mapy punkt na równiku.
                'latitude' => $longitude === null ? null : $latitude,
                'longitude' => $latitude === null ? null : $longitude,
                'telephone' => self::text($item['telephone'] ?? null),
                'email' => self::text($item['email'] ?? null),
                'mapUrl' => $mapUrl[0] ?? null,
                'hours' => self::hours($item['hours'] ?? []),
            ];
        }

        return $locations;
    }

    /**
     * @return array<int, array{days: array<int, string>, opens: string, closes: string}>
     */
    private static function hours(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $hours = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $days = array_values(array_intersect(array_keys(self::DAYS), (array) ($item['days'] ?? [])));
            $opens = self::time($item['opens'] ?? null);
            $closes = self::time($item['closes'] ?? null);

            if ($days === [] || $opens === null || $closes === null) {
                continue;
            }

            $hours[] = ['days' => $days, 'opens' => $opens, 'closes' => $closes];
        }

        return $hours;
    }

    private static function time(mixed $value): ?string
    {
        $value = trim((string) $value);

        // TimePicker zapisuje „08:00:00”, ręcznie wpisane bywa „8:00”.
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::\d\d)?$/', $value, $match) !== 1) {
            return null;
        }

        return str_pad($match[1], 2, '0', STR_PAD_LEFT).':'.$match[2];
    }

    private static function coordinate(mixed $value, int $limit): ?float
    {
        $value = str_replace(',', '.', trim((string) $value));

        if (! is_numeric($value) || abs((float) $value) > $limit) {
            return null;
        }

        return (float) $value;
    }

    /** NIP, REGON, KRS: same cyfry o dozwolonej długości, bez kresek i spacji. */
    private static function digits(mixed $value, int ...$lengths): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value) ?? '';

        return in_array(strlen($digits), $lengths, true) ? $digits : null;
    }

    /** @return array<int, string> */
    private static function urls(mixed $values): array
    {
        return array_values(array_filter(
            self::strings($values),
            static fn (string $url): bool => preg_match('#^https?://#i', $url) === 1
                && filter_var($url, FILTER_VALIDATE_URL) !== false,
        ));
    }

    /**
     * Lista tekstów z repeatera ([{url: …}]), pola tagów ([„…”]) albo mieszanki.
     *
     * @return array<int, string>
     */
    private static function strings(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $strings = [];

        foreach ($values as $value) {
            if (is_array($value)) {
                $value = reset($value);
            }

            if (($text = self::text($value)) !== null) {
                $strings[] = $text;
            }
        }

        return array_values(array_unique($strings));
    }

    private static function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
