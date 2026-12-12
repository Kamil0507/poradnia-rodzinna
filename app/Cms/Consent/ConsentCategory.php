<?php

declare(strict_types=1);

namespace App\Cms\Consent;

use Filament\Support\Contracts\HasLabel;

/**
 * Kategorie zgody. Wartość to klucz w atrybucie data-consent i w zapisie
 * zgody w przeglądarce — po angielsku, bo czyta go JS, a nie człowiek.
 */
enum ConsentCategory: string implements HasLabel
{
    /** Działa zawsze. Strona bez tego nie działa, więc zgoda nie jest potrzebna. */
    case Necessary = 'necessary';

    case Analytics = 'analytics';

    case Marketing = 'marketing';

    /** Treści osadzane z cudzych serwisów: mapy, filmy. */
    case Media = 'media';

    public function getLabel(): string
    {
        return match ($this) {
            self::Necessary => 'Niezbędne',
            self::Analytics => 'Analityczne',
            self::Marketing => 'Marketingowe',
            self::Media => 'Zewnętrzne media',
        };
    }

    public function defaultDescription(): string
    {
        return match ($this) {
            self::Necessary => 'Zapewniają działanie strony, na przykład zapamiętanie ustawień '
                .'dostępności i Twojej decyzji o zgodach. Nie można ich wyłączyć.',
            self::Analytics => 'Pomagają nam zrozumieć, jak korzystasz ze strony, '
                .'żeby ją ulepszać. Dane są zbierane anonimowo.',
            self::Marketing => 'Służą do mierzenia skuteczności ogłoszeń i dopasowania reklam.',
            self::Media => 'Pozwalają wyświetlić treści z innych serwisów, na przykład mapę Google. '
                .'Te serwisy mogą zapisywać własne pliki cookies.',
        };
    }

    public function isRequired(): bool
    {
        return $this === self::Necessary;
    }

    /**
     * Ciasteczka do skasowania po wycofaniu zgody. Puste = nie wiemy, jakie
     * ustawia dany serwis, więc nie kasujemy na ślepo.
     *
     * @return array<int, string>
     */
    public function cookies(): array
    {
        return match ($this) {
            self::Analytics => ['_ga', '_ga_*'],
            default => [],
        };
    }
}
