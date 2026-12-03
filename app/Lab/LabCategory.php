<?php

declare(strict_types=1);

namespace App\Lab;

use Filament\Support\Contracts\HasLabel;

/**
 * Grupy badań w katalogu.
 *
 * Zamknięta lista, nie pole tekstowe: filtry na stronie buduje się z tego
 * enuma, więc literówka w panelu nie stworzy osieroconej kategorii,
 * do której nie da się dotrzeć.
 */
enum LabCategory: string implements HasLabel
{
    case Blood = 'morfologia-i-krew';
    case Coagulation = 'krzepniecie';
    case Biochemistry = 'biochemia';
    case Thyroid = 'tarczyca';
    case Hormones = 'hormony';
    case Vitamins = 'anemia-i-witaminy';
    case Diabetes = 'cukrzyca';
    case Urine = 'mocz';
    case Stool = 'kal';
    case Tumor = 'markery-nowotworowe';
    case Infections = 'infekcje';
    case Other = 'serce-stawy-i-inne';

    public function getLabel(): string
    {
        return match ($this) {
            self::Blood => 'Morfologia i krew',
            self::Coagulation => 'Krzepnięcie',
            self::Biochemistry => 'Biochemia',
            self::Thyroid => 'Tarczyca',
            self::Hormones => 'Hormony',
            self::Vitamins => 'Anemia i witaminy',
            self::Diabetes => 'Cukrzyca',
            self::Urine => 'Mocz',
            self::Stool => 'Kał',
            self::Tumor => 'Markery nowotworowe',
            self::Infections => 'Infekcje',
            self::Other => 'Serce, stawy i inne',
        };
    }
}
