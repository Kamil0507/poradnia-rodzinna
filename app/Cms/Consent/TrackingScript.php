<?php

declare(strict_types=1);

namespace App\Cms\Consent;

use Illuminate\Support\HtmlString;

/**
 * Jeden wpis ze slotu skryptów: kod wklejony przez administratora.
 *
 * Kod kategorii „niezbędne” wychodzi bez zmian. Każda inna kategoria
 * wychodzi uśpiona: przeglądarka nie wykona <script type="text/plain">
 * ani nie pobierze ramki czy obrazka bez src. Budzi je skrypt banera
 * dopiero po zgodzie na daną kategorię.
 *
 * Przepisujemy tylko znaczniki otwierające, treść skryptów zostaje
 * nietknięta — parser HTML na wklejonym JS-ie potrafi go uszkodzić.
 */
final readonly class TrackingScript
{
    /** Znaczniki, które same z siebie coś pobierają albo wykonują. */
    private const SLEEPING_TAGS = 'script|iframe|img|embed|source|video|audio';

    public function __construct(
        public string $name,
        public string $code,
        public ConsentCategory $category,
        public bool $active = true,
    ) {}

    public function html(): HtmlString
    {
        if ($this->category === ConsentCategory::Necessary) {
            return new HtmlString($this->code);
        }

        $html = preg_replace_callback(
            '/<('.self::SLEEPING_TAGS.')\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/i',
            fn (array $match): string => $this->sleepingTag(strtolower($match[1]), $match[2]),
            $this->code,
        );

        return new HtmlString($html ?? '');
    }

    /** Znacznik otwierający w wersji uśpionej do czasu zgody. */
    private function sleepingTag(string $tag, string $attributes): string
    {
        $category = $this->category->value;

        if ($tag === 'script') {
            // Pierwotny typ (np. module) chowamy, żeby JS mógł go przywrócić.
            $attributes = preg_replace_callback(
                '/\stype\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i',
                fn (array $type): string => ' data-type='.$type[1],
                $attributes,
            ) ?? $attributes;

            $attributes = $this->renameSource($attributes);

            return '<script type="text/plain" data-consent="'.$category.'"'.$attributes.'>';
        }

        return '<'.$tag.' data-consent="'.$category.'"'.$this->renameSource($attributes).'>';
    }

    /** src → data-src, srcset → data-srcset: bez nich nic się nie pobiera. */
    private function renameSource(string $attributes): string
    {
        return preg_replace('/\s(src|srcset)\s*=/i', ' data-$1=', $attributes) ?? $attributes;
    }
}
