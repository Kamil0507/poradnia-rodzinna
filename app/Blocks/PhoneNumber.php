<?php

declare(strict_types=1);

namespace App\Blocks;

/**
 * Numer telefonu wyłuskany ze zwykłego tekstu.
 *
 * Redakcja wpisuje numer w linijce tekstu („Rejestracja telefoniczna:
 * 84 664 22 49"), a nie w polu na odnośnik. Widok robi z samego numeru
 * odnośnik tel:, żeby na telefonie wystarczyło go dotknąć, zamiast
 * przepisywać cyfry — dla osoby z drżeniem rąk albo słabym wzrokiem to
 * różnica między zadzwonieniem a rezygnacją.
 *
 * Za numer uznajemy co najmniej dziewięć cyfr przedzielonych najwyżej
 * pojedynczą spacją albo myślnikiem. Godziny („7:00–9:30") i daty się
 * na to nie łapią.
 */
final readonly class PhoneNumber
{
    private const PATTERN = '/\+?\d(?:[ -]?\d){8,}/u';

    public function __construct(
        public string $before,
        public string $number,
        public string $after,
    ) {}

    public static function find(string $text): ?self
    {
        if (preg_match(self::PATTERN, $text, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        [$number, $offset] = $match[0];

        return new self(
            before: substr($text, 0, $offset),
            number: $number,
            after: substr($text, $offset + strlen($number)),
        );
    }

    public function href(): string
    {
        return (string) self::telHref($this->number);
    }

    /**
     * Adres tel: w jednej postaci dla całego serwisu: „tel:+48846642249".
     *
     * Redakcja wpisuje numer, jak jej wygodnie: „84 664 22 49",
     * „84-664-22-49", „(84) 664 22 49", „+48 84 664 22 49" albo
     * „0048 84 664 22 49". Wszystkie dają ten sam href, z numerem
     * kierunkowym kraju, żeby połączenie działało także z telefonu
     * z zagraniczną kartą SIM. Numer z innym kierunkowym zostaje przy swoim.
     * Widocznego tekstu to nie dotyczy — ten zostaje taki, jak go wpisano.
     */
    public static function telHref(string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with(ltrim($phone), '+')) {
            return 'tel:+'.$digits;
        }

        if (str_starts_with($digits, '00')) {
            return 'tel:+'.substr($digits, 2);
        }

        if (strlen($digits) === 9) {
            return 'tel:+48'.$digits;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '48')) {
            return 'tel:+'.$digits;
        }

        return 'tel:'.$digits;
    }
}
