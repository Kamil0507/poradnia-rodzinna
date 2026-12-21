<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Support\LinkData;
use Illuminate\Support\Enumerable;
use Illuminate\Support\HtmlString;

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

    /**
     * Numery w tekście nie łamią się w środku wiersza.
     *
     * Spacje wewnątrz każdego numeru zamieniamy na twarde (U+00A0):
     * „zadzwoń pod 84 664 22 49” może zawinąć się przed numerem, ale
     * nigdy w „84 664 / 22 49”. Zmieniamy wyłącznie spacje między
     * cyframi, więc tekst nie zyskuje żadnego znaku, który trzeba by
     * escapować, a godziny i daty nie pasują do wzorca.
     */
    public static function keepTogether(string $text): string
    {
        return preg_replace_callback(
            self::PATTERN,
            fn (array $match): string => str_replace(' ', "\u{00A0}", $match[0]),
            $text,
        ) ?? $text;
    }

    /**
     * To samo dla danych widoku bloku: tekst, HTML z edytora, odnośniki
     * i wyłuskane numery, także w zagnieżdżonych tablicach (powtarzalne
     * wiersze). W HTML zmieniamy tylko tekst między znacznikami —
     * atrybuty, skrypty, style i textarea zostają nietknięte.
     */
    public static function keepTogetherIn(mixed $value): mixed
    {
        return match (true) {
            is_string($value) => self::keepTogether($value),
            is_array($value) => array_map(self::keepTogetherIn(...), $value),
            // Wiersze bloków (kafelki, karty, placówki) przychodzą jako kolekcje.
            $value instanceof Enumerable => $value->map(self::keepTogetherIn(...)),
            $value instanceof HtmlString => new HtmlString(self::keepTogetherInHtml($value->toHtml())),
            $value instanceof LinkData => new LinkData(self::keepTogether($value->label), $value->href, $value->newTab),
            $value instanceof self => new self(
                self::keepTogether($value->before),
                self::keepTogether($value->number),
                self::keepTogether($value->after),
            ),
            default => $value,
        };
    }

    private static function keepTogetherInHtml(string $html): string
    {
        return preg_replace_callback(
            '~(<(script|style|textarea)\b.*?</\2\s*>|<[^>]*>)|([^<]+)~is',
            fn (array $part): string => isset($part[3]) ? self::keepTogether($part[3]) : $part[0],
            $html,
        ) ?? $html;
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
