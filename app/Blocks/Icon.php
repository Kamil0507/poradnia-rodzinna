<?php

declare(strict_types=1);

namespace App\Blocks;

use Filament\Support\Contracts\HasLabel;

/**
 * Ikony dostępne w blokach tej realizacji.
 *
 * Zamknięta lista, nie pole na wklejenie SVG. Administrator wybiera nazwę,
 * a kształt rysuje komponent <x-ui.icon> — dzięki temu do HTML nie trafia
 * grafika z zewnątrz i nie da się tędy wstrzyknąć skryptu.
 */
enum Icon: string implements HasLabel
{
    case Phone = 'phone';
    case Clock = 'clock';
    case Accessibility = 'accessibility';
    case Heart = 'heart';
    case Lab = 'lab';
    case Stethoscope = 'stethoscope';
    case Pin = 'pin';
    case Mail = 'mail';
    case Drop = 'drop';
    case Female = 'female';
    case Speech = 'speech';
    case Pulse = 'pulse';
    case Bolt = 'bolt';
    case People = 'people';
    case Clipboard = 'clipboard';
    case Document = 'document';
    case Check = 'check';
    case Shield = 'shield';
    case Search = 'search';
    case Calendar = 'calendar';

    public function getLabel(): string
    {
        return match ($this) {
            self::Phone => 'Telefon',
            self::Clock => 'Zegar',
            self::Accessibility => 'Dostępność',
            self::Heart => 'Serce',
            self::Lab => 'Laboratorium',
            self::Stethoscope => 'Stetoskop',
            self::Pin => 'Pinezka',
            self::Mail => 'Koperta',
            self::Drop => 'Kropla',
            self::Female => 'Znak kobiety',
            self::Speech => 'Dymek',
            self::Pulse => 'Linia tętna',
            self::Bolt => 'Piorun',
            self::People => 'Zespół',
            self::Clipboard => 'Plan',
            self::Document => 'Dokument',
            self::Check => 'Ptaszek',
            self::Shield => 'Tarcza',
            self::Search => 'Lupa',
            self::Calendar => 'Kalendarz',
        };
    }
}
