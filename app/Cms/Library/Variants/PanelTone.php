<?php

declare(strict_types=1);

namespace App\Cms\Library\Variants;

use Filament\Support\Contracts\HasLabel;

/**
 * Kolor tła wyróżnionego boksu.
 *
 * Dwie wartości, nie pole na kolor. Paleta jest ustawiona w systemie
 * projektu i redakcja jej nie dobiera — wybiera tylko, czy ten jeden
 * box ma być jasny, czy ciemny.
 */
enum PanelTone: string implements HasLabel
{
    case Light = 'light';
    case Navy = 'navy';

    public function getLabel(): string
    {
        return match ($this) {
            self::Light => 'Jasny',
            self::Navy => 'Granatowy',
        };
    }

    /** Whitelistowany modyfikator CSS. */
    public function modifier(): string
    {
        return $this->value;
    }
}
