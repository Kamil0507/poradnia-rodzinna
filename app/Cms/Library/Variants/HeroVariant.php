<?php

declare(strict_types=1);

namespace App\Cms\Library\Variants;

use Filament\Support\Contracts\HasLabel;

/**
 * Dozwolone układy bloku Hero.
 *
 * Programista definiuje zbiór wariantów, administrator tylko wybiera.
 * Do HTML trafia wyłącznie modifier() — nigdy surowa wartość z bazy.
 */
enum HeroVariant: string implements HasLabel
{
    case Default = 'default';
    case Centered = 'centered';
    case ImageLeft = 'image_left';
    case ImageRight = 'image_right';
    case Fullscreen = 'fullscreen';

    public function getLabel(): string
    {
        return match ($this) {
            self::Default => 'Standard',
            self::Centered => 'Wyśrodkowany',
            self::ImageLeft => 'Zdjęcie po lewej',
            self::ImageRight => 'Zdjęcie po prawej',
            self::Fullscreen => 'Pełny ekran',
        };
    }

    /** Whitelistowany modyfikator CSS. */
    public function modifier(): string
    {
        return str_replace('_', '-', $this->value);
    }
}
